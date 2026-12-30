<?php
const HOME_FAQ = [
    ['Is it free to search and apply?', 'Yes. Students never pay to search, save or apply, and we do not list awards that charge an application fee.'],
    ['Do I need an account?', 'No. You can search and read every listing without one. An account keeps your saved awards and matches in one place.'],
    ['What happens to awards that have closed?', 'They leave the search results the day after their deadline, so everything you find there is still open.'],
    ['What does the Verified mark mean?', 'Someone on our team confirmed the amount, deadline and rules with the provider.'],
    ['When should I start applying?', 'Junior year of high school is a good time, but there are awards for every stage, including graduate school. New deadlines come up every month.'],
];
route('GET', '/', function () {
    render('home', [
        'title' => 'Find Scholarships by Grade, State and Major | ' . config('site_name'),
        'description' => 'Search open scholarships by grade level, state, major and deadline. Free for students, no account needed, and every award shows its deadline first.',
        'faqs' => HOME_FAQ,
        'total' => count_scholarships([]),
        // Real awards first; samples only fill the page while there are too few.
        'featured' => count($real = find_scholarships(['real' => true], 3)) === 3 ? $real : find_scholarships([], 3),
        'providers' => array_column(rows('SELECT provider, MAX(amount) AS top FROM scholarships WHERE published = 1 AND is_sample = 0 AND (deadline IS NULL OR deadline >= ?) GROUP BY provider ORDER BY top DESC LIMIT 6', [date('Y-m-d')]), 'provider'),
        'colleges' => rows('SELECT * FROM colleges WHERE published = 1 ORDER BY is_sample, name LIMIT 8'),
        'guides' => rows('SELECT * FROM guides WHERE published = 1 ORDER BY updated_at DESC, id LIMIT 8'),
        'winners' => rows('SELECT * FROM winners WHERE published = 1 ORDER BY id DESC LIMIT 3'),
    ]);
});

// Lets a phone add the site to its home screen like an app.
route('GET', '/manifest.json', function () {
    header('Content-Type: application/manifest+json');
    echo json_encode(['name' => config('site_name'), 'short_name' => config('site_name'), 'start_url' => '/', 'scope' => '/', 'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#ffffff',
        'icons' => [['src' => '/assets/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml'], ['src' => '/assets/logo.png', 'sizes' => '512x512', 'type' => 'image/png']]], JSON_UNESCAPED_SLASHES);
});

function listing(array $f, array $extra): void
{
    $total = count_scholarships($f);
    $pages = max(1, (int) ceil($total / PER_PAGE));
    $page = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
    $list = find_scholarships($f, PER_PAGE, ($page - 1) * PER_PAGE);
    if ($page > 1) { $extra['title'] .= ", page $page"; $extra['faqs'] = []; $extra['body'] = ''; }
    render('scholarships', $extra + ['f' => $f, 'total' => $total, 'pages' => $pages, 'page' => $page, 'list' => $list, 'counts' => facet_counts($f), 'schema' => $list ? [list_schema($extra['h1'], $list)] : [],
        'landing' => false, 'body' => '', 'related' => [], 'related_title' => '']);
}
route('GET', '/scholarships', fn() => listing(clean_filters($_GET, true), ['h1' => 'Search scholarships', 'title' => 'Scholarship Search: Filter by Amount, Deadline and Major',
    'description' => 'Search every open scholarship and filter by grade level, state, major, amount, deadline and essay. Free, no account needed.', 'intro' => 'Filter by where you are in school, where you live and what you study.',
    'crumbs' => [['Scholarships', '/scholarships']], 'noindex' => count(array_filter(array_diff_key($_GET, ['page' => 1]))) > 0]));
