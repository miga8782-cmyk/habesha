<?php
// ============================================================
// Habesha Jobs – Job Seeker Registration
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

if (seeker_logged_in()) redirect_to('dashboard.php');

$errors = [];
$form   = ['name' => '', 'email' => '', 'password' => '', 'confirm' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = [
        'name'     => trim($_POST['name']    ?? ''),
        'email'    => trim($_POST['email']   ?? ''),
        'password' => $_POST['password']     ?? '',
        'confirm'  => $_POST['confirm']      ?? '',
    ];

    if (mb_strlen($form['name']) < 2)
        $errors[] = 'Please enter your full name (at least 2 characters).';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))
        $errors[] = 'Enter a valid email address.';
    if (strlen($form['password']) < 8)
        $errors[] = 'Password must be at least 8 characters.';
    if ($form['password'] !== $form['confirm'])
        $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            $chk = db()->prepare("SELECT id FROM job_seekers WHERE email = :e LIMIT 1");
            $chk->execute(['e' => $form['email']]);
            if ($chk->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $id = register_seeker($form['email'], $form['password'], $form['name']);
                if ($id) {
                    flash('success', 'Account created! Please check your email to verify your address.');
                    redirect_to('login.php');
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        } catch (Throwable $ex) {
            error_log('Register error: ' . $ex->getMessage());
            $errors[] = 'A temporary error occurred. Please try again.';
        }
    }
}

$page_title = 'Create Free Account';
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

    <div class="auth-type-switcher">
      <a href="<?= e(app_url('register.php')) ?>" class="auth-type-btn active">🔍 Job Seeker</a>
      <a href="<?= e(app_url('employer/register.php')) ?>" class="auth-type-btn">🏢 Employer</a>
    </div>

    <h1>Create Account</h1>
    <p class="auth-subtitle">Join thousands of diaspora professionals</p>

    <?php flash_render(); ?>
    <?php if ($errors): ?>
      <div class="flash flash-error" role="alert">
        <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('register.php')) ?>" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="name">Full Name</label>
        <div class="input-group">
          <span class="input-group-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <input type="text" id="name" name="name" class="form-control"
                 value="<?= e($form['name']) ?>" placeholder="Your full name"
                 required autocomplete="name" minlength="2">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <div class="input-group">
          <span class="input-group-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          </span>
          <input type="email" id="email" name="email" class="form-control"
                 value="<?= e($form['email']) ?>" placeholder="you@example.com"
                 required autocomplete="email">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-group">
            <span class="input-group-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <input type="password" id="password" name="password" class="form-control has-end"
                   required minlength="8" autocomplete="new-password">
            <span class="input-group-end">
              <button type="button" data-password-toggle="password" style="background:none;border:none;cursor:pointer;color:var(--text-light);font-size:1rem;line-height:1">👁</button>
            </span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="confirm">Confirm Password</label>
          <div class="input-group">
            <span class="input-group-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <input type="password" id="confirm" name="confirm" class="form-control"
                   required autocomplete="new-password">
          </div>
        </div>
      </div>

      <p class="form-hint" style="margin-top:4px">
        Minimum 8 characters. Use letters, numbers and symbols for a stronger password.
      </p>

      <div style="margin-top:24px">
        <button type="submit" class="btn btn-primary btn-block btn-lg">Create My Account →</button>
      </div>
    </form>

    <div class="auth-divider">or</div>
    <p class="auth-footer">Already have an account? <a href="<?= e(app_url('login.php')) ?>">Sign in →</a></p>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
