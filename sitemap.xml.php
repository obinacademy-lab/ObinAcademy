<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/campuses.php';

header('Content-Type: application/xml; charset=utf-8');

/** @var array<int, array{loc: string, lastmod?: string, changefreq?: string, priority?: string}> */
$urls = [];

// The home page, each published campus, the schools and their published courses, and the plain information pages.
// The schools part appears once the marketplace tables exist.
$staticPages = [
    ['index.php', 'daily', '1.0'],
    ['campuses.php', 'daily', '0.9'],
    ['courses/index.php', 'daily', '0.8'],
    ['become-creator.php', 'monthly', '0.5'],
    ['stories.php', 'weekly', '0.5'],
    ['about.php', 'monthly', '0.4'],
    ['teach.php', 'monthly', '0.5'],
    ['contact.php', 'monthly', '0.3'],
    ['privacy.php', 'yearly', '0.2'],
    ['terms.php', 'yearly', '0.2'],
];
foreach ($staticPages as [$path, $changefreq, $priority]) {
    $urls[] = ['loc' => base_url($path), 'changefreq' => $changefreq, 'priority' => $priority];
}

foreach (get_published_campuses() as $c) {
    $urls[] = [
        'loc' => base_url('campus.php?slug=' . $c['slug']),
        'lastmod' => date('Y-m-d', strtotime($c['updated_at'])),
        'changefreq' => 'weekly',
        'priority' => '0.9',
    ];
}

if (schools_ready()) {
    try {
        require_once __DIR__ . '/includes/data.php';
        foreach (get_categories() as $cat) {
            $urls[] = ['loc' => base_url('courses/index.php?category=' . $cat['slug']), 'changefreq' => 'weekly', 'priority' => '0.5'];
        }
        foreach (db_all("SELECT DISTINCT creator_id FROM courses WHERE status = 'PUBLISHED'") as $r) {
            $urls[] = ['loc' => base_url('profile.php?id=' . (int) $r['creator_id']), 'changefreq' => 'weekly', 'priority' => '0.6'];
        }
        foreach (db_all("SELECT slug, reviewed_at FROM courses WHERE status = 'PUBLISHED'") as $c) {
            $urls[] = ['loc' => base_url('courses/view.php?slug=' . $c['slug']), 'lastmod' => !empty($c['reviewed_at']) ? date('Y-m-d', strtotime($c['reviewed_at'])) : null, 'changefreq' => 'weekly', 'priority' => '0.7'];
        }
    } catch (Throwable $e) {
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= e($u['loc']) ?></loc>
    <?php if (!empty($u['lastmod'])): ?><lastmod><?= e($u['lastmod']) ?></lastmod><?php endif; ?>
    <changefreq><?= e($u['changefreq']) ?></changefreq>
    <priority><?= e($u['priority']) ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