route('GET', '/scholarships/category/{slug}', function ($slug) {
    if (isset(MOVED[$slug])) moved('/scholarships/' . MOVED[$slug]);
    if (!isset(CATEGORIES[$slug])) not_found();
    [$title, $intro, $preset] = CATEGORIES[$slug];
    if (is_string($_GET['sort'] ?? null) && isset(SORTS[$_GET['sort']])) $preset['sort'] = $_GET['sort'];
    $f = clean_filters($preset); $total = count_scholarships($f); $path = "/scholarships/category/$slug"; $t = landing_text($path); $h1 = $t['title'] ?: $title;
    listing($f, ['h1' => $h1, 'title' => $t['seo_title'] ?: $h1 . ($total ? ": $total open in " . date('F Y') : ''), 'intro' => $t['intro'] ?: $intro,
        'description' => $t['seo_description'] ?: "$intro Compare $total open awards by amount and deadline. Free, no account needed.", 'landing' => true, 'body' => $t['body'],
        'faqs' => parse_faq($t['faq']) ?: listing_faqs($h1, $f, $total), 'crumbs' => [['Scholarships', '/scholarships'], [$title, $path]],
        'related' => array_map(fn($k, $c) => [$c[0], "/scholarships/category/$k"], array_keys(CATEGORIES), CATEGORIES), 'related_title' => 'More ways to search',
        'noindex' => !worth_indexing(count_scholarships($f + ['real' => true]))]);
});
route('GET', '/api/count', function () { header('Content-Type: application/json'); echo json_encode(['count' => count_scholarships(clean_filters($_GET, true))]); });
route('GET', '/api/suggest', function () {
    header('Content-Type: application/json'); $q = clean_filters($_GET)['q']; $out = [];
    if (mb_strlen($q) >= 2) {
        foreach (find_scholarships(['q' => $q, 'sort' => 'soon'], 6) as $s) $out[] = $s['title'];
        foreach ([...MAJORS, ...STATES, ...BACKGROUNDS] as $v) if (mb_stripos($v, $q) !== false) $out[] = $v;
    }
    echo json_encode(array_slice(array_values(array_unique($out)), 0, 10));
});

