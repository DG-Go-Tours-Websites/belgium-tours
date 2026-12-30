<?php

use App\Models\Package;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * Search titles over 60 characters get cut off in search results. The Journal and travel style titles are built in the
 * views (changed there); this shortens the SAVED search titles that were over 60 on the live site: four packages and the
 * Destinations page. A title is replaced ONLY while it is still longer than 60 characters, so one the client has already
 * shortened or rewritten is never touched. Safe to run twice. The package's own name and page heading are not changed.
 */
return new class extends Migration
{
    private const PACKAGES = [
        'belgium-by-rail-ghents-medieval-heart-and-brussels-art-nouveau-explore-the-art-history-and-charming-streets-to-stroll-in-both-cities' => 'Belgium by Rail: Ghent and Brussels | Go Belgium Trips',
        'belgium-uncovered-a-14-day-self-drive-journey-through-historic-cities-heritage-towns-and-scenic-landscapes' => 'Belgium Uncovered: 14-Day Self-Drive | Go Belgium Trips',
        'belgium-by-road-a-six-day-journey-through-historic-cities-castles-and-countryside' => 'Belgium by Road: A Six-Day Journey | Go Belgium Trips',
        'wallonia-by-rail-brussels-dinant-namur-and-mons-hidden-treasures-of-wallonia' => 'Wallonia by Rail: Dinant, Namur and Mons | Go Belgium Trips',
    ];

    public function up(): void
    {
        foreach (self::PACKAGES as $slug => $title) {
            $package = Package::where('slug', $slug)->first();
            if ($package && mb_strlen((string) $package->seo_title) > 60) {
                $package->forceFill(['seo_title' => $title])->save();
            }
        }

        $page = Page::where('slug', 'destinations')->first();
        if ($page && mb_strlen((string) $page->seo_title) > 60) {
            $page->forceFill(['seo_title' => 'Destinations: Bruges, Ghent & More | Go Belgium Trips'])->save();
        }
    }

    public function down(): void
    {
        // The old long titles are not restored.
    }
};
