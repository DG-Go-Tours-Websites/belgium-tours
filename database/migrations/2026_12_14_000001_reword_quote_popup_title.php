<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** The quote popup title is now "Fill out this form about your trip": the saved phrase no longer follows a fixed "and". */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('settings')->where('key', 'quote_discount_text');
        $value = trim((string) $row->value('value'));
        if ($value !== '') {
            // A phrase the client wrote themselves keeps reading the same: it gets the "and" it relied on.
            $row->update(['value' => $value === 'save on your trip' ? 'about your trip' : 'and '.$value]);
        }
        Cache::forget('settings.all');
    }
};
