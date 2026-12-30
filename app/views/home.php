<?php $u = user() ?? ['level' => '', 'state' => '', 'major' => ''];
$cats = [
    ['Scholarships for college students', '/scholarships/by-grade-level', 'outdoors', ['level' => 'College Freshman|College Sophomore|College Junior|College Senior', 'only' => '1']],
    ['Scholarships for grad students', '/scholarships/grade-level/graduate-students', 'campus-smile', ['level' => 'Graduate Student', 'only' => '1']],
    ['High school senior scholarships', '/scholarships/grade-level/high-school-seniors', 'classroom', ['level' => 'High School Senior', 'only' => '1']],
    ['Writing and essay scholarships', '/scholarships/category/essay', 'typing', ['essay' => 'yes']],
    ['No essay scholarships', '/scholarships/category/no-essay', 'steps', ['essay' => 'no']],
    ['Scholarships due soon', '/scholarships/category/due-soon', 'calendar', ['due' => '30']],
]; ?>
<section class="wrap"><div class="hero">
  <h1>Scholarships that fit you</h1>
  <form class="finder" action="/scholarships" method="get" data-count aria-label="Quick search">
    <label>Grade level<select name="level"><?= options(LEVELS, $u['level'], 'Any grade') ?></select></label><label>State<select name="state"><?= options(STATES, $u['state'], 'Any state') ?></select></label><label>Field of study<select name="major"><?= options(MAJORS, $u['major'], 'Any subject') ?></select></label>
    <button class="btn big">Show <span data-total><?= plural($total, 'scholarship') ?></span></button>
  </form>
</div></section>
<?php if (count($providers) > 2): ?><section class="wrap sources"><h2>Open awards on this site come from</h2><ul><?php foreach ($providers as $p): ?><li><?= e($p) ?></li><?php endforeach ?></ul></section><?php endif ?>
<section class="wrap sec"><div>
  <div class="sec-head"><div><h2>Scholarships accepting applications</h2></div><a class="all" href="/scholarships">View all <?= icon('arrow') ?></a></div>
  <ul class="cards three rail"><?php foreach ($featured as $s) partial('card', ['s' => $s]) ?></ul>
</div></section>
<?php if ($colleges): ?><section class="wrap sec">
  <div class="sec-head"><div><h2>Colleges and what they cost</h2></div><a class="all" href="/colleges">View all <?= icon('arrow') ?></a></div>
  <ul class="cards rail reel"><?php foreach ($colleges as $c) partial('college_card', ['c' => $c]) ?></ul>
</section><?php endif ?>
<section class="wrap sec"><div>
  <div class="sec-head"><h2>Browse by category</h2><a class="all" href="/scholarships/by-major">By major <?= icon('arrow') ?></a></div>
  <ul class="cards three rail"><?php foreach ($cats as [$t, $h, $img, $f]): ?><li class="card"><a class="card-img" href="<?= $h ?>" tabindex="-1" aria-hidden="true"><img src="/assets/photos/<?= $img ?>.webp" alt="" width="420" height="236" loading="lazy"></a>
    <div class="card-in"><h3><a href="<?= $h ?>"><?= e($t) ?></a></h3><p><?= number_format(count_scholarships($f)) ?> open</p></div></li><?php endforeach ?></ul>
</div></section>
<?php if ($guides): ?><section class="wrap sec" data-topics>
  <div class="sec-head"><h2>Guides</h2><a class="all" href="/guides">View all <?= icon('arrow') ?></a></div>
  <div class="chips slide"><button type="button" aria-pressed="true" data-topic="">All topics</button><?php foreach (GUIDE_TOPICS as $t): ?><button type="button" aria-pressed="false" data-topic="<?= e($t) ?>"><?= e($t) ?></button><?php endforeach ?></div>
  <ul class="cards four rail"><?php foreach ($guides as $g) partial('guide_item', ['g' => $g]) ?></ul>
</section><?php endif ?>
<?php if ($winners || is_local()): ?><section class="stories"><div class="wrap">
  <div class="sec-mid"><h2>Success stories</h2></div>
  <?php if ($winners) { partial('winner_list', ['list' => $winners]); echo '<p class="mid"><a class="btn" href="/winners">View all winners</a></p>'; }
  else { ?><div class="story"><div><span class="face"><?= icon('people') ?></span><strong>Student name</strong><p>The scholarship they won</p></div><blockquote>Your first winner’s own words will appear here.</blockquote></div><p class="note mid">Placeholder, visible only on your computer. Add real winners in Admin, under Winners.</p><?php } ?>
</div></section><?php endif ?>
<section class="ready"><div class="wrap">
  <div class="sec-mid"><h2>Keep your deadlines in one place</h2><p>A free account saves your awards and shows your matches.</p></div>
  <p class="mid"><?php if (!user()): ?><a class="btn" href="/register">Create free account</a> <?php endif ?><a class="btn line" href="/scholarships">Browse scholarships</a></p>
</div></section>
<div class="wrap"><?php partial('faq', ['faqs' => $faqs, 'heading' => 'Before you start']) ?></div>