function scholarship_by_slug(string $slug): array
{
    $s = row('SELECT * FROM scholarships WHERE slug = ? AND published = 1', [$slug]) ?? not_found();
    return with_tags([$s])[0];
}
route('GET', '/scholarships/{slug}', function ($slug) {
    $s = scholarship_by_slug($slug);
    $f = ['level' => $s['tags']['level'][0] ?? '', 'major' => $s['tags']['major'][0] ?? '', 'sort' => 'relevant'];
    render('scholarship', [
        's' => $s, 'title' => $s['seo_title'] ?: listing_title($s),
        'description' => $s['seo_description'] ?: rtrim($s['summary'], '.') . '. ' . amount_label($s) . ' from ' . $s['provider'] . ($s['deadline'] ? ', deadline ' . nice_date($s['deadline']) : ', always open') . '. See who can apply and how.',
        'crumbs' => [['Scholarships', '/scholarships'], [$s['title'], '/scholarships/' . $slug]], 'schema' => [scholarship_schema($s)], 'faqs' => scholarship_faqs($s), 'links' => tag_links($s),
        'noindex' => (bool) $s['is_sample'],
        'similar' => array_slice(array_filter(find_scholarships($f, 4), fn($x) => $x['id'] !== $s['id']), 0, 3),
        'applied' => user() ? row('SELECT * FROM applications WHERE user_id = ? AND scholarship_id = ?', [user()['id'], $s['id']]) : null,
    ]);
});
/** Straight answers from the listing's own fields. */
function scholarship_faqs(array $s): array
{
    $late = $s['deadline'] && days_until($s['deadline']) < 0;
    return [
        ['When is the deadline?', $s['deadline'] ? ($late ? 'It closed on ' : 'Applications close on ') . nice_date($s['deadline']) . '.' : 'There is no fixed deadline. Applications are accepted all year.'],
        ['How much is it worth?', amount_label($s) . ($s['awards'] > 1 ? ', with ' . number_format((int) $s['awards']) . ' awards available.' : ($s['awards'] ? ', with one award available.' : '. The number of awards is not listed.'))],
        ['Who can apply?', levels_label($s) . (empty($s['tags']['major']) ? ', any field of study' : ', studying ' . implode(', ', $s['tags']['major'])) . (empty($s['tags']['state']) ? ', in every state' : ', in ' . implode(', ', $s['tags']['state'])) . (empty($s['tags']['background']) ? '.' : '. Reserved for: ' . implode(', ', $s['tags']['background']) . '.')],
        ['Do I need to write an essay?', (int) $s['essay_required'] === 2 ? 'The provider’s page does not say clearly. Check the application before you start.' : ($s['essay_required'] ? 'Yes' . ($s['essay_words'] ? ', up to ' . number_format((int) $s['essay_words']) . ' words.' : '.') : 'No, this award does not ask for an essay.')],
    ];
}
route('GET', '/scholarships/{slug}/calendar', function ($slug) {
    $s = scholarship_by_slug($slug); if (!$s['deadline']) not_found();
    $esc = fn($v) => addcslashes(str_replace(["\r", "\n"], ' ', $v), ',;\\'); $d = strtotime($s['deadline']);
    header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $slug . '.ics"'); header('X-Robots-Tag: noindex');
    echo implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . $esc(config('site_name')) . '//EN', 'BEGIN:VEVENT', "UID:$slug@" . parse_url(config('site_url'), PHP_URL_HOST), 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
        'DTSTART;VALUE=DATE:' . date('Ymd', $d), 'DTEND;VALUE=DATE:' . date('Ymd', strtotime('+1 day', $d)), 'SUMMARY:' . $esc('Deadline: ' . $s['title']), 'URL:' . url("/scholarships/$slug"),
        'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:Scholarship due in 7 days', 'TRIGGER:-P7D', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR', '']);
});
// Outside applications go through here so you can count clicks (needed for sponsored listings).
route('GET', '/go/{slug}', function ($slug) {
    $s = scholarship_by_slug($slug);
    if (!is_web_url($s['apply_url']) || !is_open($s)) redirect('/scholarships/' . $slug);
    q('UPDATE scholarships SET clicks = clicks + 1 WHERE id = ?', [$s['id']]);
    header('X-Robots-Tag: noindex'); header('Location: ' . $s['apply_url'], true, 302);
});
route('GET', '/apply/{slug}', function ($slug) {
    $s = scholarship_by_slug($slug); $u = require_user();
    if ($s['apply_url'] || !is_open($s) || row('SELECT id FROM applications WHERE user_id = ? AND scholarship_id = ?', [$u['id'], $s['id']])) redirect('/scholarships/' . $slug);
    render('apply', ['s' => $s, 'title' => 'Apply: ' . $s['title'], 'errors' => [], 'essay' => '', 'noindex' => true]);
});
route('POST', '/apply/{slug}', function ($slug) {
    $s = scholarship_by_slug($slug); $u = require_user();
    if ($s['apply_url'] || !is_open($s) || row('SELECT id FROM applications WHERE user_id = ? AND scholarship_id = ?', [$u['id'], $s['id']])) redirect('/scholarships/' . $slug);
    $essay = input('essay', 20000); $err = [];
    if ((int) $s['essay_required'] === 1 && $essay === '') $err[] = 'Write your essay before submitting.';
    if ($s['essay_words'] && word_count($essay) > $s['essay_words']) $err[] = 'Your essay is ' . word_count($essay) . ' words. The limit is ' . $s['essay_words'] . '.';
    if (empty($_POST['confirm'])) $err[] = 'Confirm that you meet the eligibility rules.';
    if ($err) { render('apply', ['s' => $s, 'title' => 'Apply: ' . $s['title'], 'errors' => $err, 'essay' => $essay, 'noindex' => true]); return; }
    insert('applications', ['user_id' => $u['id'], 'scholarship_id' => $s['id'], 'essay' => $essay, 'created_at' => now()]);
    flash('Application submitted.'); redirect('/dashboard');
});
route('POST', '/save/{slug}', function ($slug) {
    $s = scholarship_by_slug($slug);
    if (!user()) redirect('/login?next=' . rawurlencode('/scholarships/' . $slug));
    $key = [user()['id'], $s['id']];
    if (!q('DELETE FROM saved WHERE user_id = ? AND scholarship_id = ?', $key)->rowCount()) insert('saved', ['user_id' => $key[0], 'scholarship_id' => $key[1]]);
    redirect(safe_path($_POST['back'] ?? '/dashboard'));
});

