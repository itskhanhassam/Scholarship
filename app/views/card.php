<li class="card">
  <a class="card-img" href="/scholarships/<?= e($s['slug']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(photo($s)) ?>" alt="" width="420" height="236" loading="lazy"></a>
  <div class="card-in"><h3><a href="/scholarships/<?= e($s['slug']) ?>"><?= e($s['title']) ?></a></h3>
    <p class="by"><span>Offered by <?= e($s['provider']) ?></span><?php partial('marks', ['s' => $s]) ?></p>
    <dl class="pairs"><dt><?= $s['awards'] ? plural((int) $s['awards'], 'award') . ' worth' : 'Worth' ?></dt><dd><?= e(amount_label($s)) ?></dd><dt>Deadline</dt><dd><?= $s['deadline'] ? nice_date($s['deadline']) : 'Always open' ?></dd></dl></div>
</li>
