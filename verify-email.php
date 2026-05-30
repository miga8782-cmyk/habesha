<?php
// ============================================================
// Habesha Jobs – Email Verification (seeker + employer)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$token = trim($_GET['token'] ?? '');
$type  = in_array($_GET['type'] ?? '', ['seeker','employer']) ? ($_GET['type']) : 'seeker';
$ok    = false;

if ($token) {
    if ($type === 'employer') {
        $ok = verify_employer_email($token);
    } else {
        $ok = verify_seeker_email($token);
    }
}

$page_title = 'Email Verification';
require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
  <div class="auth-card" style="text-align:center">
    <div class="auth-logo"><a href="index.php">🌍 <?= e(app_name()) ?></a></div>
    <?php if ($ok): ?>
      <div class="auth-icon auth-icon--success">✓</div>
      <h1>Email Verified!</h1>
      <p><?= __t('auth.verified') ?></p>
      <a href="<?= $type === 'employer' ? 'employer/login.php' : 'login.php' ?>"
         class="btn btn-primary"><?= __t('auth.login') ?></a>
    <?php else: ?>
      <div class="auth-icon auth-icon--error">✗</div>
      <h1>Verification Failed</h1>
      <p>This link is invalid or has expired. Please register again or request a new verification email.</p>
      <a href="<?= $type === 'employer' ? 'employer/register.php' : 'register.php' ?>"
         class="btn btn-ghost">Back to Registration</a>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
