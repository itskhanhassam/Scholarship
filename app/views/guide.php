<?php $toc = headings($g['body']); $mins = max(1, (int) round(word_count($g['body']) / 220)); ?>
<article class="wrap guide"><div class="guide-main"><h1><?= e($g['title']) ?></h1>
<p class="by">By <?= e($g['author']) ?>. Updated <time datetime="<?= date('Y-m-d', strtotime($g['updated_at'])) ?>"><?= nice_date($g['updated_at']) ?></time>. <?= $mins ?> min read</p>
<img class="cover" src="<?= e(photo($g)) ?>" alt="" width="840" height="320"><p class="lead"><?= e($g['summary']) ?></p>
<?php if (count($toc) > 2): ?><nav class="toc" aria-label="In this guide"><strong>In this guide</strong><ol><?php foreach ($toc as $h): ?><li><a href="#<?= slugify($h) ?>"><?= e($h) ?></a></li><?php endforeach ?></ol></nav><?php endif ?>
<div class="prose"><?= rich($g['body']) ?></div>
<?php partial('faq', ['faqs' => $faqs]) ?></div>
<?php if ($soon): ?><aside class="closing"><h2>Closing first</h2><ul><?php foreach ($soon as $s): ?><li><?php partial('leaf', ['s' => $s]) ?><a href="/scholarships/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a><strong><?= e(amount_label($s)) ?></strong></li><?php endforeach ?></ul><p class="note"><a href="/scholarships">Search all scholarships</a></p></aside><?php endif ?></article>
<?php if ($more): ?><section class="wrap sec"><h2>Read next</h2><ul class="cards three"><?php foreach ($more as $x) partial('guide_item', ['g' => $x]) ?></ul></section><?php endif ?>
