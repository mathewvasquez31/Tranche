<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Snezhnaya',
    'theme_class'    => 'theme-snezhnaya',
    'meta_desc'      => 'Explore Snezhnaya with Celestia Travels and Tours: featured stops, local cuisine, and a 5-day, 4-night tour package.',
    'hero_bg'        => 'assets/snezhnaya/snezhnaya.png',
    'element_icon'   => 'assets/snezhnaya/cryo element.png',
    'element_alt'    => 'cryo symbol',
    'tagline'        => 'Beneath the Aurora, Winter Reigns.',
    'about_heading'  => 'About the Nation of Love',
    'about_text'     => 'Known for its frost-bound architecture, imposing palaces, and unyielding winter grandeur, Snezhnaya is a formidable northern nation ruled by the Cryo Archon, the Tsaritsa. Explore towering ice fortresses, sprawling glacial valleys, remote outposts, and warm alpine hospitality beneath dancing auroras.',
    'stops'          => [
        ['img' => 'assets/snezhnaya/zapolyarny.png', 'alt' => 'Zapolyarny Palace'],
        ['img' => 'assets/snezhnaya/korolevskiy.png', 'alt' => 'Korolevskiy Theater'],
        ['img' => 'assets/snezhnaya/borderland.png', 'alt' => 'Borderland Town'],
    ],
    'fallback_days'  => 5,
    'fallback_price' => 22000,
    'fallback_photo' => 'assets/snezhnaya/snezhnaya price card image.webp',
    'emblem'         => 'assets/snezhnaya/watermark-sigil-6.png',
];

require __DIR__ . '/includes/nation_page.php';
