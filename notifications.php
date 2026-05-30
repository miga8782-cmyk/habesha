<?php
// ============================================================
// Job Seeker – Notifications
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('notifications.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];

$page_title = 'Notifications';

// Mark all as read on page load (silent – no exception needed)
try {
    db()->prepare("UPDATE notifications SET read_at=NOW()
        WHERE user_id=:uid AND user_type='seeker' AND read_at IS NULL")
       ->execute(['uid' => $id]);
} catch (Throwable $ex) {
    error_log('notifications mark-read error: ' . $ex->getMessage());
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete') {
    verify_csrf();
    $nid = (int)($_POST['nid'] ?? 0);
    if ($nid) {
        try {
            db()->prepare("DELETE FROM notifications WHERE id=:id AND user_id=:uid AND user_type='seeker'")
               ->execute(['id' => $nid, 'uid' => $id]);
        } catch (Throwable $ex) {
            error_log('notifications delete error: ' . $ex->getMessage());
        }
    }
    redirect_to('notifications.php');
}

$notifs = [];
$total  = 0;
$pag    = [];

try {
    $per_page = 30;
    $page     = max(1, (int)($_GET['p'] ?? 1));
    $offset   = ($page - 1) * $per_page;

    $total_stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=:uid AND user_type='seeker'");
    $total_stmt->execute(['uid' => $id]);
    $total = (int)$total_stmt->fetchColumn();

    $stmt = db()->prepare("SELECT * FROM notifications
        WHERE user_id=:uid AND user_type='seeker'
        ORDER BY created_at DESC LIMIT :lim OFFSET :off");
    $stmt->bindValue(':uid', $id,       PDO::PARAM_INT);
    $stmt->bindValue(':lim', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
    $stmt->execute();
    $notifs = $stmt->fetchAll();
    $pag    = paginate($total, $per_page, $page);
} catch (Throwable $ex) {
    flash('error', 'Could not load notifications. Please try again.');
    error_log('notifications.php fetch error: ' . $ex->getMessage());
}

$notif_icons = [
    'job_approved'  => '✅',
    'job_rejected'  => '❌',
    'status_change' => '🔄',
    'new_message'   => '✉️',
    'application'   => '📋',
    'alert'         => '🔔',
    'subscription'  => '⭐',
];
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>
  <div class="portal-content">
    <header class="portal-header">
      <h1>Notifications</h1>
      <?php if ($total > 0): ?>
        <form method="post" onsubmit="return confirm('Delete all notifications?')">
          <?= csrf_field() ?>
          <input type="hidden" name="_action" value="delete">
          <input type="hidden" name="nid" value="all">
          <button class="btn btn-ghost btn-sm">Clear All</button>
        </form>
      <?php endif; ?>
    </header>

    <?php if (empty($notifs)): ?>
      <div class="empty-state">
        <div class="empty-icon">🔔</div>
        <h2>You're all caught up!</h2>
        <p>No notifications yet. Apply to jobs and we'll keep you updated here.</p>
        <a href="find-jobs.php" class="btn btn-primary">Find Jobs</a>
      </div>
    <?php else: ?>
      <div class="notif-list">
        <?php foreach ($notifs as $n): ?>
          <div class="notif-item <?= $n['read_at'] ? '' : 'notif-item--unread' ?>">
            <div class="notif-icon"><?= $notif_icons[$n['type']] ?? $notif_icons['default'] ?></div>
            <div class="notif-body">
              <?php if ($n['link']): ?>
                <a href="<?= e($n['link']) ?>" class="notif-title"><?= e($n['title']) ?></a>
              <?php else: ?>
                <span class="notif-title"><?= e($n['title']) ?></span>
              <?php endif; ?>
              <?php if ($n['body']): ?>
                <p class="notif-text"><?= e($n['body']) ?></p>
              <?php endif; ?>
              <span class="notif-time"><?= posted_label($n['created_at']) ?></span>
            </div>
            <form method="post" class="notif-delete-form">
              <?= csrf_field() ?>
              <input type="hidden" name="_action" value="delete">
              <input type="hidden" name="nid" value="<?= (int)$n['id'] ?>">
              <button class="btn btn-ghost btn-xs notif-delete-btn" title="Dismiss">✕</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($pag['total_pages'] > 1): ?>
        <div class="pagination">
          <?php if ($pag['has_prev']): ?><a href="?p=<?= $pag['current_page']-1 ?>" class="btn btn-ghost btn-sm">← Prev</a><?php endif; ?>
          <span>Page <?= $pag['current_page'] ?> of <?= $pag['total_pages'] ?></span>
          <?php if ($pag['has_next']): ?><a href="?p=<?= $pag['current_page']+1 ?>" class="btn btn-ghost btn-sm">Next →</a><?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
