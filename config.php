<?php
// Site settings. For passwords and live settings, create config.local.php
// returning an array with only the keys you want to change (it is git-ignored).
$config = [
    'site_name' => 'Scholarship Desk',               // working name: change to your brand
    'tagline'   => 'Find scholarships you can actually apply for',
    'site_url'  => 'http://localhost:8000',          // live: https://yourdomain.com (no slash at the end)
    'email'     => 'hello@example.com',
    'timezone'  => 'America/New_York',
    'currency'  => '$',
    'currency_code' => 'USD',
    'social'    => [],            // full links to your profiles, for Google: ['https://www.instagram.com/yourname']
    'google_verification' => '',  // the code from Search Console (HTML tag method)
    'min_listings_to_index' => 3, // landing pages with fewer real awards stay out of Google
    'debug'     => false,
    'demo'      => false,         // true: nothing can be sent or saved, and Google is told to stay away

    // Local: SQLite needs no setup. Live hosting: change to MySQL in config.local.php:
    // 'db_dsn' => 'mysql:host=localhost;dbname=YOUR_DB;charset=utf8mb4', 'db_user' => '...', 'db_pass' => '...'
    'db_dsn'  => 'sqlite:' . __DIR__ . '/storage/site.sqlite',
    'db_user' => null,
    'db_pass' => null,

    'seed_samples' => true,   // fills an empty database with sample listings
    'setup_key'    => '',     // live: set a long random text, open /setup, create your admin, then clear it
];
// Vercel keeps no files between visits, so it shows a read-only demo from a copy of app/demo.sqlite.
if (defined('ON_VERCEL')) {
    $copy = sys_get_temp_dir() . '/demo.sqlite';
    if (!is_file($copy)) copy(__DIR__ . '/app/demo.sqlite', $copy);
    $config = array_merge($config, ['demo' => true, 'db_dsn' => "sqlite:$copy", 'site_url' => 'https://' . (getenv('VERCEL_PROJECT_PRODUCTION_URL') ?: $_SERVER['HTTP_HOST'])]);
}
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
return $config;
