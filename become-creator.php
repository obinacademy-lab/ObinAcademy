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
        redirect('/login.php?redirect=/become-creator.php');
    }
    if (in_array($user['role'], ['CREATOR', 'ADMIN'], true)) {
        $errors[] = 'You already have creator access.';
    } else {
        $expertise = post('expertise');
        $motivation = post('motivation');
        // A public profile (TikTok, YouTube, Instagram, Facebook, LinkedIn or a website) so the
        // application can be checked against a real presence. https:// is added if they leave it off.
        $socialLink = post('socialLink');
        if ($socialLink !== '' && !preg_match('#^https?://#i', $socialLink)) $socialLink = 'https://' . $socialLink;
        $socialHost = (string) parse_url($socialLink, PHP_URL_HOST);
        if ($socialLink === '' || !filter_var($socialLink, FILTER_VALIDATE_URL) || !str_contains($socialHost, '.') || strlen($socialLink) > 500) {
            $errors[] = 'Add a link to your TikTok, YouTube, Instagram or other public profile so we can verify you.';
        }
        if (strlen($expertise) < 10) $errors[] = "Tell us what you'd like to teach (at least 10 characters).";
        if (strlen($motivation) < 20) $errors[] = 'Tell us a bit more about why you want to teach (at least 20 characters).';

        if (!$errors) {
            $existing = db_one('SELECT id FROM creator_applications WHERE user_id = ?', [$user['id']]);
            try {
                if ($existing) {
                    db_run("UPDATE creator_applications SET status='PENDING', expertise=?, motivation=?, social_link=?, rejection_reason=NULL, reviewed_at=NULL WHERE id=?", [$expertise, $motivation, $socialLink, $existing['id']]);
                } else {
                    db_insert('INSERT INTO creator_applications (user_id, expertise, motivation, social_link) VALUES (?, ?, ?, ?)', [$user['id'], $expertise, $motivation, $socialLink]);
                }
            } catch (Throwable $e) {
                // The social_link column isn't there yet (migration not applied): keep the link inside
                // the motivation text so no application is ever lost.
                $motivation .= "\n\nProfile: " . $socialLink;
                if ($existing) {
                    db_run("UPDATE creator_applications SET status='PENDING', expertise=?, motivation=?, rejection_reason=NULL, reviewed_at=NULL WHERE id=?", [$expertise, $motivation, $existing['id']]);
                } else {
                    db_insert('INSERT INTO creator_applications (user_id, expertise, motivation) VALUES (?, ?, ?)', [$user['id'], $expertise, $motivation]);
                }
            }
            $submitted = true;
        }
    }
}

$myApplication = $user ? db_one('SELECT * FROM creator_applications WHERE user_id = ?', [$user['id']]) : null;

// Real social proof, not a marketing round number — same "actually paid
// out" definition used on the admin financial pages (approved withdrawals,
// not gross accrued earnings).
$paidToCreators = (float) (db_one("SELECT COALESCE(SUM(amount),0) AS n FROM withdrawal_requests WHERE status='APPROVED' AND payee_type='CREATOR'")['n'] ?? 0);
$stats = get_platform_stats();

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;
$minWithdraw = number_format((int) MIN_WITHDRAWAL_UGX);

$facts = [
    [$keep . '%', 'of every sale is yours'],
    [$fee . '%', 'is our only fee. Nothing else.'],
    ['MTN + Airtel', 'Mobile Money, no card needed'],
    ['UGX ' . $minWithdraw, 'minimum to withdraw your earnings'],
];

$benefits = [
    ['home', 'Your own school page', 'A page with your name, banner and logo, a link you can share anywhere, and learners who can follow you.'],
    ['wallet', 'Keep ' . $keep . '% of every sale', 'Obin Academy takes ' . $fee . '%. The rest is yours, on every course, every time.'],
    ['video', 'Video, PDFs and certificates', 'Upload video lessons and PDFs, bundle courses together, and certificates are issued to learners automatically.'],
    ['chart', 'Set your price, track your sales', 'You decide what your knowledge is worth, and follow enrolments and earnings from your Studio.'],
    ['phone', 'Paid on Mobile Money', 'Learners pay with MTN or Airtel Money. You withdraw to your own Mobile Money number from UGX ' . $minWithdraw . '.'],
    ['globe', 'Reach learners anywhere', 'Your school is listed in the marketplace, so people looking for new skills can find you.'],
];

