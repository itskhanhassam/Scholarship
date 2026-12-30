<div class="wrap narrow"><h1><?= e($title) ?></h1><p><?= e($intro) ?></p><?php partial('errors', ['errors' => $errors]) ?>
<form method="post" class="form"><?= csrf() ?><div class="hp" aria-hidden="true"><label>Company<input name="company" tabindex="-1" autocomplete="off"></label></div>
<label>Your name<input name="name" value="<?= e(input('name')) ?>" required maxlength="120"></label><label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" required></label>
<?php if ($kind === 'submit-scholarship'): ?><label>Link to the scholarship<input type="url" name="url" value="<?= e(input('url')) ?>" placeholder="https://"></label><?php endif ?>
<label><?= $kind === 'contact' ? 'Message' : 'Amount, deadline and who can apply' ?><textarea name="body" rows="8" required><?= e(input('body')) ?></textarea></label><button class="btn big"><?= $kind === 'contact' ? 'Send message' : 'Submit scholarship' ?></button></form></div>
