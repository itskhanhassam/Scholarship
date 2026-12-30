<?php $opens = $s['open_date'] && days_until($s['open_date']) > 0; $left = $s['deadline'] ? days_until($s['deadline']) : null; ?>
<li class="item">
  <a class="item-img" href="/scholarships/<?= e($s['slug']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(photo($s)) ?>" alt="" width="210" height="150" loading="lazy"></a>
  <div class="item-main">
    <h3><a href="/scholarships/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></h3>
    <p class="by">Offered by <?= e($s['provider']) ?><?php partial('marks', ['s' => $s]) ?></p>
    <p class="sum"><?= e($s['summary']) ?></p>
    <p class="facts"><span><?= e(levels_label($s)) ?></span><span><?= e(essay_label($s)) ?></span></p>
  </div>
  <div class="item-end">
    <p class="amount"><?= e(amount_label($s)) ?></p><?php if ($s['awards']): ?><p class="awards"><?= plural((int) $s['awards'], 'award') ?></p><?php endif ?>
    <p class="when<?= !$opens && $left !== null && $left <= 14 ? ' soon' : '' ?>"><?php if ($opens): ?>Opens <?= date('M j', strtotime($s['open_date'])) ?><?php elseif ($left === null): ?>Always open<?php else: ?><?= date('M j, Y', strtotime($s['deadline'])) ?><small><?= $left < 0 ? 'Closed' : ($left === 0 ? 'Closes today' : plural($left, 'day') . ' left') ?></small><?php endif ?></p>
    <?php partial('save', ['s' => $s]) ?>
  </div>
</li>
