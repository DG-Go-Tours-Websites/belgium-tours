<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Experience;
use App\Models\HistoryEntry;
use App\Models\Page;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tour type, destination and travel style pages: every photo and piece of wording is edited in the admin. */
class PlacePageContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('new.jpg', 1800, 1200);
    }

    /** [admin route, record, public route, intro text column] */
    private function places(): array
    {
        return [
            ['admin.tour-types', TourType::firstOrFail(), 'tours.show', 'intro_body'],
            ['admin.experiences', Experience::firstOrFail(), 'destinations.show', 'intro'],
            ['admin.travel-styles', TravelStyle::firstOrFail(), 'travel-styles.show', 'intro'],
        ];
    }

    private function base(object $record): array
    {
        return ['name' => $record->name, 'slug' => $record->slug, 'active' => 1, 'sort' => $record->sort];
    }

    public function test_empty_package_list_fields_show_the_wording_now_on_the_page(): void
    {
        foreach ($this->places() as [$admin, $record]) {
            $this->get(route("$admin.edit", $record))->assertOk()
                ->assertSee('Package list headline')->assertSee('Package list description')->assertSee('Package list button text')
                ->assertSee('placeholder="Sample trips to start from.', false);
        }

        $type = TourType::firstOrFail();
        $this->get(route('admin.tour-types.edit', $type))
            ->assertSee('placeholder="'.e("{$type->name} trips").'"', false)
            ->assertSee('placeholder="Filter all packages"', false);
    }

    public function test_every_field_of_each_page_is_saved_and_shown(): void
    {
        foreach ($this->places() as [$admin, $record, $public, $intro]) {
            $this->get(route("$admin.edit", $record))->assertOk()
                ->assertSee('Hero section image')->assertSee('Gallery images')->assertSee('Closing headline');

            $this->put(route("$admin.update", $record), $this->base($record) + [
                'hero_image' => $this->photo(), 'hero_image_alt' => 'Zebra banner photo',
                'hero_button_label' => 'Zebra button', 'hero_button_link' => '/packages',
                $intro => 'Zebra intro body.', 'intro_heading' => 'Zebra intro *heading*',
                'checklist_present' => 1, 'checklist' => ['Zebra highlight'],
                'gallery_present' => 1, 'gallery' => [['file' => $this->photo(), 'alt' => 'Zebra gallery one'], ['file' => $this->photo(), 'alt' => 'Zebra gallery two']],
                'gallery_heading' => 'Zebra gallery', 'trips_heading' => 'Zebra trips', 'trips_text' => 'Zebra trips text.',
                'trips_button_label' => 'Zebra all', 'others_heading' => 'Zebra others',
                'cta_label' => 'Zebra label', 'cta_heading' => 'Zebra closing', 'cta_text' => 'Zebra closing text.',
                'seo_title' => 'Zebra SEO title', 'meta_description' => 'Zebra meta description.',
            ])->assertSessionHasNoErrors()->assertRedirect(route("$admin.edit", $record));

            $record->refresh();
            $this->assertStringStartsWith('storage/uploads/', $record->hero_image);
            $this->assertCount(2, $record->gallery);
            $this->get('/'.$record->hero_image.'-800.webp')->assertOk();

            $this->get(route($public, $record->slug))->assertOk()
                ->assertSee(asset($record->hero_image.'-800.webp'), false)
                ->assertSee(asset($record->gallery[1]['image'].'-800.webp'), false)
                ->assertSee('<title>Zebra SEO title</title>', false)
                ->assertSee('Zebra meta description.')
                ->assertSee('href="/packages"', false)
                ->assertSeeInOrder(['Zebra button', 'Zebra intro body.', 'Zebra highlight', 'Zebra gallery one', 'Zebra gallery two', 'Zebra trips text.', 'Zebra all', 'Zebra closing text.']);
        }
    }

    public function test_gallery_photos_are_reordered_replaced_and_removed_and_the_hero_photo_removed(): void
    {
        foreach ($this->places() as [$admin, $record, $public]) {
            $this->put(route("$admin.update", $record), $this->base($record) + [
                'hero_image' => $this->photo(), 'hero_image_alt' => 'Banner',
                'gallery_present' => 1, 'gallery' => [['file' => $this->photo(), 'alt' => 'One'], ['file' => $this->photo(), 'alt' => 'Two']],
            ])->assertSessionHasNoErrors();
            [$one, $two] = $record->refresh()->gallery;

            $this->put(route("$admin.update", $record), $this->base($record) + [
                'hero_image_remove' => 1,
                'gallery_present' => 1, 'gallery' => [['image' => $two['image'], 'alt' => 'Two again'], ['image' => $one['image'], 'alt' => 'One', 'file' => $this->photo()]],
            ])->assertSessionHasNoErrors();
            $record->refresh();
            $this->assertNull($record->hero_image);
            $this->assertSame($two['image'], $record->gallery[0]['image']);
            $this->assertSame('Two again', $record->gallery[0]['alt']);
            $this->assertNotSame($one['image'], $record->gallery[1]['image']);
            // Without a banner photo the card photo is used again
            $this->get(route($public, $record->slug))->assertSee($record->image.'-800.webp', false);

            // A form without the gallery list keeps the photos; an emptied list removes them
            $this->put(route("$admin.update", $record), $this->base($record))->assertSessionHasNoErrors();
            $this->assertCount(2, $record->refresh()->gallery);
            $this->put(route("$admin.update", $record), $this->base($record) + ['gallery_present' => 1])->assertSessionHasNoErrors();
            $this->assertNull($record->refresh()->gallery);
        }
    }

    public function test_unsafe_links_foreign_photo_paths_and_missing_descriptions_are_refused(): void
    {
        foreach ($this->places() as [$admin, $record]) {
            $this->put(route("$admin.update", $record), $this->base($record) + [
                'hero_button_link' => 'javascript:alert(1)', 'hero_image' => $this->photo(),
                'gallery_present' => 1, 'gallery' => [['image' => 'images/photos/not-mine', 'alt' => '']],
            ])->assertSessionHasErrors(['hero_button_link', 'hero_image_alt', 'gallery.0.image', 'gallery.0.alt']);
        }
    }

    public function test_a_gallery_can_be_restored_from_history(): void
    {
        foreach ($this->places() as [$admin, $record]) {
            $this->put(route("$admin.update", $record), $this->base($record) + ['gallery_present' => 1, 'gallery' => [['file' => $this->photo(), 'alt' => 'Keep me']]]);
            $entry = HistoryEntry::latest('id')->firstOrFail();
            $this->put(route("$admin.update", $record), $this->base($record) + ['gallery_present' => 1]);

            $this->post(route('admin.history.restore', HistoryEntry::latest('id')->firstOrFail()), ['version' => 'before', 'fields' => ['gallery'], 'confirm' => 1])
                ->assertSessionHasNoErrors();
            $this->assertSame('Keep me', $record->refresh()->gallery[0]['alt'] ?? null, "restore after entry {$entry->id}");
        }
    }

    public function test_the_three_overview_pages_have_an_editable_banner_and_closing_band(): void
    {
        foreach (['tours' => 'tours.index', 'destinations' => 'destinations.index', 'travel-styles' => 'travel-styles.index'] as $slug => $route) {
            $page = Page::where('slug', $slug)->firstOrFail();
            $this->get(route('admin.pages.edit', $page))->assertOk()->assertSee('Hero section image')->assertSee('Closing band');

            $this->put(route('admin.pages.update', $page), ['title' => $page->title, 'hero_image' => $this->photo(), 'content' => [
                'hero_headline' => 'Zebra headline', 'hero_sub' => 'Zebra sub.', 'hero_image_alt' => 'Zebra photo',
                'hero_button_label' => 'Zebra button', 'hero_button_link' => '/packages', 'cta_text' => 'Zebra closing text.',
            ]])->assertSessionHasNoErrors();
            $photo = $page->refresh()->block('hero_image');
            $this->get(route($route))->assertOk()->assertSee($photo.'-800.webp', false)
                ->assertSee('Zebra sub.')->assertSee('Zebra button')->assertSee('Zebra closing text.');

            $this->put(route('admin.pages.update', $page), ['title' => $page->title, 'hero_image_remove' => 1])->assertSessionHasNoErrors();
            $this->assertEmpty($page->refresh()->block('hero_image'));
            $this->get(route($route))->assertOk()->assertDontSee($photo, false);
        }
    }
}
