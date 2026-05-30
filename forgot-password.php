<?php
// ============================================================
// Habesha Jobs – Forgot Password
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$type   = in_array($_GET['type'] ?? 'seeker', ['seeker','employer']) ? ($_GET['type']) : 'seeker';
$sent   = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        if ($type === 'employer') {
            employer_request_reset($email);
        } else {
            seeker_request_reset($email);
        }
        // Always show success to prevent enumeration
        $sent = true;
    }
}

$page_title = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><a href="index.php">🌍 <?= e(app_name()) ?></a></div>
    <h1>Forgot Password</h1>

    <?php if ($sent): ?>
      <div class="flash flash-success"><p><?= __t('auth.reset_sent') ?></p></div>
      <p>If an account exists for that email, a reset link has been sent. Check your inbox (and spam folder).</p>
      <a href="login.php" class="btn btn-ghost">← Back to Sign In</a>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="flash flash-error"><?php foreach ($errors as $e): ?><p><?= e($e) ?></p><?php endforeach; ?></div>
      <?php endif; ?>
      <p>Enter your email address and we'll send you a password reset link.</p>
      <form method="post" action="forgot-password.php?type=<?= e($type) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email"><?= __t('auth.email') ?></label>
          <input type="email" id="email" name="email" required placeholder="you@example.com" autocomplete="email">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
      </form>
      <p class="auth-footer"><a href="login.php">← Back to Sign In</a></p>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
