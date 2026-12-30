<div class="wrap page-head"><h1><?= e($h1) ?></h1><p>Quick sums for the decisions that cost the most. Nothing you type is sent to us.</p></div>
<div class="wrap"><ul class="tiles big-tiles"><?php foreach (TOOLS as $slug => $t): ?><li><a href="/tools/<?= $slug ?>"><strong><?= e($t[0]) ?></strong><span><?= e($t[1]) ?></span></a></li><?php endforeach ?></ul></div>
