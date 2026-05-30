<?php
// ============================================================
// Habesha Jobs – Find Jobs (Listing) Page
// Supports AJAX filtering via ?ajax=1
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$page_title      = 'Find Jobs';

$jobs        = [];
$categories  = [];
$job_types   = [];
$total       = 0;
$pager       = [];
$setup_error = '';
$meta_description = 'Browse verified job opportunities for the Ethiopian and Eritrean diaspora community.';
$canonical_url   = app_url('find-jobs.php');

// ── Filters ────────────────────────────────────────────────
$q        = trim($_GET['q']        ?? '');
$category = trim($_GET['category'] ?? '');
$location = trim($_GET['location'] ?? '');
$job_type = trim($_GET['job_type'] ?? '');
$per_page = 12;
$current_page = max(1, (int)($_GET['page'] ?? 1));

// ── Build query ────────────────────────────────────────────
try {
  $where  = ["j.status = 'published'"];
  $params = [];

  if ($q !== '') {
    $where[]         = '(j.title LIKE :q1 OR j.company LIKE :q2 OR j.description LIKE :q3)';
    $params['q1']    = '%' . $q . '%';
    $params['q2']    = '%' . $q . '%';
    $params['q3']    = '%' . $q . '%';
  }
  if ($category !== '') {
    $where[]              = 'c.slug = :cat';
    $params['cat']        = $category;
  }
  if ($location !== '') {
    $where[]              = 'j.location LIKE :loc';
    $params['loc']        = '%' . $location . '%';
  }
  if ($job_type !== '') {
    $where[]              = 'j.job_type = :jtype';
    $params['jtype']      = $job_type;
  }

  $whereSQL = implode(' AND ', $where);

  // Total count
  $countStmt = db()->prepare("SELECT COUNT(*) FROM jobs j LEFT JOIN categories c ON c.id = j.category_id WHERE $whereSQL");
  $countStmt->execute($params);
  $total = (int)$countStmt->fetchColumn();

  $pager = paginate($total, $per_page, $current_page);

  // Jobs
  $stmt = db()->prepare("
    SELECT j.*, c.name AS category_name, c.slug AS category_slug
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE $whereSQL
    ORDER BY j.featured DESC, j.created_at DESC
    LIMIT :limit OFFSET :offset
  ");
  $params['limit']  = $per_page;
  $params['offset'] = $pager['offset'];
  $stmt->execute($params);
  $jobs = $stmt->fetchAll();

  $categories  = all_categories();
  $job_types   = ['Full-time', 'Part-time', 'Contract', 'Remote', 'Internship', 'Temporary'];
  $setup_error = null;
} catch (Throwable $ex) {
  $setup_error = db_error_message($ex);
  $jobs = $categories = [];
  $total = 0;
  $pager = paginate(0, $per_page, 1);
  $job_types = [];
}

// ── AJAX response ──────────────────────────────────────────
if (isset($_GET['ajax'])) {
  ob_start();
  if ($jobs): foreach ($jobs as $i => $job): ?>
    <?php include __DIR__ . '/includes/job-card.php'; ?>
  <?php endforeach; else: ?>
    <div class="empty-state" style="grid-column:1/-1">
      <div class="empty-state-icon">🔍</div>
      <h3>No jobs match your search</h3>
      <p>Try broadening your filters or searching a different keyword.</p>
    </div>
  <?php endif;
  $html = ob_get_clean();
  header('Content-Type: application/json');
  echo json_encode(['total' => $total, 'html' => $html]);
  exit;
}

require __DIR__ . '/includes/header.php';
?>

<!-- Page header -->
<div class="page-header">
  <div class="container">
    <h1 class="section-title text-balance reveal" style="font-size:clamp(1.6rem,4vw,2.4rem)">Find Your Next Opportunity</h1>
    <p class="text-muted reveal reveal-delay-1" style="font-size:1rem;margin-top:8px">
      <?= $total ?> job<?= $total !== 1 ? 's' : '' ?> available
      <?= $q ? ' for "<strong>' . e($q) . '</strong>"' : '' ?>
    </p>
  </div>
</div>

<?php if ($setup_error): ?>
<div class="container" style="padding-top:32px"><div class="alert alert-danger"><?= e($setup_error) ?></div></div>
<?php endif; ?>

<div class="container section">

  <!-- Filter bar -->
  <div class="filter-bar">
    <form id="jobs-filter-form" action="<?= e(app_url('find-jobs.php')) ?>" method="get" role="search" aria-label="Filter jobs">
      <div class="filter-grid">
        <div class="form-group" style="margin:0">
          <label class="sr-only" for="filter-q">Search keyword</label>
          <div style="position:relative">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--text-light)" stroke-width="2"
                 style="position:absolute;left:12px;top:50%;transform:translateY(-50%)" aria-hidden="true">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input type="text" id="filter-q" name="q" class="form-input" style="padding-left:38px"
                   placeholder="Job title or keyword…" value="<?= e($q) ?>">
          </div>
        </div>

        <div class="form-group" style="margin:0">
          <label class="sr-only" for="filter-cat">Category</label>
          <select id="filter-cat" name="category" class="form-select">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['slug']) ?>" <?= $category === $cat['slug'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group" style="margin:0">
          <label class="sr-only" for="filter-type">Job type</label>
          <select id="filter-type" name="job_type" class="form-select">
            <option value="">All Types</option>
            <?php foreach ($job_types as $jt): ?>
            <option value="<?= e($jt) ?>" <?= $job_type === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-primary">Search</button>
      </div>
    </form>
  </div>

  <!-- Results count -->
  <div class="flex items-center justify-between mb-4" style="flex-wrap:wrap;gap:8px">
    <p id="jobs-count" class="text-sm text-muted font-semibold"><?= $total ?> job<?= $total !== 1 ? 's' : '' ?> found</p>
    <?php if ($q || $category || $job_type): ?>
    <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-ghost btn-sm">Clear filters ✕</a>
    <?php endif; ?>
  </div>

  <!-- Jobs grid -->
  <div class="jobs-grid" id="jobs-results">
    <?php if ($jobs): ?>
      <?php foreach ($jobs as $i => $job): ?>
        <?php include __DIR__ . '/includes/job-card.php'; ?>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-state" style="grid-column:1/-1">
        <div class="empty-state-icon" aria-hidden="true">🔍</div>
        <h3>No jobs found</h3>
        <p>Try adjusting your search or <a href="<?= e(app_url('find-jobs.php')) ?>" class="text-primary">clear all filters</a>.</p>
      </div>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pager['total_pages'] > 1): ?>
  <nav class="pagination" aria-label="Pagination">
    <?php if ($pager['has_prev']): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pager['current_page'] - 1])) ?>" class="page-btn" aria-label="Previous page">←</a>
    <?php endif; ?>
    <?php for ($p = max(1, $pager['current_page'] - 2); $p <= min($pager['total_pages'], $pager['current_page'] + 2); $p++): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
       class="page-btn <?= $p === $pager['current_page'] ? 'active' : '' ?>"
       aria-label="Page <?= $p ?>" <?= $p === $pager['current_page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a>
    <?php endfor; ?>
    <?php if ($pager['has_next']): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pager['current_page'] + 1])) ?>" class="page-btn" aria-label="Next page">→</a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
