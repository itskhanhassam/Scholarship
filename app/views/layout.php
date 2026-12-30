<?php $u = user(); $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $on = fn($p) => str_starts_with($path, $p) ? ' aria-current="page"' : '';
$page_no = is_string($_GET['page'] ?? null) && ctype_digit($_GET['page']) && $_GET['page'] > 1 ? '?page=' . (int) $_GET['page'] : '';
$full = str_contains($title, config('site_name')) || mb_strlen($title) > 52 ? $title : $title . ' | ' . config('site_name');
$graph = array_merge(site_schema(), $crumbs ? [crumb_schema($crumbs)] : [], $schema, $faqs ? [faq_schema($faqs)] : []);
$links = fn($hub, $n) => array_slice(hub_items($hub), 0, $n, true); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e(clip($description, 158)) ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex, follow"><?php else: ?><meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1"><link rel="canonical" href="<?= e(url($path . $page_no)) ?>"><?php endif ?>
<?php if (config('google_verification')): ?><meta name="google-site-verification" content="<?= e(config('google_verification')) ?>"><?php endif ?>
<meta property="og:site_name" content="<?= e(config('site_name')) ?>"><meta property="og:type" content="<?= $article ? 'article' : 'website' ?>"><meta property="og:url" content="<?= e(url($path)) ?>">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e(clip($description, 158)) ?>">
<meta property="og:image" content="<?= e(url('/assets/share.png')) ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#ffffff">
<link rel="icon" href="/assets/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/logo.png"><link rel="manifest" href="/manifest.json">
<link rel="preload" href="/assets/fonts/source-sans-3-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../../public/assets/style.css') ?>">
<script src="/assets/app.js?v=<?= filemtime(__DIR__ . '/../../public/assets/app.js') ?>" defer></script>
<?= json_ld($graph) ?>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top"><div class="wrap top-in">
  <a class="logo" href="/"><img src="/assets/icon.svg" alt="" width="34" height="34"><?= e(config('site_name')) ?></a>
  <button class="menu-btn" aria-expanded="false" aria-controls="menu">Menu</button>
  <nav id="menu" aria-label="Main">
    <details class="drop mega"><summary>Find scholarships</summary><div>
      <section><h2><a href="/scholarships">Search all</a></h2><?php foreach (CATEGORIES as $slug => $c): ?><a href="/scholarships/category/<?= $slug ?>"><?= e($c[0]) ?></a><?php endforeach ?><a href="/scholarships/by-deadline">By deadline month</a><a href="/scholarships/by-amount">By amount</a></section>
      <section><h2><a href="/scholarships/by-grade-level">Grade level</a></h2><?php foreach (array_slice(hub_items('grade-level'), 2, 7, true) as $slug => $x): ?><a href="/scholarships/grade-level/<?= $slug ?>"><?= e($x[0]) ?></a><?php endforeach ?></section>
      <section><h2><a href="/scholarships/by-background">Background</a></h2><?php foreach ($links('background', 7) as $slug => $x): ?><a href="/scholarships/background/<?= $slug ?>"><?= e($x[0]) ?></a><?php endforeach ?></section>
      <section><h2><a href="/scholarships/by-major">Major</a></h2><?php foreach (['business', 'computer-science', 'education', 'engineering', 'health-nursing', 'arts-design'] as $slug) if ($x = hub_items('major')[$slug] ?? null): ?><a href="/scholarships/major/<?= $slug ?>"><?= e($x[0]) ?></a><?php endif ?><h2 class="gap"><a href="/scholarships/by-state">All 50 states</a></h2></section>
    </div></details>
    <a href="/colleges"<?= $on('/colleges') ?>>Colleges</a>
    <a href="/guides"<?= $on('/guides') ?>>Guides</a>
    <a href="/tools"<?= $on('/tools') ?>>Tools</a>
    <a href="/about"<?= $on('/about') ?>>About</a>
    <span class="nav-end">
    <?php if ($u): ?>
      <?php if ($u['is_admin']): ?><a href="/admin"<?= $on('/admin') ?>>Admin</a><?php endif ?>
      <a href="/dashboard"<?= $on('/dashboard') ?>>My scholarships</a>
      <form method="post" action="/logout"><?= csrf() ?><button class="linkish">Log out</button></form>
    <?php else: ?>
      <a href="/login">Log in</a><a class="btn" href="/register">Get started</a>
    <?php endif ?>
    </span>
  </nav>
</div></header>
<?php if ($m = flash()): ?><p class="flash" role="status"><?= e($m) ?></p><?php endif ?>
<main id="main">
<?php if ($crumbs): ?><nav class="wrap crumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><?php foreach ($crumbs as $i => [$l, $h]): ?><li><?= $i === count($crumbs) - 1 ? '<span aria-current="page">' . e($l) . '</span>' : '<a href="' . e($h) . '">' . e($l) . '</a>' ?></li><?php endforeach ?></ol></nav><?php endif ?>
<?= $content ?></main>
<footer><div class="wrap foot">
  <div class="foot-lead"><strong><?= e(config('site_name')) ?></strong><p>Free for students. We never charge you to search, save or apply.</p></div>
  <div><h2>Find</h2><a href="/scholarships">All scholarships</a><?php foreach (HUBS as $hub => $h): ?><a href="/scholarships/by-<?= $hub ?>"><?= e($h[0]) ?></a><?php endforeach ?></div>
  <div><h2>Learn</h2><?php foreach (GUIDE_TOPICS as $t): ?><a href="/guides/topic/<?= slugify($t) ?>"><?= e($t) ?></a><?php endforeach ?><a href="/colleges">College costs</a><a href="/tools">Free tools</a></div>
  <div><h2>Company</h2><a href="/about">About us</a><a href="/contact">Contact us</a><a href="/submit-scholarship">Submit a scholarship</a><a href="/advertiser-disclosure">Advertiser disclosure</a><a href="/privacy">Privacy policy</a><a href="/terms">Terms of service</a></div>
  <p class="legal">© <?= date('Y') ?> <?= e(config('site_name')) ?></p>
</div></footer>
<?php if (!str_starts_with($path, '/admin')): ?><nav class="tabs" aria-label="Quick links"><a href="/"<?= $path === '/' ? ' aria-current="page"' : '' ?>><?= icon('home') ?>Home</a><a href="/scholarships"<?= $on('/scholarships') ?>><?= icon('search') ?>Search</a><a href="/colleges"<?= $on('/colleges') ?>><?= icon('building') ?>Colleges</a><a href="/guides"<?= $on('/guides') ?>><?= icon('book') ?>Guides</a><a href="<?= $u ? '/dashboard' : '/login' ?>"<?= $on($u ? '/dashboard' : '/login') ?>><?= icon('save') ?>Saved</a></nav><?php endif ?>
</body></html>
