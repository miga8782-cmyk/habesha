<?php
// ============================================================
// Habesha Jobs – Reset Password (seeker + employer)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$token  = trim($_GET['token'] ?? '');
$type   = in_array($_GET['type'] ?? 'seeker', ['seeker','employer']) ? ($_GET['type']) : 'seeker';
$errors = [];
$done   = false;

if (!$token) {
    flash('error', 'Invalid reset link.');
    redirect_to('forgot-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pass    = $_POST['password']    ?? '';
    $confirm = $_POST['confirm']     ?? '';

    if (strlen($pass) < 8)            $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $confirm)           $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $ok = ($type === 'employer')
            ? employer_reset_password($token, $pass)
            : seeker_reset_password($token, $pass);

        if ($ok) {
            $done = true;
        } else {
            $errors[] = 'This reset link is invalid or has expired. Please request a new one.';
        }
    }
}

$page_title = 'Reset Password';
require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><a href="index.php">🌍 <?= e(app_name()) ?></a></div>

    <?php if ($done): ?>
      <div class="auth-icon auth-icon--success">✓</div>
      <h1>Password Reset!</h1>
      <p><?= __t('auth.reset_ok') ?></p>
      <a href="<?= $type === 'employer' ? 'employer/login.php' : 'login.php' ?>"
         class="btn btn-primary btn-block"><?= __t('auth.login') ?></a>
    <?php else: ?>
      <h1>Set New Password</h1>
      <?php if ($errors): ?>
        <div class="flash flash-error"><?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post" action="reset-password.php?token=<?= urlencode($token) ?>&type=<?= e($type) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="password"><?= __t('auth.password') ?></label>
          <input type="password" id="password" name="password" required
                 placeholder="Min. 8 characters" autocomplete="new-password">
        </div>
        <div class="form-group">
          <label for="confirm"><?= __t('auth.confirm_pass') ?></label>
          <input type="password" id="confirm" name="confirm" required
                 placeholder="Repeat password" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
