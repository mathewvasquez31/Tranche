<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Natlan',
    'theme_class'    => 'theme-natlan',
    'meta_desc'      => 'Explore Natlan with Celestia Travels and Tours: featured stops, local cuisine, and a 4-day, 3-night tour package.',
    'hero_bg'        => 'assets/natlan/natlan.png',
    'element_icon'   => 'assets/natlan/pyro element.png',
    'element_alt'    => 'pyro symbol',
    'tagline'        => 'Where Legends Are Forged in Fire.',
    'about_heading'  => 'ABOUT THE NATION OF SACRED FLAME',
    'about_text'     => 'Known for its dramatic volcanic terrain, therapeutic thermal springs, and fierce tribal spirit, Natlan is an energetic nation of warriors guided by the Pyro Archon, Mavuika. Explore roaring stadiums, echoing canyons, soothing hot springs, and vibrant festival traditions.',
    'stops'          => [
        ['img' => 'assets/natlan/sacredmountain.png', 'alt' => 'sacred mountain'],
        ['img' => 'assets/natlan/childrencanyon.png', 'alt' => 'children canyon'],
        ['img' => 'assets/natlan/flowerclan.png', 'alt' => 'flower clan'],
    ],
    'fallback_days'  => 4,
    'fallback_price' => 16500,
    'fallback_photo' => 'assets/natlan/Natlan image price card.webp',
    'emblem'         => 'assets/natlan/watermark-sigil-5.png',
];

require __DIR__ . '/includes/nation_page.php';
