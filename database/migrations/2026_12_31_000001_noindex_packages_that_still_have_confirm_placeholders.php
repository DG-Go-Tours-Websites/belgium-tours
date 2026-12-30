<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sample packages whose text still holds a "[CONFIRM: ...]" placeholder are unfinished: set them to noindex (the same
 * switch as Admin > Packages > "Hide from search engines"), which also drops them from the sitemap. Only a package whose
 * saved text STILL contains "[CONFIRM" is touched, so a trip the client has finished is left alone, and one already set
 * to noindex stays as it is. Safe to run twice. Nothing is hidden from visitors: the pages and cards stay on the site.
 * To index a package again, untick the switch in the admin once its text is final.
 */
return new class extends Migration
{
    private const TEXT_COLUMNS = ['summary', 'description', 'highlights', 'itinerary', 'inclusions', 'exclusions', 'faqs', 'meta_description'];

    public function up(): void
    {
        if (! Schema::hasTable('packages') || ! Schema::hasColumn('packages', 'noindex')) {
            return;
        }

        foreach (DB::table('packages')->where('noindex', false)->get() as $row) {
            $text = '';
            foreach (self::TEXT_COLUMNS as $column) {
                $text .= ' '.(string) ($row->{$column} ?? '');
            }

            if (stripos($text, '[CONFIRM') !== false) {
                DB::table('packages')->where('id', $row->id)->update(['noindex' => true]);
            }
        }
    }

    public function down(): void
    {
        // Which packages were hidden by this change is not recorded; untick the switch in the admin instead.
    }
};
