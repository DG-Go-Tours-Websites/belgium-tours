<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every JSON-LD block must carry "@context": "https://schema.org". Blade reads a literal @context as its own directive
 * and used to put PHP code into the key, which made all structured data unreadable for Google.
 */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array<string, mixed>> */
    private function blocks(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1], "$url has no structured data");
        $this->assertStringNotContainsString('<?php', implode('', $m[1]), "$url: PHP code leaked into the structured data");

        return array_map(fn ($json) => json_decode($json, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_every_block_has_a_schema_org_context_and_a_type(): void
    {
        $this->seed();
        $package = Package::where('is_published', true)->first();
        $post = Post::published()->first();

        $urls = ['/', '/about', '/contact', '/packages', '/tours', '/tours/self-drive', '/destinations', '/destinations/bruges', '/travel-styles', '/journal', '/faqs', '/meet-our-team', '/testimonials', '/privacy-policy', '/terms-and-conditions', route('packages.show', $package->slug, false)];
        if ($post) {
            $urls[] = route('journal.show', $post->slug, false);
        }

        foreach ($urls as $url) {
            foreach ($this->blocks($url) as $block) {
                $this->assertSame('https://schema.org', $block['@context'] ?? null, "$url: a block has no valid @context");
                $this->assertArrayHasKey('@type', $block, "$url: a block has no @type");
            }
        }
    }

    public function test_the_business_block_has_no_empty_fields(): void
    {
        $this->seed();
        $agency = collect($this->blocks('/'))->firstWhere('@type', 'TravelAgency');

        $this->assertNotNull($agency);
        foreach ($agency as $key => $value) {
            $this->assertNotNull($value, "TravelAgency.$key is null");
        }
    }

    public function test_package_pages_send_breadcrumbs_and_trip_data(): void
    {
        $this->seed();
        $package = Package::where('is_published', true)->first();
        $types = collect($this->blocks(route('packages.show', $package->slug, false)))->pluck('@type')->all();

        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('TouristTrip', $types);
    }
}
