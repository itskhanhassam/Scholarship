<div class="wrap narrow"><h1>Create your free account</h1><p>Save scholarships, see your matches and track what you’ve applied to.</p><?php partial('errors', ['errors' => $errors]) ?>
<form method="post" class="form"><?= csrf() ?>
<label>Name<input name="name" value="<?= e(input('name')) ?>" autocomplete="name" required maxlength="120"></label>
<label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" autocomplete="email" required></label>
<label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required><span class="hint">At least 8 characters</span></label>
<label>Grade level<select name="level"><?= options(LEVELS, input('level'), 'Choose later') ?></select></label>
<button class="btn big">Create account</button></form><p>Already have an account? <a href="/login">Log in</a></p></div>
