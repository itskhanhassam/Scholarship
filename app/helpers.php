<?php
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return config('currency') . number_format((int) $n); }
function plural(int $n, string $one, ?string $many = null): string { return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?? $one . 's')); }
function nice_date(?string $d): string { return $d ? date('F j, Y', strtotime($d)) : ''; }
function days_until(string $d): int { return (int) (new DateTime('today'))->diff(new DateTime(substr($d, 0, 10)))->format('%r%a'); }
function slugify(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(preg_replace('/[\'’"]/u', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s))), '-') ?: 'item'; }
function input(string $k, int $max = 5000): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function is_web_url(string $u): bool { return (bool) filter_var($u, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $u); }
function word_count(string $s): int { return count(preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY)); }
function query_with(array $changes): string { return '?' . http_build_query(array_filter(array_merge($_GET, $changes), fn($v) => $v !== '' && $v !== null)); }

/** **bold** and [text](https://... or /page) inside a line. Everything else is escaped. */
function rich_line(string $s): string
{
    $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($s));
    return preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/(?!\/))[^\s)]+)\)/u', fn($m) => '<a href="' . $m[2] . '"' . ($m[2][0] === '/' ? '' : ' rel="noopener" target="_blank"') . '>' . $m[1] . '</a>', $s);
}
/** The "## " headings of a text, for a table of contents. */
function headings(?string $text): array { preg_match_all('/^## (.+)$/m', str_replace("\r", '', (string) $text), $m); return $m[1]; }
/** "Q: ..." and "A: ..." lines from an admin box. */
function parse_faq(?string $text): array
{
    preg_match_all('/^Q:\s*(.+?)\s*\nA:\s*(.+?)(?=\n\s*Q:|\z)/ms', str_replace("\r", '', (string) $text), $m, PREG_SET_ORDER);
    return array_map(fn($x) => [trim($x[1]), trim($x[2])], $m);
}
/** Plain text with "## heading", "### small heading", "- list" and "1. list" blocks, made safe for HTML. */
function rich(?string $text): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim((string) $text), -1, PREG_SPLIT_NO_EMPTY) as $block) {
        if (str_starts_with($block, '## ')) $out .= '<h2 id="' . slugify(substr($block, 3)) . '">' . e(substr($block, 3)) . '</h2>';
        elseif (str_starts_with($block, '### ')) $out .= '<h3>' . e(substr($block, 4)) . '</h3>';
        elseif (preg_match('/^\d+\. /', $block)) $out .= '<ol>' . implode('', array_map(fn($l) => '<li>' . rich_line(preg_replace('/^\d+\. /', '', $l)) . '</li>', preg_split('/\R/', $block))) . '</ol>';
        elseif (str_starts_with($block, '- ')) $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . rich_line(preg_replace('/^- /', '', $l)) . '</li>', preg_split('/\R/', $block))) . '</ul>';
        else $out .= '<p>' . nl2br(rich_line($block)) . '</p>';
    }
    return $out;
}

