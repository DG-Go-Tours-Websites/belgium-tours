<?php

namespace App\Support;

use App\Models\Experience;
use App\Models\Page;

/**
 * Everything on the home page that Admin > Pages > Home can edit: the sections, their fields and the standard wording and photos.
 * Values live in the home page record's "content". A field never saved (or left blank) shows the standard value below.
 * Some bands are shared with other pages (noted per section), so they read from here too.
 */
class HomeContent
{
    public const MAX_SLIDES = 5;

    /** The hero slideshow shown until slides are saved in the admin. */
    public const SLIDES = [
        ['image' => 'images/photos/hero-dinant-riverside', 'alt' => 'Dinant on the River Meuse, with the onion-domed Collegiate Church below the Citadel on its cliff'],
        ['image' => 'images/photos/hero-brussels-grand-place', 'focus' => '33% 50%', 'alt' => 'The Grand Place in Brussels, with the Town Hall tower and gilded guildhalls around the cobbled square'],
        ['image' => 'images/photos/hero-bruges-rozenhoedkaai', 'alt' => 'A Bruges canal at sunset, with brick gabled houses, a willow tree and the Belfry reflected in the water'],
    ];

    /** The gallery is a fixed grid of six tiles (see .gal-grid in app.css). */
    public const GALLERY_SIZE = 6;

    /** Used only where there are fewer than six destinations with a photo. */
    private const GALLERY_FALLBACK = [
        ['Bruges', 'images/photos/bruges-canal'], ['Ghent', 'images/photos/ghent-graslei'], ['Brussels', 'images/photos/brussels-grand-place'],
        ['Antwerp', 'images/photos/antwerp-tower'], ['Leuven', 'images/photos/leuven-hall-tower'], ['Ardennes', 'images/photos/dinant-citadel'],
    ];

    private const STARS = 'put *asterisks* round the accent words';

