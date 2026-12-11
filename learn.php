<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/enroll_panel.php';
require __DIR__ . '/includes/enrollment.php';
require_once __DIR__ . '/includes/school_subscriptions.php';
require_once __DIR__ . '/includes/installments.php';

$user = current_user();
$slug = query_param('slug');
$course = get_course_by_slug($slug);
if (!$course) { http_response_code(404); exit('Course not found'); }

$isOwner = $user && (int) $user['id'] === (int) $course['creator_user_id'];
$enrollment = $user
    ? db_one('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?', [$user['id'], $course['id']])
    : guest_enrollment_for_course((int) $course['id']);

// A learner with an active subscription to THIS SPECIFIC course (courses.
// subscription_included = 0 opts a course out entirely — the creator sells
// it separately even to subscribers, see enroll_panel.php) has access
// without ever buying it individually — but a subscription unlocks only
// one course at a time per creator, not every course they publish; see
// includes/school_subscriptions.php. Progress tracking, certificates, and
// stream.php's own access check all key off an enrollments row, so lazily
// create one (source=SUBSCRIPTION, no expires_at — its access is
// re-checked live against the subscription below, not this row) the first
// time they open the course, rather than teaching every downstream file
// about subscriptions too. A PURCHASE-sourced row is never touched by this.
$courseIsSubscriptionIncluded = ($course['creator_pricing_model'] ?? 'PER_COURSE') === 'MONTHLY_SUBSCRIPTION'
    && (int) ($course['subscription_included'] ?? 1) === 1;
$isSubscribed = $user && !$isOwner && $courseIsSubscriptionIncluded && learner_has_active_school_subscription((int) $user['id'], (int) $course['creator_user_id'], (int) $course['id']);
if (!$enrollment && $isSubscribed) {
    db_insert("INSERT INTO enrollments (user_id, course_id, expires_at, source) VALUES (?, ?, NULL, 'SUBSCRIPTION')", [$user['id'], $course['id']]);
    $enrollment = db_one('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?', [$user['id'], $course['id']]);
}

if (!$enrollment && !$isOwner) redirect('/courses/view.php?slug=' . $slug);
$isGuest = !$user && !$isOwner;

// A SUBSCRIPTION-sourced row's own expires_at is always NULL — its real
// expiry is whether the subscription itself is still active, re-checked
// live above rather than trusted from whenever this row was created.
$subscriptionLapsed = $enrollment && $enrollment['source'] === 'SUBSCRIPTION' && !$isSubscribed;
// A payment-plan enrollment stays a normal PURCHASE row even once the plan
// defaults — access is gated live here instead of deleting that row, so
// paying the next installment later just resumes it. Checked independently
// of the plain PURCHASE expiry below, which still applies once fully paid.
$installmentPlan = $user ? get_installment_plan((int) $user['id'], (int) $course['id']) : null;
$installmentDefaulted = $installmentPlan && !learner_has_installment_access($installmentPlan);
$isExpired = !$isOwner && $enrollment && (
    $subscriptionLapsed
    || $installmentDefaulted
    || ($enrollment['source'] === 'PURCHASE' && $enrollment['expires_at'] !== null && strtotime($enrollment['expires_at']) < time())
);

