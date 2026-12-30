<?php
const PER_PAGE = 12;

const MULTI = ['level' => LEVELS, 'major' => MAJORS, 'state' => STATES, 'background' => BACKGROUNDS];
/** Keep only filter values we know. With $many, the four lists accept several values and come back joined by "|". */
function clean_filters(array $in, bool $many = false): array
{
    $s = fn($k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
    $pick = fn($k, $list) => in_array($s($k), $list, true) ? $s($k) : '';
    $list = fn($k) => $many ? implode('|', array_intersect(MULTI[$k], is_array($in[$k] ?? null) ? $in[$k] : explode('|', $s($k)))) : $pick($k, MULTI[$k]);
    $num = fn($k) => preg_match('/^[1-9]\d{0,6}$/D', $s($k)) ? $s($k) : '';
    return [
        'q' => mb_substr($s('q'), 0, 80),
        'level' => $list('level'), 'major' => $list('major'), 'state' => $list('state'), 'background' => $list('background'),
        'min' => $num('min'), 'max' => $num('max'), 'due' => $pick('due', ['7', '30', '90']), 'month' => $pick('month', array_map('strval', range(1, 12))), 'essay' => $pick('essay', ['no', 'yes']),
        'only' => $pick('only', ['1']), 'open' => $pick('open', ['1']), 'verified' => $pick('verified', ['1']),
        'sort' => $pick('sort', array_keys(SORTS)) ?: 'relevant',
    ];
}
/** Address of a search. Empty filters and the default order are left out. */
function search_url(array $f): string
{
    if (($f['sort'] ?? '') === 'relevant') unset($f['sort']);
    $f = array_filter($f, fn($v) => is_string($v) && $v !== '');
    return '/scholarships' . ($f ? '?' . http_build_query($f) : '');
}
/** Every active filter as [label, address without it]. */
function active_filters(array $f): array
{
    $out = [];
    if ($f['q'] !== '') $out[] = ['“' . $f['q'] . '”', search_url(['q' => ''] + $f)];
    foreach (MULTI as $k => $_) foreach ($all = array_filter(explode('|', $f[$k])) as $v) $out[] = [$v, search_url([$k => implode('|', array_diff($all, [$v]))] + $f)];
    $say = ['min' => fn($v) => money($v) . ' or more', 'max' => fn($v) => 'Up to ' . money($v), 'due' => fn($v) => "Due in $v days", 'month' => fn($v) => 'Due in ' . array_values(hub_items('deadline'))[$v - 1][0], 'essay' => fn($v) => $v === 'no' ? 'No essay' : 'Essay required',
        'only' => fn($v) => 'Only awards for my group', 'open' => fn($v) => 'Open now', 'verified' => fn($v) => 'Verified'];
    foreach ($say as $k => $fn) if ($f[$k] !== '') $out[] = [$fn($f[$k]), search_url([$k => ''] + $f)];
    return $out;
}
/** How many results each option would give, keeping every other filter: ['level' => ['High School Senior' => 12, ...], ...] */
function facet_counts(array $f): array
{
    $out = [];
    foreach (MULTI as $type => $list) {
        [$w, $p] = scholarship_where([$type => ''] + $f);
        $by = array_column(rows("SELECT t.value, COUNT(*) AS n FROM scholarship_tags t JOIN scholarships s ON s.id = t.scholarship_id WHERE t.type = '$type' AND $w GROUP BY t.value", $p), 'n', 'value');
        $all = $type === 'background' || $f['only'] !== '' ? 0 : (int) val("SELECT COUNT(*) FROM scholarships s WHERE $w AND NOT EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = '$type')", $p);
        foreach ($list as $v) $out[$type][$v] = $all + (int) ($by[$v] ?? 0);
    }
    foreach (['due' => ['', '7', '30', '90'], 'essay' => ['', 'no', 'yes'], 'open' => ['1'], 'verified' => ['1']] as $k => $list) foreach ($list as $v) $out[$k][$v] = count_scholarships(($k === 'due' ? ['month' => ''] : []) + [$k => $v] + $f);
    return $out;
}
/** A scholarship with no tag of a type is open to everyone, so it matches any choice. */
function scholarship_where(array $f): array
{
    $today = date('Y-m-d');
    $w = ['s.published = 1', '(s.deadline IS NULL OR s.deadline >= ?)'];
    $p = [$today];
    if (($f['q'] ?? '') !== '') {
        // Every word has to appear somewhere: title, provider, summary or a tag. "scholarship" itself says nothing here.
        $words = array_diff(array_slice(preg_split('/\s+/u', mb_strtolower($f['q'])), 0, 8), ['scholarship', 'scholarships', 'for', 'in', 'and', 'the', '']);
        foreach ($words as $word) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';
            $w[] = "(s.title LIKE ? ESCAPE '!' OR s.provider LIKE ? ESCAPE '!' OR s.summary LIKE ? ESCAPE '!'
                OR EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.value LIKE ? ESCAPE '!'))";
            array_push($p, $like, $like, $like, $like);
        }
    }
