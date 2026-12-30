<?php $bg = json_decode($u['backgrounds'] ?: '[]', true); ?>
<div class="wrap narrow"><h1>Your profile</h1><p>We use these answers only to match scholarships. Skip anything you’d rather not share.</p>
<form method="post" class="form"><?= csrf() ?>
<label>Name<input name="name" value="<?= e($u['name']) ?>" required maxlength="120"></label>
<label>Grade level<select name="level"><?= options(LEVELS, $u['level'], 'Not set') ?></select></label>
<label>State<select name="state"><?= options(STATES, $u['state'], 'Not set') ?></select></label>
<label>Field of study<select name="major"><?= options(MAJORS, $u['major'], 'Not set') ?></select></label>
<fieldset><legend>Some awards are reserved for certain students. Tick any that describe you (optional).</legend><?php foreach (BACKGROUNDS as $b): ?><label class="check"><input type="checkbox" name="backgrounds[]" value="<?= e($b) ?>"<?= in_array($b, $bg) ? ' checked' : '' ?>> <?= e($b) ?></label><?php endforeach ?></fieldset>
<button class="btn big">Save profile</button></form></div>
