<?php $is = in_array($s['id'], saved_ids()); ?>
<form method="post" action="/save/<?= e($s['slug']) ?>"><?= csrf() ?><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>"><button class="save" aria-pressed="<?= $is ? 'true' : 'false' ?>" aria-label="<?= ($is ? 'Remove from saved: ' : 'Save ') . e($s['title']) ?>"><?= $is ? 'Saved' : 'Save' ?></button></form>
