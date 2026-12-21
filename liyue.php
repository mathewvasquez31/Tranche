<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Liyue',
    'theme_class'    => 'theme-liyue',
    'meta_desc'      => 'Explore Liyue with Celestia Travels and Tours: featured stops, local cuisine, and a 4-day, 3-night tour package.',
    'hero_bg'        => 'assets/liyue/liyue_heropic.jpg',
    'element_icon'   => 'assets/liyue/geo_symbol.png',
    'element_alt'    => 'geo symbol',
    'tagline'        => 'Follow where the mountains call',
    'about_heading'  => 'About the Nation of Rock',
    'about_text'     => 'Known for its majestic mountains, bustling harbor, and rich traditions, Liyue is a nation shaped by ancient legends and enduring contracts under the guidance of the Geo Archon, Morax. Explore breathtaking landscapes, historic landmarks, vibrant markets, and renowned local cuisine.',
    'stops'          => [
        ['img' => 'assets/liyue/liyue_harbor.png', 'alt' => 'Liyue Harbor'],
        ['img' => 'assets/liyue/wangshu_inn.png', 'alt' => 'Wangshu Inn'],
        ['img' => 'assets/liyue/mt_aocang.png', 'alt' => 'Mt. Aocang'],
    ],
    'fallback_days'  => 4,
    'fallback_price' => 15000,
    'fallback_photo' => 'assets/liyue/tour_package.jpg',
    'emblem'         => 'assets/liyue/watermark-sigil-1.png',
];

require __DIR__ . '/includes/nation_page.php';
