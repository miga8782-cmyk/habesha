<?php
// ============================================================
// Habesha Jobs – Job Alert Subscribe / Unsubscribe
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Job Alerts';

try {
$message    = '';
$msg_type   = 'info';

// ── Unsubscribe via token ──────────────────────────────────
$token = trim($_GET['unsubscribe'] ?? '');
if ($token) {
    $stmt = db()->prepare(
        "DELETE FROM job_alerts_subscribers WHERE unsubscribe_token=:t LIMIT 1"
    );
    $stmt->execute(['t' => $token]);
    if ($stmt->rowCount() > 0) {
        $message  = 'You have been successfully unsubscribed from Habesha Jobs alerts. You won\'t receive any further digest emails.';
        $msg_type = 'success';
    } else {
        $message  = 'This unsubscribe link is invalid or has already been used.';
        $msg_type = 'error';
    }
    $page_title = 'Unsubscribed';
}

// ── Subscribe via form POST ────────────────────────────────
$subscribe_errors  = [];
$subscribe_success = false;
$form = ['email' => '', 'keywords' => '', 'location' => '', 'category_id' => '', 'frequency' => 'weekly'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$token) {
    verify_csrf();
    $form = [
        'email'       => trim($_POST['email']       ?? ''),
        'keywords'    => mb_substr(trim($_POST['keywords']  ?? ''), 0, 255),
        'location'    => mb_substr(trim($_POST['location']  ?? ''), 0, 160),
        'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'frequency'   => in_array($_POST['frequency'] ?? '', ['daily','weekly']) ? $_POST['frequency'] : 'weekly',
    ];

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $subscribe_errors[] = 'Please enter a valid email address.';
    }

    if (empty($subscribe_errors)) {
        // Check duplicate
        $chk = db()->prepare("SELECT id FROM job_alerts_subscribers WHERE email=:e LIMIT 1");
        $chk->execute(['e' => $form['email']]);
        if ($chk->fetchColumn()) {
            $subscribe_errors[] = 'This email is already subscribed to job alerts.';
        } else {
            $unsub_token = bin2hex(random_bytes(24));
            $ins = db()->prepare(
                "INSERT INTO job_alerts_subscribers
                    (email, keywords, category_id, location, frequency, verified, unsubscribe_token)
                 VALUES (:e, :kw, :cat, :loc, :freq, 1, :tok)"
            );
            $ins->execute([
                'e'    => $form['email'],
                'kw'   => $form['keywords'] ?: null,
                'cat'  => $form['category_id'],
                'loc'  => $form['location'] ?: null,
                'freq' => $form['frequency'],
                'tok'  => $unsub_token,
            ]);
            $subscribe_success = true;
            $form = ['email' => '', 'keywords' => '', 'location' => '', 'category_id' => '', 'frequency' => 'weekly'];
        }
    }
}

$categories = all_categories();

} catch (Throwable $ex) {
    flash('error', 'A database error occurred. Please try again.');
    error_log('job-alerts.php error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="auth-page" style="padding-top: 60px; padding-bottom: 60px;">
  <div class="auth-card" style="max-width: 520px;">
    <div class="auth-logo"><a href="index.php">🌍 <?= e(app_name()) ?></a></div>

    <?php if ($token): ?>
      <!-- ── Unsubscribe result ──────────────────────────── -->
      <div class="flash flash-<?= $msg_type === 'success' ? 'success' : 'error' ?>" style="margin-top: 16px;">
        <p><?= e($message) ?></p>
      </div>
      <p style="margin-top: 20px; text-align: center;">
        <a href="find-jobs.php" class="btn btn-primary">Browse Jobs</a>
        <a href="job-alerts.php" class="btn btn-ghost" style="margin-left: 8px;">Re-subscribe</a>
      </p>

    <?php elseif ($subscribe_success): ?>
      <!-- ── Success state ──────────────────────────────── -->
      <div class="flash flash-success" style="margin-top: 16px;">
        <p>✓ You're subscribed! We'll send you matching job alerts at your chosen frequency.</p>
      </div>
      <p style="margin-top: 20px; text-align: center;">
        <a href="find-jobs.php" class="btn btn-primary">Browse Jobs Now</a>
      </p>

    <?php else: ?>
      <!-- ── Subscribe form ─────────────────────────────── -->
      <h1 style="font-size: 1.35rem; margin-bottom: 6px;">Get Job Alerts</h1>
      <p class="auth-subtitle" style="margin-bottom: 20px;">
        Enter your preferences and we'll email matching new jobs to you.
      </p>

      <?php if ($subscribe_errors): ?>
        <div class="flash flash-error">
          <?php foreach ($subscribe_errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" action="job-alerts.php" novalidate>
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="ja-email">Email Address <span style="color:var(--danger)">*</span></label>
          <input type="email" id="ja-email" name="email"
                 value="<?= e($form['email']) ?>"
                 placeholder="you@example.com" required autocomplete="email">
        </div>

        <div class="form-group">
          <label for="ja-keywords">Keywords</label>
          <input type="text" id="ja-keywords" name="keywords"
                 value="<?= e($form['keywords']) ?>"
                 placeholder="e.g. nurse, software engineer">
          <span class="form-hint">Comma-separated keywords to match job titles or descriptions.</span>
        </div>

        <div class="form-group">
          <label for="ja-category">Category</label>
          <select id="ja-category" name="category_id">
            <option value="0">— All Categories —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>"
                      <?= (int)$form['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="ja-location">Location</label>
          <input type="text" id="ja-location" name="location"
                 value="<?= e($form['location']) ?>"
                 placeholder="e.g. Washington DC, Remote">
        </div>

        <div class="form-group">
          <label>Frequency</label>
          <div style="display: flex; gap: 12px; margin-top: 6px;">
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:500">
              <input type="radio" name="frequency" value="daily"
                     <?= $form['frequency'] === 'daily' ? 'checked' : '' ?>>
              Daily
            </label>
            <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-weight:500">
              <input type="radio" name="frequency" value="weekly"
                     <?= $form['frequency'] !== 'daily' ? 'checked' : '' ?>>
              Weekly
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Subscribe to Alerts</button>
      </form>

      <p class="auth-footer" style="margin-top: 16px;">
        Already subscribed?
        <a href="<?= seeker_logged_in() ? 'notification-settings.php' : 'login.php' ?>">
          Manage your alert preferences →
        </a>
      </p>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
