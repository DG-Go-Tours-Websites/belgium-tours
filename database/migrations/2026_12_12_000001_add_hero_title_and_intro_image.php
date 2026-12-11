<?php

use Database\Seeders\TravelStyleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Destination and travel style pages: an editable hero title, and a photo for the intro section under the hero. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('hero_title', 80)->nullable()->after('name');
                $t->string('intro_image')->nullable()->after('intro');
                $t->string('intro_image_alt', 200)->nullable()->after('intro_image');
            });
        }

        TravelStyleSeeder::fillIntroImages();
    }

    public function down(): void
    {
        foreach (['experiences', 'travel_styles'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['hero_title', 'intro_image', 'intro_image_alt']));
        }
    }
};
