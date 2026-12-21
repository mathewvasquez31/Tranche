<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Sumeru',
    'theme_class'    => 'theme-sumeru',
    'meta_desc'      => 'Explore Sumeru with Celestia Travels and Tours: featured stops, local cuisine, and a 3-day, 3-night tour package.',
    'hero_bg'        => 'assets/sumeru/sumeru_hero.avif',
    'element_icon'   => 'assets/sumeru/dendro_symbol.png',
    'element_alt'    => 'dendro symbol',
    'tagline'        => 'Wander where wisdom grows.',
    'about_heading'  => 'About the Nation of Wisdom',
    'about_text'     => 'Known for its lush landscapes, ancient forests, and pursuit of knowledge, Sumeru is a diverse nation where nature and wisdom intertwine under the guidance of the Dendro Archon, Nahida. Explore magnificent rainforests, desert wonders, ancient ruins, vibrant markets, and rich culinary traditions.',
    'stops'          => [
        ['img' => 'assets/sumeru/Academy.png', 'alt' => 'Sumeru City Academy'],
        ['img' => 'assets/sumeru/Gandharva.png', 'alt' => 'Gandharva Ville'],
        ['img' => 'assets/sumeru/Caravan.png', 'alt' => 'Caravan Ribat'],
    ],
    'fallback_days'  => 4,
    'fallback_price' => 14000,
    'fallback_photo' => 'assets/sumeru/tour_packagepic.jpg',
    'emblem'         => 'assets/sumeru/watermark-sigil-3.png',
];

require __DIR__ . '/includes/nation_page.php';
