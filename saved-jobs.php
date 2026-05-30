<?php
// ============================================================
// Habesha Jobs – Saved Jobs (job seeker)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('saved-jobs.php');

$id         = (int)current_seeker()['id'];
$page_title = 'Saved Jobs';

// Unsave via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'unsave') {
    verify_csrf();
    $job_id = (int)($_POST['job_id'] ?? 0);
    try {
        db()->prepare("DELETE FROM saved_jobs WHERE job_seeker_id=:s AND job_id=:j")
           ->execute(['s' => $id, 'j' => $job_id]);
        flash('info', 'Job removed from your saved list.');
    } catch (Throwable $ex) {
        error_log('saved-jobs unsave error: ' . $ex->getMessage());
        flash('error', 'Could not remove job. Please try again.');
    }
    redirect_to('saved-jobs.php');
}

$jobs = [];
try {
    $stmt = db()->prepare("SELECT j.*, c.name AS cat_name
        FROM saved_jobs sv
        JOIN jobs j       ON j.id  = sv.job_id
        LEFT JOIN categories c ON c.id  = j.category_id
        WHERE sv.job_seeker_id = :id AND j.status = 'published'
        ORDER BY sv.created_at DESC");
    $stmt->execute(['id' => $id]);
    $jobs = $stmt->fetchAll();
} catch (Throwable $ex) {
    flash('error', 'Could not load saved jobs. Please try again.');
    error_log('saved-jobs.php fetch error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content">
    <header class="portal-header">
      <h1>Saved Jobs</h1>
    </header>

    <?php flash_render(); ?>

    <?php if ($jobs): ?>
      <div class="jobs-grid">
        <?php foreach ($jobs as $j): ?>
          <div class="job-card">
            <div class="job-card-header">
              <div>
                <h3 class="job-card-title">
                  <a href="job/<?= e($j['slug']) ?>"><?= e($j['title']) ?></a>
                </h3>
                <p class="job-card-company"><?= e($j['company']) ?></p>
              </div>
              <form method="post" action="saved-jobs.php" class="unsave-form">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="unsave">
                <input type="hidden" name="job_id"  value="<?= (int)$j['id'] ?>">
                <button type="submit" class="btn-icon btn-icon--heart active" title="Remove from saved" aria-label="Remove">♥</button>
              </form>
            </div>
            <div class="job-card-meta">
              <span>📍 <?= e($j['location']) ?></span>
              <span>💼 <?= e($j['job_type']) ?></span>
              <?php if ($j['salary_min'] || $j['salary_max']): ?>
                <span>💰 <?= $j['salary_min'] ? number_format($j['salary_min']) : '?' ?>
                    – <?= $j['salary_max'] ? number_format($j['salary_max']) : '?' ?> <?= e($j['currency']) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($j['deadline'] && $j['deadline'] < date('Y-m-d')): ?>
              <span class="badge badge-expired">Expired</span>
            <?php endif; ?>
            <div class="job-card-actions">
              <a href="job/<?= e($j['slug']) ?>" class="btn btn-ghost btn-sm">View</a>
              <a href="apply.php?id=<?= (int)$j['id'] ?>" class="btn btn-primary btn-sm">Apply</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <p>You haven't saved any jobs yet.</p>
        <a href="find-jobs.php" class="btn btn-primary">Browse Jobs</a>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