const COLLEGE_SORTS = ['name' => ['Name', 'name'], 'net' => ['Lowest price after aid', 'tuition + housing + books - average_aid, name'], 'aid' => ['Most aid', 'average_aid DESC, name'], 'size' => ['Most students', 'students DESC, name']];
route('GET', '/colleges', function () {
    $sort = is_string($_GET['order'] ?? null) && isset(COLLEGE_SORTS[$_GET['order']]) ? $_GET['order'] : 'name';
    $f = clean_filters($_GET);
    $w = 'published = 1'; $p = [];
    if ($f['q'] !== '') { $w .= ' AND name LIKE ?'; $p[] = '%' . $f['q'] . '%'; }
    if ($f['state'] !== '') { $w .= ' AND state = ?'; $p[] = $f['state']; }
    $list = rows("SELECT * FROM colleges WHERE $w ORDER BY is_sample, " . COLLEGE_SORTS[$sort][1] . ' LIMIT 1000', $p);
    render('colleges', ['h1' => 'Colleges and what they cost', 'title' => 'College Costs Compared: Sticker Price, Aid and Net Price', 'description' => 'Compare colleges by sticker price, average financial aid and what students actually pay for one year.',
        'f' => $f, 'order' => $sort, 'list' => $list, 'crumbs' => [['Colleges', '/colleges']], 'schema' => $list ? [list_schema('Colleges', $list, '/colleges/')] : [], 'noindex' => count(array_filter($_GET)) > 0]);
});
route('GET', '/colleges/{slug}', function ($slug) {
    $c = row('SELECT * FROM colleges WHERE slug = ? AND published = 1', [$slug]) ?? not_found();
    render('college', ['c' => $c, 'title' => $c['seo_title'] ?: $c['name'] . ': Cost, Financial Aid and Net Price', 'crumbs' => [['Colleges', '/colleges'], [$c['name'], '/colleges/' . $slug]], 'schema' => [college_schema($c)],
        'description' => $c['seo_description'] ?: "{$c['name']} in {$c['city']}, {$c['state']} costs " . money($c['tuition'] + $c['housing'] + $c['books']) . ' a year before aid. Average aid is ' . money($c['average_aid']) . '. See the full breakdown.',
         'noindex' => (bool) $c['is_sample'], 'local' => find_scholarships(['state' => $c['state'], 'sort' => 'soon'], 3)]);
});
function guides_page(string $topic): void
{
    $path = $topic ? '/guides/topic/' . slugify($topic) : '/guides';
    $list = rows('SELECT * FROM guides WHERE published = 1' . ($topic ? ' AND topic = ?' : '') . ' ORDER BY updated_at DESC, id', $topic ? [$topic] : []);
    render('guides', ['h1' => $topic ? "$topic guides" : 'Guides', 'title' => $topic ? "$topic Guides: Plain Answers for Students" : 'Guides to Scholarships, Admissions and Financial Aid', 'topic' => $topic, 'list' => $list, 'noindex' => !$list,
        'description' => ($topic ? "$topic explained" : 'Scholarships, college admissions, financial aid and student loans explained') . ' step by step, in plain language, for students and families.',
        'crumbs' => $topic ? [['Guides', '/guides'], [$topic, $path]] : [['Guides', '/guides']], 'schema' => $list ? [list_schema('Guides', $list, '/guides/')] : []]);
}
route('GET', '/guides', function () { if (in_array($_GET['topic'] ?? '', GUIDE_TOPICS, true)) moved('/guides/topic/' . slugify($_GET['topic'])); guides_page(''); });
route('GET', '/guides/topic/{slug}', function ($slug) { foreach (GUIDE_TOPICS as $t) if (slugify($t) === $slug) { guides_page($t); return; } not_found(); });
route('GET', '/guides/{slug}', function ($slug) {
    $g = row('SELECT * FROM guides WHERE slug = ? AND published = 1', [$slug]) ?? not_found();
    render('guide', ['g' => $g, 'title' => $g['seo_title'] ?: $g['title'], 'description' => $g['seo_description'] ?: $g['summary'], 'faqs' => parse_faq($g['faq']), 'schema' => [article_schema($g)], 'article' => $g,
        'crumbs' => [['Guides', '/guides'], [$g['topic'], '/guides/topic/' . slugify($g['topic'])], [$g['title'], "/guides/$slug"]],
        'more' => rows('SELECT * FROM guides WHERE published = 1 AND id <> ? ORDER BY (topic = ?) DESC, id LIMIT 3', [$g['id'], $g['topic']]), 'soon' => find_scholarships(['sort' => 'soon'], 3)]);
});
route('GET', '/winners', fn() => render('winners', ['title' => 'Scholarship winners', 'list' => rows('SELECT * FROM winners WHERE published = 1 ORDER BY id DESC')]));

