<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/data.php';
require __DIR__ . '/../../includes/inbox.php';
$user = require_role(['CREATOR', 'ADMIN']);
$uid = (int) $user['id'];

$courses = db_all('
    SELECT c.*, cat.name AS category_name, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
    FROM courses c JOIN categories cat ON cat.id = c.category_id
    WHERE c.creator_id = ? ORDER BY c.created_at DESC
', [$uid]);

$totalEarnings = (float) (db_one('SELECT COALESCE(SUM(amount),0) AS n FROM earnings WHERE creator_id = ?', [$uid])['n'] ?? 0);
$series = get_creator_daily_earnings_series($uid, 30);
$last30 = array_sum(array_column($series, 'collected'));

$publishedCount = 0; $totalEnrollments = 0; $totalViews = 0;
foreach ($courses as $c) {
    if ($c['status'] === 'PUBLISHED') $publishedCount++;
    $totalEnrollments += (int) $c['student_count'];
    $totalViews += (int) $c['view_count'];
}

$statusLabel = ['DRAFT' => 'Draft', 'PENDING_REVIEW' => 'In review', 'PUBLISHED' => 'Live', 'REJECTED' => 'Rejected', 'REMOVED' => 'Removed'];
$statusTone = ['DRAFT' => 'draft', 'PENDING_REVIEW' => 'warn', 'PUBLISHED' => 'good', 'REJECTED' => 'bad', 'REMOVED' => 'bad'];

$hasSocialLinks = $user['facebook_url'] || $user['instagram_url'] || $user['youtube_url'] || $user['tiktok_url'] || $user['linkedin_url'];
$studioName = trim((string) ($user['school_name'] ?? '')) !== '' ? $user['school_name'] : $user['name'];
$firstName = explode(' ', trim((string) $user['name']))[0] ?: 'there';
$unread = inbox_unread_count($uid);

// Launch checklist: what a new school still needs before it sells.
$steps = [
    ['Add a profile photo', !empty($user['avatar_url']), base_url('dashboard/settings.php')],
    ['Upload your school banner', !empty($user['school_cover_url']), base_url('dashboard/settings.php#school')],
    ['Create your first course', count($courses) > 0, base_url('dashboard/creator/course-build.php')],
    ['Publish a course', $publishedCount > 0, count($courses) ? base_url('dashboard/creator/course-manage.php?id=' . (int) $courses[0]['id']) : base_url('dashboard/creator/course-build.php')],
    ['Connect a social account', (bool) $hasSocialLinks, base_url('dashboard/settings.php')],
];
$doneSteps = count(array_filter($steps, fn($s) => $s[1]));
$pct = (int) round($doneSteps / count($steps) * 100);
$nextStep = null;
foreach ($steps as $s) if (!$s[1]) { $nextStep = $s; break; }

// 30-day earnings sparkline (inline SVG, no JS).
$max = max(1.0, ...array_column($series, 'collected'));
$pts = []; $n = count($series);
foreach ($series as $i => $p) {
    $x = $n > 1 ? round($i / ($n - 1) * 300, 1) : 0;
    $y = round(56 - ($p['collected'] / $max) * 50, 1);
    $pts[] = $x . ',' . $y;
}
$line = implode(' ', $pts);
$area = '0,60 ' . $line . ' 300,60';

$pageTitle = 'Studio — Obin Academy';
$pageCss = ['assets/css/studio.css'];
require __DIR__ . '/../../includes/dashboard_header.php';
?>
<div class="sd">

  <section class="sd-hero reveal">
    <div class="sd-hero-main">
      <span class="sd-eyebrow">Creator studio</span>
      <h1>Welcome back, <?= e($firstName) ?>.</h1>
      <p><?= e($studioName) ?> &middot; <?= $publishedCount ?> live course<?= $publishedCount === 1 ? '' : 's' ?> &middot; <?= number_format($totalEnrollments) ?> student<?= $totalEnrollments === 1 ? '' : 's' ?></p>
      <div class="sd-hero-act">
        <a class="sd-btn sd-btn-y" href="<?= e(base_url('dashboard/creator/course-build.php')) ?>"><?php dash_icon('plus-circle'); ?>New course</a>
        <a class="sd-btn sd-btn-g" href="<?= e(base_url('profile.php?id=' . $uid)) ?>"><?php dash_icon('globe'); ?>View my school</a>
        <?php if ($unread > 0): ?><a class="sd-btn sd-btn-g" href="<?= e(base_url('dashboard/inbox.php')) ?>"><?php dash_icon('message-square'); ?><?= $unread ?> new message<?= $unread === 1 ? '' : 's' ?></a><?php endif; ?>
      </div>
    </div>
    <div class="sd-hero-earn">
      <small>Earned in the last 30 days</small>
      <b><?= e(format_money($last30)) ?></b>
      <svg viewBox="0 0 300 60" preserveAspectRatio="none" aria-hidden="true"><polygon points="<?= e($area) ?>" fill="rgba(16,185,129,.16)"/><polyline points="<?= e($line) ?>" fill="none" stroke="#10b981" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>
      <a href="<?= e(base_url('dashboard/creator/earnings.php')) ?>">All-time <?= e(format_money($totalEarnings)) ?> &middot; View earnings <?php dash_icon('chevron-right'); ?></a>
    </div>
  </section>

  <section class="sd-kpis reveal" aria-label="At a glance">
    <div class="sd-kpi"><span><?php dash_icon('book-open'); ?></span><b><?= count($courses) ?></b><small>Course<?= count($courses) === 1 ? '' : 's' ?></small></div>
    <div class="sd-kpi"><span><?php dash_icon('trending-up'); ?></span><b><?= $publishedCount ?></b><small>Published</small></div>
    <div class="sd-kpi"><span><?php dash_icon('users'); ?></span><b><?= number_format($totalEnrollments) ?></b><small>Student<?= $totalEnrollments === 1 ? '' : 's' ?></small></div>
    <div class="sd-kpi"><span><?php dash_icon('eye'); ?></span><b><?= number_format($totalViews) ?></b><small>Course view<?= $totalViews === 1 ? '' : 's' ?></small></div>
  </section>

  <div class="sd-cols">
    <div class="sd-left">
      <section class="sd-card reveal" aria-labelledby="sd-courses">
        <div class="sd-card-h">
          <div><h2 id="sd-courses">Your courses</h2><small><?= count($courses) ?> total</small></div>
          <a class="sd-link" href="<?= e(base_url('dashboard/creator/course-build.php')) ?>">+ New course</a>
        </div>
        <?php if (!$courses): ?>
          <div class="sd-empty">
            <?php dash_icon('book-open'); ?>
            <b>Your first course starts here</b>
            <p>Add your lessons, set a price and submit it for review. You keep 90% of every sale.</p>
            <a class="sd-btn sd-btn-y" href="<?= e(base_url('dashboard/creator/course-build.php')) ?>">Create your first course</a>
          </div>
        <?php else: ?>
          <div class="sd-grid">
            <?php foreach ($courses as $c): $draft = $c['status'] === 'DRAFT'; ?>
              <article class="sd-course">
                <a class="sd-th" href="<?= e(base_url($draft ? 'dashboard/creator/course-build.php?id=' . $c['id'] : 'dashboard/creator/course-manage.php?id=' . $c['id'])) ?>">
                  <?php if (!empty($c['thumbnail_url'])): ?>
                    <img src="<?= e(asset_src($c['thumbnail_url'])) ?>" alt="" loading="lazy">
                  <?php else: ?>
                    <span><?= e(mb_strimwidth($c['title'], 0, 28, '…')) ?></span>
                  <?php endif; ?>
                  <i class="sd-pill tone-<?= e($statusTone[$c['status']] ?? 'draft') ?>"><?= e($statusLabel[$c['status']] ?? $c['status']) ?></i>
                </a>
                <div class="sd-cbody">
                  <h3><?= e($c['title']) ?></h3>
                  <p><?= e($c['category_name']) ?> &middot; <?= (int) $c['student_count'] ?> student<?= (int) $c['student_count'] === 1 ? '' : 's' ?> &middot; <?= number_format((int) $c['view_count']) ?> views</p>
                  <div class="sd-cfoot">
                    <b><?= (float) $c['price'] > 0 ? e(format_money((float) $c['price'])) : 'Free' ?></b>
                    <a class="sd-btn sd-btn-d" href="<?= e(base_url($draft ? 'dashboard/creator/course-build.php?id=' . $c['id'] : 'dashboard/creator/course-manage.php?id=' . $c['id'])) ?>"><?= $draft ? 'Continue' : 'Manage' ?></a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <aside class="sd-right">
      <?php if ($doneSteps < count($steps)): ?>
      <section class="sd-card sd-setup reveal" aria-label="Set up your school">
        <div class="sd-card-h"><div><h2>Set up your school</h2><small><?= $doneSteps ?> of <?= count($steps) ?> done</small></div><b class="sd-pct"><?= $pct ?>%</b></div>
        <div class="sd-bar"><i style="width:<?= $pct ?>%"></i></div>
        <ul class="sd-steps">
          <?php foreach ($steps as $s): ?>
            <li class="<?= $s[1] ? 'is-done' : '' ?>"><a href="<?= e($s[2]) ?>"><span class="sd-tick"><?php if ($s[1]) dash_icon('check-circle'); ?></span><?= e($s[0]) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($nextStep): ?><a class="sd-btn sd-btn-y sd-full" href="<?= e($nextStep[2]) ?>"><?= e($nextStep[0]) ?></a><?php endif; ?>
      </section>
      <?php endif; ?>

      <section class="sd-card reveal" aria-label="Shortcuts">
        <div class="sd-card-h"><div><h2>Shortcuts</h2></div></div>
        <nav class="sd-short">
          <a href="<?= e(base_url('dashboard/creator/students.php')) ?>"><span><?php dash_icon('users'); ?></span><div><b>Your students</b><small>Who joined and their progress</small></div><?php dash_icon('chevron-right'); ?></a>
          <a href="<?= e(base_url('dashboard/creator/viewers.php')) ?>"><span><?php dash_icon('eye'); ?></span><div><b>Course viewers</b><small>Reach people who looked</small></div><?php dash_icon('chevron-right'); ?></a>
          <a href="<?= e(base_url('dashboard/inbox.php')) ?>"><span><?php dash_icon('message-square'); ?></span><div><b>Inbox<?php if ($unread): ?> <em><?= $unread ?></em><?php endif; ?></b><small>Message your followers</small></div><?php dash_icon('chevron-right'); ?></a>
          <a href="<?= e(base_url('dashboard/creator/earnings.php')) ?>"><span><?php dash_icon('wallet'); ?></span><div><b>Earnings</b><small>Sales and payouts</small></div><?php dash_icon('chevron-right'); ?></a>
          <a href="<?= e(base_url('dashboard/settings.php#school')) ?>"><span><?php dash_icon('graduation-cap'); ?></span><div><b>School banner</b><small>Change how your school looks</small></div><?php dash_icon('chevron-right'); ?></a>
        </nav>
      </section>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/../../includes/dashboard_footer.php'; ?>
