<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hero image, button, gallery and section wording for every tour type, destination and travel style page. All empty = the page looks as before. */
return new class extends Migration
{
    private const TABLES = ['tour_types', 'experiences', 'travel_styles'];

    private const STRINGS = ['hero_image', 'hero_image_alt', 'hero_button_label', 'hero_button_link', 'gallery_heading', 'trips_heading', 'trips_button_label', 'others_heading', 'cta_label', 'cta_heading'];

    private const TEXTS = ['trips_text', 'trips_empty_text', 'cta_text'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                // Destinations and travel styles already have an intro section
                if ($name === 'tour_types') {
                    $table->string('intro_heading')->nullable();
                    $table->text('intro_body')->nullable();
                    $table->json('checklist')->nullable();
                    $table->string('intro_image')->nullable();
                    $table->string('intro_image_alt')->nullable();
                } else {
                    $table->text('hero_text')->nullable();
                }
                foreach (self::STRINGS as $column) {
                    $table->string($column)->nullable();
                }
                foreach (self::TEXTS as $column) {
                    $table->text($column)->nullable();
                }
                $table->json('gallery')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            $columns = [...self::STRINGS, ...self::TEXTS, 'gallery'];
            $columns = array_merge($columns, $name === 'tour_types' ? ['intro_heading', 'intro_body', 'checklist', 'intro_image', 'intro_image_alt'] : ['hero_text']);
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
