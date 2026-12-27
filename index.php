<?php
declare(strict_types=1);

// Server-side wrapper around index.html. Picks the GIF we want the browser to
// show *before* JS even parses, then injects a <link rel="preload"> + a global
// var into <head>. Net effect: GIF download starts on HTML parse, parallel to
// the JS bundle, instead of after React boots and does a fetch+redirect round
// trip. Drops LCP from ~11s to ~2-3s on slow connections.

$webroot = __DIR__;
$litzesDir = $webroot . '/assets/litzes';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$segments = array_map('rawurldecode', explode('/', trim($path, '/')));

// /würg is the uploader — no need to pre-pick anything for it.
$isUploader = ($segments[0] ?? '') === 'würg';

$imageId = null;

// If the route already names a specific .gif (e.g. /🤦/<guid>.gif), use it.
foreach ($segments as $seg) {
    if (preg_match('/^[A-Za-z0-9._-]+\.gif$/', $seg)
        && is_file($litzesDir . '/' . $seg)) {
        $imageId = $seg;
        break;
    }
}

// Otherwise pick a random one — same logic as random-litz.php.
if ($imageId === null && !$isUploader) {
    $files = glob($litzesDir . '/*.gif');
    if ($files) {
        $imageId = basename($files[array_rand($files)]);
    }
}

$template = @file_get_contents($webroot . '/index.html');
if ($template === false) {
    http_response_code(500);
    exit('Template missing');
}

if ($imageId !== null) {
    $safeHref = '/assets/litzes/' . rawurlencode($imageId);
    $jsId = json_encode($imageId, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    $injection = "    <link rel=\"preload\" as=\"image\" href=\""
        . htmlspecialchars($safeHref, ENT_QUOTES, 'UTF-8')
        . "\" fetchpriority=\"high\">\n"
        . "    <script>window.__INITIAL_LITZ__=$jsId;</script>\n  ";
    $template = str_replace('</head>', $injection . '</head>', $template);
}

// Crawlers and link previews don't run our JS, so they get the message here.
// Hardcoded host: never trust the Host header for canonical URLs.
$baseUrl = 'https://xn--es-ht-wieder-eine-glitzt-tbc.ch';
$esc = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

[$name, $message] = litzMessage($segments);
$tags = '';
if ($name === '🤦') {
    $tags .= "    <link rel=\"canonical\" href=\"$baseUrl/\" />\n";
} else {
    // Anyone can make a page about any name; those don't belong in Google.
    $tags .= "    <meta name=\"robots\" content=\"noindex\" />\n";
}
if (!$isUploader) {
    if ($name !== '🤦') {
        $template = preg_replace_callback('~<title>.*?</title>~s', fn() => '<title>' . $esc($message) . '</title>', $template);
    }
    $og = [
        'og:type' => 'website',
        'og:locale' => 'de_CH',
        'og:url' => $baseUrl . $path,
        'og:title' => $message,
        'og:description' => 'Wer häts glitzt? Zeig mit emänä GIF, wers glitzt hät.',
    ];
    if ($imageId !== null) {
        $og['og:image'] = $baseUrl . '/server/preview.php?litz=' . rawurlencode($imageId);
        $og['og:image:type'] = 'image/jpeg';
    }
    foreach ($og as $property => $content) {
        $tags .= "    <meta property=\"$property\" content=\"" . $esc($content) . "\" />\n";
    }
    $tags .= "    <meta name=\"twitter:card\" content=\"summary_large_image\" />\n";
}
$template = str_replace('</head>', $tags . '  </head>', $template);

header('Content-Type: text/html; charset=utf-8');
// Content varies per request (random pick) — never cache.
header('Cache-Control: no-store');
echo $template;

// Keep in sync with the routes in App.tsx and getMessage() in Litzer.tsx.
function litzMessage(array $segments): array {
    $prefix = '';
    $name = $segments[0] !== '' && count($segments) <= 3 ? $segments[0] : '🤦';
    if (count($segments) === 3 || (count($segments) === 2 && !str_ends_with($segments[1], '.gif'))) {
        [$prefix, $name] = $segments;
    }

    if ($name === '🤦' || $name === '👩') {
        return [$name, "S'hät wieder " . ($name === '👩' ? 'eini' : 'eine') . ' glitzt!'];
    }
    if ($name === 'mich') {
        return [$name, 'Mich häts glitzt!'];
    }
    $article = $prefix === '👩' ? "D'" : ($prefix ?: 'Dä ');
    return [$name, ucfirst($article) . ucfirst($name) . ' häts glitzt!'];
}
