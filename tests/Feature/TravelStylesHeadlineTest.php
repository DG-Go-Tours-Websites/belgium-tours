<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TravelStylesHeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_travel_styles_page_has_an_editable_headline_above_a_phone_carousel(): void
    {
        $this->seed();

        $html = $this->get('/travel-styles')->assertOk()->getContent();
        $this->assertStringContainsString('Find Your <em class="heading-accent">Travel Style</em></h2>', $html);
        $this->assertStringContainsString('max-sm:snap-x', $html);

        $page = Page::bySlug('travel-styles');
        $page->update(['content' => ['cards_heading' => 'Where to *Go Next*'] + $page->content]);
        $this->get('/travel-styles')->assertSee('Where to <em class="heading-accent">Go Next</em></h2>', false);
    }
}
