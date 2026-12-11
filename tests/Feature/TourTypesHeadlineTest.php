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
        $this->assertStringContainsString('max-sm:snap-x', $html);

        $page = Page::bySlug('tours');
        $page->update(['content' => ['cards_heading' => 'Three Ways to *Explore*']]);
        $this->get('/tours')->assertSee('Three Ways to <em class="heading-accent">Explore</em>', false);
    }
}
