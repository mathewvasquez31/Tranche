<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Fontaine',
    'theme_class'    => 'theme-fontaine',
    'meta_desc'      => 'Explore Fontaine with Celestia Travels and Tours: featured stops, local cuisine, and a 5-day, 4-night tour package.',
    'hero_bg'        => 'assets/fontaine/fontaine.png',
    'element_icon'   => 'assets/fontaine/hydro element.png',
    'element_alt'    => 'hydro symbol',
    'tagline'        => 'Justice Flows Like Water.',
    'about_heading'  => 'About the Nation of Justice',
    'about_text'     => 'Known for its shimmering waterways, haute couture, and marvels of clockwork engineering, Fontaine is a picturesque nation of art and elegance watched over by the Hydro Archon, Furina. Explore grand opera houses, gilded courtrooms, cascading fountains, and refined culinary artistry.',
    'stops'          => [
        ['img' => 'assets/fontaine/Lucine.png', 'alt' => 'Fontaine of Lucine'],
        ['img' => 'assets/fontaine/Opera.png', 'alt' => 'Opera Epiclese'],
        ['img' => 'assets/fontaine/Court.png', 'alt' => 'Court of Fontaine'],
    ],
    'fallback_days'  => 5,
    'fallback_price' => 20000,
    'fallback_photo' => 'assets/fontaine/fontaine price card image.webp',
    'emblem'         => 'assets/fontaine/watermark-sigil-4.png',
];

require __DIR__ . '/includes/nation_page.php';
