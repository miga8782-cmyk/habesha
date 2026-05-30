<?php
// ============================================================
// Habesha Jobs – GDPR: Delete Account
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('delete-account.php');

$seeker  = current_seeker();
$id      = (int)$seeker['id'];
$errors  = [];
$confirm = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pass = $_POST['password'] ?? '';
    if (!password_verify($pass, $seeker['password_hash'])) {
        $errors[] = 'Incorrect password.';
    } else {
        // Anonymise applications (retain for reporting but remove personal data)
        db()->prepare("UPDATE applications SET full_name='[Deleted]', email='deleted@deleted', phone=NULL, cover_letter=NULL, resume_path=NULL, resume_original_name=NULL WHERE job_seeker_id=:id")
           ->execute(['id'=>$id]);
        // Delete messages, saved jobs, seeker account
        db()->prepare("DELETE FROM application_messages WHERE application_id IN (SELECT id FROM applications WHERE job_seeker_id=:id)")
           ->execute(['id'=>$id]);
        db()->prepare("DELETE FROM saved_jobs WHERE job_seeker_id=:id")->execute(['id'=>$id]);
        db()->prepare("DELETE FROM job_seekers WHERE id=:id")->execute(['id'=>$id]);
        logout_seeker();
        flash('info', 'Your account and all personal data have been permanently deleted.');
        redirect_to('index.php');
    }
}

$page_title = 'Delete My Account';

try {
} catch (Throwable $ex) {
    flash('error', 'A database error occurred. Please try again.');
    error_log('delete-account.php error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content">
    <header class="portal-header">
      <h1>Delete My Account</h1>
    </header>

    <?php if ($errors): ?>
      <div class="flash flash-error"><?php foreach ($errors as $e): ?><p><?= e($e) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <div class="form-card form-card--danger">
      <div class="danger-warning">
        <span class="danger-icon">⚠️</span>
        <h2>This action is permanent and irreversible</h2>
        <p>Deleting your account will immediately:</p>
        <ul>
          <li>Remove your profile, resume, and all personal data</li>
          <li>Delete all your saved jobs</li>
          <li>Anonymise your past applications (records retained for employers)</li>
          <li>Log you out immediately</li>
        </ul>
        <p>You will not be able to recover your account.</p>
      </div>

      <form method="post" action="delete-account.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="password">Confirm your password to proceed</label>
          <input type="password" id="password" name="password" required autocomplete="current-password"
                 placeholder="Enter your password">
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-danger">Permanently Delete My Account</button>
          <a href="profile.php" class="btn btn-ghost">Cancel</a>
        </div>
      </form>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
