<?php
// ============================================================
// Public – Company Profile Page  (company/{slug})
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$slug = trim($_GET['slug'] ?? '');
if (!$slug) { header('Location: /'); exit; }

try {
$stmt = db()->prepare("SELECT * FROM employers WHERE slug=:s AND status='active' LIMIT 1");
$stmt->execute(['s'=>$slug]);
$emp = $stmt->fetch();
} catch (\Throwable $_ex) {
    flash('error', 'A temporary error occurred. Please try again.');
    error_log('Page error in company.php: ' . $_ex->getMessage());
}
if (!$emp) { http_response_code(404); require_once __DIR__ . '/includes/header.php'; ?>
  <main class="container"><div class="empty-state" style="padding:4rem"><h1>Company Not Found</h1><p>This company does not exist or is not active.</p><a href="/" class="btn btn-primary">← Back Home</a></div></main>
<?php require_once __DIR__ . '/includes/footer.php'; exit; }

// Active jobs for this company
$jobs = db()->query("SELECT j.*, c.name AS cat_name FROM jobs j LEFT JOIN categories c ON c.id=j.category_id
    WHERE j.employer_id={$emp['id']} AND j.status='published' ORDER BY j.is_featured DESC, j.created_at DESC LIMIT 20")->fetchAll();

$page_title = e($emp['company_name']) . ' – Company Profile';
require_once __DIR__ . '/includes/header.php';
?>
<main class="container" style="padding:2rem 1rem">

  <!-- Company hero -->
  <div class="company-hero">
    <?php if ($emp['logo_path']): ?>
      <img src="<?= e($emp['logo_path']) ?>" alt="<?= e($emp['company_name']) ?> logo" class="company-hero-logo">
    <?php else: ?>
      <div class="company-hero-logo-placeholder"><?= strtoupper(substr($emp['company_name'],0,1)) ?></div>
    <?php endif; ?>
    <div class="company-hero-info">
      <h1><?= e($emp['company_name']) ?></h1>
      <?php if ($emp['tagline']): ?><p class="text-muted"><?= e($emp['tagline']) ?></p><?php endif; ?>
      <div class="company-meta">
        <?php if ($emp['industry']):  ?><span>🏭 <?= e($emp['industry']) ?></span><?php endif; ?>
        <?php if ($emp['company_size']): ?><span>👥 <?= e($emp['company_size']) ?> employees</span><?php endif; ?>
        <?php if ($emp['location']):  ?><span>📍 <?= e($emp['location']) ?></span><?php endif; ?>
        <?php if ($emp['website']): ?>
          <span>🌐 <a href="<?= e($emp['website']) ?>" target="_blank" rel="noopener nofollow"><?= e($emp['website']) ?></a></span>
        <?php endif; ?>
        <?php if ($emp['founded_year']): ?><span>📅 Founded <?= (int)$emp['founded_year'] ?></span><?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($emp['about']): ?>
    <section class="form-card" style="margin-bottom:2rem">
      <h2 class="form-card-title">About <?= e($emp['company_name']) ?></h2>
      <p style="line-height:1.8;white-space:pre-wrap"><?= e($emp['about']) ?></p>
    </section>
  <?php endif; ?>

  <?php if ($emp['benefits']): ?>
    <section class="form-card" style="margin-bottom:2rem">
      <h2 class="form-card-title">Benefits &amp; Culture</h2>
      <p style="line-height:1.8;white-space:pre-wrap"><?= e($emp['benefits']) ?></p>
    </section>
  <?php endif; ?>

  <section>
    <h2 style="margin-bottom:1.25rem">Open Positions (<?= count($jobs) ?>)</h2>
    <?php if ($jobs): ?>
      <div class="jobs-grid">
        <?php foreach ($jobs as $j): ?>
          <div class="job-card">
            <div class="job-card-header">
              <div>
                <div class="job-card-title"><a href="/job/<?= e($j['slug']) ?>"><?= e($j['title']) ?></a></div>
                <div class="job-card-company"><?= e($j['company']) ?></div>
              </div>
              <?php if ($j['is_featured']): ?><span class="badge badge-featured">⭐ Featured</span><?php endif; ?>
            </div>
            <div class="job-card-meta">
              <span>📍 <?= e($j['location']) ?></span>
              <span>💼 <?= ucfirst($j['job_type']) ?></span>
              <?php if ($j['salary_min']||$j['salary_max']): ?>
                <span>💰 <?= $j['salary_min']?number_format($j['salary_min']):'?' ?>–<?= $j['salary_max']?number_format($j['salary_max']):'?' ?> <?= e($j['currency']) ?></span>
              <?php endif; ?>
              <?php if ($j['deadline']): ?><span>⏰ <?= date('M j, Y',strtotime($j['deadline'])) ?></span><?php endif; ?>
            </div>
            <a href="/job/<?= e($j['slug']) ?>" class="btn btn-ghost" style="margin-top:auto">View &amp; Apply →</a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-muted">No open positions at this time. Check back soon.</p>
    <?php endif; ?>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
