<div class="wrap page-head"><h1><?= e($h1) ?></h1><p><?= e($intro) ?></p></div>
<div class="wrap">
<?php if ($hub === 'deadline'): partial('months'); else: ?>
<ul class="tiles<?= $hub === 'state' ? ' tight' : '' ?>"><?php foreach ($items as $slug => [$label]): $n = $counts[$slug]['only']; ?><li><a href="/scholarships/<?= $hub ?>/<?= $slug ?>"><strong><?= e($label) ?></strong><span><?= $n ? $n . ($hub === 'amount' ? ' open' : ' just for you') : ($hub === 'amount' ? 'None open' : 'Open-to-all awards') ?></span></a></li><?php endforeach ?></ul>
<?php if ($hub !== 'amount'): ?><p class="note">The number counts awards limited to that group. Every page also lists awards open to all students.</p><?php endif ?>
<?php endif ?>
<?php if ($body): ?><div class="prose"><?= rich($body) ?></div><?php endif ?>
<?php partial('faq', ['faqs' => $faqs]) ?>
<section class="sec"><h2>Search another way</h2><div class="chips"><?php foreach (HUBS as $k => $h) if ($k !== $hub): ?><a href="/scholarships/by-<?= $k ?>"><?= e($h[2]) ?></a><?php endif ?></div></section></div>