route('GET', '/register', fn() => user() ? redirect('/dashboard') : render('register', ['title' => 'Create your free account', 'errors' => [], 'noindex' => true]));
route('POST', '/register', function () {
    $name = input('name', 120); $email = strtolower(input('email', 190)); $pass = (string) (is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
    if ($err = account_errors($name, $email, $pass)) { render('register', ['title' => 'Create your free account', 'errors' => $err, 'noindex' => true]); return; }
    sign_in(insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'level' => clean_filters($_POST)['level'], 'created_at' => now()]));
    flash('Account created. Complete your profile to see your matches.'); redirect('/profile');
});
route('GET', '/login', fn() => user() ? redirect('/dashboard') : render('login', ['title' => 'Log in', 'errors' => [], 'next' => safe_path($_GET['next'] ?? null), 'noindex' => true]));
route('POST', '/login', function () {
    $email = strtolower(input('email', 190)); $next = safe_path($_POST['next'] ?? null);
    $fail = fn($m) => render('login', ['title' => 'Log in', 'errors' => [$m], 'next' => $next, 'noindex' => true]);
    if (too_many_attempts($email)) { $fail('Too many attempts. Wait 15 minutes and try again.'); return; }
    $u = row('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$u || !is_string($_POST['password'] ?? null) || !password_verify($_POST['password'], $u['password_hash'])) {
        insert('login_attempts', ['ip' => $_SERVER['REMOTE_ADDR'], 'email' => $email, 'attempted_at' => now()]);
        $fail('That email and password do not match an account.'); return;
    }
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    sign_in((int) $u['id']); redirect($next);
});
route('POST', '/logout', function () { $_SESSION = []; session_regenerate_id(true); redirect('/'); });

route('GET', '/dashboard', function () {
    $u = require_user(); $f = profile_filters($u);
    render('dashboard', ['title' => 'Your scholarships', 'u' => $u, 'noindex' => true, 'match_total' => count_scholarships($f), 'matches' => find_scholarships($f, 10),
        'saved' => with_tags(rows('SELECT s.* FROM scholarships s JOIN saved v ON v.scholarship_id = s.id WHERE v.user_id = ? AND s.published = 1 ORDER BY s.deadline IS NULL, s.deadline', [$u['id']])),
        'applications' => rows('SELECT a.*, s.title, s.slug FROM applications a JOIN scholarships s ON s.id = a.scholarship_id WHERE a.user_id = ? ORDER BY a.id DESC', [$u['id']])]);
});
route('GET', '/profile', fn() => render('profile', ['u' => require_user(), 'title' => 'Your profile', 'noindex' => true]));
route('POST', '/profile', function () {
    $u = require_user(); $f = clean_filters($_POST);
    $bg = array_values(array_intersect(BACKGROUNDS, is_array($_POST['backgrounds'] ?? null) ? $_POST['backgrounds'] : []));
    update('users', (int) $u['id'], ['name' => input('name', 120) ?: $u['name'], 'level' => $f['level'], 'major' => $f['major'], 'state' => $f['state'], 'backgrounds' => json_encode($bg)]);
    flash('Profile saved.'); redirect('/dashboard');
});

