<div class="wrap narrow"><h1><?= e($h1) ?></h1><p><?= e($description) ?></p>
<noscript><p class="errors">This tool needs JavaScript.</p></noscript>
<form class="tool" data-tool="<?= e($slug) ?>">
<?php $c = e(config('currency')); if ($slug === 'gpa-calculator'): $grades = ['4' => 'A+ or A', '3.7' => 'A−', '3.3' => 'B+', '3' => 'B', '2.7' => 'B−', '2.3' => 'C+', '2' => 'C', '1.7' => 'C−', '1.3' => 'D+', '1' => 'D', '0.7' => 'D−', '0' => 'F']; ?>
  <div class="gpa-rows"><?php for ($i = 0; $i < 5; $i++): ?><div class="gpa-row"><label>Class<input name="class" placeholder="Optional" autocomplete="off"></label><label>Grade<select name="grade"><option value="">Choose</option><?php foreach ($grades as $v => $l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach ?></select></label><label>Credits<input name="credits" type="number" min="0" max="20" step="0.5" value="1"></label><label>Level<select name="boost"><option value="0">Regular</option><option value="0.5">Honors</option><option value="1">AP or IB</option></select></label></div><?php endfor ?></div>
  <button type="button" class="save" data-add>Add a class</button>
<?php elseif ($slug === 'student-loan-calculator'): ?>
  <div class="tool-grid"><label>Amount borrowed (<?= $c ?>)<input name="amount" type="number" min="0" step="100" value="20000"></label><label>Interest rate (% a year)<input name="rate" type="number" min="0" max="40" step="0.01" value="6"></label><label>Years to repay<input name="years" type="number" min="1" max="40" value="10"></label></div>
<?php elseif ($slug === 'college-cost-calculator'): ?>
  <div class="tool-grid"><?php foreach (['tuition' => 'Tuition and fees', 'housing' => 'Room and board', 'books' => 'Books and supplies', 'other' => 'Travel and other costs', 'grants' => 'College and government grants', 'scholarships' => 'Outside scholarships'] as $n => $l): ?><label><?= $l ?> (<?= $c ?>)<input name="<?= $n ?>" type="number" min="0" step="100" placeholder="0"></label><?php endforeach ?></div>
<?php else: ?>
  <label>Your essay<textarea name="text" rows="12" placeholder="Paste or write here"></textarea></label><label class="limit">Word limit<input name="limit" type="number" min="0" placeholder="500"></label>
<?php endif ?>
  <output class="result" data-currency="<?= $c ?>" aria-live="polite">Fill in the boxes to see your result.</output>
</form>
<div class="prose"><?= rich($body) ?></div><?php partial('faq', ['faqs' => $faqs]) ?>
<section class="sec"><h2>More tools</h2><div class="chips"><?php foreach (TOOLS as $k => $t) if ($k !== $slug): ?><a href="/tools/<?= $k ?>"><?= e($t[0]) ?></a><?php endif ?></div></section></div>
