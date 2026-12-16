<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Page;
use App\Support\HomeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Admin > Pages > Homepage: hero photos, hero wording and the other home sections. */
class HomePageEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function save(array $data)
    {
        $page = Page::bySlug('home');
        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());

        return $this->from("/admin/pages/{$page->id}/edit")->put("/admin/pages/{$page->id}", ['title' => $page->title] + $data);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('new.jpg', 1920, 1080);
    }

    public function test_the_home_page_shows_the_three_standard_hero_photos_with_alt_text(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (HomeContent::SLIDES as $slide) {
            $this->assertStringContainsString($slide['image'].'-1600.webp', $html);
            $this->assertStringContainsString('alt="'.$slide['alt'].'"', $html);
            foreach ([480, 800, 1280, 1600] as $w) {
                $this->assertFileExists(public_path("{$slide['image']}-$w.webp"));
            }
        }
        $this->assertStringContainsString('data-count="3"', $html);
        foreach (['Self-Drive Packages', 'Chauffeur-Driven Packages', 'Coach Tours Packages'] as $label) {
            $this->assertStringContainsString('<span>'.$label.'</span></h3>', $html);
        }
        foreach (HomeContent::imageKeys() as $key) {
            $this->assertFileExists(public_path(HomeContent::image($key)[0].'-800.webp'), $key);
        }
    }

    public function test_the_admin_entry_lists_the_hero_photos_and_every_section(): void
    {
        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());
        $this->get('/admin/pages')->assertSee('Homepage');
        $response = $this->get('/admin/pages/'.Page::bySlug('home')->id.'/edit')->assertOk()->assertSee('Hero photos (slideshow)');
        foreach (HomeContent::sections() as $section) {
            $response->assertSee($section['title']);
        }
        // The gallery uploads sit inside the Gallery box itself
        $response->assertSeeInOrder(['>Gallery</summary>', 'name="gallery_present"', 'Upload photo', 'content[dest_title]'], false);
    }

    public function test_hero_photos_can_be_replaced_reordered_added_and_removed(): void
    {
        [$a, $b] = HomeContent::SLIDES;

        $this->save(['slides_present' => 1, 'slides' => [
            ['image' => $b['image'], 'alt' => $b['alt']],
            ['image' => $a['image'], 'alt' => 'The citadel again', 'file' => $this->photo()],
            ['image' => '', 'alt' => 'A new canal photo', 'file' => $this->photo()],
            ['image' => $a['image'], 'alt' => $a['alt']],
        ]])->assertSessionHasNoErrors();

        $slides = HomeContent::slides(Page::bySlug('home'));
        $this->assertCount(4, $slides);
        $this->assertSame($b['image'], $slides[0]['image']);
        $this->assertStringStartsWith('storage/uploads/', $slides[1]['image']);
        $this->assertSame('A new canal photo', $slides[2]['alt']);
        Storage::disk('public')->assertExists(str_replace('storage/', '', $slides[1]['image']).'-1600.webp');

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('data-count="4"', $html);
        $this->assertStringContainsString($slides[1]['image'].'-800.webp', $html);
        // The page points at this site's full address and the file answers there
        $this->assertStringContainsString('src="'.asset($slides[1]['image'].'-800.webp').'"', str_replace('data-defer-src=', 'src=', $html));
        $this->get('/'.$slides[1]['image'].'-800.webp')->assertOk();

        // Removing them all brings the standard three back
        $this->save(['slides_present' => 1])->assertSessionHasNoErrors();
        $this->assertSame(HomeContent::SLIDES, HomeContent::slides(Page::bySlug('home')));
    }

    public function test_the_gallery_photos_names_and_order_can_be_edited(): void
    {
        $tiles = HomeContent::gallery(Page::bySlug('home'));
        $this->assertCount(6, $tiles);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(6, substr_count($html, 'class="gal-tile"'));

        // Saved untouched: nothing is stored, so it keeps following Destinations
        $this->save(['gallery_present' => 1, 'gallery' => $tiles])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('gallery_1_image', Page::bySlug('home')->content);

        $new = [$tiles[1], $tiles[0], ['image' => '', 'name' => 'Dinant', 'file' => $this->photo()], $tiles[3], $tiles[4], $tiles[5]];
        $this->save(['gallery_present' => 1, 'gallery' => $new])->assertSessionHasNoErrors();
        $saved = HomeContent::gallery(Page::bySlug('home'));
        $this->assertSame([$tiles[1]['name'], $tiles[0]['name'], 'Dinant'], array_column(array_slice($saved, 0, 3), 'name'));
        $this->assertStringStartsWith('storage/uploads/', $saved[2]['image']);
        $this->get('/')->assertSee($saved[2]['image'].'-800.webp', false)->assertSee('<span>Dinant</span>', false);
        $this->get('/'.$saved[2]['image'].'-800.webp')->assertOk();

        $new = $saved;
        $new[0]['name'] = '';
        $this->save(['gallery_present' => 1, 'gallery' => $new])->assertSessionHasErrors('gallery.0.name');
        $new[0] = ['image' => 'https://elsewhere.example/x', 'name' => 'Not ours'];
        $this->save(['gallery_present' => 1, 'gallery' => $new])->assertSessionHasErrors('gallery.0.image');
    }

    public function test_bad_slides_and_links_are_refused(): void
    {
        $image = HomeContent::SLIDES[0]['image'];
        $this->save(['slides_present' => 1, 'slides' => [['image' => $image, 'alt' => '']]])->assertSessionHasErrors('slides.0.alt');
        $this->save(['slides_present' => 1, 'slides' => [['image' => '', 'alt' => 'No photo']]])->assertSessionHasErrors('slides.0.image');
        $this->save(['slides_present' => 1, 'slides' => [['image' => 'https://elsewhere.example/x', 'alt' => 'Not ours']]])->assertSessionHasErrors('slides.0.image');
        $this->save(['slides_present' => 1, 'slides' => array_fill(0, 6, ['image' => $image, 'alt' => 'x'])])->assertSessionHasErrors('slides');
        foreach (['javascript:alert(1)', '//elsewhere.example'] as $link) {
            $this->save(['content' => ['hero_button_link' => $link]])->assertSessionHasErrors('content.hero_button_link');
        }
    }

    public function test_wording_the_button_and_section_photos_can_be_edited(): void
    {
        $this->assertStringNotContainsString('See our trips', $this->get('/')->getContent());

        $this->save([
            'content' => [
                'hero_h1' => 'Belgium, made for you', 'hero_pill' => 'Trips with heart', 'hero_button_label' => 'See our trips', 'hero_button_link' => '/packages',
                'strip_1_title' => 'Clear prices', 'calm_heading' => 'Travel *easy*', 'pay_1_text' => 'Pay your own way.', 'best_self_drive' => 'Road lovers',
                'plan_text' => 'Tell us your idea.', 'tailor_image_alt' => 'A quiet street',
            ],
            'photos' => ['tailor_image' => $this->photo()],
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->getContent();
        foreach (['Made for You', 'Trips with heart', 'See our trips', 'href="/packages"', 'Clear prices', '<em class="heading-accent">Easy</em>', 'Pay your own way.', 'Road lovers', 'Tell us your idea.', 'A quiet street'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        // Bands shared with the Packages page change there too
        $this->get('/packages')->assertSee('Pay your own way.');
        $this->assertStringStartsWith('storage/uploads/', HomeContent::image('tailor_image')[0]);
        $this->get('/'.HomeContent::image('tailor_image')[0].'-800.webp')->assertOk();

        $this->save(['reset' => ['tailor_image' => 1]])->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('tailor_image', Page::bySlug('home')->content);
    }

    public function test_a_new_section_photo_needs_a_description(): void
    {
        $this->save(['photos' => ['tailor_image' => $this->photo()], 'content' => ['tailor_image_alt' => '']])->assertSessionHasErrors('content.tailor_image_alt');
    }
}
