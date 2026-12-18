<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourTypesHeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tour_types_page_has_an_editable_headline_above_a_phone_carousel(): void
    {
        $this->seed();

        $html = $this->get('/tours')->assertOk()->getContent();
        $this->assertStringContainsString('Choose Your Way to <em class="heading-accent">Travel</em>', $html);
        $this->assertStringContainsString('aria-label="Ways to travel, swipe to see more"', $html);
        $this->assertStringContainsString('snap-x snap-mandatory', $html);

        $page = Page::bySlug('tours');
        $page->update(['content' => ['cards_heading' => 'Three Ways to *Explore*']]);
        $this->get('/tours')->assertSee('Three Ways to <em class="heading-accent">Explore</em>', false);
    }

    public function test_the_tour_types_page_uses_the_same_cards_as_the_home_page_in_a_row_of_four(): void
    {
        $this->seed();

        $tours = $this->get('/tours')->assertOk()->getContent();
        $home = $this->get('/')->assertOk()->getContent();
        $card = 'class="group relative isolate flex min-h-[26rem]';

        $this->assertSame(4, substr_count($tours, $card), 'one card for each of the four tour types');
        $this->assertSame(substr_count($home, $card), substr_count($tours, $card));
        $this->assertStringContainsString('md:grid-cols-2 xl:grid-cols-4', $tours); // a single row of 4 on desktop
        foreach (['Self Drive', 'Chauffeur Driven', 'Coach Tours', 'Rail Tours'] as $name) {
            $this->assertStringContainsString('>'.$name.'</a></h3>', $tours);
        }
        $this->assertStringNotContainsString('after:absolute after:inset-0', $tours); // the old tiles are gone

        // /tours: "Discover ..." links to each page instead of the quote button (the home page keeps its quote buttons).
        foreach (['self-drive' => 'Discover Self-Drive', 'chauffeur-driven' => 'Discover Chauffeur-Driven', 'coach-tours' => 'Discover Coach Tours', 'rail-tours' => 'Discover Rail Tours'] as $slug => $label) {
            $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('tours.show', $slug), '#').'" class="inline-flex[^"]*">'.preg_quote($label, '#').'</a>#', $tours);
        }
        $cards = substr($tours, strpos($tours, $card));
        $cards = substr($cards, 0, strpos($cards, '</section>')); // just the row of cards
        $this->assertStringNotContainsString('Get a Quote', $cards);
        $this->assertGreaterThanOrEqual(4, substr_count($home, '>Get a Quote</button>')); // the home cards keep their quote buttons
    }

    public function test_other_ways_band_on_a_tour_type_page_links_to_the_other_types(): void
    {
        $this->seed(\Database\Seeders\ContentSeeder::class);

        $html = $this->get('/tours/self-drive')->assertOk()->getContent();
        $band = substr($html, strpos($html, 'id="others-title"'));
        $band = substr($band, 0, strpos($band, '</section>'));

        $this->assertStringContainsString('Discover Chauffeur-Driven', $band);
        $this->assertStringContainsString('Discover Coach Tours', $band);
        $this->assertStringNotContainsString('>Get a Quote</button>', $band);
        $this->assertStringContainsString('href="' . route('tours.show', 'coach-tours') . '"', $band);
    }
}
