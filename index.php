<?php
/**
 * Home page ("Marquee"): a dark full-width opening with search and a scrolling topic ticker, an earnings calculator,
 * a bento grid of creator tools, the schools shelf, a three-step line, two doors (learn / teach), questions.
 * Schools and categories come from the database; the fee is PLATFORM_FEE_RATE. Nothing here is invented data.
 * Styles: assets/css/home-schools.css (hm- classes, scoped under .br); shared pieces from bright.css.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';
require __DIR__ . '/includes/data.php';

$schools = [];
$categories = [];
try { $schools = search_schools('', '', 'popular', 3, 0); } catch (Throwable $e) { $schools = []; }
try { $categories = array_slice(get_categories(), 0, 16); } catch (Throwable $e) { $categories = []; }

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;
$minOut = format_money((float) MIN_WITHDRAWAL_UGX);

$pageTitle = 'Obin Academy — Open your school and sell your courses';
$pageDescription = 'Open your own school on Obin Academy, sell your courses and keep ' . $keep . '% of every sale. Learners pay with MTN or Airtel Mobile Money.';
$pageCss = ['assets/css/home-schools.css'];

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
<div class="br hm">

  <!-- 1. Opening: dark, centred, search first -->
  <section class="hm-open">
    <div class="b-w">
      <span class="hm-pill"><i></i>Schools by creators · Pay with MTN or Airtel Money</span>
      <h1>Teach it. <em>Sell it.</em><br>Keep <b><?= (int) $keep ?>%.</b></h1>
      <p class="hm-sub">Obin Academy is where creators open a school and sell their courses. We take <?= (int) $fee ?>% of each sale, and nothing else.</p>

      <form class="hm-search" action="<?= e(base_url('courses/index.php')) ?>" method="get" role="search">
        <?= br_ic('search') ?>
        <label class="hm-sr" for="hm-q">Search courses and schools</label>
        <input id="hm-q" type="search" name="q" placeholder="What do you want to learn?" autocomplete="off">
        <button type="submit">Search</button>
      </form>

      <div class="hm-or">
        <span>or</span>
        <a href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
      </div>
    </div>

    <?php if ($categories): ?>
    <div class="hm-ticker" aria-label="Topics">
      <div class="hm-track">
        <?php for ($loop = 0; $loop < 2; $loop++): foreach ($categories as $cat): ?>
          <a href="<?= e(base_url('courses/index.php?category=' . rawurlencode($cat['slug']))) ?>"<?= $loop ? ' tabindex="-1" aria-hidden="true"' : '' ?>><?= e($cat['name']) ?></a>
        <?php endforeach; endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 2. Earnings calculator -->
  <section class="hm-sec" id="earn">
    <div class="b-w hm-calc-wrap">
      <div class="hm-calc-copy">
        <span class="hm-kick">For creators</span>
        <h2>See what you would <em>keep.</em></h2>
        <p>Move the sliders. Obin Academy takes <?= (int) $fee ?>% of every sale; the rest is yours, paid out to Mobile Money from <?= e($minOut) ?>.</p>
        <a class="hm-btn" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
        <small>An example for illustration, not a promise of income.</small>
      </div>
      <div class="hm-calc" data-fee="<?= e((string) PLATFORM_FEE_RATE) ?>">
        <label>Course price <b data-out="price"></b>
          <input type="range" min="5000" max="200000" step="5000" value="50000" data-in="price">
        </label>
        <label>Students buying in a month <b data-out="students"></b>
          <input type="range" min="1" max="300" step="1" value="20" data-in="students">
        </label>
        <div class="hm-calc-res">
          <div><small>You keep</small><strong data-out="keep"></strong></div>
          <dl>
            <div><dt>Learners pay</dt><dd data-out="gross"></dd></div>
            <div><dt>Obin Academy (<?= (int) $fee ?>%)</dt><dd data-out="cut"></dd></div>
          </dl>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Bento: what a school gets -->
  <section class="hm-sec hm-tint" id="tools">
    <div class="b-w">
      <div class="hm-head"><span class="hm-kick">Everything in one place</span><h2>A school with <em>everything built in.</em></h2></div>
      <div class="hm-bento">
        <article class="t1"><i><?= br_ic('video') ?></i><h3>Build courses fast</h3><p>Upload video lessons, organise them, set your price and send it for review.</p></article>
        <article class="t2"><i><?= br_ic('wallet') ?></i><h3>Paid by Mobile Money</h3><p>MTN and Airtel Money. Earnings build in your Studio.</p></article>
        <article class="t3"><i><?= br_ic('award') ?></i><h3>Certificates</h3><p>Learners finish your course and get a certificate with your name on it.</p></article>
        <article class="t4"><i><?= br_ic('share') ?></i><h3>Coupons, bundles and gifts</h3><p>Launch discounts, course bundles, and courses bought as gifts.</p></article>
        <article class="t5"><i><?= br_ic('users') ?></i><h3>Know your audience</h3><p>See who viewed, who is interested and who joined, and message your students.</p></article>
        <article class="t6"><i><?= br_ic('chart') ?></i><h3>Instalments and subscriptions</h3><p>Let learners pay in parts, or sell your whole school monthly.</p></article>
      </div>
    </div>
  </section>

  <!-- 4. Schools shelf -->
  <section class="hm-sec" id="schools">
    <div class="b-w">
      <div class="hm-head row"><div><span class="hm-kick">Schools</span><h2>Learn from people who <em>do the work.</em></h2></div><a class="hm-link" href="<?= e(base_url('courses/index.php')) ?>">Browse all schools <?= br_ic('arrow') ?></a></div>
      <?php if ($schools): ?>
        <div class="b-cgrid"><?php foreach ($schools as $sc) echo br_school_card($sc); ?></div>
      <?php else: ?>
        <div class="hm-empty">
          <div class="hm-empty-art" aria-hidden="true"><span>S</span><span>C</span><span>H</span><span>O</span><span>O</span><span>L</span></div>
          <div><h3>The first schools are opening now.</h3><p>Be one of the creators learners find first. Open your school and publish your first course.</p></div>
          <a class="hm-btn" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 5. Three steps on a line -->
  <section class="hm-sec hm-dark" id="how">
    <div class="b-w">
      <div class="hm-head"><span class="hm-kick lime">How it works</span><h2>Idea to first sale in <em>three steps.</em></h2></div>
      <ol class="hm-line">
        <li><b>01</b><h3>Open your school</h3><p>Apply with a link to your public profile. Once approved you get your Studio and your own school page.</p></li>
        <li><b>02</b><h3>Publish a course</h3><p>Add your lessons, set your price and send it for review. Approved courses go live in the marketplace.</p></li>
        <li><b>03</b><h3>Share and get paid</h3><p>Send your school link to your audience. Every sale reaches your earnings, and you keep <?= (int) $keep ?>%.</p></li>
      </ol>
    </div>
  </section>

  <!-- 6. Two doors -->
  <section class="hm-sec" id="doors">
    <div class="b-w hm-doors">
      <a class="hm-door learn" href="<?= e(base_url('courses/index.php')) ?>">
        <img src="<?= e(versioned_asset('assets/img/abt-students-laptop.jpg')) ?>" alt="" loading="lazy">
        <span><small>I want to learn</small><b>Find a school</b><em>Browse courses, pay with Mobile Money, get certified. <?= br_ic('arrow') ?></em></span>
      </a>
      <a class="hm-door teach" href="<?= e(base_url('become-creator.php')) ?>">
        <img src="<?= e(versioned_asset('assets/img/abt-teacher-hijab.jpg')) ?>" alt="" loading="lazy">
        <span><small>I want to teach</small><b>Open your school</b><em>Sell your courses and keep <?= (int) $keep ?>% of every sale. <?= br_ic('arrow') ?></em></span>
      </a>
    </div>
  </section>

  <!-- 7. Questions -->
  <section class="hm-sec hm-tint" id="faq">
    <div class="b-w hm-faq">
      <div class="hm-faq-h"><span class="hm-kick">Questions</span><h2>Good to <em>know.</em></h2><p>Still unsure? <a href="<?= e(base_url('contact.php')) ?>">Talk to us</a>.</p></div>
      <div class="b-faq">
        <?php foreach ($faqs as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 8. Close -->
  <section class="hm-close">
    <div class="b-w">
      <h2>Your school can open <em>today.</em></h2>
      <a class="hm-btn lime" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
    </div>
  </section>
</div>

<script>
(function () {
  var box = document.querySelector('.hm-calc'); if (!box) return;
  var fee = parseFloat(box.dataset.fee) || 0.1;
  var fmt = function (n) { return 'UGX ' + Math.round(n).toLocaleString('en-US'); };
  var price = box.querySelector('[data-in=price]'), students = box.querySelector('[data-in=students]');
  var out = function (k) { return box.querySelector('[data-out=' + k + ']'); };
  function run() {
    var p = +price.value, s = +students.value, gross = p * s, cut = Math.round(gross * fee);
    out('price').textContent = fmt(p); out('students').textContent = s;
    out('gross').textContent = fmt(gross); out('cut').textContent = fmt(cut); out('keep').textContent = fmt(gross - cut);
    [price, students].forEach(function (r) { r.style.setProperty('--p', ((r.value - r.min) / (r.max - r.min) * 100) + '%'); });
  }
  price.addEventListener('input', run); students.addEventListener('input', run); run();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
