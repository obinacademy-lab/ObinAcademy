<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/course_card.php';
require __DIR__ . '/includes/follows.php';
require __DIR__ . '/includes/bundles.php';

$profileId = (int) query_param('id');
$profile = $profileId ? get_profile($profileId) : null;
if (!$profile) { http_response_code(404); exit('Profile not found'); }

$user = current_user();
$isMe = $user && (int) $user['id'] === $profileId;
$isCreator = in_array($profile['role'], ['CREATOR', 'ADMIN'], true);

$teachingSummary = $isCreator ? get_courses_teaching($profileId, 50) : [];
$stats = [
    'completed' => get_courses_completed_count($profileId),
    'teaching' => count($teachingSummary),
    // Total enrollments across this creator's own published courses — the
    // same "own students" figure a course page already shows next to its
    // creator (creator_student_count in get_course_by_slug()), surfaced
    // here too so a creator's public profile reads as their own school:
    // their own courses, taught to their own students.
    'students' => array_sum(array_column($teachingSummary, 'student_count')),
    'views' => array_sum(array_column($teachingSummary, 'view_count')),
];
// The catalog is public now — anyone can browse a creator's course cards,
// not just subscribers. Watching still requires a subscription, checked
// independently on learn.php/stream.php.
$teaching = $isCreator ? get_course_cards('c.creator_id = ?', [$profileId], 'c.created_at DESC', 50) : [];
$publishedBundles = $isCreator ? array_values(array_filter(get_bundles_for_creator($profileId), fn($b) => $b['status'] === 'PUBLISHED')) : [];
// No school_cover_url of their own yet — borrow a thumbnail from one of
// their own published courses instead of showing a bare flat hero.
$schoolCoverUrl = $isCreator ? ($profile['school_cover_url'] ?: null) : null;
$schoolLabel = $profile['school_name'] ?: $profile['name'];
$followerCount = $isCreator ? get_school_follower_count($profileId) : 0;
$isFollowing = $isCreator && $user && !$isMe && is_following_school((int) $user['id'], $profileId);

$socials = [
    'facebook' => $profile['facebook_url'],
    'instagram' => $profile['instagram_url'],
    'youtube' => $profile['youtube_url'],
    'tiktok' => $profile['tiktok_url'],
    'linkedin' => $profile['linkedin_url'],
];

$pageTitle = $profile['name'] . ' — Obin Academy';
$pageDescription = $profile['headline'] ?: ($profile['bio'] ? mb_strimwidth($profile['bio'], 0, 155, '…') : 'View ' . $profile['name'] . '\'s profile on Obin Academy.');
$pageCss = ['assets/css/school-page.css'];
$plThinFooter = true;
require __DIR__ . '/includes/header.php';
?>
<?php if ($isCreator): ?>
<?php
  // One course as a big card: a large thumbnail, the title and summary, students/views and the price with a button.
  $spCard = function (array $c): void {
      $isSub = ($c['creator_pricing_model'] ?? 'PER_COURSE') === 'MONTHLY_SUBSCRIPTION'
          && (float) ($c['creator_school_monthly_price'] ?? 0) > 0
          && (int) ($c['subscription_included'] ?? 1) === 1;
      $sale = !$isSub && course_has_active_sale($c);
      $shown = $sale ? (float) $c['sale_price'] : (float) $c['price'];
      $students = (int) $c['student_count'];
      $views = (int) $c['view_count'];
      ?>
      <a class="sp3-card" href="<?= e(base_url('courses/view.php?slug=' . $c['slug'])) ?>">
        <span class="sp3-thumb">
          <?php if (!empty($c['thumbnail_url'])): ?><img src="<?= e(asset_src($c['thumbnail_url'])) ?>" alt="" loading="lazy"><?php else: ?><i>Obin Academy</i><?php endif; ?>
          <?php if ($sale): ?><em>On sale</em><?php endif; ?>
        </span>
        <span class="sp3-body">
          <b><?= e($c['title']) ?></b>
          <span class="sp3-sum"><?= e($c['summary']) ?></span>
          <span class="sp3-stats"><?= number_format($students) ?> student<?= $students === 1 ? '' : 's' ?> · <?= number_format($views) ?> view<?= $views === 1 ? '' : 's' ?></span>
          <span class="sp3-foot">
            <span class="sp3-price">
              <?php if ($sale): ?><s><?= e(format_money((float) $c['price'])) ?></s><?php endif; ?>
              <?php if ($isSub): ?><?= e(format_money((float) $c['creator_school_monthly_price'])) ?><small>/month</small>
              <?php elseif ($shown > 0): ?><?= e(format_money($shown)) ?>
              <?php else: ?>Free<?php endif; ?>
            </span>
            <span class="sp3-go">View course &rarr;</span>
          </span>
        </span>
      </a>
      <?php
  };
