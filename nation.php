<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/catalog_service.php';

/** Shared page for every custom nation: nation.php?slug=nod-krai (content comes from the NATION table). */
$pdo  = get_pdo();
$slug = (string) ($_GET['slug'] ?? '');
$n    = preg_match('/^[a-z0-9-]{1,60}$/', $slug) ? get_nation_by_slug($pdo, $slug) : null;

if ($n === null) {
    http_response_code(404);
    $pageTitle = 'Nation not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="portal-card"><div class="empty-state"><p>This destination does not exist.</p><a href="' . e(url('about.php#destinations')) . '" class="btn btn-dark btn-xs">See all destinations</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$stops = json_decode((string) $n['StopImages'], true);
$stops = is_array($stops) ? array_values(array_filter($stops, static fn ($s) => is_array($s) && !empty($s['img']))) : [];
$logo  = 'assets/homepage/teyvat_logo_light_icon.png';
$color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $n['ThemeColor']) ? (string) $n['ThemeColor'] : '#5B7DB1';

$stopsBg = preg_match('~^[\w./-]+$~', (string) $n['StopsBgPath']) ? ' --stops-bg: url(' . str_replace(' ', '%20', url((string) $n['StopsBgPath'])) . ');' : '';

$nationConfig = [
    'nation'         => (string) $n['NationName'],
    'theme_class'    => 'theme-custom',
    'theme_style'    => '--np: ' . $color . ';' . $stopsBg,
    'meta_desc'      => 'Explore ' . $n['NationName'] . ' with Celestia Travels and Tours: featured stops and tour packages.',
    'hero_bg'        => (string) $n['HeroImagePath'],
    'element_icon'   => (string) ($n['ElementIconPath'] ?: $logo),
    'element_alt'    => $n['NationName'] . ' symbol',
    'tagline'        => (string) $n['Tagline'],
    'about_heading'  => 'About ' . $n['NationName'],
    'about_text'     => (string) $n['Description'],
    'stops'          => $stops,
    'fallback_days'  => 3,
    'fallback_price' => 0,
    'fallback_photo' => (string) ($n['PackagePhotoPath'] ?: $n['ImagePath']),
    'emblem'         => (string) ($n['EmblemPath'] ?: $logo),
];

require __DIR__ . '/includes/nation_page.php';
