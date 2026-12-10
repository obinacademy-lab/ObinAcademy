<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;

$howItWorks = [
    ['A creator opens a school', 'Anyone with something to teach applies, gets a school page with their name on it and a Studio to manage it.'],
    ['They publish courses', 'Video lessons, PDFs and certificates, set at the creator\'s own price. Our team reviews each course before it goes live.'],
    ['Learners pay with Mobile Money', 'MTN or Airtel Money, confirmed on the learner\'s phone. The course is theirs to keep.'],
    ['The creator keeps ' . $keep . '%', 'Obin Academy takes ' . $fee . '% of every sale. The rest goes to the creator, who withdraws it to Mobile Money.'],
];

$commitments = [
    ['Creators who do the work', 'Schools are run by people who teach what they practise, not by a faceless library.'],
    ['One simple fee', 'Obin Academy takes ' . $fee . '% of every sale, on every school. Nothing else.'],
    ['Reviewed before it goes live', 'Every course is checked by our team, so learners know what they are buying.'],
    ['Built for your phone', 'Lessons, PDFs, certificates and payments all work on any smartphone.'],
];

$aboutFaqs = [
    ['How do I pay?', 'With MTN or Airtel Mobile Money. You approve a prompt on your phone and your course opens straight away.'],
    ['How much does Obin Academy take?', 'Obin Academy takes ' . $fee . '% of every sale on the platform. The creator keeps ' . $keep . '%.'],
    ['Do I need a laptop?', 'No. Everything works in the browser on your phone, tablet or laptop.'],
    ['Will I get a certificate?', 'Yes. Finish a course and your certificate is issued, ready to view and share.'],
];

$stats = get_platform_stats();

$pageTitle = 'About Us — Obin Academy';
$pageDescription = 'Obin Academy is the marketplace where creators open a school and sell their courses, and keep ' . $keep . '% of every sale.';
require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br">
  <section class="b-ph">
    <div class="b-w">
      <div>
        <span class="b-eb">About Obin Academy</span>
        <h1>Your knowledge. Your school. <i>Your income.</i></h1>
        <p class="b-lead">Obin Academy is a marketplace where creators open their own school and sell their courses, and where learners find real skills from people who do the work.</p>
        <div class="b-acts"><a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a><a class="b-btn o lg" href="<?= e(base_url('courses/index.php')) ?>">Browse schools</a></div>
      </div>
    </div>
  </section>

  <section class="b-strip"><div class="b-w">
    <div><b><?= (int) $stats['creator_count'] ?></b><span>Creators</span></div>
    <div><b><?= (int) $stats['course_count'] ?></b><span>Courses</span></div>
    <div><b><?= (int) $stats['learner_count'] ?>+</b><span>Learners</span></div>
    <div><b><?= (int) $keep ?>%</b><span>Of every sale goes to the creator</span></div>
  </div></section>
  <section class="b-sec"><div class="b-w">
    <div class="b-split2">
      <img src="<?= e(versioned_asset('assets/img/abt-students-laptop.jpg')) ?>" alt="Two learners studying together on a laptop">
      <div>
        <span class="b-eb">About Obin Academy</span>
        <h2 style="font-size:clamp(30px,3.6vw,48px);line-height:1.06;margin:12px 0 18px">Education that creates <i>real results.</i></h2>
        <p class="b-lead">We believe the people who do the work should be the ones who teach it, and get paid for it. So we give every creator a school, a course builder and Mobile Money payments, and take a simple <?= (int) $fee ?>% of each sale. Learners get real skills at a fair price.</p>
      </div>
    </div>
  </div></section>

  <section class="b-sec" style="padding-top:0"><div class="b-w">
    <div class="b-mission"><small>Our mission, simply put</small><p>To help people across Africa turn what they know into income, and help learners find skills that change what they earn.</p></div>
  </div></section>

  <section class="b-sec alt"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Our commitment</span><h2>What we <i>promise you.</i></h2></div>
    <div class="b-cols4"><?php foreach ($commitments as $i => [$title, $desc]): ?><div><small>0<?= $i + 1 ?></small><b><?= e($title) ?></b><span><?= e($desc) ?></span></div><?php endforeach; ?></div>
  </div></section>

  <section class="b-sec alt"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Simple by design</span><h2>How Obin Academy <i>works.</i></h2></div>
    <div class="b-steps"><?php foreach ($howItWorks as $i => [$title, $desc]): ?><div><b class="b-n">STEP 0<?= $i + 1 ?></b><h3><?= e($title) ?></h3><p><?= e($desc) ?></p></div><?php endforeach; ?></div>
  </div></section>

  <section class="b-sec"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Questions</span><h2>Good to <i>know.</i></h2></div>
    <div class="b-faq" style="max-width:820px;margin:0 auto">
      <?php foreach ($aboutFaqs as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
    </div>
  </div></section>

  <section class="b-sec" style="padding-top:20px"><div class="b-w">
    <div class="b-cta"><div><h2>Your school can open today.</h2><p>Share what you know, set your price and keep <?= (int) $keep ?>% of every sale.</p></div><a class="b-btn a lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a></div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>