<?php
/**
 * Home page: a school directory in the style of a community-discovery front page. A thin header (logo, log in; a
 * search box slides in once you scroll past the big one), "Discover schools", a search bar, topic chips, a three
 * column grid of creator schools, and a pagination row that carries the small legal links. Creator schools only.
 * No prices on the cards. Filtering (?q=, ?category=, ?page=) happens on this page.
 * Styles: assets/css/home-schools.css (sk- classes, scoped under .br); shared pieces from bright.css.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';
require __DIR__ . '/includes/data.php';

$q = trim((string) query_param('q'));
$categorySlug = trim((string) query_param('category'));
$perPage = 9;

$categories = [];
try { $categories = get_categories(); } catch (Throwable $e) { $categories = []; }
$activeCategory = null;
foreach ($categories as $c) { if ($c['slug'] === $categorySlug) { $activeCategory = $c['name']; break; } }
if ($activeCategory === null) $categorySlug = '';

$totalSchools = 0;
$schools = [];
try {
    $totalSchools = count_search_schools($q, $categorySlug);
    $pages = max(1, (int) ceil($totalSchools / $perPage));
    $page = min($pages, max(1, (int) query_param('page', '1')));
    $schools = search_schools($q, $categorySlug, 'popular', $perPage, ($page - 1) * $perPage);
} catch (Throwable $e) {
    $pages = 1; $page = 1; $schools = [];
}

$homeUrl = function (array $over = []) use ($q, $categorySlug): string {
    $p = array_merge(['q' => $q, 'category' => $categorySlug, 'page' => ''], $over);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return base_url('index.php' . ($p ? '?' . http_build_query($p) : ''));
};

$plHome = true;
$pageTitle = $q !== '' || $activeCategory ? 'Schools — Obin Academy' : 'Obin Academy — Discover schools or open your own';
$pageDescription = 'Discover schools from creators on Obin Academy, or open your own school and keep ' . (100 - (int) round(PLATFORM_FEE_RATE * 100)) . '% of every course sale. Pay with MTN or Airtel Mobile Money.';
$pageCss = ['assets/css/home-schools.css'];
$noindex = $q !== '';

/** One school card: banner, logo + name, what it teaches, then students, rating and courses. No prices. */
$skCard = function (array $s): string {
    $label = $s['school_name'] ?: $s['name'];
    $banner = $s['school_cover_url'] ?: null;
    $courses = (int) $s['course_count'];
    $students = (int) $s['student_count'];
    $reviews = (int) ($s['review_count'] ?? 0);
    $rating = (float) ($s['avg_rating'] ?? 0);
    $blurb = trim((string) ($s['headline'] ?? '')) ?: 'Courses by ' . $s['name'];
    $logo = !empty($s['avatar_url'])
        ? '<img src="' . e(asset_src($s['avatar_url'])) . '" alt="" loading="lazy">'
        : e(mb_strtoupper(mb_substr($label, 0, 1)));
    $im = $banner ? '<img src="' . e(asset_src($banner)) . '" alt="" loading="lazy">' : '<span class="sk-noban">' . e(mb_strtoupper(mb_substr($label, 0, 1))) . '</span>';
    $meta = '<span title="Students">' . br_ic('users') . number_format($students) . '</span>';
    if ($reviews > 0) $meta .= '<span class="sk-rate" title="' . $reviews . ' review' . ($reviews === 1 ? '' : 's') . '"><b>&#9733;</b> ' . number_format($rating, 1) . ' <em>(' . $reviews . ')</em></span>';
    $meta .= '<span title="Courses">' . br_ic('book') . number_format($courses) . ' course' . ($courses === 1 ? '' : 's') . '</span>';
    return '<a class="sk-card" href="' . e(base_url('profile.php?id=' . (int) $s['id'])) . '">'
        . '<div class="sk-ban">' . $im . '</div>'
        . '<div class="sk-bd">'
        .   '<div class="sk-id"><span class="sk-logo">' . $logo . '</span><h3>' . e($label) . '</h3></div>'
        .   '<p>' . e($blurb) . '</p>'
        .   '<div class="sk-meta">' . $meta . '</div>'
        . '</div></a>';
};

