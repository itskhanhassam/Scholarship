<div class="wrap page-head"><h1><?= e($h1) ?></h1><p>The sticker price covers tuition, room, board and books for one year. Most students pay less.</p>
<form class="inline" method="get"><label>College name<input type="search" name="q" value="<?= e($f['q']) ?>"></label><label>State<select name="state"><?= options(STATES, $f['state'], 'Any state') ?></select></label><label>Sort by<select name="order"><?= options(array_map(fn($x) => $x[0], COLLEGE_SORTS), $order) ?></select></label><button class="btn">Search colleges</button></form></div>
<div class="wrap"><?php if ($list):
    // One row per type; a search or another order shows a single row, so the order stays readable.
    $rows = [];
    foreach ($list as $c) $rows[$f['q'] === '' && $f['state'] === '' && $order === 'name' ? (['Public, 4-year' => 'Public universities', 'Private, 4-year' => 'Private universities', 'Community college' => 'Community colleges'][$c['type']] ?? 'More colleges') : plural(count($list), 'college')][] = $c;
    foreach ($rows as $label => $group): ?><section class="reel-row"><div class="sec-head"><h2><?= e($label) ?></h2></div>
    <ul class="cards rail reel"><?php foreach ($group as $c) partial('college_card', ['c' => $c]) ?></ul></section><?php endforeach; else: echo '<div class="empty"><h2>No colleges found</h2><p>Check the spelling or choose “Any state”.</p></div>'; endif ?></div>
