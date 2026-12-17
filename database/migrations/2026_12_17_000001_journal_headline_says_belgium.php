<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Journal section headline (About Us and /homepage-test, saved as the home page's `blog_heading`) said "Stories from the Lowlands." and now says
 * "Stories from Belgium.". Only the saved starter wording is replaced: a headline someone typed in Admin > Pages > Homepage is left alone. Not reversible.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }
        $row = DB::table('pages')->where('slug', 'home')->first();
        if (! $row || ! $row->content) {
            return;
        }
        $content = json_decode($row->content, true);
        if (! is_array($content) || ! in_array($content['blog_heading'] ?? null, ['Stories from the *Lowlands.*', 'Stories from the Lowlands.'], true)) {
            return;
        }
        $content['blog_heading'] = 'Stories from *Belgium.*';
        DB::table('pages')->where('slug', 'home')->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    public function down(): void
    {
        // Intentionally empty.
    }
};