    /**
     * section => [title, note, fields].
     * A field is key => [label, type (text|textarea|image), standard value]; a photo adds a fourth value, its standard alt text
     * ('' = decorative, no description asked for).
     */
    public static function sections(): array
    {
        $heading = 'Headline ('.self::STARS.')';
        $cards = function (string $prefix, array $rows, string $noun) {
            $fields = [];
            foreach ($rows as $i => [$title, $text]) {
                $n = $i + 1;
                $fields["{$prefix}_{$n}_title"] = ["$noun $n: title", 'text', $title];
                $fields["{$prefix}_{$n}_text"] = ["$noun $n: text", 'textarea', $text];
            }

            return $fields;
        };

        return [
            'hero' => ['title' => 'Hero: wording and button', 'note' => 'The photos are in the box above. The quiz questions are edited under Quiz.', 'fields' => [
                'hero_pill' => ['Small white label above the headline', 'text', 'Authentic Trips, Belgian Heart'],
                'hero_h1' => ['Headline (the part after a comma goes on the second line)', 'text', 'Belgium, planned around you'],
                'hero_sub' => ['Text under the headline (hidden on phones)', 'textarea', 'Self drive, chauffeur driven or small-group coach tours of Bruges, Ghent, Brussels, Antwerp and the Ardennes. Tell us what you like and get a free quote.'],
                'hero_button_label' => ['Button text (optional, leave blank for no button)', 'text', ''],
                'hero_button_link' => ['Button link (for example /packages; blank opens the quote popup)', 'text', ''],
                'quiz_title' => ['Quiz card heading (the quiz card is the same on every page)', 'text', 'Belgium, Tailored to You in 30 Seconds'],
            ]],
            'strip' => ['title' => 'Feature strip under the hero', 'note' => 'Hidden on phones.', 'fields' => $cards('strip', [
                ['Honest, Upfront Pricing', 'Clearly outlined details for complete peace of mind'],
                ['More Belgium for Less', 'Carefully crafted trips designed for maximum value'],
                ['Safety First', 'Explore Belgium with complete peace of mind.'],
                ['Customer Support', 'Dedicated personal support from start to finish.'],
            ], 'Item')],
            'tailor' => ['title' => 'Tailor-made in Belgium', 'note' => 'The wording is also used on About Us. Hidden on phones on the home page. A point with a blank title is left out.', 'fields' => [
                'why_eyebrow' => ['Small label', 'text', 'Tailor-made in Belgium'],
                'why_heading' => [$heading, 'text', 'Every journey, personally crafted.'],
                'why_sub' => ['Text', 'textarea', ''],
            ] + $cards('why', [['', ''], ['', ''], ['', '']], 'Point') + [
                'tailor_image' => ['Large photo', 'image', 'images/photos/tailor-canal', 'Brick gabled houses beside a canal, with a cathedral tower behind them at sunset'],
                'tailor_image_small' => ['Small overlapping photo', 'image', 'images/photos/tailor-square', 'Visitors on a sunlit town square below a tall cathedral tower'],
            ]],
            'ways' => ['title' => 'Three Ways to Travel', 'note' => 'Card names, photos and short lines come from Tour types.', 'fields' => [
                'ways_eyebrow' => ['Small label', 'text', 'Choose your journey'],
                'ways_heading' => [$heading, 'text', 'Three Ways to *Travel* Belgium'],
                'ways_sub' => ['Text', 'textarea', 'Choose how you move. We handle everything else.'],
                'best_self_drive' => ['Self Drive card: "Best for" line', 'text', 'Couples · Families · Independent travelers'],
                'best_chauffeur_driven' => ['Chauffeur Driven card: "Best for" line', 'text', 'Couples · Solo travelers · Luxury seekers'],
                'best_coach_tours' => ['Coach Tours card: "Best for" line', 'text', 'Solo travelers · Couples · Groups'],
                'best_rail_tours' => ['Rail Tours card: "Best for" line', 'text', 'Couples · Solo travelers · Relaxed sightseers'],
            ]],
            'trips' => ['title' => 'Our Packages', 'note' => 'The trips themselves come from Packages.', 'fields' => [
                'packages_eyebrow' => ['Small label', 'text', 'Our Packages'],
                'packages_heading' => [$heading, 'text', 'Trips for *Every* Traveler'],
                'packages_label_self_drive' => ['Row title beside the flag: Self Drive', 'text', 'Self-Drive Packages'],
                'packages_label_chauffeur_driven' => ['Row title beside the flag: Chauffeur Driven', 'text', 'Chauffeur-Driven Packages'],
                'packages_label_coach_tours' => ['Row title beside the flag: Coach Tours', 'text', 'Coach Tours Packages'],
                'packages_label_rail_tours' => ['Row title beside the flag: Rail Tours', 'text', 'Rail Tours Packages'],
            ]],
            'wcu' => ['title' => 'Why Choose Us', 'note' => 'Also used on About Us. A card with a blank title is left out.', 'fields' => [
                'wcu_eyebrow' => ['Small label', 'text', 'Why choose us'],
                'wcu_heading' => [$heading, 'text', 'Why Choose *Us*'],
                'wcu_sub' => ['Text (optional)', 'textarea', ''],
            ] + $cards('wcu', [['', ''], ['', ''], ['', ''], ['', '']], 'Card') + [
                'wcu_image' => ['Photo', 'image', 'images/photos/gravensteen', ''],
            ]],
            'calm' => ['title' => 'Stress-free travel', 'note' => 'Also used on the Packages page.', 'fields' => [
                'calm_eyebrow' => ['Small label', 'text', 'Stress-free travel'],
                'calm_heading' => [$heading, 'text', 'Discover Belgium the *Stress-Free* Way'],
                'calm_intro' => ['Text', 'textarea', 'We take care of every detail so you can simply show up, enjoy the canals and cobbled squares, and let Belgium do the rest.'],
            ] + $cards('calm', [
                ['Every Detail. Already Handled.', 'Our Belgium specialists plan every detail: hand-picked stays, ideal pacing and local stops, so nothing is left to chance.'],
                ['Local access. Real moments.', 'Our local connections open doors beyond the tourist routes: insider tips, quiet corners and the true heart of Belgium, hassle-free.'],
                ['Travel Your Way', 'Take the wheel on a self-drive adventure, or relax with a private chauffeur or coach tour. Every journey is seamless.'],
            ], 'Card') + [
                'calm_image' => ['Background photo', 'image', 'images/photos/stress-free-namur', ''],
            ]],
            'pay' => ['title' => 'Simple, Secure Payments', 'note' => 'Also used on the Packages page. Check that the wording matches how payments really work.', 'fields' => [
                'pay_eyebrow' => ['Small label', 'text', 'Find your style'],
                'pay_heading' => [$heading, 'text', 'Simple, Secure Payments with *No Worries*'],
                'pay_intro' => ['Text', 'textarea', 'Whether you are traveling with friends, family or colleagues, our flexible group payment options make booking your Belgium trip simple, straightforward and completely hassle-free for everyone involved.'],
            ] + $cards('pay', [
                ['No More Payment Headaches', 'Let each traveler pay securely online, with no more chasing or managing group payments.'],
                ['Secure & Convenient', 'Fast, safe and hassle-free transactions so you can book with complete confidence.'],
                ['Instant Booking Confirmation', 'Once your group is finalized, booking is confirmed immediately, with no back and forth.'],
                ['Flexible Payment Options', 'Multiple secure payment options available to suit every traveler in your group.'],
            ], 'Card') + [
                'pay_1_image' => ['Card 1: faded background photo', 'image', 'images/photos/countryside', ''],
                'pay_2_image' => ['Card 2: faded background photo', 'image', 'images/photos/liege-guillemins', ''],
                'pay_3_image' => ['Card 3: faded background photo', 'image', 'images/photos/bruges-belfry', ''],
                'pay_4_image' => ['Card 4: faded background photo', 'image', 'images/photos/bruges-market', ''],
            ]],
            'quotes' => ['title' => 'Testimonials', 'note' => 'Also used on About Us and the Packages page. The quotes come from Testimonials.', 'fields' => [
                'testimonials_eyebrow' => ['Small label', 'text', 'Testimonials'],
                'testimonials_heading' => [$heading, 'text', 'What Our Guests *Say*'],
            ]],
            'dest' => ['title' => 'Gallery', 'note' => 'The six photos with their place names, and the heading above them.', 'fields' => [
                'dest_eyebrow' => ['Small label', 'text', 'Top destinations'],
                'dest_title' => [$heading, 'text', 'Discover the *Best of Belgium*'],
            ]],
            'plan' => ['title' => 'Plan Your Belgium Trip (bottom band)', 'note' => '', 'fields' => [
                'plan_eyebrow' => ['Small label', 'text', 'Craft your trip'],
                'plan_heading' => [$heading, 'text', 'Plan Your Belgium Trip'],
                'plan_text' => ['Text', 'textarea', "Let Belgium's stories become yours. Our team of local experts is ready to craft something extraordinary, built entirely around you."],
                'plan_point_1' => ['Point 1', 'text', 'Secure booking'],
                'plan_point_2' => ['Point 2', 'text', 'Free quote'],
                'plan_point_3' => ['Point 3', 'text', 'No obligation'],
            ]],
        ];
    }

