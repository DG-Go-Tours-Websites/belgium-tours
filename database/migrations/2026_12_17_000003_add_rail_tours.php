<?php

use App\Models\Package;
use App\Models\TourType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Str;

/**
 * Adds the fourth tour type, Rail Tours, and two SAMPLE rail packages to a site that already has content (a brand-new
 * database gets them from the seeders instead, so this does nothing there). Safe to run twice: it never touches an
 * existing "rail-tours" type or a package with the same name, trashed ones included. Prices are left empty on purpose.
 * Wording is general and marked [CONFIRM] like the other sample trips; listed in docs/reference/CONTENT_TO_CONFIRM.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! TourType::withoutGlobalScopes()->exists()) {
            return; // fresh install: the seeders create it
        }

        $type = TourType::withoutGlobalScopes()->where('slug', 'rail-tours')->first();
        if (! $type) {
            $type = TourType::create([
                'name' => 'Rail Tours', 'slug' => 'rail-tours', 'tab_label' => 'Rail Tour', 'sort' => ((int) TourType::withoutGlobalScopes()->max('sort')) + 1,
                'summary' => 'See the historic cities of Belgium by train, with rail tickets, hotels and city stops planned for you. No driving, no parking.',
                'menu_text' => 'City to city by train, no driving.',
                'headline' => 'Belgium by train',
                'intro' => 'Travel between the historic cities of Belgium by rail, with tickets, hotels and city stops planned for you. No driving and no parking, just easy journeys at a relaxed pace.',
                'seo_title' => 'Rail Tours of Belgium | Go Belgium Trips',
                'meta_description' => 'See Belgium by train: rail tickets, hotels and city stops planned for you, with no driving or parking. Request a free quote.',
                'image' => 'images/photos/liege-guillemins', 'image_alt' => 'Liège-Guillemins railway station in Belgium',
                'active' => true,
            ]);
        }

        $belgium = \App\Models\Destination::where('slug', 'belgium')->value('id');
        $rows = [
            ['Belgium by Rail: Brussels, Bruges & Ghent', 5, 'Brussels · Bruges · Ghent', 'bruges-canal', 'A canal lined with brick houses and the Belfry tower in Bruges',
                'Travel between three of Belgium\'s historic cities by train, with rail tickets, hotels and city stops planned for you.',
                ['City-to-city travel by train', 'Hotels and rail tickets planned for you', 'No driving, no parking'], true],
            ['Antwerp & Leuven by Train', 4, 'Antwerp · Leuven', 'antwerp-tower', 'The cathedral tower rising above the Grote Markt in Antwerp',
                'A relaxed rail break linking a port city and a university town, with stays and tickets arranged.',
                ['Easy rail connections', 'Historic old towns', 'Stays and tickets arranged'], false],
        ];
        $sort = ((int) Package::withoutGlobalScopes()->max('sort'));
        foreach ($rows as [$title, $days, $route, $photo, $alt, $summary, $highlights, $featured]) {
            if (Package::withoutGlobalScopes()->where('title', $title)->exists()) {
                continue;
            }
            $slug = Str::slug($title);
            $n = 2;
            while (Package::withoutGlobalScopes()->where('slug', $slug)->exists()) {
                $slug = Str::slug($title).'-'.$n++;
            }
            Package::create([
                'title' => $title, 'slug' => $slug, 'tour_type_id' => $type->id, 'destination_id' => $belgium,
                'nights' => max(0, $days - 1), 'price_from' => null, 'currency' => 'EUR', 'route' => $route, 'summary' => $summary,
                'description' => '<p>'.e($summary).'</p><p><em>Sample itinerary: [CONFIRM: final itinerary and inclusions]. Every trip can be tailored to your dates, pace and budget.</em></p>',
                'highlights' => $highlights,
                'itinerary' => [
                    ['title' => 'Day 1: Arrival', 'text' => '[SAMPLE] Arrive in Belgium and settle into your first hotel.'],
                    ['title' => 'Day 2 onwards', 'text' => '[SAMPLE] Day-by-day plan to be confirmed for this trip.'],
                ],
                'inclusions' => ['[CONFIRM: inclusions, e.g. hotels, rail tickets, guide]'],
                'exclusions' => ['[CONFIRM: exclusions, e.g. flights, meals not listed]'],
                'faqs' => [['question' => 'Can this trip be changed?', 'answer' => 'Yes. Tell us what you would like to adjust and we will update the plan and quote.']],
                'hero_image' => 'images/photos/'.$photo, 'hero_image_alt' => $alt,
                'is_published' => true, 'is_featured' => $featured, 'sort' => ++$sort,
            ]);
        }
    }

    public function down(): void
    {
        // Not reversible on purpose: by then the client may have edited the type or its trips.
    }
};
