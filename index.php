<?php
/**
 * Home page ("Discover schools"): a community-directory layout. A centred title, a big search bar, a row of topic
 * chips, then a grid of school cards (banner, logo, name, what it teaches, students and courses). Below the grid,
 * one band for creators and a short FAQ. Schools and topics come from the database; the fee is PLATFORM_FEE_RATE.
 * Styles: assets/css/home-schools.css (sk- classes, scoped under .br); shared pieces from bright.css.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/platform.php';
require __DIR__ . '/includes/bright.php';
require __DIR__ . '/includes/data.php';

$perPage = 9;
$schools = [];
$totalSchools = 0;
$categories = [];
try { $schools = search_schools('', '', 'popular', $perPage, 0); } catch (Throwable $e) { $schools = []; }
try { $totalSchools = count_search_schools('', ''); } catch (Throwable $e) { $totalSchools = count($schools); }
try { $categories = array_slice(get_categories(), 0, 14); } catch (Throwable $e) { $categories = []; }

$fee = (int) round(PLATFORM_FEE_RATE * 100);
$keep = 100 - $fee;
$minOut = format_money((float) MIN_WITHDRAWAL_UGX);

$pageTitle = 'Obin Academy — Discover schools or open your own';
$pageDescription = 'Discover schools from creators on Obin Academy, or open your own school and keep ' . $keep . '% of every course sale. Pay with MTN or Airtel Mobile Money.';
$pageCss = ['assets/css/home-schools.css'];

$faqs = [
    ['How much does Obin Academy take?', 'Obin Academy takes ' . $fee . '% of every sale on the platform, for every school. You keep ' . $keep . '%.'],
    ['When do I get paid?', 'Your earnings build up in your Studio. Once your balance reaches ' . $minOut . ' you can withdraw it to Mobile Money.'],
    ['Who can open a school?', 'Anyone with something worth teaching. Apply with a link to your public profile and we will review it.'],
    ['How do learners pay?', 'With MTN or Airtel Mobile Money, once, for the course price. A prompt arrives on their phone and they confirm with their PIN.'],
];

/** One school card: banner, logo + name, what it teaches, then students and courses. No prices on the home page. */
$skCard = function (array $s): string {
    $label = $s['school_name'] ?: $s['name'];
    $banner = $s['school_cover_url'] ?: null;
    $courses = (int) $s['course_count'];
    $students = (int) $s['student_count'];
    $blurb = trim((string) ($s['headline'] ?? '')) ?: 'Courses by ' . $s['name'];
    $logo = !empty($s['avatar_url'])
        ? '<img src="' . e(asset_src($s['avatar_url'])) . '" alt="" loading="lazy">'
        : e(mb_strtoupper(mb_substr($label, 0, 1)));
    $im = $banner ? '<img src="' . e(asset_src($banner)) . '" alt="" loading="lazy">' : '<span class="sk-noban">' . e(mb_strtoupper(mb_substr($label, 0, 1))) . '</span>';
    return '<a class="sk-card" href="' . e(base_url('profile.php?id=' . (int) $s['id'])) . '">'
        . '<div class="sk-ban">' . $im . '</div>'
        . '<div class="sk-bd">'
        .   '<div class="sk-id"><span class="sk-logo">' . $logo . '</span><h3>' . e($label) . '</h3></div>'
        .   '<p>' . e($blurb) . '</p>'
        .   '<div class="sk-meta"><span>' . br_ic('users') . number_format($students) . ' student' . ($students === 1 ? '' : 's') . '</span>'
        .   '<span>' . br_ic('book') . number_format($courses) . ' course' . ($courses === 1 ? '' : 's') . '</span></div>'
        . '</div></a>';
};

require __DIR__ . '/includes/header.php';
br_sprite();
?>
<div class="br sk">

  <!-- Title, search and topics -->
  <section class="sk-top">
    <div class="b-w">
      <h1>Discover schools</h1>
      <p class="sk-or">or <a href="<?= e(base_url('become-creator.php')) ?>">open your own</a></p>

      <form class="sk-search" action="<?= e(base_url('courses/index.php')) ?>" method="get" role="search">
        <?= br_ic('search') ?>
        <label class="sk-sr" for="sk-q">Search schools and courses</label>
        <input id="sk-q" type="search" name="q" placeholder="Search for anything" autocomplete="off">
      </form>

      <?php if ($categories): ?>
      <nav class="sk-chips" aria-label="Topics">
        <a class="on" href="<?= e(base_url('courses/index.php')) ?>">All</a>
        <?php foreach ($categories as $c): ?><a href="<?= e(base_url('courses/index.php?category=' . urlencode($c['slug']))) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      </nav>
      <?php endif; ?>
    </div>
  </section>

  <!-- School grid -->
  <section class="sk-list">
    <div class="b-w">
      <?php if ($schools): ?>
        <div class="sk-grid"><?php foreach ($schools as $s) echo $skCard($s); ?></div>
        <?php if ($totalSchools > $perPage): ?>
          <div class="sk-more"><a href="<?= e(base_url('courses/index.php')) ?>">See all <?= (int) $totalSchools ?> schools <?= br_ic('arrow') ?></a></div>
        <?php endif; ?>
      <?php else: ?>
        <div class="sk-empty">
          <b>The first schools are opening now.</b>
          <p>Be one of the first creators on Obin Academy. Open your school, add your courses and keep <?= (int) $keep ?>% of every sale.</p>
          <a class="sk-btn" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- For creators -->
  <section class="sk-own" id="teach">
    <div class="b-w">
      <div class="sk-own-card">
        <div>
          <span class="sk-kick">For creators</span>
          <h2>Teach what you know.<br>Keep <?= (int) $keep ?>% of every sale.</h2>
          <p>Open your school, add your courses and get paid with Mobile Money. Obin Academy takes <?= (int) $fee ?>% of each sale, and nothing else.</p>
          <a class="sk-btn" href="<?= e(base_url('become-creator.php')) ?>">Open your school <?= br_ic('arrow') ?></a>
        </div>
        <ul>
          <li><b>One simple price</b><span>Learners pay once, with MTN or Airtel Mobile Money.</span></li>
          <li><b>Your own school page</b><span>Your banner, your logo and all your courses in one place.</span></li>
          <li><b>Withdraw from <?= e($minOut) ?></b><span>Your earnings go straight to your Mobile Money.</span></li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Questions -->
  <section class="sk-faq">
    <div class="b-w">
      <h2>Questions</h2>
      <div class="b-faq">
        <?php foreach ($faqs as $i => [$q, $a]): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
      </div>
      <p class="sk-help">Still unsure? <a href="<?= e(base_url('contact.php')) ?>">Talk to us</a>.</p>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
