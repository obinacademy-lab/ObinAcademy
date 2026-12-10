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
require __DIR__ . '/includes/header.php';
?>
<?php if ($isCreator): ?>
<div class="br sp">
  <div class="sp-top">
    <div class="b-w">
      <nav class="sp-crumb" aria-label="Breadcrumb"><a href="<?= e(base_url('courses/index.php')) ?>">Schools</a><span>/</span><b><?= e($schoolLabel) ?></b></nav>
      <?php if (!empty($schoolCoverUrl)): ?><div class="sp-cover"><img src="<?= e(asset_src($schoolCoverUrl)) ?>" alt=""><?php if ($isMe): ?><a class="sp-cover-edit" href="<?= e(base_url('dashboard/settings.php#school')) ?>">Change banner</a><?php endif; ?></div>
      <?php elseif ($isMe): ?><a class="sp-cover sp-cover-add" href="<?= e(base_url('dashboard/settings.php#school')) ?>"><b>Add your school banner</b><span>A wide picture visitors see first. Only you see this prompt.</span></a><?php endif; ?>
      <header class="sp-id<?= (!empty($schoolCoverUrl) || $isMe) ? ' has-cover' : '' ?>">
        <div class="sp-avatar">
          <?php if ($profile['avatar_url']): ?><img src="<?= e(asset_src($profile['avatar_url'])) ?>" alt="">
          <?php else: ?><?= e(mb_strtoupper(mb_substr($schoolLabel, 0, 1))) ?><?php endif; ?>
        </div>
        <div class="sp-who">
          <h1><?= e($schoolLabel) ?></h1>
          <p class="sp-by">by <?= e($profile['name']) ?><?php if ($profile['role'] === 'ADMIN'): ?> · Admin<?php endif; ?></p>
          <?php if ($profile['headline']): ?><p class="sp-headline"><?= e($profile['headline']) ?></p><?php endif; ?>
        </div>
        <div class="sp-actions">
          <?php if (!$isMe): ?>
            <button type="button" class="sp-follow<?= $isFollowing ? ' is-following' : '' ?>" data-follow-toggle
                    data-creator-id="<?= (int) $profileId ?>"
                    data-logged-in="<?= $user ? '1' : '0' ?>"
                    data-toggle-url="<?= e(base_url('api/toggle-school-follow.php')) ?>"
                    data-login-url="<?= e(base_url('login.php?redirect=' . urlencode('/profile.php?id=' . $profileId))) ?>">
              <span data-follow-label><?= $isFollowing ? 'Following' : 'Follow' ?></span>
            </button>
          <?php else: ?>
            <a href="<?= e(base_url('dashboard/settings.php#school')) ?>" class="sp-follow">Edit your school</a>
          <?php endif; ?>
          <div class="sp-share"><?php render_share_button(base_url('profile.php?id=' . $profile['id']), $schoolLabel, 'Share', 'dark', null, 'Share this school'); ?></div>
        </div>
      </header>
      <dl class="sp-facts">
        <div><dd><?= number_format($stats['teaching']) ?></dd><dt>Course<?= $stats['teaching'] === 1 ? '' : 's' ?></dt></div>
        <div><dd><?= number_format($stats['students']) ?></dd><dt>Student<?= $stats['students'] === 1 ? '' : 's' ?></dt></div>
        <div><dd><?= number_format($stats['views']) ?></dd><dt>View<?= $stats['views'] === 1 ? '' : 's' ?></dt></div>
        <a href="<?= e(base_url('school-followers.php?id=' . $profileId)) ?>"><dd data-follower-count><?= number_format($followerCount) ?></dd><dt>Follower<?= $followerCount === 1 ? '' : 's' ?></dt></a>
      </dl>
    </div>
  </div>

  <div class="b-w sp-body">
    <?php if ($publishedBundles): ?>
      <section class="sp-sec">
        <div class="sp-head"><h2>Bundles</h2><span><?= count($publishedBundles) ?> bundle<?= count($publishedBundles) === 1 ? '' : 's' ?></span></div>
        <div class="sp-bundles">
          <?php foreach ($publishedBundles as $b): ?>
            <a href="<?= e(base_url('bundle.php?slug=' . $b['slug'])) ?>">
              <span><b><?= e($b['title']) ?></b><small><?= (int) $b['course_count'] ?> courses together</small></span>
              <em><?= e(format_money((float) $b['price'])) ?></em>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section class="sp-sec">
      <div class="sp-head"><h2>Courses</h2><span><?= number_format($stats['teaching']) ?> course<?= $stats['teaching'] === 1 ? '' : 's' ?></span></div>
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
        <div class="sp-courses" data-school-courses>
          <?php foreach ($teaching as $c): ?>
            <div class="school-course" data-course-cat="<?= (int) $c['category_id'] ?>" data-course-text="<?= e(mb_strtolower(($c['title'] ?? '') . ' ' . ($c['category_name'] ?? '') . ' ' . ($c['summary'] ?? ''))) ?>">
              <?php render_course_card($c); ?>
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
        <div class="sp-empty"><b>No courses yet</b><p><?= e($schoolLabel) ?> hasn't published a course yet. Follow this school to hear when the first one opens.</p></div>
      <?php endif; ?>
    </section>

    <?php if ($profile['bio'] || array_filter($socials)): ?>
      <section class="sp-about">
        <div>
          <small>About this school</small>
          <?php if ($profile['bio']): ?><p><?= nl2br(e($profile['bio'])) ?></p><?php endif; ?>
        </div>
        <?php if (array_filter($socials)): ?>
          <div class="sp-social"><small>Follow <?= e($schoolLabel) ?></small><?php render_social_links($socials); ?></div>
        <?php endif; ?>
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
