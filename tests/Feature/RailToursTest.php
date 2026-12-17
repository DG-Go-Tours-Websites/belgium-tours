<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\TourType;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RailToursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_rail_tours_is_a_tour_type_with_its_own_page_and_packages(): void
    {
        $type = TourType::where('slug', 'rail-tours')->firstOrFail();
        $this->assertSame('Rail Tours', $type->name);
        $this->assertGreaterThanOrEqual(1, Package::published()->where('tour_type_id', $type->id)->count());
        $this->assertNull(Package::where('tour_type_id', $type->id)->value('price_from'), 'no invented prices');

        $html = $this->get(route('tours.show', 'rail-tours'))->assertOk()->getContent();
        $this->assertStringContainsString('Belgium by Rail', $html);
        $this->assertSame(Package::published()->where('tour_type_id', $type->id)->count(), substr_count($html, 'class="pkg-card group"'));
    }

    public function test_rail_tours_shows_in_the_menu_the_home_cards_the_home_carousel_and_the_listings(): void
    {
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString(route('tours.show', 'rail-tours'), $home);
        $this->assertStringContainsString('Rail Tours Packages', $home, 'its own carousel row on the home page');
        $this->assertStringContainsString('Best for</span> · Couples · Solo travelers · Relaxed sightseers', $home);
        $this->assertStringContainsString('id="mega-tours-test"', $home);

        $this->get(route('tours.index'))->assertOk()->assertSee('Rail Tours');
        $this->get(route('packages.index', ['type' => 'rail-tours']))->assertOk()->assertSee('Belgium by Rail');
        $this->assertStringContainsString('/tours/rail-tours', $this->get('/sitemap.xml')->getContent());
    }
}
