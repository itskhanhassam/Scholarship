<div class="wrap narrow"><p class="crumb"><a href="/scholarships/<?= e($s['slug']) ?>">Back to the scholarship</a></p><h1><?= e($s['title']) ?></h1>
<p>Applying as <?= e(user()['name']) ?> (<?= e(user()['email']) ?>).</p><?php partial('errors', ['errors' => $errors]) ?>
<form method="post" class="form"><?= csrf() ?>
<?php if ((int) $s['essay_required'] === 1): ?><label for="essay">Your essay</label><p class="hint"><?= nl2br(e($s['essay_prompt'])) ?></p><textarea id="essay" name="essay" rows="14" required data-words="<?= (int) $s['essay_words'] ?>"><?= e($essay) ?></textarea><p class="hint" data-wordcount aria-live="polite"><?= $s['essay_words'] ? 'Up to ' . (int) $s['essay_words'] . ' words' : '' ?></p><?php endif ?>
<label class="check"><input type="checkbox" name="confirm" value="1" required> I meet the eligibility rules and my answers are my own work.</label>
<button class="btn big">Submit application</button></form></div>
