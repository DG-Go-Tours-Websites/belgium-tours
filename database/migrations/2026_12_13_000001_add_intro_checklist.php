<?php

use Database\Seeders\TravelStyleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A checklist under the intro text of every destination and travel style page. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('checklist')->nullable()->after('intro'));
        }

        TravelStyleSeeder::fillChecklists();
    }

    public function down(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('checklist'));
        }
    }
};
