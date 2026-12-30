<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Package;
use App\Models\TourType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** The slugs of the package cards a /packages request shows, in order. */
    private function shown(string $query = ''): array
    {
        $html = $this->get('/packages'.($query ? '?'.$query : ''))->assertOk()->getContent();
        preg_match_all('#<article[^>]*class="pkg-card group".*?href="[^"]*/packages/([a-z0-9-]+)"#s', $html, $m);

        return $m[1];
    }

    private function sorted(array $a): array
    {
        sort($a);

        return $a;
    }

    public function test_no_filter_shows_every_published_package(): void
    {
        $this->assertSame($this->sorted(Package::published()->pluck('slug')->all()), $this->sorted($this->shown()));
    }

    public function test_each_tour_type_shows_exactly_its_own_published_packages(): void
    {
        foreach (TourType::active()->get() as $type) {
            $expected = Package::published()->where('tour_type_id', $type->id)->pluck('slug')->all();
            $this->assertNotEmpty($expected, $type->slug);
            $this->assertSame($this->sorted($expected), $this->sorted($this->shown('type='.$type->slug)), 'type='.$type->slug);
        }
    }

    public function test_each_region_shows_exactly_its_own_published_packages(): void
    {
        foreach (Destination::active()->get() as $region) {
            $expected = Package::published()->where('destination_id', $region->id)->pluck('slug')->all();
            $this->assertSame($this->sorted($expected), $this->sorted($this->shown('destination='.$region->slug)), 'destination='.$region->slug);
        }
    }

    public function test_each_destination_matches_its_ticked_packages_and_its_own_page(): void
    {
        foreach (Experience::active()->get() as $e) {
            $expected = $e->packages()->published()->pluck('slug')->all();
            $this->assertSame($this->sorted($expected), $this->sorted($this->shown('experience='.$e->slug)), 'experience='.$e->slug);
        }
    }

    public function test_every_package_whose_route_names_a_destination_is_ticked_for_it(): void
    {
        // The guard behind the Destination filter: a trip must not vanish from "Ghent" when its route says Ghent.
        foreach (Experience::all() as $e) {
            $words = $e->name === 'Ardennes' ? ['Ardennes', 'Dinant', 'La Roche', 'Durbuy', 'Namur'] : [$e->name];
            foreach (Package::published()->get() as $p) {
                $named = collect($words)->contains(fn ($w) => stripos($p->title.' '.$p->route, $w) !== false);
                if ($named) {
                    $this->assertTrue($e->packages()->whereKey($p->id)->exists(), "{$p->title} should be ticked for {$e->name}");
                }
            }
        }
    }

    public function test_combined_filters_show_only_what_matches_all_of_them(): void
    {
        $type = TourType::where('slug', 'self-drive')->firstOrFail();
        $e = Experience::where('slug', 'bruges')->firstOrFail();
        $expected = Package::published()->where('tour_type_id', $type->id)->whereHas('experiences', fn ($q) => $q->whereKey($e->id))->pluck('slug')->all();
        $this->assertSame($this->sorted($expected), $this->sorted($this->shown('type=self-drive&experience=bruges')));

        $region = Destination::where('slug', 'belgium')->firstOrFail();
        $both = Package::published()->where('tour_type_id', $type->id)->where('destination_id', $region->id)->pluck('slug')->all();
        $this->assertSame($this->sorted($both), $this->sorted($this->shown('type=self-drive&destination=belgium')));
    }

    public function test_the_place_link_matches_the_route_or_title_and_an_unknown_value_shows_the_empty_message(): void
    {
        $expected = Package::published()->mentioning('Ghent')->pluck('slug')->all();
        $this->assertNotEmpty($expected);
        $this->assertSame($this->sorted($expected), $this->sorted($this->shown('place=Ghent')));

        $this->assertSame([], $this->shown('type=nope'));
        $this->get('/packages?type=nope')->assertSee('No packages match those filters yet');
    }

    public function test_unpublished_packages_never_show_under_any_filter(): void
    {
        $p = Package::published()->firstOrFail();
        $p->update(['is_published' => false]);
        $e = Experience::first();
        $e->packages()->syncWithoutDetaching([$p->id]);

        foreach (['', 'type='.$p->tourType->slug, 'experience='.$e->slug] as $q) {
            $this->assertNotContains($p->slug, $this->shown($q), $q);
        }
    }

    public function test_the_link_migration_ticks_missing_destinations_and_never_removes_any(): void
    {
        $type = TourType::where('slug', 'rail-tours')->firstOrFail();
        $new = Package::create([
            'title' => 'Sample Rail Break', 'slug' => 'sample-rail-break', 'tour_type_id' => $type->id, 'route' => 'Brussels · Ghent · Namur',
            'nights' => 2, 'currency' => 'EUR', 'is_published' => true,
        ]);
        $ghent = Experience::where('slug', 'ghent')->firstOrFail();
        $leuven = Experience::where('slug', 'leuven')->firstOrFail();
        $existing = Package::published()->where('id', '!=', $new->id)->firstOrFail();
        $leuven->packages()->syncWithoutDetaching([$existing->id]); // a tick made by hand, whatever the route says
        $before = $leuven->packages()->count();

        $this->assertNotContains('sample-rail-break', $this->shown('experience=ghent'));

        $migration = require base_path('database/migrations/2026_12_30_000001_link_packages_to_the_destinations_in_their_route.php');
        $migration->up();
        $migration->up(); // safe to run twice

        foreach (['ghent', 'brussels', 'ardennes'] as $slug) { // Namur belongs to the Ardennes
            $this->assertContains('sample-rail-break', $this->shown('experience='.$slug), $slug);
        }
        $this->assertNotContains('sample-rail-break', $this->shown('experience=bruges'));
        $this->assertGreaterThanOrEqual($before, $leuven->packages()->count(), 'nothing already ticked is removed');
        $this->assertTrue($leuven->packages()->whereKey($existing->id)->exists());
        $this->assertSame(1, $ghent->packages()->whereKey($new->id)->count(), 'no duplicate links');
    }

    public function test_the_dropdowns_keep_the_chosen_values(): void
    {
        $html = $this->get('/packages?type=rail-tours&experience=ghent&destination=belgium')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#name="type".*?<option value="rail-tours"\s+selected#s', $html);
        $this->assertMatchesRegularExpression('#name="destination".*?<option value="belgium"\s+selected#s', $html);
        $this->assertMatchesRegularExpression('#name="experience".*?<option value="ghent"\s+selected#s', $html);
        $this->assertStringContainsString('>Clear</a>', $html);
    }
}
