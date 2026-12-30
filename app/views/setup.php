<div class="wrap narrow"><h1>Create the admin account</h1><p>This page closes for good once the account exists.</p><?php partial('errors', ['errors' => $errors]) ?>
<form method="post" class="form"><?= csrf() ?><input type="hidden" name="key" value="<?= e($key) ?>">
<label>Name<input name="name" value="<?= e(input('name')) ?>" required></label><label>Email<input type="email" name="email" value="<?= e(input('email')) ?>" required></label>
<label>Password<input type="password" name="password" minlength="8" autocomplete="new-password" required></label><button class="btn big">Create admin account</button></form></div>