const FORM_PAGES = ['contact' => ['Contact us', 'Questions, corrections or a problem with a listing.'], 'submit-scholarship' => ['Submit a scholarship', 'Tell us about your award. We check every listing before it goes live.']];
foreach (FORM_PAGES as $kind => [$t, $intro]) {
    route('GET', "/$kind", fn() => render('form', ['kind' => $kind, 'title' => $t, 'intro' => $intro, 'description' => $intro . ' We read every message.', 'errors' => []]));
    route('POST', "/$kind", function () use ($kind, $t, $intro) {
        if (input('company') !== '') redirect('/'); // hidden field that only bots fill in
        $m = ['kind' => $kind, 'name' => input('name', 120), 'email' => input('email', 190), 'url' => input('url', 500), 'body' => input('body'), 'created_at' => now()];
        $err = [];
        if ($m['name'] === '') $err[] = 'Enter your name.';
        if (!filter_var($m['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
        if ($m['body'] === '') $err[] = 'Write a message.';
        if ($m['url'] !== '' && !is_web_url($m['url'])) $err[] = 'Start the link with https://';
        if ($err) { render('form', ['kind' => $kind, 'title' => $t, 'intro' => $intro, 'description' => $intro . ' We read every message.', 'errors' => $err]); return; }
        insert('messages', $m);
        render('message', ['title' => 'Message received', 'text' => 'We will reply to ' . $m['email'] . '.']);
    });
}

const PAGES = [
    'about' => ['About us', "We list scholarships in one place so students spend less time searching and more time applying.\n\n## How we choose listings\n\nWe look for a named provider, a clear deadline, published rules and no application fee. A listing gets the \"Verified\" mark only after someone on our team has checked it with the provider.\n\n## What it costs\n\nNothing. Students never pay to search, save or apply."],
    'advertiser-disclosure' => ['Advertiser disclosure', "Some providers pay us when a student clicks or applies. Those listings are always marked \"Sponsored\".\n\nPayment can affect where a listing appears. It never affects whether a listing is marked \"Verified\"."],
    'privacy' => ['Privacy policy', "DRAFT: replace this page with a policy reviewed for the countries you serve.\n\n## What we store\n\n- Your name, email and an encrypted password\n- The profile answers you choose to give, which we use to match scholarships\n- Scholarships you save and applications you submit\n\n## What we do not do\n\nWe do not sell your information."],
    'terms' => ['Terms of service', "DRAFT: replace this page with your own terms before launch.\n\nWe work to keep listings correct, but the provider's own rules always apply. Check them before you apply."],
];
foreach (PAGES as $slug => [$t, $body]) route('GET', "/$slug", fn() => render('page', ['title' => $t, 'body' => $body, 'description' => $t . ': ' . clip(preg_replace('/^(DRAFT:|## ).*$/m', '', $body), 130)]));

// First admin account. Works locally, or on a live site with ?key= matching setup_key, and only until an admin exists.
function check_setup(): string
{
    $key = $_POST['key'] ?? $_GET['key'] ?? '';
    $ok = is_local() || (strlen((string) config('setup_key')) >= 16 && is_string($key) && hash_equals(config('setup_key'), $key));
    if (!$ok || val('SELECT COUNT(*) FROM users WHERE is_admin = 1')) not_found();
    return is_string($key) ? $key : '';
}
route('GET', '/setup', fn() => render('setup', ['key' => check_setup(), 'title' => 'Create the admin account', 'errors' => [], 'noindex' => true]));
route('POST', '/setup', function () {
    $key = check_setup(); $name = input('name', 120); $email = strtolower(input('email', 190)); $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($err = account_errors($name, $email, $pass)) { render('setup', ['key' => $key, 'title' => 'Create the admin account', 'errors' => $err, 'noindex' => true]); return; }
    sign_in(insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'is_admin' => 1, 'created_at' => now()]));
    redirect('/admin');
});
