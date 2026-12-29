<?php

namespace Tests\Feature;

use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreadcrumbsTest extends TestCase
{
    use RefreshDatabase;

    /** The names in the BreadcrumbList structured data of a page, in order. */
    private function trail(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode($json, true);
            if (($data['@type'] ?? '') === 'BreadcrumbList') {
                return array_map(fn ($i) => $i['name'], $data['itemListElement']);
            }
        }

        return [];
    }

    public function test_a_tour_type_page_trail_goes_through_tour_types(): void
    {
        $this->seed(ContentSeeder::class);

        $trail = $this->trail('/tours/self-drive');
        $this->assertSame(['Home', 'Tour Types'], array_slice($trail, 0, 2));
        $this->assertCount(3, $trail);

        $html = $this->get('/tours/self-drive')->getContent();
        $this->assertStringContainsString('href="' . route('tours.index') . '"', substr($html, strpos($html, 'hero-rise')));
    }

    public function test_travel_styles_label_is_capitalised_like_the_page_title(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame(['Home', 'Travel Styles'], $this->trail('/travel-styles'));
        $this->assertSame(['Home', 'Travel Styles'], array_slice($this->trail('/travel-styles/medieval-cities'), 0, 2));
    }

    public function test_about_and_contact_send_breadcrumb_data(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame(['Home', 'About Us'], $this->trail('/about'));
        $this->assertSame('Home', $this->trail('/contact')[0] ?? null);
        $this->assertCount(2, $this->trail('/contact'));
    }
}
