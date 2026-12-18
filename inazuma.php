<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Inazuma',
    'theme_class'    => 'theme-inazuma',
    'meta_desc'      => 'Explore Inazuma with Celestia Travels and Tours: featured stops, local cuisine, and a 4-day, 3-night tour package.',
    'hero_bg'        => 'assets/inazuma/inazuma_hero.avif',
    'element_icon'   => 'assets/inazuma/electro_symbol.png',
    'element_alt'    => 'electro symbol',
    'tagline'        => 'Chase the spark of eternal thunder beyond the horizon',
    'about_heading'  => 'About the Nation of Thunder',
    'about_text'     => 'Known for its stunning islands, vibrant culture, and powerful traditions, Inazuma is a nation surrounded by dramatic seas and guided by the Electro Archon, Raiden Ei. Discover serene shrines, historic landmarks, colorful streets, and distinctive local cuisine.',
    'stops'          => [
        ['img' => 'assets/inazuma/narukami.png', 'alt' => 'Narukami'],
        ['img' => 'assets/inazuma/tenshukaku.png', 'alt' => 'Tenshukaku'],
        ['img' => 'assets/inazuma/ritou.png', 'alt' => 'Ritou'],
    ],
    'fallback_days'  => 4,
    'fallback_price' => 18000,
    'fallback_photo' => 'assets/inazuma/tour_packagepic.jpg',
    'emblem'         => 'assets/inazuma/watermark-sigil-2.png',
];

require __DIR__ . '/includes/nation_page.php';
