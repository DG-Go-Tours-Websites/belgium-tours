<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The intro section headline of destination and travel style pages. Blank keeps "Discover {name}" / "Belgium for {style}". */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('intro_heading', 120)->nullable()->after('hero_title'));
        }
    }

    public function down(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('intro_heading'));
        }
    }
};
