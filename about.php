<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;
$minWithdraw = number_format((int) MIN_WITHDRAWAL_UGX);

$facts = [
    [$keep . '%', 'of every sale goes to the creator'],
    [$fee . '%', 'is our only fee. Nothing else.'],
    ['MTN + Airtel', 'Mobile Money, no card needed'],
    ['UGX ' . $minWithdraw, 'minimum to withdraw your earnings'],
];

$whyCreators = [
    ['home', 'A school with your name on it', 'Your own page with your banner, logo and courses, a link you can share anywhere, and learners who can follow you.'],
    ['wallet', 'Keep ' . $keep . '% of every sale', 'Set your own price. We take ' . $fee . '% and the rest is yours, on every course, every time.'],
    ['phone', 'Paid on Mobile Money', 'Learners pay with MTN or Airtel Money. You withdraw to your own Mobile Money number from UGX ' . $minWithdraw . '.'],
    ['video', 'A course builder that does the work', 'Upload video lessons and PDFs, bundle courses together, and certificates are issued to your learners automatically.'],
    ['users', 'Learners who are ready to buy', 'Your school is listed in the marketplace, so people looking for new skills can find you, not only your own followers.'],
    ['award', 'A reputation that grows', 'Every course is reviewed before it goes live, and learners can rate and discuss it, so your school earns trust over time.'],
];

$whyLearners = [
    ['phone', 'Pay with Mobile Money', 'No bank card. Approve a prompt from MTN or Airtel Money on your phone and your course opens straight away.'],
    ['users', 'Learn from people who do the work', 'Schools are run by creators who teach what they practise, not by a faceless library of videos.'],
    ['lock', 'Courses checked before they go live', 'Our team reviews every course, so you know what you are buying before you pay.'],
    ['play', 'Study on any phone', 'Video lessons, PDFs and your progress all work on a smartphone, tablet or laptop. No laptop needed.'],
    ['award', 'A certificate when you finish', 'Complete a course and your certificate is issued, ready to view, download and share.'],
    ['chat', 'Ask, review, join the discussion', 'Every course has reviews and a discussion, so you can ask questions and see what other learners think.'],
];

$howItWorks = [
    ['A creator opens a school', 'Anyone with something to teach applies, gets a school page with their name on it and a Studio to manage it.'],
    ['They publish courses', 'Video lessons, PDFs and certificates, set at the creator\'s own price. Our team reviews each course before it goes live.'],
    ['Learners pay with Mobile Money', 'MTN or Airtel Money, confirmed on the learner\'s phone. The course is theirs to keep.'],
    ['The creator keeps ' . $keep . '%', 'Obin Academy takes ' . $fee . '% of every sale. The rest goes to the creator, who withdraws it to Mobile Money.'],
];

$aboutFaqs = [
    ['How do I pay?', 'With MTN or Airtel Mobile Money. You approve a prompt on your phone and your course opens straight away.'],
    ['How much does Obin Academy take?', 'Obin Academy takes ' . $fee . '% of every sale on the platform. The creator keeps ' . $keep . '%.'],
    ['Do I need a laptop?', 'No. Everything works in the browser on your phone, tablet or laptop.'],
    ['Will I get a certificate?', 'Yes. Finish a course and your certificate is issued, ready to view and share.'],
    ['How do I open a school?', 'Create an account, apply to open your school, and once you are approved you can add your courses from your Studio.'],
];

$img = fn (string $f) => e(versioned_asset('assets/img/about/' . $f));

