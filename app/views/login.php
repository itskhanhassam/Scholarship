<div class="wrap narrow"><h1>Log in</h1><?php partial('errors', ['errors' => $errors]) ?>
<form method="post" action="/login" class="form"><?= csrf() ?><input type="hidden" name="next" value="<?= e($next) ?>">
<label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" autocomplete="email" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="btn big">Log in</button></form><p>New here? <a href="/register">Create a free account</a></p></div>
