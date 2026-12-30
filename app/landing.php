<?php
// Landing pages: one address for every state, field, group, grade level, deadline month and amount.
// Each type has a hub (/scholarships/by-state) and one page per item (/scholarships/state/texas).
const HUBS = [
    'grade-level' => ['Scholarships by grade level', 'Pick the year you are in now. Many awards accept only one or two grade levels.', 'Grade level'],
    'state'       => ['Scholarships by state', 'State awards draw fewer applicants than national ones, so start with yours.', 'State'],
    'major'       => ['Scholarships by major', 'Funding tied to what you study or plan to study.', 'Major'],
    'background'  => ['Scholarships by background', 'Awards set aside for students who share an identity, family history or experience.', 'Background'],
    'deadline'    => ['Scholarships by deadline', 'Plan your year month by month so nothing closes before you get to it.', 'Deadline month'],
    'amount'      => ['Scholarships by amount', 'Set a floor and see only the awards that clear it.', 'Amount'],
];
const LEVEL_NAMES = ['High School Freshman' => 'high school freshmen', 'High School Sophomore' => 'high school sophomores', 'High School Junior' => 'high school juniors', 'High School Senior' => 'high school seniors',
    'College Freshman' => 'college freshmen', 'College Sophomore' => 'college sophomores', 'College Junior' => 'college juniors', 'College Senior' => 'college seniors', 'Graduate Student' => 'graduate students'];
const BACKGROUND_NAMES = ['Women' => 'women', 'First-generation student' => 'first-generation students', 'Black or African American' => 'Black students', 'Hispanic or Latino' => 'Hispanic and Latino students',
    'Asian or Pacific Islander' => 'Asian and Pacific Islander students', 'Native American' => 'Native American students', 'Military family' => 'military families', 'Student with a disability' => 'students with disabilities',
    'LGBTQ+' => 'LGBTQ+ students', 'International student' => 'international students'];
const HUB_TAGS = ['grade-level' => 'level', 'state' => 'state', 'major' => 'major', 'background' => 'background'];
// Old category addresses that now have a landing page of their own.
const MOVED = ['high-school-juniors' => 'grade-level/high-school-juniors', 'high-school-seniors' => 'grade-level/high-school-seniors', 'college-students' => 'by-grade-level',
    'graduate-students' => 'grade-level/graduate-students', 'women' => 'background/women', 'stem' => 'major/engineering', 'high-value' => 'amount/over-5000'];

/** slug => [label, page heading, search filter] */
function hub_items(string $hub): array
{
    static $cache = [];
    if (isset($cache[$hub])) return $cache[$hub];
    $out = [];
    switch ($hub) {
        case 'grade-level': foreach (LEVELS as $v) { $n = LEVEL_NAMES[$v] ?? $v; $out[slugify($n)] = [ucfirst($n), "Scholarships for $n", ['level' => $v]]; } break;
        case 'background': foreach (BACKGROUNDS as $v) { $n = BACKGROUND_NAMES[$v] ?? $v; $out[slugify($n)] = [ucfirst($n), "Scholarships for $n", ['background' => $v]]; } break;
        case 'state': foreach (STATES as $v) $out[slugify($v)] = [$v, "$v scholarships", ['state' => $v]]; break;
        case 'major': foreach (MAJORS as $v) $out[slugify($v)] = [$v, "$v scholarships", ['major' => $v]]; break;
        case 'amount': foreach (AMOUNTS as $v) $out["over-$v"] = [money($v) . ' or more', 'Scholarships worth ' . money($v) . ' or more', ['min' => $v, 'sort' => 'high']]; break;
        case 'deadline': for ($m = 1; $m <= 12; $m++) { $d = mktime(0, 0, 0, $m, 1, month_year($m)); $out[strtolower(date('F', $d))] = [date('F Y', $d), 'Scholarships due in ' . date('F Y', $d), ['month' => (string) $m, 'sort' => 'soon']]; } break;
    }
    return $cache[$hub] = $out;
}
/** The year in which this month next comes around. */
function month_year(int $m): int { return (int) date('Y') + ($m < (int) date('n') ? 1 : 0); }

