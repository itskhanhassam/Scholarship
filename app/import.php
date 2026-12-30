<?php
// CSV import. Row 1 holds the column names below; several values in one cell are separated with |
const CSV_COLUMNS = ['title', 'provider', 'amount', 'amount_note', 'awards', 'open_date', 'deadline', 'summary', 'overview', 'eligibility', 'essay_required', 'essay_words', 'essay_prompt', 'apply_url', 'levels', 'majors', 'states', 'backgrounds', 'seo_title', 'seo_description'];
const CSV_TAGS = ['levels' => 'level', 'majors' => 'major', 'states' => 'state', 'backgrounds' => 'background'];

/** Returns [added, updated, problems]. A row with a problem is skipped; the rest go in. */
function import_scholarships($file, bool $publish): array
{
    $head = fgetcsv($file, null, ',', '"', '');
    if (!$head) return [0, 0, ['The file is empty.']];
    $head = array_map(fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $head);
    if (!in_array('title', $head, true) || !in_array('provider', $head, true)) return [0, 0, ['Row 1 must contain the column names, including title and provider.']];
    if ($extra = array_diff(array_filter($head), CSV_COLUMNS)) return [0, 0, ['Unknown columns: ' . implode(', ', $extra) . '. Use the names in the template.']];
    $added = $updated = 0; $bad = []; $n = 1;
    db()->beginTransaction();
    while (($cells = fgetcsv($file, null, ',', '"', '')) !== false) {
        $n++;
        if ($cells === [null]) continue;
        $r = array_fill_keys(CSV_COLUMNS, '');
        foreach ($head as $i => $h) if ($h !== '') $r[$h] = trim((string) ($cells[$i] ?? ''));
        $err = [];
        if (!mb_check_encoding(implode('', $r), 'UTF-8')) { $bad[] = "Row $n: save the file as CSV UTF-8."; continue; }
        if ($r['title'] === '' || $r['provider'] === '') $err[] = 'title and provider are required';
        foreach (['open_date', 'deadline'] as $k) {
            $d = DateTime::createFromFormat('!Y-m-d', $r[$k]);
            if ($r[$k] === '') $r[$k] = null; elseif (!$d || $d->format('Y-m-d') !== $r[$k]) $err[] = "$k must look like 2027-03-31";
        }
        if ($r['apply_url'] !== '' && !is_web_url($r['apply_url'])) $err[] = 'apply_url must start with https://';
        $tags = [];
        foreach (CSV_TAGS as $col => $type) foreach (array_filter(array_map('trim', explode('|', $r[$col]))) as $v) {
            if (in_array($v, TAG_LISTS[$type], true)) $tags[$type][$v] = $v; else $err[] = "\"$v\" is not one of our $col";
        }
        if ($err) { $bad[] = "Row $n: " . implode('; ', $err) . '.'; continue; }
        $num = fn($k) => (int) preg_replace('/\..*$|[^0-9.]/', '', $r[$k]);
        $data = ['title' => mb_substr($r['title'], 0, 190), 'provider' => mb_substr($r['provider'], 0, 190), 'amount' => $num('amount'), 'amount_note' => mb_substr($r['amount_note'], 0, 60), 'awards' => $num('awards'), // 0: not stated
            'open_date' => $r['open_date'], 'deadline' => $r['deadline'], 'summary' => mb_substr($r['summary'], 0, 300), 'overview' => $r['overview'], 'eligibility' => $r['eligibility'],
            'essay_required' => ['yes' => 1, '1' => 1, 'true' => 1, 'no' => 0, '0' => 0, 'false' => 0][strtolower($r['essay_required'])] ?? 2 /* empty: not stated */, 'essay_words' => $num('essay_words'), 'essay_prompt' => $r['essay_prompt'], 'apply_url' => mb_substr($r['apply_url'], 0, 500),
            'seo_title' => mb_substr($r['seo_title'], 0, 190), 'seo_description' => mb_substr($r['seo_description'], 0, 300), 'updated_at' => now()];
        if ($old = row('SELECT id FROM scholarships WHERE title = ? AND provider = ? AND is_sample = 0', [$data['title'], $data['provider']])) {
            // Change only the columns the file has, so a short file cannot blank out the rest.
            update('scholarships', $id = (int) $old['id'], array_intersect_key($data, array_flip([...$head, 'updated_at']))); $updated++;
        } else { $id = insert('scholarships', $data + ['slug' => free_slug('scholarships', $data['title']), 'published' => $publish ? 1 : 0]); $added++; }
        foreach (CSV_TAGS as $col => $type) if (in_array($col, $head, true)) {
            q('DELETE FROM scholarship_tags WHERE scholarship_id = ? AND type = ?', [$id, $type]);
            foreach ($tags[$type] ?? [] as $v) insert('scholarship_tags', ['scholarship_id' => $id, 'type' => $type, 'value' => $v]);
        }
    }
    db()->commit();
    return [$added, $updated, $bad];
}

route('GET', '/admin/import', function () { require_admin(); admin_page('import', ['title' => 'Import scholarships', 'result' => null]); });
route('POST', '/admin/import', function () {
    require_admin();
    $f = $_FILES['csv'] ?? null;
    $h = $f && $f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) ? fopen($f['tmp_name'], 'r') : null;
    admin_page('import', ['title' => 'Import scholarships', 'result' => $h ? import_scholarships($h, !empty($_POST['publish'])) : [0, 0, ['Choose a CSV file. If you did, it may be larger than the server allows.']]]);
});
route('GET', '/admin/import-template', function () {
    require_admin();
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="scholarships-template.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, CSV_COLUMNS, ',', '"', '');
    fputcsv($o, ['EXAMPLE: delete this row', 'Provider name', 1000, '', 1, '', date('Y-m-d', strtotime('+90 days')), 'One line about the award', '', "- First rule\n- Second rule", 'yes', 500, 'The essay question', 'https://example.com/apply', 'High School Junior|High School Senior', 'Engineering', '', '', '', ''], ',', '"', '');
});