foreach (MULTI as $type => $_) {
        $values = array_filter(explode('|', $f[$type] ?? ''));
        if (!$values) continue;
        $has = "EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = '$type' AND t.value IN (" . implode(',', array_fill(0, count($values), '?')) . '))';
        // Awards for a background are always asked for by name; "only" does the same for the other lists.
        $w[] = $type === 'background' || !empty($f['only']) ? $has : "($has OR NOT EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = '$type'))";
        array_push($p, ...$values);
    }
    // Used for account matches: hide awards reserved for a group the student did not list.
    if (isset($f['backgrounds'])) {
        $none = "NOT EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = 'background')";
        if ($f['backgrounds']) {
            $marks = implode(',', array_fill(0, count($f['backgrounds']), '?'));
            $w[] = "($none OR EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = 'background' AND t.value IN ($marks)))";
            array_push($p, ...$f['backgrounds']);
        } else $w[] = $none;
    }
    if (($f['essay'] ?? '') !== '') $w[] = 's.essay_required = ' . ($f['essay'] === 'yes' ? 1 : 0);
    if (($f['due'] ?? '') !== '') { $w[] = 's.deadline <= ?'; $p[] = date('Y-m-d', strtotime('+' . (int) $f['due'] . ' days')); }
    if (($f['min'] ?? '') !== '') { $w[] = 's.amount >= ?'; $p[] = (int) $f['min']; }
    if (($f['max'] ?? '') !== '') { $w[] = 's.amount BETWEEN 1 AND ?'; $p[] = (int) $f['max']; }
    if (!empty($f['open'])) { $w[] = '(s.open_date IS NULL OR s.open_date <= ?)'; $p[] = $today; }
    if (!empty($f['verified'])) $w[] = 's.verified = 1';
    if ($m = (int) ($f['month'] ?? 0)) { $a = mktime(0, 0, 0, $m, 1, month_year($m)); $w[] = 's.deadline BETWEEN ? AND ?'; array_push($p, date('Y-m-d', $a), date('Y-m-t', $a)); }
    if (!empty($f['real'])) $w[] = 's.is_sample = 0';
    return [implode(' AND ', $w), $p];
}

function count_scholarships(array $f): int
{
    [$w, $p] = scholarship_where($f);
    return (int) val("SELECT COUNT(*) FROM scholarships s WHERE $w", $p);
}

function find_scholarships(array $f, int $limit = PER_PAGE, int $offset = 0): array
{
    [$w, $p] = scholarship_where($f);
    $nulls = 's.deadline IS NULL';
    $order = [
        'relevant' => "s.is_sample, s.featured DESC, $nulls, s.deadline", 'soon' => "$nulls, s.deadline", 'later' => "$nulls, s.deadline DESC",
        'high' => 's.amount DESC', 'low' => 's.amount',
    ][$f['sort'] ?? 'relevant'];
    if (isset($f['prefer'])) { // awards aimed at this group come before the ones open to everyone
        $order = '(CASE WHEN EXISTS (SELECT 1 FROM scholarship_tags t WHERE t.scholarship_id = s.id AND t.type = ? AND t.value = ?) THEN 0 ELSE 1 END), ' . $order;
        array_push($p, ...$f['prefer']);
    }
    return with_tags(rows("SELECT s.* FROM scholarships s WHERE $w ORDER BY $order, s.id LIMIT $limit OFFSET $offset", $p));
}

function with_tags(array $list): array
{
    if (!$list) return [];
    $ids = array_column($list, 'id');
    $tags = [];
    foreach (rows('SELECT * FROM scholarship_tags WHERE scholarship_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $t) $tags[$t['scholarship_id']][$t['type']][] = $t['value'];
    foreach ($list as &$s) $s['tags'] = $tags[$s['id']] ?? [];
    return $list;
}

function profile_filters(array $u): array
{
    return ['level' => $u['level'], 'major' => $u['major'], 'state' => $u['state'], 'backgrounds' => json_decode($u['backgrounds'] ?: '[]', true), 'sort' => 'soon'];
}

function levels_label(array $s): string
{
    $have = $s['tags']['level'] ?? [];
    if (!$have || count($have) === count(LEVELS)) return 'All grade levels';
    $have = array_values(array_intersect(LEVELS, $have));
    $hs = array_slice(LEVELS, 0, 4); $col = array_slice(LEVELS, 4, 4);
    $out = [];
    if (!array_diff($hs, $have)) { $out[] = 'High school students'; $have = array_diff($have, $hs); }
    if (!array_diff($col, $have)) { $out[] = 'College students'; $have = array_diff($have, $col); }
    return implode(', ', [...$out, ...$have]);
}
function amount_label(array $s): string { return $s['amount_note'] ?: ($s['amount'] ? money($s['amount']) : 'Amount varies'); }
/** essay_required: 0 no, 1 yes, 2 the provider does not say. Never show 2 as "No essay". */
function essay_label(array $s): string { return [0 => 'No essay', 1 => $s['essay_words'] ? 'Essay, up to ' . (int) $s['essay_words'] . ' words' : 'Essay', 2 => 'Check essay rules'][(int) $s['essay_required']] ?? 'Essay'; }
/** Google title: name, amount and deadline, dropping the amount and then the deadline when it would be cut off. */
function listing_title(array $s): string
{
    $due = $s['deadline'] ? (days_until($s['deadline']) < 0 ? 'closed' : 'due ' . date('M j, Y', strtotime($s['deadline']))) : '';
    foreach ([implode(', ', array_filter([amount_label($s), $due])), $due] as $x) if ($x && mb_strlen($s['title'] . $x) <= 67) return $s['title'] . " ($x)";
    return $s['title'];
}
function is_open(array $s): bool { return (!$s['deadline'] || days_until($s['deadline']) >= 0) && (!$s['open_date'] || days_until($s['open_date']) <= 0); }
function saved_ids(): array { static $ids; return $ids ??= user() ? array_column(rows('SELECT scholarship_id FROM saved WHERE user_id = ?', [user()['id']]), 'scholarship_id') : []; }