$steps = [
    ['Apply to open your school', 'Tell us what you teach and share a public profile so we can verify you.'],
    ['Build your first course', 'Add modules, upload video or PDF lessons and choose your price from the Creator Studio.'],
    ['Publish to your school', 'Our team reviews your course, then it goes live on your school page for every learner to find.'],
    ['Earn from every sale', 'Keep ' . $keep . '% of every sale and withdraw it to your Mobile Money.'],
];

$next = [
    ['Apply', 'Fill in the short form with what you want to teach and a link to a public profile.'],
    ['We review', 'Our team checks your application and emails you once it is decided.'],
    ['Open your school', 'Once approved, your Studio unlocks and you can add your first course.'],
];

// Illustrative only, not tied to any real creator's numbers.
$exampleCoursePrice = 50000.0;
$exampleSalesCount = 50;
$exampleGross = $exampleCoursePrice * $exampleSalesCount;
$examplePlatformFee = $exampleGross * PLATFORM_FEE_RATE;
$exampleCreatorKeep = $exampleGross - $examplePlatformFee;

$img = fn (string $f) => e(versioned_asset('assets/img/about/' . $f));

$pageTitle = 'Create Your School — Obin Academy';
$pageDescription = 'Turn your knowledge into income. Create your own school on Obin Academy, publish courses, set your prices and keep ' . $keep . '% of every sale.';
$pageCss = ['assets/css/about-page.css', 'assets/css/become-creator.css'];
require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br au">

  <!-- hero -->
  <section class="au-hero">
    <div class="b-w au-hero-in">
      <div class="au-hero-copy">
        <span class="au-eb">Create your own school</span>
        <h1>Turn what you know into <em>income.</em></h1>
        <p class="au-lead">Open your school on Obin Academy, publish video and PDF courses, set your own prices and keep <?= (int) $keep ?>% of every sale, paid to your Mobile Money.</p>
        <div class="au-acts">
          <a class="b-btn p lg" href="#apply">Apply now <?= br_ic('arrow') ?></a>
          <a class="b-btn o lg" href="#how-it-works">See how it works</a>
        </div>
        <?php if ($paidToCreators > 0): ?>
          <p class="bc-paid"><?= br_ic('check') ?> <span data-count-up data-count-value="<?= (int) round($paidToCreators) ?>" data-count-prefix="UGX " data-count-compact data-count-suffix="">UGX 0</span> already paid out to creators</p>
        <?php endif; ?>
      </div>
      <div class="au-hero-photo"><img src="<?= $img('teacher-hijab.jpg') ?>" alt="A teacher explaining a lesson at a board" width="1000" height="1500" fetchpriority="high"></div>
    </div>
  </section>

  <!-- facts -->
  <section class="au-facts"><div class="b-w">
    <?php foreach ($facts as [$big, $small]): ?><div><b><?= e($big) ?></b><span><?= e($small) ?></span></div><?php endforeach; ?>
  </div></section>

  <!-- what you get -->
  <section class="au-sec"><div class="b-w">
    <div class="au-head">
      <div><span class="au-eb">What you get</span><h2>Everything you need to run <em>your own school.</em></h2></div>
      <p class="au-lead">From your first upload to your first withdrawal, Obin Academy gives you the tools to build a real teaching business.</p>
    </div>
    <div class="au-cards">
      <?php foreach ($benefits as $i => [$ic, $t, $d]): ?>
        <article><div class="au-card-top"><i><?= br_ic($ic) ?></i><small>0<?= $i + 1 ?></small></div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
      <?php endforeach; ?>
    </div>
  </div></section>

  <!-- how it works + earnings -->
  <section class="au-sec au-soft" id="how-it-works"><div class="b-w au-split au-split-top">
    <div class="au-text">
      <span class="au-eb">Simple by design</span>
      <h2>How it works, and <em>what you'll earn.</em></h2>
      <ol class="au-list">
        <?php foreach ($steps as $i => [$t, $d]): ?>
          <li><small>0<?= $i + 1 ?></small><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <aside class="bc-earn">
      <span class="au-eb">Your earnings</span>
      <h3>See the <?= (int) $keep ?>/<?= (int) $fee ?> split in practice</h3>
      <p>Say you price a course at <?= e(format_money($exampleCoursePrice)) ?> and <?= (int) $exampleSalesCount ?> learners buy it this month.</p>
      <dl>
        <div><dt>Gross sales (<?= (int) $exampleSalesCount ?> &times; <?= e(format_money($exampleCoursePrice)) ?>)</dt><dd><?= e(format_money($exampleGross)) ?></dd></div>
        <div><dt>Obin Academy fee (<?= (int) $fee ?>%)</dt><dd>&minus; <?= e(format_money($examplePlatformFee)) ?></dd></div>
        <div class="total"><dt>You keep</dt><dd><?= e(format_money($exampleCreatorKeep)) ?></dd></div>
      </dl>
      <small>An illustration, not a promise of sales. You withdraw your earnings to MTN or Airtel Mobile Money.</small>
    </aside>
  </div></section>

  <!-- photo band -->
  <section class="au-band" style="--au-bg:url('<?= $img('finance-creator.jpg') ?>')">
    <div class="b-w">
      <p>Your knowledge has value. Start earning from it.</p>
      <a class="b-btn p lg" href="#apply">Apply now <?= br_ic('arrow') ?></a>
    </div>
  </section>

  <!-- apply -->
  <section class="au-sec" id="apply"><div class="b-w au-split au-split-top bc-apply">
    <div class="au-text">
      <span class="au-eb">Start your application</span>
      <h2>Apply to create <em>your school.</em></h2>
      <p class="au-lead">It takes a couple of minutes. We review every application so learners can trust the schools they find here.</p>
      <ol class="au-list">
        <?php foreach ($next as $i => [$t, $d]): ?>
          <li><small>0<?= $i + 1 ?></small><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="bc-form">
      <?= '' ?>
