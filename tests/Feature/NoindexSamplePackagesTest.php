<?php

namespace Tests\Feature;

use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoindexSamplePackagesTest extends TestCase
{
    use RefreshDatabase;

    private function migrate(): void
    {
        (require base_path('database/migrations/2026_12_31_000001_noindex_packages_that_still_have_confirm_placeholders.php'))->up();
    }

    public function test_only_packages_with_confirm_text_become_noindex(): void
    {
        $this->seed();
        $sample = Package::where('is_published', true)->get()->first(fn ($p) => str_contains(json_encode($p->getAttributes()), '[CONFIRM'));
        $this->assertNotNull($sample, 'the seeded sample packages still have [CONFIRM] text');
        $clean = $sample->replicate();
        $clean->forceFill(['title' => 'Finished trip', 'slug' => 'finished-trip', 'description' => 'Finished text.', 'summary' => 'Done.', 'highlights' => [], 'itinerary' => [], 'inclusions' => ['Hotels'], 'exclusions' => ['Flights'], 'faqs' => [], 'noindex' => false, 'is_published' => true])->save();
        Package::query()->update(['noindex' => false]);

        $this->migrate();
        $this->migrate(); // safe twice

        $this->assertTrue($sample->fresh()->noindex);
        $this->assertFalse($clean->fresh()->noindex);
        $this->assertFalse(Package::where('noindex', true)->get()->contains(fn ($p) => ! str_contains(json_encode($p->getAttributes()), '[CONFIRM')));
    }

    public function test_noindex_packages_send_the_meta_tag_and_leave_the_sitemap(): void
    {
        $this->seed();
        Package::query()->update(['noindex' => false]);
        $this->migrate();

        $hidden = Package::where('noindex', true)->where('is_published', true)->first();
        $this->assertNotNull($hidden);
        $this->get(route('packages.show', $hidden->slug))->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/sitemap.xml')->assertDontSee(route('packages.show', $hidden->slug), false);
        $this->get(route('packages.index'))->assertOk()->assertSee($hidden->title);
    }
}
