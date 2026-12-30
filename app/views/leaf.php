<?php // The calendar leaf: the deadline is the first thing you see on every listing.
$d = $s['deadline']; $opens = $s['open_date'] && days_until($s['open_date']) > 0; $show = $opens ? $s['open_date'] : $d; $left = $d ? days_until($d) : null; ?>
<div class="leaf<?= !$opens && $left !== null && $left <= 14 ? ' soon' : '' ?>">
<?php if ($show): ?><span class="leaf-m"><?= date('M', strtotime($show)) ?></span><span class="leaf-d"><?= date('j', strtotime($show)) ?></span>
<span class="leaf-n"><?= $opens ? 'opens' : ($left < 0 ? 'closed' : ($left === 0 ? 'today' : plural($left, 'day') . ' left')) ?></span>
<?php else: ?><span class="leaf-m">Any</span><span class="leaf-d">∞</span><span class="leaf-n">always open</span><?php endif ?>
</div>
