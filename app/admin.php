<?php
const TEXT_HELP = 'Start a line with "## " for a heading, "- " or "1. " for a list. Use **bold** and [link text](/guides/page). Leave an empty line between blocks.';
const IMAGE_HELP = 'A file such as /assets/photos/campus.webp or a full https:// link. Empty: a stock photo is chosen';
const FAQ_HELP = 'For each question: a line starting "Q: ", then a line starting "A: "';
const SEO_FIELDS = ['seo_title' => ['Google title', 'text', 'About 60 characters. Empty: written for you'], 'seo_description' => ['Google description', 'text', 'About 155 characters. Empty: written for you']];
// [label, type, options/help]. One form and one list page serve every table here.
const ADMIN = [
    'scholarships' => ['label' => 'Scholarships', 'name' => 'title', 'columns' => ['title', 'provider', 'deadline', 'clicks'], 'fields' => [
        'title' => ['Title', 'text'], 'provider' => ['Provider', 'text'], 'summary' => ['One-line summary', 'text'],
        'amount' => ['Amount (number)', 'number'], 'amount_note' => ['Show this instead of the amount', 'text', 'Example: Full tuition'], 'awards' => ['Number of awards', 'number', '0 if the provider does not say'],
        'open_date' => ['Opens on', 'date'], 'deadline' => ['Deadline', 'date', 'Leave empty if applications are always open'],
        'overview' => ['Overview', 'textarea', 'Start a line with "## " for a heading or "- " for a list'], 'eligibility' => ['Who can apply', 'textarea'],
        'essay_required' => ['Essay', 'choice', ['No essay', 'Essay required', 'Provider does not say']], 'essay_prompt' => ['Essay prompt', 'textarea'], 'essay_words' => ['Essay word limit', 'number', '0 means no limit'],
        'image' => ['Photo', 'text', IMAGE_HELP], 'apply_url' => ['Provider application link', 'url', 'Leave empty to collect applications on this site'],
        'verified' => ['Verified with the provider', 'check'], 'exclusive' => ['Exclusive', 'check'], 'sponsored' => ['Sponsored (paid)', 'check'], 'featured' => ['Show first', 'check'], 'published' => ['Published', 'check'], ...SEO_FIELDS,
    ]],
    'colleges' => ['label' => 'Colleges', 'name' => 'name', 'columns' => ['name', 'city', 'state'], 'fields' => [
        'name' => ['Name', 'text'], 'city' => ['City', 'text'], 'state' => ['State', 'select', STATES], 'type' => ['Type', 'select', ['Public, 4-year', 'Private, 4-year', 'Community college']],
        'students' => ['Undergraduate students', 'number'], 'tuition' => ['Tuition and fees', 'number'], 'housing' => ['Room and board', 'number'], 'books' => ['Books and supplies', 'number'], 'average_aid' => ['Average yearly aid', 'number'],
        'acceptance_rate' => ['Acceptance rate (%)', 'number', '0 hides it'], 'graduation_rate' => ['Graduation rate (%)', 'number', '0 hides it'],
        'image' => ['Photo', 'text', IMAGE_HELP], 'website' => ['Website', 'url'], 'overview' => ['Overview', 'textarea'], 'published' => ['Published', 'check'], ...SEO_FIELDS,
    ]],
    'guides' => ['label' => 'Guides', 'name' => 'title', 'columns' => ['title', 'topic', 'updated_at'], 'fields' => [
        'title' => ['Title', 'text'], 'topic' => ['Topic', 'select', GUIDE_TOPICS], 'summary' => ['Summary', 'text'], 'author' => ['Author', 'text'], 'image' => ['Photo', 'text', IMAGE_HELP],
        'body' => ['Article', 'textarea', TEXT_HELP], 'faq' => ['Questions and answers', 'textarea', FAQ_HELP], 'published' => ['Published', 'check'], ...SEO_FIELDS,
    ]],
    'landing' => ['label' => 'Landing page texts', 'name' => 'path', 'columns' => ['path', 'title', 'updated_at'], 'fields' => [
        'path' => ['Page address', 'text', 'The part after your domain. Example: /scholarships/state/texas'], 'title' => ['Heading', 'text', 'Leave any box empty to keep the automatic text'], 'intro' => ['Intro under the heading', 'textarea'],
        'body' => ['Article below the listings', 'textarea', TEXT_HELP], 'faq' => ['Questions and answers', 'textarea', FAQ_HELP], 'published' => ['Use this text', 'check'], ...SEO_FIELDS,
    ]],
    'winners' => ['label' => 'Winners', 'name' => 'name', 'columns' => ['name', 'scholarship', 'cycle'], 'fields' => [
        'name' => ['Name', 'text'], 'scholarship' => ['Scholarship won', 'text'], 'cycle' => ['When', 'text', 'Example: March 2027'], 'quote' => ['Their words', 'textarea', 'Only publish real winners who agreed to appear here'], 'photo_url' => ['Photo link', 'url'], 'published' => ['Published', 'check'],
    ]],
];
const TAG_LISTS = ['level' => LEVELS, 'major' => MAJORS, 'state' => STATES, 'background' => BACKGROUNDS];
const APP_STATUSES = ['Submitted', 'In review', 'Won', 'Not selected'];

function admin_type(string $t): array { require_admin(); return ADMIN[$t] ?? not_found(); }
function admin_page(string $view, array $d): void { render("admin/$view", $d + ['noindex' => true]); }

