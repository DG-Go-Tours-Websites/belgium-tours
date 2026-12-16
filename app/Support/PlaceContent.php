<?php

namespace App\Support;

use App\Models\Experience;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * What the tour type, destination and travel style pages share: the admin fields, their rules and the standard
 * wording a page shows while a field is blank. Also the standard banner of the three overview pages.
 */
class PlaceContent
{
    /** A page of this site (/packages, #quiz) or a full web, email or phone address; nothing like javascript: */
    public const LINK_RULE = 'regex:~^(/(?!/)|#|https?://|mailto:|tel:)\S*$~';

    public const MAX_GALLERY = 12;

    public const CTA_TEXT = 'Tell us when you want to go and who is coming. We will send a free quote.';

    private const TRIPS_TEXT = 'Sample trips to start from. Every one can be changed to fit your dates, pace and budget.';

    /** Columns added to all three tables, for the models' fillable lists. */
    public const COLUMNS = ['hero_image', 'hero_image_alt', 'hero_button_label', 'hero_button_link', 'gallery_heading', 'gallery', 'trips_heading', 'trips_text', 'trips_button_label', 'trips_empty_text', 'others_heading', 'cta_label', 'cta_heading', 'cta_text'];

    /** Overview pages (Admin > Pages): what shows until something else is saved. */
    public const OVERVIEW = [
        'tours' => [
            'hero_headline' => 'Ways to travel Belgium',
            'hero_sub' => 'Pick the way you want to travel and we will show you the trips built for it.',
            'hero_image' => 'images/photos/gravensteen',
            'hero_image_alt' => 'The Gravensteen castle in Ghent',
            'cta_label' => 'Your Belgium trip',
            'cta_heading' => 'Not sure which *way to travel* suits you?',
        ],
        'destinations' => [
            'hero_headline' => 'Destinations worth *slowing down* for',
            'hero_sub' => 'Five things to build a Belgium trip around. Pick one and we will show you the tours that go there.',
            'hero_image' => 'images/photos/bruges-market',
            'hero_image_alt' => 'The Belfry on the Market Square in Bruges at dusk',
            'cta_label' => 'Your Belgium trip',
            'cta_heading' => 'Not sure which *destination* suits you?',
        ],
        'travel-styles' => [
            'hero_headline' => 'Travel styles for Belgium',
            'hero_sub' => 'Pick the kind of trip you want and we will show you the journeys built around it.',
            'hero_image' => 'images/photos/bruges-canal',
            'hero_image_alt' => 'A canal lined with brick houses and the Belfry tower in Bruges',
            'cta_label' => 'Your Belgium trip',
            'cta_heading' => 'Not sure which *travel style* suits you?',
        ],
    ];

    /** The standard section wording of one page. $kind: tour, destination or style. */
    public static function defaults(string $kind, string $name): array
    {
        $lower = strtolower($name);

        return [
            'intro_heading' => $kind === 'style' ? "Belgium for *$name*" : "Discover *$name*",
            'gallery_heading' => "$name in *pictures*",
            'trips_heading' => $kind === 'destination' ? "Trips that visit $name" : "$name trips",
            'trips_text' => self::TRIPS_TEXT,
            'trips_button_label' => $kind === 'style' ? 'All packages' : 'Filter all packages',
            'others_heading' => ['tour' => 'Other ways to see Belgium', 'destination' => 'More destinations to *explore*', 'style' => 'Other ways to *see Belgium*'][$kind],
            'cta_label' => $name,
            'cta_heading' => ['tour' => "Ready for *$lower in Belgium?*", 'destination' => "Ready for *$name?*", 'style' => "Ready for *$lower?*"][$kind],
            'cta_text' => self::CTA_TEXT,
        ];
    }

    /** The standard wording of the page a record belongs to, for the admin to show in the empty boxes. */
    public static function standardFor(Model $record): array
    {
        $kind = match (true) {
            $record instanceof TourType => 'tour',
            $record instanceof Experience => 'destination',
            $record instanceof TravelStyle => 'style',
            default => null,
        };

        return $kind && $record->exists ? self::defaults($kind, (string) $record->name) : [];
    }

