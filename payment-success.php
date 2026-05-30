<?php
// ============================================================
// Payment Success – Stripe redirect return page
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$session_id = trim($_GET['session_id'] ?? '');
$type       = trim($_GET['type'] ?? '');
$page_title = 'Payment Successful';

try {

// Verify session exists in our DB
$payment = null;
if ($session_id) {
    $stmt = db()->prepare("SELECT * FROM payments WHERE stripe_session_id=:s LIMIT 1");
    $stmt->execute(['s' => $session_id]);
    $payment = $stmt->fetch();
}

} catch (Throwable $ex) {
    flash('error', 'A database error occurred. Please try again.');
    error_log('payment-success.php error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main>
  <div class="container container--narrow" style="text-align:center;padding:80px 24px">
    <?php if ($payment): ?>
      <div class="success-icon">🎉</div>
      <h1>Payment Successful!</h1>
      <p class="lead">
        <?php if ($type === 'feature_job'): ?>
          Your job has been boosted! It will appear as <strong>Featured</strong> for 30 days.
        <?php else: ?>
          Welcome to the <strong><?= e(plan_label($payment['plan'])) ?></strong> plan.
          Your account has been upgraded and all features are now active.
        <?php endif; ?>
      </p>
      <?php if (seeker_logged_in()): ?>
        <a href="<?= app_url('dashboard.php') ?>" class="btn btn-primary btn-lg" style="margin-top:24px">Go to Dashboard</a>
      <?php elseif (employer_logged_in()): ?>
        <a href="<?= app_url('employer/index.php') ?>" class="btn btn-primary btn-lg" style="margin-top:24px">Go to Dashboard</a>
      <?php else: ?>
        <a href="<?= app_url('login.php') ?>" class="btn btn-primary btn-lg" style="margin-top:24px">Sign In</a>
      <?php endif; ?>
    <?php else: ?>
      <div class="success-icon">✅</div>
      <h1>Thank you!</h1>
      <p>Your payment is being processed. Check your email for confirmation.</p>
      <a href="<?= app_url('index.php') ?>" class="btn btn-ghost btn-lg" style="margin-top:24px">Back to Home</a>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
