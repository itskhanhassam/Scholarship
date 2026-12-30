<?php
$checks = function (string $name, string $title, bool $open, bool $find = false) use ($f, $counts) {
    $on = array_filter(explode('|', $f[$name])); ?>
    <details class="group"<?= $open || $on ? ' open' : '' ?>><summary><?= $title ?></summary>
    <?php if ($find): ?><input type="search" class="find" data-find aria-label="Find in <?= strtolower($title) ?>" placeholder="Type to find"><?php endif ?>
    <div class="opts" role="group" aria-label="<?= $title ?>"><?php foreach (MULTI[$name] as $v): $n = $counts[$name][$v]; ?><label class="check<?= $n ? '' : ' none' ?>"><input type="checkbox" name="<?= $name ?>[]" value="<?= e($v) ?>"<?= in_array($v, $on, true) ? ' checked' : '' ?>><span><?= e($v) ?></span><em data-n="<?= e("$name:$v") ?>"><?= $n ?></em></label><?php endforeach ?></div></details><?php
};
$radios = function (string $name, array $list) use ($f, $counts) { foreach ($list as $v => $l): ?><label class="check"><input type="radio" name="<?= $name ?>" value="<?= $v ?>"<?= $f[$name] === (string) $v ? ' checked' : '' ?>><span><?= $l ?></span><em data-n="<?= "$name:$v" ?>"><?= $counts[$name][$v] ?></em></label><?php endforeach; }; ?>
<div class="wrap page-head"><h1><?= e($h1) ?></h1><p><?= nl2br(e($intro)) ?></p></div>
<div class="wrap results">
  <details class="filters" open><summary><?= icon('search') ?>Filters<span class="n" data-active><?= !$landing && ($n = count(active_filters($f))) ? $n : '' ?></span></summary>
  <form action="/scholarships" method="get"<?= $landing ? '' : ' data-live' ?>>
    <label class="kw">Keyword<input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Nursing, robotics, essay" list="suggest" autocomplete="off" data-suggest></label><datalist id="suggest"></datalist>
    <?php $checks('level', 'Grade level', true); ?>
    <details class="group" open><summary>Award amount</summary><div class="range"><label>From<input type="number" name="min" min="0" max="9999999" step="100" inputmode="numeric" placeholder="$0" value="<?= e($f['min']) ?>"></label><label>To<input type="number" name="max" min="0" max="9999999" step="100" inputmode="numeric" placeholder="No limit" value="<?= e($f['max']) ?>"></label></div>
      <div class="quick-set"><?php foreach (['1000', '5000', '10000'] as $m): ?><button type="button" data-min="<?= $m ?>"><?= money($m) ?>+</button><?php endforeach ?></div></details>
    <details class="group" open><summary>Deadline</summary><div class="opts" role="group" aria-label="Deadline"><?php $radios('due', ['' => 'Any time', '7' => 'Next 7 days', '30' => 'Next 30 days', '90' => 'Next 90 days']) ?></div>
      <label class="sub">Or a month<select name="month"><option value="">Any month</option><?php foreach (array_values(hub_items('deadline')) as $i => $x): ?><option value="<?= $i + 1 ?>"<?= $f['month'] === (string) ($i + 1) ? ' selected' : '' ?>><?= e($x[0]) ?></option><?php endforeach ?></select></label></details>
    <details class="group" open><summary>Essay</summary><div class="opts" role="group" aria-label="Essay"><?php $radios('essay', ['' => 'Any', 'no' => 'No essay', 'yes' => 'Essay required']) ?></div></details>
    <?php $checks('major', 'Field of study', false, true); $checks('state', 'State', false, true); $checks('background', 'Awards reserved for', false); ?>
    <details class="group" open><summary>More</summary><div class="opts">
      <label class="check"><input type="checkbox" name="open" value="1"<?= $f['open'] ? ' checked' : '' ?>><span>Applications open now</span><em data-n="open:1"><?= $counts['open']['1'] ?></em></label>
      <label class="check"><input type="checkbox" name="verified" value="1"<?= $f['verified'] ? ' checked' : '' ?>><span>Verified by us</span><em data-n="verified:1"><?= $counts['verified']['1'] ?></em></label>
      <label class="check"><input type="checkbox" name="only" value="1"<?= $f['only'] ? ' checked' : '' ?>><span>Hide open-to-all awards<small>Only awards limited to the grade, field or state you picked</small></span></label></div></details>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>">
    <div class="apply-bar"><button class="btn">Show <span data-go><?= plural($total, 'scholarship') ?></span></button><a href="/scholarships">Clear all</a></div>
  </form></details>
  <div>
    <div data-results>
    <div class="chips slide quick-row" role="group" aria-label="Quick filters"><?php foreach ([['No essay', 'essay', 'no'], ['Due in 30 days', 'due', '30'], ['$5,000+', 'min', '5000'], ['Open now', 'open', '1'], ['Due this week', 'due', '7'], ['$10,000+', 'min', '10000']] as [$l, $k, $v]): $is = (string) $f[$k] === $v; ?><a href="<?= e(search_url(array_merge($f, [$k => $is ? '' : $v], $k === 'due' ? ['month' => ''] : []))) ?>" rel="nofollow"<?= $is ? ' aria-current="true"' : '' ?>><?= e($l) ?></a><?php endforeach ?></div>
    <div class="bar"><p role="status"><strong><?= plural($total, 'scholarship') ?></strong> open or opening soon</p>
      <form method="get" data-autosubmit><?php if (!$landing) foreach ($f as $k => $v) if (is_string($v) && $v !== '' && $k !== 'sort'): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif ?>
      <label><span class="sort-l">Sort by</span><select name="sort"><?= options(SORTS, $f['sort']) ?></select></label><noscript><button>Sort</button></noscript></form></div>
    <?php if (!$landing && $active = active_filters($f)): ?><ul class="active" aria-label="Active filters"><?php foreach ($active as [$l, $h]): ?><li><a href="<?= e($h) ?>" aria-label="Remove filter: <?= e($l) ?>"><?= e($l) ?> <span aria-hidden="true">×</span></a></li><?php endforeach ?><?php if (count($active) > 1): ?><li><a class="wipe" href="/scholarships">Clear all</a></li><?php endif ?></ul><?php endif ?>
    <?php if ($list): ?><ul class="list"><?php foreach ($list as $s) partial('item', ['s' => $s]) ?></ul>
    <?php else: ?><div class="empty"><h2>No open scholarships match all of these</h2><p><?= $landing ? 'New awards appear here as providers announce them. Until then, see what is open to everyone.' : 'Remove the amount or deadline filter first. Those two narrow the list the most.' ?></p><a class="btn" href="/scholarships"><?= $landing ? 'See all scholarships' : 'Clear all filters' ?></a></div><?php endif ?>
    <?php if ($pages > 1): $to = fn($n) => $landing ? query_with(['page' => $n]) : search_url($f) . (str_contains(search_url($f), '?') ? '&' : '?') . "page=$n"; ?><nav class="pages" aria-label="Pages">
      <?php if ($page > 1): ?><a href="<?= e($to($page - 1)) ?>" rel="prev">Previous</a><?php endif ?>
      <span>Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a href="<?= e($to($page + 1)) ?>" rel="next">Next</a><?php endif ?></nav><?php endif ?>
    </div>
    <p class="note">Some listings are paid for and marked “Sponsored”. <a href="/advertiser-disclosure">How this works</a></p>
    <?php if ($body): ?><div class="prose"><?= rich($body) ?></div><?php endif ?>
    <?php partial('faq', ['faqs' => $faqs]) ?>
    <?php if ($related): ?><section class="sec-s"><h2><?= e($related_title) ?></h2><div class="chips"><?php foreach ($related as [$l, $h]): ?><a href="<?= e($h) ?>"<?= $h === parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach ?></div></section><?php endif ?>
  </div>
</div>
