<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';

$user = current_user();
$errors = [];
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!$user) {
        redirect('/login.php?redirect=/become-affiliate.php');
    }
    $existingAffiliate = get_affiliate_by_user_id((int) $user['id']);
    if ($existingAffiliate && $existingAffiliate['status'] === 'ACTIVE') {
        $errors[] = "You're already an affiliate partner.";
    } else {
        $motivation = post('motivation');
        if (strlen($motivation) < 20) $errors[] = 'Tell us a bit more about how you plan to share Obin Academy (at least 20 characters).';

        if (!$errors) {
            $existing = db_one('SELECT id FROM affiliate_applications WHERE user_id = ?', [$user['id']]);
            if ($existing) {
                db_run("UPDATE affiliate_applications SET status='PENDING', motivation=?, rejection_reason=NULL, reviewed_at=NULL WHERE id=?", [$motivation, $existing['id']]);
            } else {
                db_insert('INSERT INTO affiliate_applications (user_id, motivation) VALUES (?, ?)', [$user['id'], $motivation]);
            }
            $submitted = true;
        }
    }
}

$myAffiliate = $user ? get_affiliate_by_user_id((int) $user['id']) : null;
$myApplication = $user ? db_one('SELECT * FROM affiliate_applications WHERE user_id = ?', [$user['id']]) : null;

// Real social proof, not a marketing round number — same "actually paid
// out" definition used on the admin financial pages (approved withdrawals,
// not gross accrued earnings).
$paidToAffiliates = (float) (db_one("SELECT COALESCE(SUM(amount),0) AS n FROM withdrawal_requests WHERE status='APPROVED' AND payee_type='AFFILIATE'")['n'] ?? 0);
$stats = get_platform_stats();

$rate = (int) round(AFFILIATE_COMMISSION_RATE * 100);

$facts = [
    [$rate . '%', 'commission on every sale you refer'],
    ['30 days', 'tracking after someone clicks your link'],
    ['Free', 'to join, with no minimum audience'],
    ['MTN + Airtel', 'Mobile Money payouts'],
];

$benefits = [
    ['share', 'Your own tracked link', 'One unique link that credits you automatically for every sale it brings in.'],
    ['book', 'Every course, every school', 'Earn on any course from any creator, not just one. The whole catalogue is yours to share.'],
    ['phone', 'Share anywhere', 'WhatsApp, social media, your blog or your community. Post it where your audience already is.'],
    ['chart', 'Clicks and sales in one place', 'Follow clicks, referrals and earnings from your affiliate dashboard.'],
    ['wallet', 'Paid on Mobile Money', 'Withdraw your earnings to your own MTN or Airtel Mobile Money number when you are ready.'],
    ['check', 'Credited even if they buy later', 'If someone buys within 30 days of clicking your link, the sale is still yours.'],
];

$journey = [
    ['Apply', 'Tell us how you plan to share Obin Academy.'],
    ['Get your link', 'Once approved, your link is waiting in your Affiliate dashboard.'],
    ['Share it', 'Post it on WhatsApp, social media, or anywhere your audience trusts you.'],
    ['Earn ' . $rate . '%', 'Every purchase through your link earns you a commission, paid to Mobile Money.'],
];

// Illustrative only, not tied to any real affiliate's numbers.
$exampleReferredSalePrice = 50000.0;
$exampleReferredSalesCount = 100;
$exampleReferredGross = $exampleReferredSalePrice * $exampleReferredSalesCount;
$exampleAffiliateCommission = $exampleReferredGross * AFFILIATE_COMMISSION_RATE;

$img = fn (string $f) => e(versioned_asset('assets/img/' . $f));

$pageTitle = 'Become an Affiliate Partner — Obin Academy';
$pageDescription = 'Earn ' . $rate . '% commission on every course purchase you refer through your own affiliate link, on any course from any creator on Obin Academy.';
$pageCss = ['assets/css/about-page.css', 'assets/css/become-creator.css', 'assets/css/become-affiliate.css'];
require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br au">

  <!-- hero -->
  <section class="au-hero">
    <div class="b-w au-hero-in">
      <div class="au-hero-copy">
        <span class="au-eb">Affiliate partners</span>
        <h1>Earn by sharing <em>what you love.</em></h1>
        <p class="au-lead">Get your own link and earn <?= (int) $rate ?>% commission whenever someone buys any course, from any creator, through it. No courses to make and nothing to stock.</p>
        <div class="au-acts">
          <a class="b-btn p lg" href="#apply">Apply to earn <?= br_ic('arrow') ?></a>
          <a class="b-btn o lg" href="#earnings">See what you'd earn</a>
        </div>
        <?php if ($paidToAffiliates > 0): ?>
          <p class="bc-paid"><?= br_ic('check') ?> <span data-count-up data-count-value="<?= (int) round($paidToAffiliates) ?>" data-count-prefix="UGX " data-count-compact data-count-suffix="">UGX 0</span> already paid out to affiliates</p>
        <?php endif; ?>
      </div>
      <div class="au-hero-photo af-hero-photo">
        <img src="<?= $img('hero-bg-premium.jpg') ?>" alt="A partner at her laptop with her phone, ready to share her Obin Academy link" width="1920" height="1440" fetchpriority="high">
      </div>
    </div>
  </section>

  <!-- facts -->
  <section class="au-facts"><div class="b-w">
    <?php foreach ($facts as [$big, $small]): ?><div><b><?= e($big) ?></b><span><?= e($small) ?></span></div><?php endforeach; ?>
  </div></section>

  <!-- apply -->
  <section class="au-sec" id="apply"><div class="b-w au-split au-split-top bc-apply">
    <div class="au-text">
      <span class="au-eb">Start your application</span>
      <h2>Apply to become <em>an affiliate.</em></h2>
      <p class="au-lead">It takes a minute. Tell us how you plan to share Obin Academy and we'll review it.</p>
      <ol class="au-list">
        <?php foreach ($journey as $i => [$t, $d]): ?>
          <li><small>0<?= $i + 1 ?></small><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="bc-form">
      <?= '' ?>