<?php if ($user && in_array($user['role'], ['CREATOR', 'ADMIN'], true)): ?>
      <div class="card card-pad au-card" style="text-align:center;">
        <p>You already have creator access.</p>
        <a href="<?= e(base_url('dashboard/creator/index.php')) ?>" class="btn btn-primary" style="margin-top:14px;">Go to Creator Dashboard</a>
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
            <a href="<?= e(base_url('login.php?redirect=/become-creator.php')) ?>" class="btn btn-outline">Log In</a>
            <a href="<?= e(base_url('signup.php?redirect=/become-creator.php')) ?>" class="btn btn-primary">Sign Up</a>
          </div>
        </div>
      <?php else: ?>
        <form method="post" class="card card-pad au-card">
          <?= csrf_field() ?>
          <div class="field"><label for="expertise">What would you like to teach?</label><textarea id="expertise" name="expertise" rows="3" required placeholder="e.g. Personal finance, digital marketing, farming techniques..."><?= e($myApplication['expertise'] ?? '') ?></textarea></div>
          <div class="field"><label for="motivation">Why do you want to teach on Obin Academy?</label><textarea id="motivation" name="motivation" rows="4" required placeholder="Tell us about your experience and what makes you a great teacher."><?= e($myApplication['motivation'] ?? '') ?></textarea></div>
          <div class="field"><label for="socialLink">Your TikTok, YouTube or Instagram link</label><input id="socialLink" name="socialLink" type="text" inputmode="url" required placeholder="e.g. tiktok.com/@yourname" value="<?= e($_POST['socialLink'] ?? ($myApplication['social_link'] ?? '')) ?>"><p class="help">We use this to verify your creator presence. Any public profile or page where people can see your work is fine.</p></div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Submit Application</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    </div>
  </div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
