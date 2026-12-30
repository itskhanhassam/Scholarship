<?php
function user(): ?array
{
    static $u = false;
    if ($u === false) $u = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
    return $u;
}
function sign_in(int $id): void { session_regenerate_id(true); $_SESSION['uid'] = $id; }
function require_user(): array
{
    if ($u = user()) return $u;
    redirect('/login?next=' . rawurlencode($_SERVER['REQUEST_METHOD'] === 'GET' ? $_SERVER['REQUEST_URI'] : '/dashboard'));
}
function require_admin(): array
{
    $u = require_user();
    if (!$u['is_admin']) not_found();
    return $u;
}
/** Five wrong passwords for one email, or twenty from one address, in 15 minutes. */
function too_many_attempts(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 900);
    q('DELETE FROM login_attempts WHERE attempted_at < ?', [$since]);
    return val('SELECT COUNT(*) FROM login_attempts WHERE email = ?', [$email]) >= 5
        || val('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$_SERVER['REMOTE_ADDR']]) >= 20;
}
/** Returns a list of problems; empty means the account can be created. */
function account_errors(string $name, string $email, string $password): array
{
    $err = [];
    if ($name === '') $err[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    elseif (row('SELECT id FROM users WHERE email = ?', [$email])) $err[] = 'An account with this email already exists. Log in instead.';
    if (strlen($password) < 8) $err[] = 'Use at least 8 characters for the password.';
    return $err;
}
