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

$next = [
    ['Apply', 'Tell us what you want to teach and share a link to a public profile.'],
    ['We review', 'Our team checks your application and emails you once it is decided.'],
    ['Open your school', 'Once approved, your Studio unlocks and you can add your first course.'],
];

// Illustrative only, not tied to any real creator's numbers.
$exampleCoursePrice = 50000.0;
$exampleSalesCount = 50;
$exampleGross = $exampleCoursePrice * $exampleSalesCount;
$examplePlatformFee = $exampleGross * PLATFORM_FEE_RATE;
$exampleCreatorKeep = $exampleGross - $examplePlatformFee;

$pageTitle = 'Create Your School — Obin Academy';
$pageDescription = 'Apply to open your own school on Obin Academy. It takes a couple of minutes, and we review every application.';
$pageCss = ['assets/css/about-page.css', 'assets/css/become-creator.css'];
require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br au">

  <!-- application first -->
  <section class="au-hero bc-top" id="apply">
    <div class="b-w au-hero-in bc-apply">
      <div class="au-hero-copy">
        <span class="au-eb">Create your own school</span>
        <h1>Apply to open <em>your school.</em></h1>
        <p class="au-lead">It takes a couple of minutes. We review every application so learners can trust the schools they find here.</p>
        <ol class="au-list">
          <?php foreach ($next as $i => [$t, $d]): ?>
            <li><small>0<?= $i + 1 ?></small><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
          <?php endforeach; ?>
        </ol>
        <?php if ($paidToCreators > 0): ?>
          <p class="bc-paid"><?= br_ic('check') ?> <span data-count-up data-count-value="<?= (int) round($paidToCreators) ?>" data-count-prefix="UGX " data-count-compact data-count-suffix="">UGX 0</span> already paid out to creators</p>
        <?php endif; ?>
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
    </div>
  </section>

  <!-- the one thing About does not show: a worked example -->
  <section class="au-sec au-soft" id="earnings"><div class="b-w bc-earn-wide">
    <div class="au-text">
      <span class="au-eb">Your earnings</span>
      <h2>See what you'd <em>take home.</em></h2>
      <p class="au-lead">Say you price a course at <?= e(format_money($exampleCoursePrice)) ?> and <?= (int) $exampleSalesCount ?> learners buy it this month.</p>
    </div>
    <aside class="bc-earn">
      <dl>
        <div><dt>Gross sales (<?= (int) $exampleSalesCount ?> &times; <?= e(format_money($exampleCoursePrice)) ?>)</dt><dd><?= e(format_money($exampleGross)) ?></dd></div>
        <div><dt>Obin Academy fee (<?= (int) $fee ?>%)</dt><dd>&minus; <?= e(format_money($examplePlatformFee)) ?></dd></div>
        <div class="total"><dt>You keep (<?= (int) $keep ?>%)</dt><dd><?= e(format_money($exampleCreatorKeep)) ?></dd></div>
      </dl>
      <small>An illustration, not a promise of sales.</small>
    </aside>
  </div></section>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
