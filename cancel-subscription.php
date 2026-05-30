<?php
// ============================================================
// Cancel Subscription – shared handler (seeker + employer)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php');
}
verify_csrf();

$user_id   = 0;
$user_type = '';
$return    = 'index.php';

if (seeker_logged_in()) {
    $seeker    = current_seeker();
    $user_id   = (int)$seeker['id'];
    $user_type = 'seeker';
    $return    = 'subscription.php';
} elseif (employer_logged_in()) {
    $emp       = current_employer();
    $user_id   = (int)$emp['id'];
    $user_type = 'employer';
    $return    = 'employer/subscription.php';
} else {
    redirect_to('login.php');
}

// Load subscription
try {
    $stmt = db()->prepare("SELECT * FROM subscriptions WHERE subscriber_id=:id AND subscriber_type=:t LIMIT 1");
    $stmt->execute(['id' => $user_id, 't' => $user_type]);
    $sub = $stmt->fetch();
} catch (Throwable $ex) {
    error_log('cancel-subscription load error: ' . $ex->getMessage());
    flash('error', 'Could not load subscription. Please try again.');
    redirect_to($return);
}

if (!$sub) {
    flash('info', 'No active subscription found.');
    redirect_to($return);
}

// Cancel on Stripe if applicable
$stripe_sub_id = $sub['stripe_subscription_id'] ?? '';
$sk = app_setting('payment', 'stripe_secret_key', '');
if ($stripe_sub_id && $sk) {
    $ch = curl_init("https://api.stripe.com/v1/subscriptions/{$stripe_sub_id}");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => 'DELETE',
        CURLOPT_USERPWD        => $sk . ':',
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp  = curl_exec($ch);
    $error = curl_errno($ch);
    curl_close($ch);
    if ($error) {
        flash('error', 'Could not reach payment processor. Please try again or contact support.');
        redirect_to($return);
    }
    $result = json_decode($resp, true);
    if (isset($result['error'])) {
        error_log('Stripe cancel error: ' . json_encode($result['error']));
        flash('error', 'Cancellation failed: ' . ($result['error']['message'] ?? 'Unknown error'));
        redirect_to($return);
    }
}

// Downgrade locally to free plan
$free_plan = $user_type === 'seeker' ? 'free' : 'starter';
try {
    db()->prepare("UPDATE subscriptions SET plan=:p, status='canceled', canceled_at=NOW(), updated_at=NOW()
        WHERE id=:id")->execute(['p' => $free_plan, 'id' => (int)$sub['id']]);
} catch (Throwable $ex) {
    error_log('cancel-subscription update error: ' . $ex->getMessage());
    flash('error', 'Could not update subscription. Please contact support.');
    redirect_to($return);
}

// Notify user
notify_user($user_id, $user_type, 'subscription',
    'Subscription Canceled',
    'Your subscription has been canceled. You have been moved to the ' . plan_label($free_plan) . ' plan. You can resubscribe anytime.',
    app_url($return));

flash('success', 'Your subscription has been canceled. You now have a ' . plan_label($free_plan) . ' account.');
redirect_to($return);
