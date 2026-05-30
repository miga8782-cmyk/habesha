<?php
// ============================================================
// Habesha Jobs – Job Seeker Login
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

if (seeker_logged_in()) redirect_to('dashboard.php');

$errors = [];
$email  = '';
$next   = preg_replace('/[^a-zA-Z0-9\/_\-\.?=&]/', '', $_GET['next'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if (!$email || !$password) {
        $errors[] = 'Email and password are required.';
    } else {
        try {
            $stmt = db()->prepare("SELECT id, password_hash, email_verified, status FROM job_seekers WHERE email = :e LIMIT 1");
            $stmt->execute(['e' => $email]);
            $row = $stmt->fetch();

            if (!$row || !password_verify($password, $row['password_hash'])) {
                $errors[] = 'Invalid email or password.';
            } elseif (!$row['email_verified']) {
                $errors[] = 'Please verify your email address first. Check your inbox.';
            } elseif ($row['status'] !== 'active') {
                $errors[] = 'Your account is currently disabled. Please contact support.';
            } else {
                login_seeker((int)$row['id']);
                flash('success', 'Welcome back!');
                redirect_to($next ?: 'dashboard.php');
            }
        } catch (Throwable $ex) {
            error_log('Login error: ' . $ex->getMessage());
            $errors[] = 'A temporary error occurred. Please try again.';
        }
    }
}

$page_title = 'Sign In – Job Seeker';
require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <a href="<?= e(app_url('index.php')) ?>">
        <div class="logo-mark">🌍</div>
        <span><?= e(app_name()) ?></span>
      </a>
    </div>

    <!-- Type switcher: seeker / employer -->
    <div class="auth-type-switcher">
      <a href="<?= e(app_url('login.php')) ?>" class="auth-type-btn active">
        🔍 Job Seeker
      </a>
      <a href="<?= e(app_url('employer/login.php')) ?>" class="auth-type-btn">
        🏢 Employer
      </a>
    </div>

    <h1>Welcome Back</h1>
    <p class="auth-subtitle">Sign in to your job seeker account</p>

    <?php flash_render(); ?>
    <?php if ($errors): ?>
      <div class="flash flash-error" role="alert">
        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('login.php' . ($next ? '?next=' . rawurlencode($next) : ''))) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <div class="input-group">
          <span class="input-group-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          </span>
          <input type="email" id="email" name="email" class="form-control"
                 value="<?= e($email) ?>" placeholder="you@example.com"
                 required autocomplete="email">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">
          Password
          <a href="<?= e(app_url('forgot-password.php')) ?>" class="form-label-link">Forgot password?</a>
        </label>
        <div class="input-group">
          <span class="input-group-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" id="password" name="password" class="form-control has-end"
                 required autocomplete="current-password">
          <span class="input-group-end">
            <button type="button" data-password-toggle="password" style="background:none;border:none;cursor:pointer;color:var(--text-light);font-size:1rem;line-height:1">👁</button>
          </span>
        </div>
      </div>

      <div style="margin-top:24px">
        <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In →</button>
      </div>
    </form>

    <div class="auth-divider">or</div>

    <p class="auth-footer">
      Don't have an account? <a href="<?= e(app_url('register.php')) ?>">Create free account →</a>
    </p>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
