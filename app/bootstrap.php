<?php
declare(strict_types=1);

$GLOBALS['config'] = require __DIR__ . '/../config.php';
function config(string $key) { return $GLOBALS['config'][$key] ?? null; }

date_default_timezone_set(config('timezone'));
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

require __DIR__ . '/lists.php';
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/scholarships.php';

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo config('debug') ? '<pre>' . e((string) $e) . '</pre>' : 'Something went wrong on our side. Please try again in a few minutes.';
});

header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
if (config('demo')) header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: strict-origin-when-cross-origin');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/', 'secure' => str_starts_with(config('site_url'), 'https')]);
session_cache_limiter('');
session_start();
// Signed-in pages are never stored; everyone else gets an instant Back button.
header('Cache-Control: ' . (empty($_SESSION['uid']) ? 'private, no-cache' : 'no-store'));