route('GET', '/admin', function () {
    require_admin();
    $counts = [];
    foreach (['scholarships', 'colleges', 'guides', 'landing', 'winners', 'users', 'applications', 'messages'] as $t) $counts[$t] = (int) val("SELECT COUNT(*) FROM $t");
    admin_page('home', ['title' => 'Admin', 'counts' => $counts, 'samples' => (int) val('SELECT COUNT(*) FROM scholarships WHERE is_sample = 1') + (int) val('SELECT COUNT(*) FROM colleges WHERE is_sample = 1')]);
});
route('POST', '/admin/delete-samples', function () {
    require_admin();
    foreach (['scholarships', 'colleges'] as $t) q("DELETE FROM $t WHERE is_sample = 1");
    flash('Sample listings deleted.'); redirect('/admin');
});
route('GET', '/admin/applications', function () {
    require_admin();
    admin_page('applications', ['title' => 'Applications', 'list' => rows('SELECT a.*, u.name, u.email, s.title FROM applications a JOIN users u ON u.id = a.user_id JOIN scholarships s ON s.id = a.scholarship_id ORDER BY a.id DESC LIMIT 300')]);
});
route('POST', '/admin/applications/{id}', function ($id) {
    require_admin();
    if (in_array($_POST['status'] ?? '', APP_STATUSES, true)) update('applications', (int) $id, ['status' => $_POST['status']]);
    flash('Status saved.'); redirect('/admin/applications');
});
route('GET', '/admin/messages', function () { require_admin(); admin_page('messages', ['title' => 'Messages', 'list' => rows('SELECT * FROM messages ORDER BY id DESC LIMIT 300')]); });
route('GET', '/admin/{type}', function ($type) {
    $def = admin_type($type);
    admin_page('list', ['title' => $def['label'], 'type' => $type, 'def' => $def, 'list' => rows("SELECT * FROM $type ORDER BY id DESC LIMIT 1000")]);
});
route('GET', '/admin/{type}/{id}', function ($type, $id) {
    $def = admin_type($type);
    $item = $id === 'new' ? ['published' => 1, 'awards' => 1] : (row("SELECT * FROM $type WHERE id = ?", [(int) $id]) ?? not_found());
    if ($type === 'scholarships') $item['tags'] = $id === 'new' ? [] : with_tags([$item])[0]['tags'];
    admin_page('form', ['title' => $id === 'new' ? 'Add to ' . strtolower($def['label']) : 'Edit ' . $item[$def['name']], 'type' => $type, 'def' => $def, 'item' => $item, 'id' => $id, 'errors' => []]);
});
route('POST', '/admin/{type}/{id}', function ($type, $id) {
    $def = admin_type($type); $data = []; $err = [];
    foreach ($def['fields'] as $k => $field) {
        $v = input($k, 60000);
        switch ($field[1]) {
            case 'check': $v = empty($_POST[$k]) ? 0 : 1; break;
            case 'choice': $v = isset($field[2][(int) $v]) ? (int) $v : 0; break;
            case 'number': $v = max(0, (int) $v); break;
            case 'date': $d = DateTime::createFromFormat('!Y-m-d', $v); $v = $d && $d->format('Y-m-d') === $v ? $v : null; break;
            case 'select': $v = in_array($v, $field[2], true) ? $v : ''; break;
            case 'url': if ($v !== '' && !is_web_url($v)) $err[] = $field[0] . ' must start with https://'; $v = mb_substr($v, 0, 500); break;
            case 'text': $v = mb_substr($v, 0, ['summary' => 300, 'seo_description' => 300, 'amount_note' => 60, 'cycle' => 60, 'city' => 100, 'author' => 120, 'image' => 500][$k] ?? ($type === 'winners' && $k === 'name' ? 120 : 190)); break;
        }
        $data[$k] = $v;
    }
    if ($data[$def['name']] === '') $err[] = $def['fields'][$def['name']][0] . ' is required.';
    if ($type === 'landing' && $data['path'] !== '') {
        $data['path'] = '/' . trim((string) parse_url($data['path'], PHP_URL_PATH), '/');
        if (row('SELECT id FROM landing WHERE path = ? AND id <> ?', [$data['path'], (int) $id])) $err[] = 'This page already has a text. Edit that one instead.';
    }
    $tags = [];
    foreach (TAG_LISTS as $t => $list) $tags[$t] = array_values(array_intersect($list, is_array($_POST['tags'][$t] ?? null) ? $_POST['tags'][$t] : []));
    if ($err) { admin_page('form', ['title' => $id === 'new' ? 'Add to ' . strtolower($def['label']) : 'Edit', 'type' => $type, 'def' => $def, 'item' => $data + ['tags' => $tags], 'id' => $id, 'errors' => $err]); return; }
    $data['updated_at'] = now();
    if ($id === 'new') {
        if (!in_array($type, ['winners', 'landing'], true)) $data['slug'] = free_slug($type, $data[$def['name']]);
        if ($type === 'guides') $data['created_at'] = now();
        $rid = insert($type, $data);
    } else update($type, $rid = (int) $id, $data); // the web address stays the same so links keep working
    if ($type === 'scholarships') {
        q('DELETE FROM scholarship_tags WHERE scholarship_id = ?', [$rid]);
        foreach ($tags as $t => $values) foreach ($values as $v) insert('scholarship_tags', ['scholarship_id' => $rid, 'type' => $t, 'value' => $v]);
    }
    flash('Saved.'); redirect("/admin/$type");
});
route('POST', '/admin/{type}/{id}/delete', function ($type, $id) { admin_type($type); q("DELETE FROM $type WHERE id = ?", [(int) $id]); flash('Deleted.'); redirect("/admin/$type"); });