    /** The wording to show: what was saved, else the standard. */
    public static function wording(Model $record, string $kind): array
    {
        $out = [];
        foreach (self::defaults($kind, (string) $record->name) as $key => $default) {
            $out[$key] = filled($record->{$key}) ? (string) $record->{$key} : $default;
        }

        return $out;
    }

    private static function field(string $section, string $name, string $label, string $type = 'text', array $extra = []): array
    {
        return ['section' => $section, 'name' => $name, 'label' => $label, 'type' => $type] + $extra;
    }

    /** Banner at the top. The headline field differs per screen, so it is passed in. */
    public static function heroFields(array $headline, string $textName, string $textHelp): array
    {
        $s = 'Banner at the top of the page';

        return [
            self::field($s, 'hero_image', 'Hero section image', 'image', ['alt' => 'hero_image_alt', 'help' => 'The wide photo behind the headline. Without one the card image is used.']),
            ['section' => $s] + $headline,
            self::field($s, $textName, 'Hero subtext', 'textarea', ['help' => $textHelp]),
            self::field($s, 'hero_button_label', 'Hero button text', 'text', ['help' => 'Leave blank for no button.']),
            self::field($s, 'hero_button_link', 'Hero button link', 'text', ['help' => 'For example /packages. Blank opens the quote popup.']),
        ];
    }

    public static function galleryFields(): array
    {
        return [
            self::field('Photo gallery', 'gallery_heading', 'Gallery headline', 'text', ['help' => 'Blank uses the name followed by "in pictures".']),
            self::field('Photo gallery', 'gallery', 'Gallery images', 'gallery', ['help' => 'Up to '.self::MAX_GALLERY.' photos, shown under the intro section. No photos means no gallery. Add a few at a time.']),
        ];
    }

    /** Trips list, "other pages" heading and closing band. */
    public static function sectionFields(): array
    {
        $blank = 'Leave blank to keep the standard wording (shown in grey in the box).';
        $stars = 'Put *asterisks* round the accent words. '.$blank;

        return [
            self::field('Package list', 'trips_heading', 'Package list headline', 'text', ['help' => $stars]),
            self::field('Package list', 'trips_text', 'Package list description', 'textarea', ['help' => $blank]),
            self::field('Package list', 'trips_button_label', 'Package list button text', 'text', ['help' => $blank]),
            self::field('Package list', 'trips_empty_text', 'Message when there are no packages yet', 'textarea', ['help' => $blank]),
            self::field('Links to the other pages', 'others_heading', 'Headline above the other pages', 'text', ['help' => $stars]),
            self::field('Closing band', 'cta_label', 'Small label', 'text', ['help' => $blank]),
            self::field('Closing band', 'cta_heading', 'Closing headline', 'text', ['help' => $stars]),
            self::field('Closing band', 'cta_text', 'Closing text', 'textarea', ['help' => $blank]),
        ];
    }

    /** Rules for everything above. */
    public static function rules(?Model $record): array
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
        $line = ['nullable', 'string', 'max:200'];
        $block = ['nullable', 'string', 'max:700'];

        return [
            'hero_image' => ['nullable', ...$image],
            'hero_image_alt' => ['nullable', 'string', 'max:200', 'required_with:hero_image'],
            'hero_button_label' => ['nullable', 'string', 'max:40'],
            'hero_button_link' => ['nullable', 'string', 'max:255', self::LINK_RULE],
            'gallery_heading' => $line,
            'gallery' => ['nullable', 'array', 'max:'.self::MAX_GALLERY],
            'gallery.*.file' => ['nullable', ...$image],
            // Only a photo this page already shows can be kept
            'gallery.*.image' => ['nullable', 'required_without:gallery.*.file', Rule::in(array_column((array) $record?->gallery, 'image'))],
            'gallery.*.alt' => ['required', 'string', 'max:200'],
            'trips_heading' => $line,
            'trips_text' => $block,
            'trips_button_label' => ['nullable', 'string', 'max:40'],
            'trips_empty_text' => $block,
            'others_heading' => $line,
            'cta_label' => ['nullable', 'string', 'max:60'],
            'cta_heading' => $line,
            'cta_text' => $block,
        ];
    }
}
