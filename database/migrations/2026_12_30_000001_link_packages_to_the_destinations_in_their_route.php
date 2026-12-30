<?php

use App\Models\Experience;
use App\Models\Package;
use Illuminate\Database\Migrations\Migration;

/**
 * The Destination filter on /packages (and each destination page) follows the destinations ticked on a package. Trips
 * added after the first seeding (the two sample Rail Tours trips, and others added in the admin) were never ticked, so
 * they were missing from the filter even though their route names the place. This ticks the destinations a package's
 * title or route names, with the same word list the seeder uses. It ONLY ADDS links: nothing already ticked is removed,
 * and a package ticked for extra places in the admin keeps them. Safe to run twice.
 */
return new class extends Migration
{
    /** Same words as ExperienceSeeder: a destination also counts the towns that belong to it. */
    private const WORDS = ['Ardennes' => ['Ardennes', 'Dinant', 'La Roche', 'Durbuy', 'Namur']];

    public function up(): void
    {
        $packages = Package::all();

        foreach (Experience::all() as $experience) {
            $words = self::WORDS[$experience->name] ?? [$experience->name];

            $ids = $packages->filter(function ($p) use ($words) {
                $text = $p->title.' '.$p->route;
                foreach ($words as $w) {
                    if (stripos($text, $w) !== false) {
                        return true;
                    }
                }

                return false;
            })->pluck('id');

            if ($ids->isNotEmpty()) {
                $experience->packages()->syncWithoutDetaching($ids);
            }
        }
    }

    public function down(): void
    {
        // Links cannot be told apart from ones ticked by hand, so nothing is removed.
    }
};
