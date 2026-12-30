<?php $open = is_open($s); $go = $s['apply_url'] ? '/go/' . $s['slug'] : '/apply/' . $s['slug'];
$apply = function () use ($s, $open, $go, $applied) {
    if ($applied) echo '<p class="done">You applied on ' . e(nice_date($applied['created_at'])) . '</p>';
    elseif (!$open) echo '<p class="done">' . ($s['deadline'] && days_until($s['deadline']) < 0 ? 'Applications are closed' : 'Opens ' . e(nice_date($s['open_date']))) . '</p>';
    else echo '<a class="btn big" href="' . e($go) . '"' . ($s['apply_url'] ? ' target="_blank" rel="noopener' . ($s['sponsored'] ? ' nofollow sponsored' : '') . '"' : '') . '>' . ($s['apply_url'] ? 'Apply on the provider’s site' : 'Apply here') . '</a>';
}; ?>
<article class="wrap detail">
  <div class="detail-main">
    <img class="cover" src="<?= e(photo($s)) ?>" alt="" width="840" height="320">
    <h1><?= e($s['title']) ?></h1>
    <p class="by">Offered by <?= e($s['provider']) ?><?php partial('marks', ['s' => $s]) ?></p>
    <p class="quick"><strong><?= e(amount_label($s)) ?></strong> <?= $s['deadline'] ? 'Deadline ' . nice_date($s['deadline']) : 'Always open' ?></p>
    <div class="prose"><?= rich($s['overview']) ?>
      <h2>Who can apply</h2><?= rich($s['eligibility']) ?>
      <?php foreach (['major' => 'Fields of study', 'state' => 'States', 'background' => 'Reserved for'] as $t => $label) if (!empty($s['tags'][$t])): ?><p><strong><?= $label ?>:</strong> <?= e(implode(', ', $s['tags'][$t])) ?></p><?php endif ?>
      <?php if ($s['essay_prompt'] && $s['essay_required']): ?><h2>Essay prompt</h2><blockquote><?= nl2br(e($s['essay_prompt'])) ?></blockquote><?php if ($s['essay_words']): ?><p>Up to <?= (int) $s['essay_words'] ?> words.</p><?php endif ?><?php endif ?>
    </div>
    <?php $apply() ?>
    <?php partial('faq', ['faqs' => $faqs, 'heading' => 'At a glance']) ?>
    <?php if ($links): ?><section class="sec-s"><h2>Find more like this</h2><div class="chips"><?php foreach ($links as [$l, $h]): ?><a href="<?= e($h) ?>"><?= e($l) ?></a><?php endforeach ?></div></section><?php endif ?>
    <p class="note">Last updated <?= nice_date($s['updated_at']) ?>. Something wrong? <a href="/contact">Tell us</a>.</p>
  </div>
  <aside class="ticket">
    <?php partial('leaf', ['s' => $s]) ?>
    <p class="amount"><?= e(amount_label($s)) ?></p><?php if ($s['awards']): ?><p class="awards"><?= plural((int) $s['awards'], 'award') ?></p><?php endif ?>
    <dl><dt>Grade level</dt><dd><?= e(levels_label($s)) ?></dd><dt>Deadline</dt><dd><?= $s['deadline'] ? nice_date($s['deadline']) : 'Always open' ?></dd><dt>Essay</dt><dd><?= ['Not needed', 'Required', 'See provider’s rules'][(int) $s['essay_required']] ?? 'Required' ?></dd></dl>
    <?php $apply() ?><?php partial('save', ['s' => $s]) ?>
    <?php if ($open && $s['deadline']): ?><a class="cal" href="/scholarships/<?= e($s['slug']) ?>/calendar" rel="nofollow">Add deadline to calendar</a><?php endif ?>
    <button type="button" class="save share" data-share hidden>Share</button>
  </aside>
</article>
<?php if ($open && !$applied): ?><div class="dock"><p><strong><?= e(amount_label($s)) ?></strong><?= $s['deadline'] ? 'Due ' . date('M j, Y', strtotime($s['deadline'])) : 'Always open' ?></p><a class="btn" href="<?= e($go) ?>"<?= $s['apply_url'] ? ' target="_blank" rel="noopener' . ($s['sponsored'] ? ' nofollow sponsored' : '') . '"' : '' ?>>Apply</a></div><?php endif ?>
<?php if ($similar): ?><section class="wrap sec"><h2>Similar scholarships</h2><ul class="list rail"><?php foreach ($similar as $x) partial('item', ['s' => $x]) ?></ul></section><?php endif ?>
