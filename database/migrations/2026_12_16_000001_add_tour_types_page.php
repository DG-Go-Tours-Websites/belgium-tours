<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The page record of /tours, so its headline above the cards (and its search text) can be edited in Admin > Pages. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'tours')->exists()) {
            return;
        }

        $now = now();
        DB::table('pages')->insert([
            'slug' => 'tours', 'title' => 'Tour Types', 'body' => null,
            'content' => json_encode(['cards_heading' => 'Choose Your Way to *Travel*']),
            'seo_title' => 'Tour Types: ways to travel Belgium | Go Belgium Trips',
            'meta_description' => 'Self drive, chauffeur driven and coach tours of Belgium: pick the way you want to travel and see the trips built for it.',
            'noindex' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'tours')->delete();
    }
};