/** slug => ['only' => awards aimed at this group, 'real' => the same without sample listings] */
function hub_counts(string $hub): array
{
    static $cache = [];
    if (isset($cache[$hub])) return $cache[$hub];
    $out = [];
    if ($tag = HUB_TAGS[$hub] ?? null) {
        $by = [];
        foreach (rows('SELECT t.value, COUNT(*) AS n, SUM(CASE WHEN s.is_sample = 0 THEN 1 ELSE 0 END) AS r FROM scholarship_tags t JOIN scholarships s ON s.id = t.scholarship_id
            WHERE t.type = ? AND s.published = 1 AND (s.deadline IS NULL OR s.deadline >= ?) GROUP BY t.value', [$tag, date('Y-m-d')]) as $r) $by[$r['value']] = $r;
        foreach (hub_items($hub) as $slug => [, , $f]) $out[$slug] = ['only' => (int) ($by[$f[$tag]]['n'] ?? 0), 'real' => (int) ($by[$f[$tag]]['r'] ?? 0)];
    } else foreach (hub_items($hub) as $slug => [, , $f]) $out[$slug] = ['only' => count_scholarships($f), 'real' => count_scholarships($f + ['real' => true])];
    return $cache[$hub] = $out;
}
/** Google should only see pages with enough real awards; thin pages hurt the whole site. */
function worth_indexing(int $real): bool { return $real >= max(1, (int) config('min_listings_to_index')); }

/** Text the admin wrote for this address, if any. */
function landing_text(string $path): array
{
    return row('SELECT * FROM landing WHERE path = ? AND published = 1', [$path]) ?? ['title' => '', 'seo_title' => '', 'seo_description' => '', 'intro' => '', 'body' => '', 'faq' => ''];
}

/** Questions answered from the live listings, so every page says something true and different. */
function listing_faqs(string $h1, array $f, int $total): array
{
    if (!$total) return [];
    $name = lcfirst_word($h1);
    [$w, $p] = scholarship_where($f);
    $x = row("SELECT MAX(s.amount) AS top, SUM(CASE WHEN s.essay_required = 0 THEN 1 ELSE 0 END) AS easy FROM scholarships s WHERE $w", $p);
    $faq = [["How many $name are open right now?", 'We list ' . plural($total, 'open award') . ' on this page as of ' . date('F j, Y') . '. Closed awards drop off the list on their own.']];
    if ($next = find_scholarships(['sort' => 'soon'] + $f, 1)[0] ?? null) if ($next['deadline']) $faq[] = ['Which one closes first?', "{$next['title']} from {$next['provider']} closes on " . nice_date($next['deadline']) . '.'];
    if ($x['top'] > 0) { $big = find_scholarships(['sort' => 'high'] + $f, 1)[0]; $faq[] = ['What is the largest award here?', "{$big['title']}, worth " . ($big['amount_note'] ? lcfirst($big['amount_note']) : money($big['amount'])) . ($big['deadline'] ? '. Its deadline is ' . nice_date($big['deadline']) . '.' : '.')]; }
    if (($f['essay'] ?? '') === '') $faq[] = ['Can I apply without writing an essay?', $x['easy'] ? plural((int) $x['easy'], 'award') . ' on this page ' . ($x['easy'] == 1 ? 'does' : 'do') . ' not ask for an essay. Set the essay filter to “No essay” to see ' . ($x['easy'] == 1 ? 'it.' : 'them.') : 'Every award on this page currently asks for an essay.'];
    $faq[] = ['Does it cost anything to apply?', 'No. We do not list awards that charge an application fee. If a provider ever asks you to pay, stop and tell us.'];
    return $faq;
}
/** "Scholarships for women" reads mid-sentence as "scholarships for women"; "Texas scholarships" stays as it is. */
function lcfirst_word(string $s): string { return preg_match('/^(Scholarships|No)\b/', $s) ? lcfirst($s) : $s; }

function hub_page(string $hub): void
{
    [$title, $intro] = HUBS[$hub];
    $path = "/scholarships/by-$hub"; $t = landing_text($path); $counts = hub_counts($hub);
    $h1 = $t['title'] ?: $title;
    render('hub', ['h1' => $h1, 'title' => $t['seo_title'] ?: $h1 . ' for ' . date('Y') . '–' . (date('Y') + 1), 'description' => $t['seo_description'] ?: $intro, 'intro' => $t['intro'] ?: $intro,
        'hub' => $hub, 'items' => hub_items($hub), 'counts' => $counts, 'body' => $t['body'], 'faqs' => parse_faq($t['faq']),
        'crumbs' => [['Scholarships', '/scholarships'], [$title, $path]], 'noindex' => !worth_indexing(array_sum(array_column($counts, 'real')))]);
}
function landing_page(string $hub, string $slug): void
{
    $items = hub_items($hub); if (!isset($items[$slug])) not_found();
    [$label, $h1, $f] = $items[$slug];
    $path = "/scholarships/$hub/$slug"; $t = landing_text($path); $n = hub_counts($hub)[$slug];
    $h1 = $t['title'] ?: $h1; $tag = HUB_TAGS[$hub] ?? null;
    if (is_string($_GET['sort'] ?? null) && isset(SORTS[$_GET['sort']])) $f['sort'] = $_GET['sort'];
    $f = clean_filters($f); $total = count_scholarships($f);
    $intro = $t['intro'];
    if (!$intro) {
        $intro = $total ? plural($total, 'award') . ' open today' : 'Nothing is open here today. New awards are added as providers announce them';
        if ($total && $tag && $tag !== 'background') $intro .= $n['only'] ? '. ' . number_format($n['only']) . ($n['only'] === 1 ? ' is' : ' are') . " aimed at this group and listed first; the rest accept students from any " . ['level' => 'grade level', 'state' => 'state', 'major' => 'field'][$tag] : '. None is limited to this group, so all of them accept students from any ' . ['level' => 'grade level', 'state' => 'state', 'major' => 'field'][$tag];
        $intro .= '.';
    }
    listing($f + ($tag ? ['prefer' => [$tag, $f[$tag]]] : []), [
        'h1' => $h1, 'title' => $t['seo_title'] ?: $h1 . ($total ? ($hub === 'deadline' ? " ($total open)" : ": $total open in " . date('F Y')) : ''), 'intro' => $intro,
        'description' => $t['seo_description'] ?: "Compare $total " . lcfirst_word($h1) . ' by amount, deadline and essay length. Updated ' . date('F Y') . '. Free to search, no account needed.',
        'landing' => true, 'body' => $t['body'], 'faqs' => parse_faq($t['faq']) ?: listing_faqs($h1, $f, $total),
        'crumbs' => [['Scholarships', '/scholarships'], [HUBS[$hub][0], "/scholarships/by-$hub"], [$label, $path]],
        'related' => related_items($hub, $slug), 'related_title' => 'More ' . lcfirst(HUBS[$hub][0]), 'noindex' => !worth_indexing($n['real'])]);
}
/** Neighbours in the same hub, the ones with most awards first. */
function related_items(string $hub, string $skip): array
{
    $c = hub_counts($hub); unset($c[$skip]);
    uasort($c, fn($a, $b) => $b['only'] <=> $a['only']);
    return array_map(fn($s) => [hub_items($hub)[$s][0], "/scholarships/$hub/$s"], array_slice(array_keys($c), 0, 12));
}
/** Landing pages that match one scholarship's tags. */
function tag_links(array $s): array
{
    $out = [];
    foreach (HUB_TAGS as $hub => $tag) foreach (hub_items($hub) as $slug => [, $h1, $f]) if (in_array($f[$tag], $s['tags'][$tag] ?? [], true)) $out[] = [$h1, "/scholarships/$hub/$slug"];
    if (!$s['essay_required']) array_unshift($out, [CATEGORIES['no-essay'][0], '/scholarships/category/no-essay']);
    if ($s['deadline'] && days_until($s['deadline']) >= 0) { $m = strtolower(date('F', strtotime($s['deadline']))); if (strtotime($s['deadline']) < strtotime('+11 months')) $out[] = [hub_items('deadline')[$m][1], "/scholarships/deadline/$m"]; }
    return array_slice($out, 0, 14);
}

foreach (HUBS as $hub => $_) {
    route('GET', "/scholarships/by-$hub", fn() => hub_page($hub));
    route('GET', "/scholarships/$hub/{slug}", fn($slug) => landing_page($hub, $slug));
}