<?php if ($myAffiliate && $myAffiliate['status'] === 'ACTIVE'): ?>
      <div class="card card-pad au-card" style="text-align:center;">
        <p>You're already an affiliate partner.</p>
        <a href="<?= e(base_url('dashboard/affiliate.php')) ?>" class="btn btn-primary" style="margin-top:14px;">Go to Affiliate Dashboard</a>
      </div>
    <?php elseif ($submitted || ($myApplication && $myApplication['status'] === 'PENDING')): ?>
      <div class="alert alert-success">Your application has been submitted and is pending review. We'll email you once it's decided.</div>
    <?php else: ?>
      <?php if ($myApplication && $myApplication['status'] === 'REJECTED'): ?>
        <div class="alert alert-error">Your last application was not approved<?= $myApplication['rejection_reason'] ? ': ' . e($myApplication['rejection_reason']) : '.' ?> You're welcome to apply again below.</div>
      <?php endif; ?>
      <?php if ($errors): ?><div class="alert alert-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

      <?php if (!$user): ?>
        <div class="card card-pad au-card" style="text-align:center;">
          <p class="muted">Log in or create an account first to apply.</p>
          <div class="row gap-2 center" style="margin-top:14px;">
            <a href="<?= e(base_url('login.php?redirect=/become-affiliate.php')) ?>" class="btn btn-outline">Log In</a>
            <a href="<?= e(base_url('signup.php?redirect=/become-affiliate.php')) ?>" class="btn btn-primary">Sign Up</a>
          </div>
        </div>
      <?php else: ?>
        <form method="post" class="card card-pad au-card">
          <?= csrf_field() ?>
          <div class="field"><label for="motivation">How do you plan to share Obin Academy?</label><textarea id="motivation" name="motivation" rows="4" required placeholder="e.g. My WhatsApp community, social media following, church group, students I mentor..."><?= e($myApplication['motivation'] ?? '') ?></textarea></div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Submit Application</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    </div>
  </div></section>

  <!-- what you get -->
  <section class="au-sec au-soft"><div class="b-w">
    <div class="au-head">
      <div><span class="au-eb">What you get</span><h2>Everything you need to <em>earn as a partner.</em></h2></div>
      <p class="au-lead">A tracked link, clear reporting and Mobile Money payouts, so sharing Obin Academy works like a real side income.</p>
    </div>
    <div class="au-cards">
      <?php foreach ($benefits as $i => [$ic, $t, $d]): ?>
        <article><div class="au-card-top"><i><?= br_ic($ic) ?></i><small>0<?= $i + 1 ?></small></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div></section>

  <!-- earnings + photo -->
  <section class="au-sec" id="earnings"><div class="b-w af-earn">
    <div class="af-earn-photo"><img src="<?= $img('abt-video-call.jpg') ?>" alt="A creator presenting to an online audience" width="736" height="1051" loading="lazy"></div>
    <div class="af-earn-body">
      <span class="au-eb">Your earnings</span>
      <h2>See what <?= (int) $rate ?>% <em>looks like.</em></h2>
      <p class="au-lead">Say your link drives <?= (int) $exampleReferredSalesCount ?> course purchases this month, averaging <?= e(format_money($exampleReferredSalePrice)) ?> each.</p>
      <aside class="bc-earn">
        <dl>
          <div><dt>Sales referred (<?= (int) $exampleReferredSalesCount ?> &times; <?= e(format_money($exampleReferredSalePrice)) ?>)</dt><dd><?= e(format_money($exampleReferredGross)) ?></dd></div>
          <div class="total"><dt>You earn (<?= (int) $rate ?>%)</dt><dd><?= e(format_money($exampleAffiliateCommission)) ?></dd></div>
        </dl>
        <small>An illustration, not a promise of sales. Paid to your MTN or Airtel Mobile Money.</small>
      </aside>
    </div>
  </div></section>

  <!-- closing band -->
  <section class="au-band" style="--au-bg:url('<?= $img('about/couch-learner.jpg') ?>')">
    <div class="b-w">
      <p>Your network has value. Start earning from it.</p>
      <a class="b-btn p lg" href="#apply">Apply now <?= br_ic('arrow') ?></a>
    </div>
  </section>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
