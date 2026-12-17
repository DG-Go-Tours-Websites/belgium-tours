<?php

namespace App\Support;

/**
 * The "Tailor-made in Belgium" section on About Us: its own wording (editable in Admin > Pages > About, a blank box shows this text) and its two
 * client-supplied portrait photos. The home page has its own wording and photos (Admin > Pages > Homepage); only the layout is shared.
 */
class AboutTailor
{
    public const DEFAULTS = [
        'tm_eyebrow' => 'Tailor-made in Belgium',
        'tm_heading' => 'Every Journey, Personally Crafted.',
        'tm_sub' => 'We operate locally in Belgium, so every route, every stay and every stop is chosen from firsthand knowledge and planned around you, not from a template.',
        'tm_1_title' => 'Bespoke itineraries',
        'tm_1_text' => 'Built from a conversation, not a catalog.',
        'tm_2_title' => 'Handpicked stays',
        'tm_2_text' => 'Small hotels, townhouses and country houses we know well.',
        'tm_3_title' => 'Local expert guides',
        'tm_3_text' => 'Historians, chocolatiers and locals who know every route.',
    ];

    /** [photo base path, alt text, [width, height]] */
    public const PHOTOS = [
        ['images/photos/tailor-about-1', 'A twin-towered brick basilica glowing in the evening light beside a canal, its reflection in the still water', [1080, 1920]],
        ['images/photos/tailor-about-2', 'The medieval Gravensteen castle in Ghent, with its stone towers and battlements, beside the moat under a blue sky', [1080, 1920]],
    ];
}
