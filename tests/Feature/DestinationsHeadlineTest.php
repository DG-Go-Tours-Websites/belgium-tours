<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestinationsHeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_destinations_page_has_an_editable_headline_above_a_phone_carousel(): void
    {
        $this->seed();

        $html = $this->get('/destinations')->assertOk()->getContent();
        $this->assertStringContainsString('Explore Our <em class="heading-accent">Destinations</em></h2>', $html);
        $this->assertStringContainsString('max-sm:snap-x', $html);

        $page = Page::bySlug('destinations');
        $page->update(['content' => ['cards_heading' => 'Where to *Go Next*'] + $page->content]);
        $this->get('/destinations')->assertSee('Where to <em class="heading-accent">Go Next</em></h2>', false);
    }
}
