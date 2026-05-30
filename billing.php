<?php
// ============================================================
// Job Seeker – Billing History
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('billing.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];

$per_page = 20;
$page     = max(1, (int)($_GET['p'] ?? 1));
$offset   = ($page - 1) * $per_page;

$page_title = 'Billing History';
$payments = [];
$total    = 0;
$pag      = [];

try {
    $_ps = db()->prepare("SELECT COUNT(*) FROM payments WHERE job_seeker_id=:i");
    $_ps->execute(['i' => $id]);
    $total = (int)$_ps->fetchColumn();

    $stmt = db()->prepare("SELECT * FROM payments WHERE job_seeker_id=:id ORDER BY created_at DESC LIMIT :lim OFFSET :off");
    $stmt->bindValue(':id',  $id,       PDO::PARAM_INT);
    $stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
    $stmt->execute();
    $payments = $stmt->fetchAll();
    $pag      = paginate($total, $per_page, $page);
} catch (Throwable $ex) {
    flash('error', 'Could not load billing history. Please try again.');
    error_log('billing.php fetch error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>
  <div class="portal-content">
    <header class="portal-header">
      <h1>Billing History</h1>
      <a href="subscription.php" class="btn btn-ghost btn-sm">Manage Plan</a>
    </header>

    <?php flash_render(); ?>

    <?php if (empty($payments)): ?>
      <div class="empty-state">
        <div class="empty-icon"><i data-lucide="credit-card" width="40"></i></div>
        <h2>No billing history</h2>
        <p>Upgrade to Pro or Premium to unlock unlimited applications and premium features.</p>
        <a href="subscription.php" class="btn btn-primary">View Plans</a>
      </div>
    <?php else: ?>
      <div class="table-card">
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Plan</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Receipt</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payments as $pay): ?>
                <tr>
                  <td><?= date('M j, Y', strtotime($pay['created_at'])) ?></td>
                  <td><?= e(plan_label($pay['plan'] ?? '')) ?> Plan</td>
                  <td>$<?= number_format((float)($pay['amount'] ?? 0) / 100, 2) ?></td>
                  <td>
                    <span class="status-badge status-<?= $pay['status'] === 'paid' ? 'published' : 'pending' ?>">
                      <?= ucfirst($pay['status'] ?? '—') ?>
                    </span>
                  </td>
                  <td>
                    <?php if (!empty($pay['receipt_url'])): ?>
                      <a href="<?= e($pay['receipt_url']) ?>" target="_blank" class="btn btn-xs btn-ghost">View</a>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($pag['total_pages'] > 1): ?>
          <div class="pagination" style="padding:16px 24px">
            <?php if ($pag['has_prev']): ?><a href="?p=<?= $pag['current_page']-1 ?>" class="btn btn-ghost btn-sm">← Prev</a><?php endif; ?>
            <span>Page <?= $pag['current_page'] ?> of <?= $pag['total_pages'] ?></span>
            <?php if ($pag['has_next']): ?><a href="?p=<?= $pag['current_page']+1 ?>" class="btn btn-ghost btn-sm">Next →</a><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