function options(array $list, $selected, ?string $empty = null): string
{
    $h = $empty === null ? '' : '<option value="">' . e($empty) . '</option>';
    foreach ($list as $k => $label) {
        $value = is_int($k) ? $label : $k;
        $h .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h;
}

const ICONS = ['home' => 'M4 11 12 4l8 7v9h-5v-6H9v6H4Z', 'save' => 'M6 4h12v16l-6-4-6 4Z', 'arrow' => 'M5 12h14m-6-6 6 6-6 6', 'check' => 'm5 12 5 5 9-10', 'search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14Zm5 12 4 4', 'star' => 'm12 4 2.400 5 5.600.7-4.100 3.800 1.100 5.500-5-2.700-5 2.700 1.100-5.500L4 9.700 9.600 9Z',
    'pin' => 'M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Zm0-9a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z', 'people' => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-6 8c0-3 3-5 6-5s6 2 6 5m0-14a3 3 0 0 1 0 6m3 8c0-2-1-4-3-5', 'building' => 'M4 20h16M6 20V10m4 10V10m4 10V10m4 10V10M3 10l9-6 9 6Z',
    'cap' => 'm2 9 10-5 10 5-10 5Zm4 2v5c3 3 9 3 12 0v-5', 'pen' => 'm4 20 1-5L16 4l4 4L9 19Z', 'clock' => 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16Zm0 4v4l3 2', 'calendar' => 'M5 6h14v14H5Zm0 5h14M9 3v4m6-4v4', 'book' => 'M5 4h13v16H7a2 2 0 0 1-2-2Zm0 14a2 2 0 0 1 2-2h11', 'bolt' => 'M13 3 5 14h6l-1 7 8-11h-6Z'];
function icon(string $n): string { return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ICONS[$n] . '"/></svg>'; }

/** Photo for a listing: the one set in the admin, else a stock photo that stays the same for that listing. */
function photo(array $x): string
{
    $set = (string) ($x['image'] ?? '');
    if (is_web_url($set) || preg_match('#^/(?!/)#', $set)) return $set;
    $tags = $x['tags'] ?? [];
    $pool = match (true) {
        isset($x['topic']) => ['Scholarships' => ['research', 'steps', 'browsing', 'planner'], 'College admissions' => ['campus', 'library', 'town', 'classroom'], 'Financial aid' => ['desk', 'home-office', 'typing', 'notes'], 'Student loans' => ['laptop', 'cafe', 'tablet']][$x['topic']] ?? ['desk'],
        !isset($x['provider']) => ['campus', 'town'],
        // Nobody in a stock photo should be presented as a member of a group.
        !empty($tags['background']) => ['desk', 'laptop', 'planner', 'writing', 'campus', 'town', 'tablet', 'calendar'],
        in_array('Health & Nursing', $tags['major'] ?? [], true) => ['team'],
        (int) $x['essay_required'] === 1 => ['essay', 'writing', 'notes', 'homework', 'library', 'research'],
        default => ['campus-smile', 'outdoors', 'headphones', 'steps', 'graduates', 'cafe', 'classroom', 'student', 'study-pair', 'browsing', 'campus', 'typing'],
    };
    return '/assets/photos/' . $pool[(isset($x['topic']) ? (int) $x['id'] : crc32($x['slug'])) % count($pool)] . '.webp';
}
/** True on your own computer (php -S), false on real hosting. */
function is_local(): bool { return PHP_SAPI === 'cli-server' && !defined('ON_VERCEL'); }

/** Address of a file in public/assets that changes with its content, so browsers never keep an old copy (file dates are fixed on Vercel). */
function asset(string $file): string { return "/assets/$file?v=" . substr(md5_file(__DIR__ . "/../public/assets/$file"), 0, 10); }

function partial(string $view, array $data = []): void { extract($data, EXTR_SKIP); require __DIR__ . "/views/$view.php"; }
function render(string $view, array $data = []): void
{
    $data += ['title' => config('site_name'), 'description' => config('tagline') . '. Search by grade level, state and major, free and without an account.', 'noindex' => false, 'crumbs' => [], 'schema' => [], 'faqs' => [], 'article' => null];
    ob_start();
    partial($view, $data);
    partial('layout', $data + ['content' => ob_get_clean()]);
}
function not_found(): never { http_response_code(404); render('message', ['title' => 'Page not found', 'text' => 'This page may have moved, or the scholarship may have been taken down.', 'noindex' => true]); exit; }
function redirect(string $to): never { header("Location: $to", true, 303); exit; }
/** Only allow going back to a page on this site. */
function safe_path($p): string { return is_string($p) && preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $p) ? $p : '/dashboard'; }
function moved(string $to): never { header("Location: $to", true, 301); exit; }
function flash(?string $msg = null): ?string
{
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}

function csrf(): string { $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); return '<input type="hidden" name="_token" value="' . $_SESSION['csrf'] . '">'; }
function check_csrf(): void
{
    if (!is_string($_POST['_token'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['_token']) || empty($_SESSION['csrf'])) {
        http_response_code(419);
        render('message', ['title' => 'This form expired', 'text' => 'Go back, refresh the page and send the form again.', 'noindex' => true]);
        exit;
    }
}

function route(string $method, string $pattern, callable $handler): void { $GLOBALS['routes'][] = [$method, $pattern, $handler]; }
function dispatch(string $method, string $path): void
{
    if ($method === 'HEAD') $method = 'GET';
    if ($path !== '/' && str_ends_with($path, '/')) { moved('/' . trim($path, '/') . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING'])); }
    if ($method === 'POST' && config('demo')) {
        http_response_code(503);
        render('message', ['title' => 'This is a demo', 'text' => 'Accounts and forms are switched off here, so nothing was sent or saved. Searching works as usual.', 'noindex' => true]);
        return;
    }
    if ($method === 'POST') check_csrf();
    foreach ($GLOBALS['routes'] as [$m, $pattern, $handler]) {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '([a-z0-9-]+)', $pattern) . '$#D';
        if ($m === $method && preg_match($regex, $path, $match)) { $handler(...array_slice($match, 1)); return; }
    }
    not_found();
}
