<?php
// Titles, structured data, sitemaps, robots.txt. The layout prints whatever schema a page passes in.
function url(string $path): string { return rtrim(config('site_url'), '/') . $path; }
/** Cut at a word so Google does not have to. */
function clip(string $s, int $max): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return mb_strlen($s) <= $max ? $s : rtrim(preg_replace('/\s+\S*$/u', '', mb_substr($s, 0, $max - 1)), ' ,.;:') . '…';
}
function json_ld(array $graph): string
{
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
}
function site_schema(): array
{
    return [
        ['@type' => 'Organization', '@id' => url('/#org'), 'name' => config('site_name'), 'url' => url('/'), 'logo' => url('/assets/logo.png'), 'email' => config('email')] + (config('social') ? ['sameAs' => config('social')] : []),
        ['@type' => 'WebSite', '@id' => url('/#site'), 'name' => config('site_name'), 'url' => url('/'), 'publisher' => ['@id' => url('/#org')], 'inLanguage' => 'en',
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/scholarships?q={search_term_string}')], 'query-input' => 'required name=search_term_string']],
    ];
}
function crumb_schema(array $crumbs): array
{
    $all = [['Home', '/'], ...$crumbs];
    return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($i, $c) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => url($c[1])], array_keys($all), $all)];
}
function faq_schema(array $faqs): array
{
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)];
}
function list_schema(string $name, array $list, string $base = '/scholarships/'): array
{
    return ['@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($list), 'itemListElement' => array_map(fn($i, $s) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s['title'] ?? $s['name'], 'url' => url($base . $s['slug'])], array_keys($list), $list)];
}
function scholarship_schema(array $s): array
{
    $x = ['@type' => 'MonetaryGrant', 'name' => $s['title'], 'description' => $s['summary'], 'url' => url('/scholarships/' . $s['slug']), 'funder' => ['@type' => 'Organization', 'name' => $s['provider']]];
    if ($s['amount']) $x['amount'] = ['@type' => 'MonetaryAmount', 'currency' => config('currency_code'), 'value' => (int) $s['amount']];
    return $x;
}
function college_schema(array $c): array
{
    return ['@type' => 'CollegeOrUniversity', 'name' => $c['name'], 'url' => $c['website'] ?: url('/colleges/' . $c['slug']), 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $c['city'], 'addressRegion' => $c['state']]];
}
function article_schema(array $g): array
{
    return ['@type' => 'Article', 'headline' => $g['title'], 'description' => $g['summary'], 'author' => ['@type' => $g['author'] === 'Editorial team' ? 'Organization' : 'Person', 'name' => $g['author'] ?: config('site_name')],
        'publisher' => ['@id' => url('/#org')], 'datePublished' => date('c', strtotime($g['created_at'] ?: $g['updated_at'])), 'dateModified' => date('c', strtotime($g['updated_at'])),
        'mainEntityOfPage' => url('/guides/' . $g['slug']), 'image' => url('/assets/share.png'), 'articleSection' => $g['topic']];
}

route('GET', '/robots.txt', function () {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /go/\nDisallow: /api/\n\nSitemap: " . url('/sitemap.xml') . "\n";
});

const SITEMAP_SIZE = 5000;
function sitemap_out(string $root, string $item, array $entries): void
{
    header('Content-Type: application/xml; charset=utf-8');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<$root xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($entries as [$path, $mod]) echo "<$item><loc>" . e(url($path)) . '</loc>' . ($mod ? '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>' : '') . "</$item>\n";
    echo "</$root>";
}
const SITEMAP_WHERE = ['scholarships' => 'published = 1 AND is_sample = 0 AND (deadline IS NULL OR deadline >= ?)', 'colleges' => 'published = 1 AND is_sample = 0', 'guides' => 'published = 1'];
function sitemap_args(string $t): array { return $t === 'scholarships' ? [date('Y-m-d')] : []; }
route('GET', '/sitemap.xml', function () {
    $out = [['/sitemap-pages.xml', null]];
    foreach (SITEMAP_WHERE as $t => $w) {
        $r = row("SELECT COUNT(*) AS n, MAX(updated_at) AS m FROM $t WHERE $w", sitemap_args($t));
        for ($i = 1; $i <= ceil($r['n'] / SITEMAP_SIZE); $i++) $out[] = ["/sitemap-$t-$i.xml", $r['m']];
    }
    sitemap_out('sitemapindex', 'sitemap', $out);
});
route('GET', '/sitemap-pages.xml', function () {
    $urls = ['/', '/scholarships', '/colleges', '/guides', '/tools', '/contact', '/submit-scholarship', ...array_map(fn($p) => "/$p", array_keys(PAGES)), ...array_map(fn($p) => "/tools/$p", array_keys(TOOLS))];
    foreach (GUIDE_TOPICS as $t) if (val('SELECT COUNT(*) FROM guides WHERE published = 1 AND topic = ?', [$t])) $urls[] = '/guides/topic/' . slugify($t);
    foreach (CATEGORIES as $slug => $c) if (worth_indexing(count_scholarships(clean_filters($c[2]) + ['real' => true]))) $urls[] = "/scholarships/category/$slug";
    foreach (HUBS as $hub => $_) {
        $counts = hub_counts($hub);
        if (worth_indexing(array_sum(array_column($counts, 'real')))) $urls[] = "/scholarships/by-$hub";
        foreach ($counts as $slug => $n) if (worth_indexing($n['real'])) $urls[] = "/scholarships/$hub/$slug";
    }
    sitemap_out('urlset', 'url', array_map(fn($u) => [$u, null], $urls));
});
route('GET', '/sitemap-{type}-{n}.xml', function ($t, $n) {
    if (!isset(SITEMAP_WHERE[$t]) || !ctype_digit($n) || $n < 1) not_found();
    $w = SITEMAP_WHERE[$t]; $off = ((int) $n - 1) * SITEMAP_SIZE;
    sitemap_out('urlset', 'url', array_map(fn($r) => ["/$t/{$r['slug']}", $r['updated_at']], rows("SELECT slug, updated_at FROM $t WHERE $w ORDER BY id LIMIT " . SITEMAP_SIZE . " OFFSET $off", sitemap_args($t))));
});