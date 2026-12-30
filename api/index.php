<?php
// Entry point on Vercel only. Vercel runs PHP's built-in server, so this constant is what tells it apart from your own computer.
const ON_VERCEL = true;
require __DIR__ . '/../public/index.php';
