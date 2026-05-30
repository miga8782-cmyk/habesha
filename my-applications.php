<?php
// ============================================================
// Habesha Jobs – My Applications (job seeker)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('my-applications.php');

$seeker     = current_seeker();
$id         = (int)$seeker['id'];
$page_title = 'My Applications';

// Handle withdrawal POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'withdraw') {
    verify_csrf();
    $app_id = (int)($_POST['app_id'] ?? 0);
    try {
        $stmt = db()->prepare("UPDATE applications SET status='withdrawn', withdrawn_at=NOW()
            WHERE id=:aid AND job_seeker_id=:sid AND status IN ('new','reviewed') LIMIT 1");
        $stmt->execute(['aid' => $app_id, 'sid' => $id]);
        flash($stmt->rowCount() ? 'success' : 'error',
              $stmt->rowCount() ? 'Application withdrawn.' : 'Could not withdraw that application.');
    } catch (Throwable $ex) {
        error_log('withdraw error: ' . $ex->getMessage());
        flash('error', 'A temporary error occurred. Please try again.');
    }
    redirect_to('my-applications.php');
}

// Pagination + data fetch
$apps     = [];
$page     = max(1, (int)($_GET['p'] ?? 1));
$per_page = 15;
$offset   = ($page - 1) * $per_page;
$total    = 0;
$pages    = 1;

try {
    $total_stmt = db()->prepare("SELECT COUNT(*) FROM applications WHERE job_seeker_id=:id");
    $total_stmt->execute(['id' => $id]);
    $total = (int)$total_stmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $per_page));

    $stmt = db()->prepare("SELECT a.*, j.title AS job_title, j.company, j.slug AS job_slug, j.location,
        isl.confirmed_slot AS interview_slot
        FROM applications a
        LEFT JOIN jobs j   ON j.id  = a.job_id
        LEFT JOIN interview_slots isl ON isl.application_id = a.id AND isl.status = 'confirmed'
        WHERE a.job_seeker_id = :id
        ORDER BY a.created_at DESC LIMIT :lim OFFSET :off");
    $stmt->bindValue(':id',  $id,       PDO::PARAM_INT);
    $stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
    $stmt->execute();
    $apps = $stmt->fetchAll();
} catch (Throwable $ex) {
    flash('error', 'Could not load applications. Please try again.');
    error_log('my-applications.php fetch error: ' . $ex->getMessage());
}

$status_labels = [
    'new'         => ['label' => 'New',          'class' => 'status-new'],
    'reviewed'    => ['label' => 'Under Review', 'class' => 'status-reviewed'],
    'shortlisted' => ['label' => 'Shortlisted',  'class' => 'status-shortlisted'],
    'rejected'    => ['label' => 'Not Selected', 'class' => 'status-rejected'],
    'withdrawn'   => ['label' => 'Withdrawn',    'class' => 'status-withdrawn'],
];
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content">
    <header class="portal-header">
      <h1>My Applications</h1>
      <a href="find-jobs.php" class="btn btn-primary">Browse Jobs</a>
    </header>

    <?php flash_render(); ?>

    <?php if ($apps): ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Job</th>
              <th>Company</th>
              <th>Applied</th>
              <th>Status</th>
              <th>Interview</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($apps as $a):
              $sl = $status_labels[$a['status']] ?? ['label'=>$a['status'],'class'=>'status-new'];
            ?>
              <tr>
                <td>
                  <a href="job/<?= e($a['job_slug']) ?>" class="table-link"><?= e($a['job_title'] ?? '—') ?></a>
                </td>
                <td><?= e($a['company'] ?? '—') ?></td>
                <td><?= date('M j, Y', strtotime($a['created_at'])) ?></td>
                <td><span class="status-badge <?= $sl['class'] ?>"><?= $sl['label'] ?></span></td>
                <td>
                  <?php if ($a['interview_slot']): ?>
                    <span class="interview-slot">📅 <?= date('M j, Y g:ia', strtotime($a['interview_slot'])) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="messages.php?app=<?= (int)$a['id'] ?>" class="btn btn-xs btn-ghost">Messages</a>
                  <?php if (in_array($a['status'], ['new','reviewed'])): ?>
                    <button class="btn btn-xs btn-danger withdraw-btn"
                            data-id="<?= (int)$a['id'] ?>"
                            data-title="<?= e($a['job_title']) ?>">Withdraw</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($pages > 1): ?>
        <div class="pagination">
          <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?p=<?= $i ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="empty-state">
        <p>You haven't applied to any jobs yet.</p>
        <a href="find-jobs.php" class="btn btn-primary">Browse Jobs</a>
      </div>
    <?php endif; ?>
  </div>
</main>

<!-- Withdraw modal -->
<div id="withdraw-modal" class="modal-overlay" style="display:none" role="dialog" aria-modal="true">
  <div class="modal-box">
    <h2>Withdraw Application</h2>
    <p>Are you sure you want to withdraw your application for <strong id="withdraw-title"></strong>?</p>
    <p class="text-muted">This action cannot be undone.</p>
    <form method="post" action="my-applications.php" id="withdraw-form">
      <?= csrf_field() ?>
      <input type="hidden" name="_action" value="withdraw">
      <input type="hidden" name="app_id" id="withdraw-app-id">
      <div class="modal-actions">
        <button type="submit" class="btn btn-danger">Yes, Withdraw</button>
        <button type="button" class="btn btn-ghost" id="withdraw-cancel">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('.withdraw-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('withdraw-title').textContent = btn.dataset.title;
    document.getElementById('withdraw-app-id').value      = btn.dataset.id;
    document.getElementById('withdraw-modal').style.display = 'flex';
  });
});
document.getElementById('withdraw-cancel')?.addEventListener('click', () => {
  document.getElementById('withdraw-modal').style.display = 'none';
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
