<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The page record of /travel-styles, so its headline above the cards (and its search text) can be edited in Admin > Pages. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'travel-styles')->exists()) {
            return;
        }

        $now = now();
        DB::table('pages')->insert([
            'slug' => 'travel-styles', 'title' => 'Travel Styles', 'body' => null,
            'content' => json_encode(['cards_heading' => 'Find Your *Travel Style*']),
            'seo_title' => 'Travel Styles: ways to see Belgium | Go Belgium Trips',
            'meta_description' => 'Medieval cities, art and architecture, food and chocolate, beer and abbeys, history and the countryside: pick a travel style and see the Belgium trips built around it.',
            'noindex' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'travel-styles')->delete();
    }
};
