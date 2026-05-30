<?php
// ============================================================
// Stripe Checkout Session Creator
// Handles: seeker_subscription, employer_subscription, feature_job
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('pricing.php');
}
verify_csrf();

$type   = $_POST['type'] ?? 'seeker_subscription';
$plan   = $_POST['plan'] ?? '';
$job_id = (int)($_POST['job_id'] ?? 0);

// Determine which user is checking out
$user_id   = 0;
$user_type = '';
$email     = '';
$return_url = '';

if ($type === 'seeker_subscription') {
    if (!seeker_logged_in()) redirect_to('login.php?next=' . urlencode('subscription.php'));
    $seeker    = current_seeker();
    $user_id   = (int)$seeker['id'];
    $user_type = 'seeker';
    $email     = $seeker['email'];
    $return_url = app_url('subscription.php');
} elseif ($type === 'employer_subscription') {
    if (!employer_logged_in()) redirect_to('employer/login.php?next=' . urlencode('employer/subscription.php'));
    $emp       = current_employer();
    $user_id   = (int)$emp['id'];
    $user_type = 'employer';
    $email     = $emp['email'];
    $return_url = app_url('employer/subscription.php');
} elseif ($type === 'feature_job') {
    if (!employer_logged_in()) redirect_to('employer/login.php');
    $emp       = current_employer();
    $user_id   = (int)$emp['id'];
    $user_type = 'employer';
    $email     = $emp['email'];
    $return_url = app_url('employer/jobs.php');
    // Validate job ownership
    $chk = db()->prepare("SELECT id FROM jobs WHERE id=:jid AND employer_id=:eid LIMIT 1");
    $chk->execute(['jid'=>$job_id,'eid'=>$user_id]);
    if (!$chk->fetch()) {
        flash('error', 'Job not found.');
        redirect_to('employer/jobs.php');
    }
}

// Stripe configuration
$sk  = app_setting('payment', 'stripe_secret_key', '');
$pk  = app_setting('payment', 'stripe_publishable_key', '');
if (!$sk) {
    flash('error', 'Payment system is temporarily unavailable. Please contact support.');
    redirect_to($return_url);
}

// Price IDs (should match Stripe Dashboard or use price amounts for one-time)
$price_ids = [
    'seeker' => [
        'pro'     => app_setting('payment', 'stripe_price_seeker_pro', ''),
        'premium' => app_setting('payment', 'stripe_price_seeker_premium', ''),
    ],
    'employer' => [
        'business'   => app_setting('payment', 'stripe_price_employer_business', ''),
        'enterprise' => app_setting('payment', 'stripe_price_employer_enterprise', ''),
    ],
];

$feature_amount = (int)app_setting('payment', 'stripe_feature_price_cents', '2900');

// Build Stripe Checkout Session via cURL
$success_url = app_url('payment-success.php') . '?session_id={CHECKOUT_SESSION_ID}&type=' . urlencode($type);
$cancel_url  = $return_url;

$line_items = [];
$mode       = 'subscription';

if ($type === 'feature_job') {
    $mode = 'payment';
    $line_items[] = [
        'price_data' => [
            'currency'     => 'usd',
            'unit_amount'  => $feature_amount,
            'product_data' => ['name' => 'Featured Job Listing (30 days)'],
        ],
        'quantity' => 1,
    ];
} else {
    $price_id = $price_ids[$user_type][$plan] ?? '';
    if (!$price_id) {
        flash('error', 'Invalid plan selected.');
        redirect_to($return_url);
    }
    $line_items[] = ['price' => $price_id, 'quantity' => 1];
}

$payload = [
    'mode'                => $mode,
    'customer_email'      => $email,
    'line_items'          => $line_items,
    'success_url'         => $success_url,
    'cancel_url'          => $cancel_url,
    'metadata'            => [
        'type'        => $type,
        'plan'        => $plan,
        'user_id'     => $user_id,
        'user_type'   => $user_type,
        'job_id'      => $job_id,
    ],
];

if ($mode === 'subscription') {
    $payload['subscription_data'] = [
        'trial_period_days' => 14,
        'metadata' => ['plan' => $plan, 'user_id' => $user_id, 'user_type' => $user_type],
    ];
}

// Make cURL request to Stripe
function stripe_request(string $endpoint, array $payload, string $secret_key): array {
    $ch = curl_init('https://api.stripe.com/v1/' . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query_nested($payload),
        CURLOPT_USERPWD        => $secret_key . ':',
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $response = curl_exec($ch);
    $errno    = curl_errno($ch);
    curl_close($ch);
    if ($errno) return ['error' => ['message' => 'Network error. Please try again.']];
    return json_decode($response, true) ?: ['error' => ['message' => 'Invalid response from payment provider.']];
}

// Stripe requires nested arrays as key[nested] format
function http_build_query_nested(array $data, string $prefix = ''): string {
    $parts = [];
    foreach ($data as $k => $v) {
        $key = $prefix ? "{$prefix}[{$k}]" : $k;
        if (is_array($v)) {
            $parts[] = http_build_query_nested($v, $key);
        } else {
            $parts[] = rawurlencode($key) . '=' . rawurlencode((string)$v);
        }
    }
    return implode('&', $parts);
}

$session = stripe_request('checkout/sessions', $payload, $sk);

if (isset($session['error'])) {
    error_log('Stripe error: ' . json_encode($session['error']));
    flash('error', 'Payment failed: ' . ($session['error']['message'] ?? 'Unknown error'));
    redirect_to($return_url);
}

// Store pending payment record
db()->prepare("INSERT INTO payments (employer_id, job_seeker_id, stripe_session_id, plan, amount, currency, type, status, description, created_at)
    VALUES (:eid, :sid, :ssid, :pl, :amt, 'usd', :tp, 'pending', :desc, NOW())")
   ->execute([
       'eid'  => $user_type === 'employer' ? $user_id : null,
       'sid'  => $user_type === 'seeker'   ? $user_id : null,
       'ssid' => $session['id'],
       'pl'   => $plan,
       'amt'  => $type === 'feature_job' ? $feature_amount : 0,
       'tp'   => $type,
       'desc' => $type === 'feature_job' ? 'Featured Job Boost' : plan_label($plan) . ' Plan',
   ]);

// Redirect to Stripe hosted checkout
header('Location: ' . $session['url']);
exit;