    /** All fields of all sections: key => definition. */
    public static function fields(): array
    {
        return array_merge(...array_values(array_column(self::sections(), 'fields')));
    }

    /** @return string[] keys of the photo fields */
    public static function imageKeys(): array
    {
        return array_keys(array_filter(self::fields(), fn ($f) => $f[1] === 'image'));
    }

    /** The home page record, read once per request (several partials ask for it). */
    private static function page(): ?Page
    {
        $request = request();
        if (! $request->attributes->has('home_page')) {
            $request->attributes->set('home_page', Page::bySlug('home'));
        }

        return $request->attributes->get('home_page');
    }

    /** The saved value, or the standard one when nothing is saved. */
    public static function get(string $key): string
    {
        $standard = (string) (self::fields()[$key][2] ?? '');

        return self::page()?->block($key, $standard) ?? $standard;
    }

    /** The six standard tiles: the active destinations in their order, topped up if there are fewer. */
    public static function galleryDefaults(): array
    {
        $tiles = Experience::active()->whereNotNull('image')->take(self::GALLERY_SIZE)->get()
            ->map(fn ($e) => ['image' => $e->image, 'name' => $e->name])->all();
        foreach (self::GALLERY_FALLBACK as [$name, $image]) {
            if (count($tiles) < self::GALLERY_SIZE && ! in_array($name, array_column($tiles, 'name'), true)) {
                $tiles[] = ['image' => $image, 'name' => $name];
            }
        }

        return $tiles;
    }

    /** @return array<int, array{image: string, name: string}> the gallery tiles in order */
    public static function gallery(?Page $page = null): array
    {
        $page ??= self::page();
        $tiles = self::galleryDefaults();
        foreach ($tiles as $i => $tile) {
            $n = $i + 1;
            if ($image = $page?->block("gallery_{$n}_image")) {
                $tiles[$i] = ['image' => $image, 'name' => $page->block("gallery_{$n}_name")];
            }
        }

        return $tiles;
    }

    /** A photo field: [base path, alt text]. */
    public static function image(string $key): array
    {
        $field = self::fields()[$key];
        $saved = self::page()?->block($key) ?? '';

        return $saved === '' ? [$field[2], $field[3]] : [$saved, self::page()->block($key.'_alt')];
    }

    /** Crop position of a standard slide on narrow screens (null = centred). Keeps the subject in view on phones. */
    public static function focus(string $image): ?string
    {
        return collect(self::SLIDES)->firstWhere('image', $image)['focus'] ?? null;
    }

    /** @return array<int, array{image: string, alt: string}> the hero slides in order */
    public static function slides(?Page $page = null): array
    {
        $page ??= self::page();
        $slides = [];
        for ($n = 1; $n <= self::MAX_SLIDES; $n++) {
            if ($image = $page?->block("hero_slide_{$n}_image")) {
                $slides[] = ['image' => $image, 'alt' => $page->block("hero_slide_{$n}_alt")];
            }
        }

        return $slides ?: self::SLIDES;
    }
}
