<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Experience;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Every admin screen with a photo field: saving returns to the edit screen, and the photo is shown and can be fetched. */
class AdminUploadsTest extends TestCase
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

    /** The record as the edit form would post it, without its photo fields. */
    private function form(object $record): array
    {
        $data = array_filter($record->only($record->getFillable()), fn ($v) => $v !== null);
        unset($data['image'], $data['intro_image'], $data['photo']);
        if (isset($data['published_at'])) {
            $data['published_at'] = $record->published_at->format('Y-m-d');
        }

        return $data;
    }

    private function assertServed(string $base, string $page): void
    {
        $this->assertStringStartsWith('storage/uploads/', $base);
        $this->get($page)->assertOk()->assertSee($base.'-800.webp', false);
        $this->get('/'.$base.'-800.webp')->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_each_list_screen_saves_a_photo_returns_to_the_edit_screen_and_shows_it(): void
    {
        $cases = [
            ['admin.travel-styles', TravelStyle::first(), ['image', 'intro_image'], fn ($r) => route('travel-styles.show', $r->slug)],
            ['admin.experiences', Experience::first(), ['image', 'intro_image'], fn ($r) => route('destinations.show', $r->slug)],
            ['admin.tour-types', TourType::first(), ['image'], fn ($r) => route('tours.show', $r->slug)],
            ['admin.posts', Post::first(), ['image'], fn ($r) => route('journal.show', $r->slug)],
            ['admin.team', TeamMember::first(), ['photo'], fn () => route('team')],
            ['admin.testimonials', Testimonial::first(), ['photo'], fn () => route('testimonials')],
        ];
        foreach ($cases as [$route, $record, $fields, $page]) {
            foreach ($fields as $field) {
                $record->refresh();
                $this->put(route("$route.update", $record), [$field => $this->photo(), $field.'_alt' => 'A test photo'] + $this->form($record))
                    ->assertSessionHasNoErrors()->assertRedirect(route("$route.edit", $record));
                $this->assertServed((string) $record->refresh()->{$field}, $page($record));
                $this->get(route("$route.edit", $record))->assertOk()->assertSee($record->{$field}.'-800.webp', false);
            }
        }
    }

    public function test_adding_an_item_with_a_photo_opens_its_edit_screen(): void
    {
        $response = $this->post(route('admin.travel-styles.store'), ['name' => 'Castles', 'image' => $this->photo(), 'image_alt' => 'A castle', 'active' => 1]);
        $style = TravelStyle::where('name', 'Castles')->firstOrFail();
        $response->assertRedirect(route('admin.travel-styles.edit', $style));
        $this->assertServed($style->image, '/travel-styles/'.$style->slug);
    }

    public function test_page_banners_and_settings_uploads_are_served(): void
    {
        foreach (['about' => '/about', 'contact' => '/contact', 'destinations' => '/destinations', 'team' => '/meet-our-team', 'testimonials' => '/testimonials', 'faqs' => '/faqs'] as $slug => $url) {
            $page = Page::bySlug($slug);
            $this->put(route('admin.pages.update', $page), ['title' => $page->title, 'content' => ['hero_image_alt' => 'A banner'], 'hero_image' => $this->photo()])->assertSessionHasNoErrors();
            $this->assertServed($page->refresh()->content['hero_image'], $url);
        }

        $this->put(route('admin.settings.update'), ['brand_name' => 'Go Belgium Trips', 'legal_company_name' => 'Go Belgium Trips', 'logo' => UploadedFile::fake()->image('logo.png', 400, 120)])->assertSessionHasNoErrors();
        $logo = (string) Setting::get('logo');
        $this->get('/')->assertSee($logo, false);
        $this->get('/'.$logo)->assertOk();
    }

    public function test_only_uploaded_photos_are_served(): void
    {
        $this->get('/storage/uploads/missing-800.webp')->assertNotFound();
        $this->get('/storage/uploads/..%2F..%2F.env')->assertNotFound();
        $this->get('/storage/private/secret.png')->assertNotFound();
    }
}