$pageTitle = 'About Us — Obin Academy';
$pageDescription = 'Obin Academy is the marketplace where creators open a school and sell their courses, and keep ' . $keep . '% of every sale.';
$pageCss = ['assets/css/about-page.css'];
require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br au">

  <!-- 1. hero -->
  <section class="au-hero">
    <div class="b-w au-hero-in">
      <div class="au-hero-copy">
        <span class="au-eb">About Obin Academy</span>
        <h1>Where creators build schools and learners build <em>futures.</em></h1>
        <p class="au-lead">Obin Academy is a marketplace where anyone with real skills opens their own school and sells their courses, and where learners find practical skills from people who do the work.</p>
        <div class="au-acts">
          <a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
          <a class="b-btn o lg" href="<?= e(base_url('courses/index.php')) ?>">Browse schools</a>
        </div>
      </div>
      <div class="au-hero-photo"><img src="<?= $img('finance-creator.jpg') ?>" alt="A creator filming a lesson with a ring light and laptop" width="1500" height="1000" fetchpriority="high"></div>
    </div>
  </section>

  <!-- 2. facts -->
  <section class="au-facts"><div class="b-w">
    <?php foreach ($facts as [$big, $small]): ?><div><b><?= e($big) ?></b><span><?= e($small) ?></span></div><?php endforeach; ?>
  </div></section>

  <!-- 3. story -->
  <section class="au-sec"><div class="b-w au-split">
    <div class="au-photo"><img src="<?= $img('students-laptop.jpg') ?>" alt="Two learners studying together on a laptop" width="1000" height="1500" loading="lazy"></div>
    <div class="au-text">
      <span class="au-eb">Our story</span>
      <h2>Education that creates <em>real results.</em></h2>
      <p class="au-lead">We believe the people who do the work should be the ones who teach it, and get paid for it. So every creator on Obin Academy gets a school, a course builder and Mobile Money payments, for one simple fee.</p>
      <dl class="au-values">
        <div><dt>Practical</dt><dd>Skills you can use this week, not theory for its own sake.</dd></div>
        <div><dt>Local</dt><dd>Built for Uganda: Mobile Money, phone-first, priced in shillings.</dd></div>
        <div><dt>Fair</dt><dd>One <?= (int) $fee ?>% fee on every sale, and creators keep the rest.</dd></div>
      </dl>
    </div>
  </div></section>

  <!-- 4. mission -->
  <section class="au-mission"><div class="b-w">
    <span class="au-eb">Our mission</span>
    <p>To help people across Africa turn what they know into income, and help learners find skills that change what they earn.</p>
  </div></section>

  <!-- 5. why creators -->
  <section class="au-sec au-soft" id="creators"><div class="b-w">
    <div class="au-head">
      <div><span class="au-eb">For creators</span><h2>Why creators join <em>Obin Academy.</em></h2></div>
      <p class="au-lead">Turn what you know into a school people pay for, without building a website or chasing payments.</p>
    </div>
    <div class="au-wide"><img src="<?= $img('creator-earnings.jpg') ?>" alt="A creator relaxing on a sofa, checking his phone" width="1500" height="1000" loading="lazy"></div>
    <div class="au-cards">
      <?php foreach ($whyCreators as $i => [$ic, $t, $d]): ?>
        <article><div class="au-card-top"><i><?= br_ic($ic) ?></i><small>0<?= $i + 1 ?></small></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
      <?php endforeach; ?>
    </div>
    <div class="au-acts c"><a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a></div>
  </div></section>

  <!-- 6. why learners -->
  <section class="au-sec" id="learners"><div class="b-w au-split au-split-top">
    <div class="au-photo sticky"><img src="<?= $img('reading-growth.jpg') ?>" alt="A learner reading a book next to a video editing setup" width="1124" height="1500" loading="lazy"></div>
    <div class="au-text">
      <span class="au-eb">For learners</span>
      <h2>Why learners join <em>Obin Academy.</em></h2>
      <p class="au-lead">Real skills from real people, paid for the way you already pay, and learned on the phone in your pocket.</p>
      <ol class="au-list">
        <?php foreach ($whyLearners as $i => [$ic, $t, $d]): ?>
          <li><small>0<?= $i + 1 ?></small><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
        <?php endforeach; ?>
      </ol>
      <div class="au-acts"><a class="b-btn p lg" href="<?= e(base_url('courses/index.php')) ?>">Browse schools <?= br_ic('arrow') ?></a></div>
    </div>
  </div></section>

  <!-- 7. photo band -->
  <section class="au-band" style="--au-bg:url('<?= $img('teacher-math.jpg') ?>')">
    <div class="b-w">
      <p>“The people who do the work should be the ones who teach it, and get paid for it.”</p>
      <a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Start your school <?= br_ic('arrow') ?></a>
    </div>
  </section>

  <!-- 8. how it works -->
  <section class="au-sec"><div class="b-w">
    <div class="au-head one"><div><span class="au-eb">Simple by design</span><h2>How Obin Academy <em>works.</em></h2></div></div>
    <div class="au-steps"><?php foreach ($howItWorks as $i => [$title, $desc]): ?><div><small>Step 0<?= $i + 1 ?></small><h3><?= e($title) ?></h3><p><?= e($desc) ?></p></div><?php endforeach; ?></div>
  </div></section>

  <!-- 9. faq -->
  <section class="au-sec au-soft"><div class="b-w">
    <div class="au-head one"><div><span class="au-eb">Questions</span><h2>Good to <em>know.</em></h2></div></div>
    <div class="b-faq" style="max-width:820px;margin:0 auto">
      <?php foreach ($aboutFaqs as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
    </div>
  </div></section>

  <!-- 10. cta -->
  <section class="au-sec"><div class="b-w">
    <div class="au-cta"><div><h2>Your school can open today.</h2><p>Share what you know, set your price and keep <?= (int) $keep ?>% of every sale.</p></div><a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a></div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