if ($isExpired) {
    $pageTitle = ($subscriptionLapsed ? 'Subscription Ended' : ($installmentDefaulted ? 'Payment Plan Paused' : 'Access Expired')) . ' — Obin Academy';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container" style="max-width:440px; padding: 90px 20px; text-align:center;">
      <div style="font-size:40px;">🔒</div>
      <h1 class="h3" style="margin-top:16px;"><?= $subscriptionLapsed ? 'Subscription Ended' : ($installmentDefaulted ? 'Payment Plan Paused' : 'Access Expired') ?></h1>
      <p class="muted" style="margin-top:10px;">
        <?php if ($subscriptionLapsed): ?>
          Your subscription to <?= e($course['creator_school_name'] ?: $course['creator_name']) ?> has ended.
          Resubscribe to keep learning.
        <?php elseif ($installmentDefaulted): ?>
          A payment plan installment for "<?= e($course['title']) ?>" was missed, so access is paused.
          Pay your next installment to pick up right where you left off.
        <?php else: ?>
          Your access to "<?= e($course['title']) ?>" expired on <?= e(format_date($enrollment['expires_at'])) ?>.
          Purchase the course again to keep learning.
        <?php endif; ?>
      </p>
      <a href="<?= e(base_url($installmentDefaulted ? 'dashboard/learner/payment-plans.php' : ('courses/view.php?slug=' . $slug))) ?>" class="btn btn-primary" style="margin-top:20px;"><?= $installmentDefaulted ? 'Pay Next Installment' : 'View Course' ?></a>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isPremium = $isOwner || ($enrollment && (bool) $enrollment['is_premium']);
// A free course the creator never set a premium download price on has no
// paywall to protect — let downloads through without requiring a premium
// upgrade that doesn't exist. Any course with a premium price stays gated
// behind $isPremium regardless of whether the course itself is free or paid.
$canDownloadFiles = $isPremium || ((float) $course['price'] <= 0 && empty($course['premium_price']));
$expiresAt = $enrollment['expires_at'] ?? null;
$progress = (float) ($enrollment['progress'] ?? 0);

$allLessons = [];
foreach ($course['modules'] as $module) {
    foreach ($module['lessons'] as $lesson) $allLessons[] = $lesson;
}
$totalLessons = count($allLessons);

$pageTitle = $course['title'] . ' — Learn — Obin Academy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="<?= e(versioned_asset('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="icon" href="<?= e(versioned_asset('favicon-32x32.png')) ?>" type="image/png" sizes="32x32">
  <link rel="apple-touch-icon" href="<?= e(versioned_asset('apple-touch-icon.png')) ?>" sizes="180x180">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="learn-shell">
  <div class="learn-top">
    <div class="row gap-2">
      <button data-learn-open aria-label="Open lessons" class="learn-mobile-toggle">☰</button>
      <a href="<?= e($user ? base_url('dashboard/learner/courses.php') : base_url('courses/view.php?slug=' . $course['slug'])) ?>" class="back">← <?= $user ? 'Dashboard' : 'Course Details' ?></a>
    </div>
    <span class="small" style="font-weight:700;"><?= e($course['title']) ?></span>
    <span class="progress-label" data-progress-label><?= round($progress) ?>% complete</span>
  </div>

  <div class="learn-body">
    <div class="learn-overlay" data-learn-overlay data-learn-close></div>
    <aside class="learn-sidebar" data-learn-sidebar>
      <button class="learn-sidebar-close" data-learn-close aria-label="Close">✕</button>
      <div class="learn-progress-track">
        <div class="progress-track"><div class="progress-fill" data-progress-fill style="width:<?= round($progress) ?>%;"></div></div>
      </div>
      <?php foreach ($course['modules'] as $mi => $module): ?>
        <div class="learn-module-title">Module <?= $mi + 1 ?>: <?= e($module['title']) ?></div>
        <?php foreach ($module['lessons'] as $li => $lesson):
          $globalIndex = array_search($lesson, $allLessons, true); ?>
          <button type="button" class="learn-lesson-btn" data-lesson-btn
            data-lesson-id="<?= (int) $lesson['id'] ?>"
            data-lesson-type="<?= e($lesson['type']) ?>"
            data-lesson-title="<?= e($lesson['title']) ?>"
            data-lesson-index="<?= $globalIndex ?>"
            <?= $globalIndex === 0 ? 'aria-current="true"' : '' ?>>
            <?= $lesson['type'] === 'VIDEO' ? '▶' : '📄' ?> <span><?= e($lesson['title']) ?></span>
          </button>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </aside>

    <main class="learn-main">
      <div class="learn-main-inner">
        <?php if ($expiresAt): ?>
          <div class="expiry-banner">Access expires on <?= e(format_date($expiresAt)) ?></div>
        <?php endif; ?>

        <div class="certificate-banner hidden" data-certificate-banner>
          <span>🎉 Congratulations — you've completed this course!</span>
          <a href="#" data-certificate-link class="btn btn-gold btn-sm" target="_blank" rel="noopener">View Your Certificate →</a>
        </div>

        <div class="learn-video-wrap" data-video-wrap oncontextmenu="return false;"></div>

        <div class="row between wrap gap-3" style="margin-top:24px;">
          <div>
            <span class="eyebrow" data-lesson-counter>Lesson 1 of <?= $totalLessons ?></span>
            <h1 class="h3" style="margin-top:6px;" data-lesson-heading></h1>
          </div>
          <div class="row gap-2">
            <a href="#" class="btn btn-outline hidden" data-download-link>⬇ Download</a>
            <button class="btn btn-primary" data-mark-complete>✓ Mark Complete</button>
          </div>
        </div>

      </div>
    </main>
  </div>
</div>

<script>
  window.OBIN_LESSONS = <?= json_encode(array_map(fn($l) => ['id' => (int) $l['id'], 'type' => $l['type'], 'title' => $l['title']], $allLessons)) ?>;
  window.OBIN_STREAM_BASE = <?= json_encode(base_url('stream.php')) ?>;
  window.OBIN_PDFJS_VIEWER_URL = <?= json_encode(base_url('assets/pdfjs/web/viewer.html')) ?>;
  window.OBIN_UPDATE_PROGRESS_URL = <?= json_encode(base_url('api/update-progress.php')) ?>;
  window.OBIN_TRACK_WATCH_TIME_URL = <?= json_encode(base_url('api/track-watch-time.php')) ?>;
  window.OBIN_MARK_LESSON_COMPLETE_URL = <?= json_encode(base_url('api/mark-lesson-complete.php')) ?>;
  window.OBIN_CERTIFICATE_URL_BASE = <?= json_encode(base_url('certificate.php')) ?>;
  window.OBIN_COURSE_ID = <?= (int) $course['id'] ?>;
  window.OBIN_CAN_DOWNLOAD = <?= $canDownloadFiles ? 'true' : 'false' ?>;
  window.OBIN_INITIAL_PROGRESS = <?= json_encode($progress) ?>;
</script>
<script src="<?= e(versioned_asset('assets/js/learn.js')) ?>"></script>
</body>
</html>
