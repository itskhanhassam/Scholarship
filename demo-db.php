<?php
// Rebuilds app/demo.sqlite for the Vercel demo from your local database: published content only, no people.
if (PHP_SAPI !== 'cli') exit;
$to = __DIR__ . '/app/demo.sqlite';
if (is_file($to)) unlink($to);
(new PDO('sqlite:' . __DIR__ . '/storage/site.sqlite'))->exec('VACUUM INTO ' . "'" . str_replace("'", "''", $to) . "'");
$db = new PDO("sqlite:$to");
$db->exec('PRAGMA foreign_keys = ON');
foreach (['saved', 'applications', 'messages', 'login_attempts', 'users'] as $t) $db->exec("DELETE FROM $t");
foreach (['scholarships', 'colleges', 'guides', 'winners', 'landing'] as $t) $db->exec("DELETE FROM $t WHERE published = 0");
$db->exec('VACUUM');
echo 'app/demo.sqlite: ', $db->query('SELECT COUNT(*) FROM scholarships')->fetchColumn(), " scholarships\n";