?>
<div class="br sp3">
  <section class="sp3-hero">
    <div class="b-w">
      <?php if (!empty($schoolCoverUrl)): ?>
        <div class="sp3-banner"><img src="<?= e(asset_src($schoolCoverUrl)) ?>" alt=""><?php if ($isMe): ?><a class="sp3-edit" href="<?= e(base_url('dashboard/settings.php#school')) ?>">Change banner</a><?php endif; ?></div>
      <?php elseif ($isMe): ?>
        <a class="sp3-banner sp3-add" href="<?= e(base_url('dashboard/settings.php#school')) ?>"><b>Add your school banner</b><span>A wide picture visitors see first. Only you see this prompt.</span></a>
      <?php else: ?>
        <div class="sp3-banner sp3-plain" aria-hidden="true"></div>
      <?php endif; ?>

      <div class="sp3-id">
        <div class="sp3-avatar">
          <?php if ($profile['avatar_url']): ?><img src="<?= e(asset_src($profile['avatar_url'])) ?>" alt="">
          <?php else: ?><?= e(mb_strtoupper(mb_substr($schoolLabel, 0, 1))) ?><?php endif; ?>
        </div>
        <h1><?= e($schoolLabel) ?></h1>
        <p class="sp3-by">by <?= e($profile['name']) ?><?php if ($profile['role'] === 'ADMIN'): ?> · Admin<?php endif; ?></p>
        <?php if ($profile['headline']): ?><p class="sp3-lead"><?= e($profile['headline']) ?></p><?php endif; ?>

        <ul class="sp3-facts">
          <li><b><?= number_format($stats['teaching']) ?></b><span>course<?= $stats['teaching'] === 1 ? '' : 's' ?></span></li>
          <li><b><?= number_format($stats['students']) ?></b><span>student<?= $stats['students'] === 1 ? '' : 's' ?></span></li>
          <li><a href="<?= e(base_url('school-followers.php?id=' . $profileId)) ?>"><b data-follower-count><?= number_format($followerCount) ?></b><span>follower<?= $followerCount === 1 ? '' : 's' ?></span></a></li>
        </ul>

        <div class="sp3-actions">
          <?php if (!$isMe): ?>
            <button type="button" class="sp3-follow<?= $isFollowing ? ' is-following' : '' ?>" data-follow-toggle
                    data-creator-id="<?= (int) $profileId ?>"
                    data-logged-in="<?= $user ? '1' : '0' ?>"
                    data-toggle-url="<?= e(base_url('api/toggle-school-follow.php')) ?>"
                    data-login-url="<?= e(base_url('login.php?redirect=' . urlencode('/profile.php?id=' . $profileId))) ?>">
              <span data-follow-label><?= $isFollowing ? 'Following' : 'Follow' ?></span>
            </button>
          <?php else: ?>
            <a href="<?= e(base_url('dashboard/settings.php#school')) ?>" class="sp3-follow">Edit your school</a>
          <?php endif; ?>
          <div class="sp3-share"><?php render_share_button(base_url('profile.php?id=' . $profile['id']), $schoolLabel, 'Share', 'dark', null, 'Share this school'); ?></div>
        </div>
        <p class="sp3-trust"><span>Pay once with MTN or Airtel Mobile Money</span><span>Certificate when you finish</span></p>
      </div>
    </div>
  </section>

  <div class="b-w sp3-main">
    <section class="sp3-sec" id="courses">
      <div class="sp3-head"><h2>Courses</h2><span><?= number_format($stats['teaching']) ?> course<?= $stats['teaching'] === 1 ? '' : 's' ?></span></div>
      <?php if ($teaching): ?>
        <?php
          $schoolCats = [];
          foreach ($teaching as $tc) {
              $cid = (int) $tc['category_id'];
              if (!isset($schoolCats[$cid])) $schoolCats[$cid] = ['name' => $tc['category_name'], 'n' => 0];
              $schoolCats[$cid]['n']++;
          }
          uasort($schoolCats, fn($a, $b) => $b['n'] <=> $a['n']);
          $showSchoolSearch = count($teaching) >= 4;
        ?>
        <?php if ($showSchoolSearch): ?>
          <div class="school-search" data-school-search data-total="<?= count($teaching) ?>">
            <label class="school-search-box">
              <?php dash_icon('search'); ?>
              <input type="search" placeholder="Search <?= e($schoolLabel) ?> by name or category" aria-label="Search this school's courses" data-school-search-input autocomplete="off">
              <button type="button" class="school-search-clear" data-school-search-clear aria-label="Clear search" hidden>Clear</button>
            </label>
            <?php if (count($schoolCats) > 1): ?>
              <div class="school-chips" role="group" aria-label="Filter by category">
                <button type="button" class="school-chip is-active" data-school-chip="" aria-pressed="true">All <span><?= count($teaching) ?></span></button>
                <?php foreach ($schoolCats as $cid => $cat): ?>
                  <button type="button" class="school-chip" data-school-chip="<?= (int) $cid ?>" aria-pressed="false"><?= e($cat['name']) ?> <span><?= (int) $cat['n'] ?></span></button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <p class="school-search-status" data-school-search-status data-idle="true" aria-live="polite"><span data-school-search-text></span><button type="button" data-school-search-clear-filters>Clear filters</button></p>
          </div>
        <?php endif; ?>
        <div class="sp3-grid" data-school-courses>
          <?php foreach ($teaching as $c): ?>
            <div class="school-course" data-course-cat="<?= (int) $c['category_id'] ?>" data-course-text="<?= e(mb_strtolower(($c['title'] ?? '') . ' ' . ($c['category_name'] ?? '') . ' ' . ($c['summary'] ?? ''))) ?>">
              <?php $spCard($c); ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if ($showSchoolSearch): ?>
          <div class="school-search-empty" data-school-search-empty hidden>
            <p>No courses match <strong data-school-search-term></strong>.</p>
            <button type="button" class="btn btn-outline btn-sm" data-school-search-reset>Show all courses</button>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <div class="sp3-empty"><b>No courses yet</b><p><?= e($schoolLabel) ?> hasn't published a course yet. Follow this school to hear when the first one opens.</p></div>
      <?php endif; ?>
    </section>

    <?php if ($publishedBundles): ?>
      <section class="sp3-sec" id="bundles">
        <div class="sp3-head"><h2>Bundles</h2><span><?= count($publishedBundles) ?> bundle<?= count($publishedBundles) === 1 ? '' : 's' ?></span></div>
        <div class="sp3-bundles">
          <?php foreach ($publishedBundles as $b): ?>
            <a href="<?= e(base_url('bundle.php?slug=' . $b['slug'])) ?>">
              <span><b><?= e($b['title']) ?></b><small><?= (int) $b['course_count'] ?> courses together</small></span>
              <em><?= e(format_money((float) $b['price'])) ?></em>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($profile['bio'] || array_filter($socials)): ?>
      <section class="sp3-about" id="about">
        <small>About this school</small>
        <?php if ($profile['bio']): ?><p><?= nl2br(e($profile['bio'])) ?></p><?php endif; ?>
        <?php if (array_filter($socials)): ?><div class="sp3-social"><span>Follow <?= e($schoolLabel) ?></span><?php render_social_links($socials); ?></div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($stats['teaching'] > 0): ?>
      <section class="sp3-cta">
        <div><h2>Start learning with <?= e($schoolLabel) ?></h2><p>Pick a course, pay once with Mobile Money and start straight away.</p></div>
        <a class="sp3-cta-btn" href="#courses">Browse courses &rarr;</a>
      </section>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>
  <div class="container" style="max-width:900px; padding-top:40px; padding-bottom:80px;">
    <div class="profile-hero">
      <div class="profile-hero-top">
        <div class="profile-avatar">
          <?php if ($profile['avatar_url']): ?><img src="<?= e(asset_src($profile['avatar_url'])) ?>" alt="">
          <?php else: ?><?= e(mb_substr($profile['name'], 0, 1)) ?><?php endif; ?>
        </div>
        <div class="profile-identity">
          <div class="profile-name-row">
            <h1><?= e($profile['name']) ?></h1>
          </div>
          <?php if ($profile['headline']): ?><p class="profile-headline"><?= e($profile['headline']) ?></p><?php endif; ?>
        </div>
        <?php if ($isMe): ?>
          <a href="<?= e(base_url('dashboard/settings.php')) ?>" class="profile-edit-btn">Edit Profile</a>
        <?php endif; ?>
      </div>

      <?php if ($profile['bio']): ?><div class="profile-bio"><?= nl2br(e($profile['bio'])) ?></div><?php endif; ?>

      <?php render_social_links($socials); ?>

      <?php if ($profile['role'] === 'LEARNER' || $stats['completed'] > 0): ?>
        <div class="profile-stats-row">
          <div class="stat"><span class="value"><?= number_format($stats['completed']) ?></span><span class="label">Completed</span></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php if ($isCreator): ?><script src="<?= e(versioned_asset('assets/js/share.js')) ?>"></script><?php endif; ?>
<?php if ($isCreator): ?><script src="<?= e(versioned_asset('assets/js/school-search.js')) ?>"></script><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
