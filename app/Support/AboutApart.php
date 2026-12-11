<?php

namespace App\Support;

/** Starter wording and icons of the "What Sets Us Apart" cards on About Us (editable in Admin > Pages > About; a blank box shows the starter text). */
class AboutApart
{
    public const ICONS = [1 => 'compass', 2 => 'calendar', 3 => 'circle-check', 4 => 'headset'];

    public const DEFAULTS = [
        'apart_heading' => 'What Sets Us *Apart*',
        'apart_1_title' => 'Three Ways to Travel',
        'apart_1_text' => 'Self drive, chauffeur driven or small-group coach tours. Choose the style that suits you.',
        'apart_2_title' => 'Tailor-Made Trips',
        'apart_2_text' => 'Every trip is built around your dates, pace and budget, and can be changed to fit you.',
        'apart_3_title' => 'Everything Planned for You',
        'apart_3_text' => 'Hotels, routes, transfers and local extras are organized before you leave.',
        'apart_4_title' => 'One Quote, One Contact',
        'apart_4_text' => 'You get a single quote and one point of contact from first inquiry to your return home.',
    ];
}
