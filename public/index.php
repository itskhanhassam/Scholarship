<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server' && !defined('ON_VERCEL') && $path !== '/' && is_file(__DIR__ . $path)) return false;
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/landing.php'; // before routes.php, so /scholarships/by-state is not read as a scholarship
require __DIR__ . '/../app/tools.php';
require __DIR__ . '/../app/seo.php';
require __DIR__ . '/../app/routes.php';
require __DIR__ . '/../app/import.php'; // before admin.php, so /admin/import is not read as a table name
require __DIR__ . '/../app/admin.php';
dispatch($_SERVER['REQUEST_METHOD'], $path);