/** Page numbers to show: 1 … current-1 current current+1 … last (or all of them when there are few). */
$pageList = function (int $cur, int $last): array {
    if ($last <= 7) return range(1, $last);
    if ($cur <= 4) return [1, 2, 3, 4, 5, '…', $last];
    if ($cur >= $last - 3) return [1, '…', $last - 4, $last - 3, $last - 2, $last - 1, $last];
    return [1, '…', $cur - 1, $cur, $cur + 1, '…', $last];
};

require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br sk">

  <section class="sk-top">
    <h1><?= $activeCategory ? e($activeCategory) : 'Discover schools' ?></h1>
    <p class="sk-or">or <a href="<?= e(base_url('become-creator.php')) ?>">open your own</a></p>

    <form class="sk-search" action="<?= e(base_url('index.php')) ?>" method="get" role="search" data-main-search>
      <?= br_ic('search') ?>
      <label class="sk-sr" for="sk-q">Search schools and courses</label>
      <input id="sk-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search for anything" autocomplete="off">
      <?php if ($categorySlug): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
    </form>

    <nav class="sk-chips" aria-label="Topics">
      <a class="<?= $categorySlug === '' ? 'on' : '' ?>" href="<?= e($homeUrl(['category' => '', 'page' => ''])) ?>">&#128293; Trending</a>
      <?php foreach ($categories as $c): ?><a class="<?= $categorySlug === $c['slug'] ? 'on' : '' ?>" href="<?= e($homeUrl(['category' => $c['slug'], 'page' => ''])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </nav>
  </section>

  <section class="sk-list">
    <?php if ($schools): ?>
      <div class="sk-grid"><?php foreach ($schools as $s) echo $skCard($s); ?></div>
    <?php else: ?>
      <div class="sk-empty">
        <?php if ($q !== '' || $categorySlug !== ''): ?>
          <b>No schools match that.</b>
          <p>Try a different word or topic, or <a href="<?= e(base_url('index.php')) ?>">see all schools</a>.</p>
        <?php else: ?>
          <b>The first schools are opening now.</b>
          <p>Be one of the first creators on Obin Academy. Open your school, add your courses and keep <?= (int) (100 - round(PLATFORM_FEE_RATE * 100)) ?>% of every sale.</p>
          <a class="sk-btn" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="sk-foot">
      <?php if ($pages > 1): ?>
        <nav class="sk-pager" aria-label="Pages">
          <?php if ($page > 1): ?><a href="<?= e($homeUrl(['page' => $page > 2 ? (string) ($page - 1) : ''])) ?>">&lsaquo; Previous</a><?php else: ?><span class="dis">&lsaquo; Previous</span><?php endif; ?>
          <?php foreach ($pageList($page, $pages) as $n): ?>
            <?php if ($n === '…'): ?><span class="gap">…</span>
            <?php else: ?><a class="<?= $n === $page ? 'on' : '' ?>" href="<?= e($homeUrl(['page' => $n > 1 ? (string) $n : ''])) ?>"><?= (int) $n ?></a><?php endif; ?>
          <?php endforeach; ?>
          <?php if ($page < $pages): ?><a href="<?= e($homeUrl(['page' => (string) ($page + 1)])) ?>">Next &rsaquo;</a><?php else: ?><span class="dis">Next &rsaquo;</span><?php endif; ?>
        </nav>
      <?php else: ?><span></span><?php endif; ?>
      <nav class="sk-legal" aria-label="Site">
        <a href="<?= e(base_url('about.php')) ?>">About</a>
        <a href="<?= e(base_url('contact.php')) ?>">Contact</a>
        <a href="<?= e(base_url('privacy.php')) ?>">Privacy Policy</a>
        <a href="<?= e(base_url('terms.php')) ?>">Terms of Service</a>
      </nav>
    </div>
  </section>
</div>

<script>
/* The header search box slides in once the big search box has scrolled out of view. */
(function () {
  var big = document.querySelector('[data-main-search]'), head = document.querySelector('.pl-hd-home');
  if (!big || !head) return;
  function check() { head.classList.toggle('show-search', big.getBoundingClientRect().bottom < 64); }
  window.addEventListener('scroll', check, { passive: true });
  document.body.addEventListener('scroll', check, { passive: true });
  check();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
