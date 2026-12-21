<?php
declare(strict_types=1);

$nationConfig = [
    'nation'         => 'Mondstadt',
    'theme_class'    => 'theme-mondstadt',
    'meta_desc'      => 'Explore Mondstadt with Celestia Travels and Tours: featured stops, local cuisine, and a 3-day, 2-night tour package.',
    'hero_bg'        => 'assets/mondstadt/mondstadt_heropic.jpg',
    'element_icon'   => 'assets/mondstadt/anemo.png',
    'element_alt'    => 'anemo symbol',
    'tagline'        => 'Let the Wind Lead the Way',
    'about_heading'  => 'About the Nation of Wind',
    'about_text'     => 'Known for its freedom, gentle winds, and scenic landscapes, Mondstadt is a charming nation guided by the Anemo Archon, Barbatos. Explore its historic landmarks, peaceful countryside, and enjoy its beloved local cuisine and lively culture.',
    'stops'          => [
        ['img' => 'assets/mondstadt/cider_lake.png', 'alt' => 'Cider Lake'],
        ['img' => 'assets/mondstadt/windrise.png', 'alt' => 'Windrise'],
        ['img' => 'assets/mondstadt/The Grand Cathedral of Mondstadt.png', 'alt' => 'The Grand Cathedral'],
    ],
    'fallback_days'  => 3,
    'fallback_price' => 12500,
    'fallback_photo' => 'assets/mondstadt/mondstadt_tourpackagepic.png',
    'emblem'         => 'assets/mondstadt/watermark-sigil.png',
];

require __DIR__ . '/includes/nation_page.php';
