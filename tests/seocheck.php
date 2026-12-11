<?php
// Fetch pages and print what a crawler sees: status, canonical links, meta descriptions, og/twitter images, JSON-LD.
// Usage: php seocheck.php <base> <path> [<path> ...]   (env FULL=1 prints the JSON-LD in full)
$base = rtrim($argv[1], '/');
foreach (array_slice($argv, 2) as $path) {
    $ctx  = stream_context_create(['http' => ['header' => "User-Agent: Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)\r\n", 'ignore_errors' => true, 'follow_location' => 0]]);
    $html = @file_get_contents($base . $path, false, $ctx);
    $code = isset($http_response_header[0]) ? $http_response_header[0] : '?';
    echo "== $path  [$code]\n";
    if ($html === false) { continue; }
    preg_match_all('#<link[^>]+rel=["\']canonical["\'][^>]*>#i', $html, $m);
    echo '  canonical: ', $m[0] ? implode(' ', $m[0]) : '(none)', "\n";
    foreach (['description' => 'name', 'og:description' => 'property', 'twitter:description' => 'name', 'og:image' => 'property', 'twitter:image' => 'property'] as $k => $attr) {
        if (preg_match('#<meta[^>]+(?:name|property)=["\']' . preg_quote($k, '#') . '["\'][^>]*content=["\']([^"\']*)#i', $html, $mm)) {
            echo "  $k: ", $mm[1], "\n";
        }
    }
    preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $j);
    foreach ($j[1] as $block) {
        $d = json_decode($block, true);
        if (!$d) { echo "  JSON-LD (INVALID JSON): ", substr($block, 0, 300), "\n"; continue; }
        $type = $d['@type'] ?? ($d['@graph'][0]['@type'] ?? '?');
        echo "  JSON-LD @type=$type\n";
        if (getenv('FULL')) { echo preg_replace('/^/m', '    ', json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), "\n"; }
    }
    foreach (['HELD REPLY', 'SECRET', 'ABC-123', 'hidden tip', 'Spoiler text', '<script>alert'] as $leak) {
        if (stripos($html, $leak) !== false && preg_match('#application/ld\+json[^>]*>[^<]*' . preg_quote($leak, '#') . '#i', $html)) {
            echo "  !! LEAK in JSON-LD: $leak\n";
        }
    }
}
