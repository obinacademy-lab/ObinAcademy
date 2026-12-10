<?php
/**
 * Home page: Obin Academy is a marketplace where creators open a school and sell their courses.
 * Schools and categories come from the database; the fee shown is PLATFORM_FEE_RATE.
 * Styles: assets/css/bright.css (b- classes) plus assets/css/home-schools.css (hs- classes), both scoped under .br.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';
require __DIR__ . '/includes/data.php';

$schools = [];
$categories = [];
try { $schools = search_schools('', '', 'popular', 3, 0); } catch (Throwable $e) { $schools = []; }
try { $categories = array_slice(get_categories(), 0, 14); } catch (Throwable $e) { $categories = []; }

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;
$minOut = format_money((float) MIN_WITHDRAWAL_UGX);
$examples = [];
foreach ([20000, 50000, 100000] as $price) {
    $cut = round($price * PLATFORM_FEE_RATE);
    $examples[] = [$price, $price - $cut, $cut];
}

$pageTitle = 'Obin Academy — Open your school and sell your courses';
$pageDescription = 'Open your own school on Obin Academy, sell your courses and keep ' . $keep . '% of every sale. Learners pay with MTN or Airtel Mobile Money.';
$pageCss = ['assets/css/home-schools.css'];

$features = [
    ['video', 'A course builder that stays out of your way', 'Upload video lessons, organise them into a course and publish when you are ready. Our team reviews each course before it goes live.'],
    ['wallet', 'Paid by Mobile Money', 'Learners pay with MTN or Airtel Money. Your earnings build up in your Studio and you withdraw from ' . $minOut . '.'],
    ['award', 'Certificates with your name', 'Learners who finish your course receive a certificate, which is one more reason to recommend you.'],
    ['share', 'Coupons, bundles and gifts', 'Run a launch discount, sell courses together as a bundle, or let a buyer gift a course to a friend.'],
    ['users', 'Know your audience', 'See who viewed your courses, who is interested and who has joined, and message your students from one place.'],
    ['chart', 'Instalments and subscriptions', 'Let learners pay in instalments, or offer your whole school as a monthly subscription.'],
];
$steps = [
    ['Open your school', 'Apply with a link to your public profile. Once approved you get your Studio and a school page with your name on it.'],
    ['Build and publish a course', 'Add your lessons, set your price and send it for review. Approved courses appear in the marketplace.'],
    ['Share it and get paid', 'Send your school link to your audience. Every sale reaches your earnings, and you keep ' . $keep . '% of it.'],
];
$faqs = [
    ['How much does Obin Academy take?', 'Obin Academy takes ' . $fee . '% of every sale on the platform, for every school. You keep ' . $keep . '%.'],
    ['When do I get paid?', 'Your earnings build up in your Studio. Once your balance reaches ' . $minOut . ' you can withdraw it to Mobile Money.'],
    ['Who can open a school?', 'Anyone with something worth teaching. Apply with a link to your public profile and we will review it.'],
    ['Who approves my courses?', 'The Obin Academy team reviews each course before it appears in the marketplace, so learners know what they are buying.'],
    ['How do learners pay?', 'With MTN or Airtel Mobile Money. A prompt arrives on their phone and they confirm with their PIN.'],
    ['Do I keep my audience?', 'Yes. You can see who viewed and joined your courses, and message your students.'],
];

require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br">

  <section class="hs-hero">
    <div class="b-w">
      <div class="hs-copy">
        <span class="b-eb">The marketplace for creators</span>
        <h1>Open your school.<br><i>Sell your courses.</i><br>Keep <?= (int) $keep ?>%.</h1>
        <p class="b-lead">Obin Academy gives every creator a school page, a course builder and Mobile Money payments. We take <?= (int) $fee ?>% of each sale. That is all.</p>
        <div class="b-acts">
          <a class="b-btn p lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
          <a class="b-btn o lg" href="<?= e(base_url('courses/index.php')) ?>">Browse schools</a>
        </div>
        <ul class="hs-trust">
          <li><?= br_ic('check') ?>No setup fee</li>
          <li><?= br_ic('check') ?>MTN &amp; Airtel Money</li>
          <li><?= br_ic('check') ?>Withdraw from <?= e($minOut) ?></li>
        </ul>
      </div>

      <div class="hs-stage" aria-hidden="true">
        <div class="hs-shop">
          <div class="hs-bar"><i></i><i></i><i></i><span>obinacademy.site / your-school</span></div>
          <div class="hs-cover">
            <div class="hs-av">YS</div>
            <div class="hs-id"><b>Your School</b><small>Your name · your courses</small></div>
            <span class="hs-follow">Follow</span>
          </div>
          <div class="hs-grid">
            <div class="hs-course"><img src="<?= e(versioned_asset('assets/img/home/offer-students.jpg')) ?>" alt="" loading="eager"><b>Your first course</b><small>Add your price</small></div>
            <div class="hs-course"><img src="<?= e(versioned_asset('assets/img/home/offer-couch.jpg')) ?>" alt="" loading="eager"><b>Another course</b><small>Add your price</small></div>
            <div class="hs-course"><img src="<?= e(versioned_asset('assets/img/home/offer-professor.jpg')) ?>" alt="" loading="eager"><b>A bundle</b><small>Add your price</small></div>
          </div>
        </div>
        <div class="hs-toast">
          <span class="hs-toast-ic"><?= br_ic('wallet') ?></span>
          <div><small>Example sale · MTN Mobile Money</small><b>You keep <?= e(format_money((float) (50000 - round(50000 * PLATFORM_FEE_RATE)))) ?></b><em>of <?= e(format_money(50000.0)) ?></em></div>
        </div>
        <span class="hs-tag">Example preview</span>
      </div>
    </div>
  </section>

  <section class="b-strip"><div class="b-w">
    <div><b><?= (int) $fee ?>%</b><span>The only fee we take</span></div>
    <div><b><?= (int) $keep ?>%</b><span>Of every sale is yours</span></div>
    <div><b><?= e(str_replace('UGX ', '', $minOut)) ?></b><span>UGX minimum withdrawal</span></div>
    <div><b>MoMo</b><span>MTN and Airtel Money</span></div>
  </div></section>

  <section class="b-sec" id="schools"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Schools</span><h2>Learn from people who <i>do the work.</i></h2><p class="b-lead">Every school is run by a creator and sells its own courses. Find one, or search for the skill you want.</p></div>
    <form class="hs-search" action="<?= e(base_url('courses/index.php')) ?>" method="get">
      <?= br_ic('search') ?>
      <label class="hs-sr" for="hs-q">Search courses and schools</label>
      <input id="hs-q" type="search" name="q" placeholder="Search a skill, a course or a school" autocomplete="off">
      <button class="b-btn p" type="submit">Search</button>
    </form>
    <?php if ($schools): ?>
      <div class="b-cgrid"><?php foreach ($schools as $sc) echo br_school_card($sc); ?></div>
      <p class="b-note"><a href="<?= e(base_url('courses/index.php')) ?>" style="color:var(--link);font-weight:600">Browse all schools →</a></p>
    <?php else: ?>
      <div class="hs-empty">
        <div><b>The first schools are opening now.</b><p>Be one of the creators learners find first. Open your school and publish your first course.</p></div>
        <a class="b-btn a lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
      </div>
    <?php endif; ?>
  </div></section>

  <?php if ($categories): ?>
  <section class="b-sec alt" id="categories"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Topics</span><h2>Whatever you teach, there is <i>a place for it.</i></h2></div>
    <div class="hs-cats">
      <?php foreach ($categories as $cat): ?><a href="<?= e(base_url('courses/index.php?category=' . rawurlencode($cat['slug']))) ?>"><?= e($cat['name']) ?></a><?php endforeach; ?>
      <a class="all" href="<?= e(base_url('courses/index.php')) ?>">All topics →</a>
    </div>
  </div></section>
  <?php endif; ?>

  <section class="b-sec" id="school-tools"><div class="b-w">
    <div class="b-sh"><span class="b-eb">For creators</span><h2>Everything a school needs, <i>in one place.</i></h2><p class="b-lead">You focus on teaching. Obin Academy handles the page, the payments and the paperwork.</p></div>
    <div class="b-feat"><?php foreach ($features as [$ic, $title, $text]): ?><div><i><?= br_ic($ic) ?></i><b><?= e($title) ?></b><span><?= e($text) ?></span></div><?php endforeach; ?></div>
  </div></section>

  <section class="b-sec alt" id="how"><div class="b-w">
    <div class="b-sh"><span class="b-eb">How it works</span><h2>From idea to first sale in <i>three steps.</i></h2></div>
    <div class="hs-steps">
      <?php foreach ($steps as $i => [$title, $text]): ?><div><em><?= $i + 1 ?></em><b><?= e($title) ?></b><p><?= e($text) ?></p></div><?php endforeach; ?>
    </div>
  </div></section>

  <section class="b-sec dark" id="money"><div class="b-w hs-money">
    <div>
      <span class="b-eb">The simple deal</span>
      <h2>We take <i><?= (int) $fee ?>%.</i><br>You keep the rest.</h2>
      <p class="b-lead">One rule for every school and every sale on the platform. No tiers, no hidden charges. Here is what a sale looks like.</p>
      <a class="b-btn a lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
    </div>
    <div class="hs-table" role="table" aria-label="What you keep from a sale">
      <div class="hs-th" role="row"><span>Course price</span><span>You keep</span><span>Obin Academy</span></div>
      <?php foreach ($examples as [$price, $mine, $cut]): ?>
        <div class="hs-tr" role="row"><span><?= e(format_money((float) $price)) ?></span><b><?= e(format_money((float) $mine)) ?></b><span><?= e(format_money((float) $cut)) ?></span></div>
      <?php endforeach; ?>
      <p>Withdraw to Mobile Money once your balance reaches <?= e($minOut) ?>.</p>
    </div>
  </div></section>

  <section class="b-sec" id="learners"><div class="b-w hs-learn">
    <div class="hs-photo"><img src="<?= e(versioned_asset('assets/img/abt-video-call.jpg')) ?>" alt="A creator teaching an online class" loading="lazy"></div>
    <div>
      <span class="b-eb">For learners</span>
      <h2>Learn a real skill from a real <i>creator.</i></h2>
      <ul class="hs-list">
        <li><?= br_ic('phone') ?><div><b>Pay with Mobile Money</b><span>MTN or Airtel Money, confirmed on your phone.</span></div></li>
        <li><?= br_ic('award') ?><div><b>Finish and get certified</b><span>Complete a course and receive your certificate.</span></div></li>
        <li><?= br_ic('share') ?><div><b>Gift a course</b><span>Send a course to a friend or family member.</span></div></li>
      </ul>
      <a class="b-btn p lg" href="<?= e(base_url('courses/index.php')) ?>">Browse schools <?= br_ic('arrow') ?></a>
    </div>
  </div></section>

  <section class="b-sec alt" id="faq"><div class="b-w">
    <div class="b-sh"><span class="b-eb">Questions</span><h2>Good to <i>know.</i></h2></div>
    <div class="b-faq" style="max-width:820px;margin:0 auto">
      <?php foreach ($faqs as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
    </div>
  </div></section>

  <section class="b-sec" style="padding-top:20px"><div class="b-w">
    <div class="b-cta"><div><h2>Your school can open today.</h2><p>Share what you know, set your price and keep <?= (int) $keep ?>% of every sale.</p></div><a class="b-btn a lg" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a></div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
