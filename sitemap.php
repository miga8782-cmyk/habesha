<?php
// ============================================================
// Habesha Jobs – XML Sitemap
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$base_url = rtrim(cfg('app', 'url', ''), '/');

$static_pages = [
  ['url' => '/',              'priority' => '1.0', 'freq' => 'daily'],
  ['url' => '/find-jobs.php', 'priority' => '0.9', 'freq' => 'hourly'],
  ['url' => '/contact.php',   'priority' => '0.5', 'freq' => 'monthly'],
  ['url' => '/terms.php',     'priority' => '0.3', 'freq' => 'yearly'],
];

try {
  $jobs = db()->query("
    SELECT slug, updated_at FROM jobs
    WHERE status = 'published'
    ORDER BY updated_at DESC
  ")->fetchAll();
} catch (Throwable $e) { $jobs = []; }

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($static_pages as $p): ?>
  <url>
    <loc><?= e($base_url . $p['url']) ?></loc>
    <changefreq><?= e($p['freq']) ?></changefreq>
    <priority><?= e($p['priority']) ?></priority>
  </url>
<?php endforeach; ?>
<?php foreach ($jobs as $job): ?>
  <url>
    <loc><?= e($base_url . '/job/' . $job['slug']) ?></loc>
    <lastmod><?= e(date('Y-m-d', strtotime($job['updated_at']))) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
<?php endforeach; ?>
</urlset>
