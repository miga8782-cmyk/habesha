<?php
// ============================================================
// Stripe Webhook – Full v2.0 Handler
// Handles: checkout.session.completed, subscription lifecycle,
//          payment failures, refunds
// ============================================================
define('HABESHA_WEBHOOK', true);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/bootstrap.php';

http_response_code(200);
header('Content-Type: application/json');

$webhook_secret = app_setting('payment', 'stripe_webhook_secret', '');
$payload        = file_get_contents('php://input');
$sig_header     = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// ── Signature verification ─────────────────────────────────
function verify_stripe_sig(string $payload, string $sig, string $secret): bool {
    if (!$sig || !$secret) return false;
    $parts = [];
    foreach (explode(',', $sig) as $part) {
        [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
        $parts[$k][] = $v;
    }
    $ts   = (int)($parts['t'][0] ?? 0);
    $sigs = $parts['v1'] ?? [];
    if (!$ts || !$sigs || abs(time() - $ts) > 300) return false;
    $expected = hash_hmac('sha256', $ts . '.' . $payload, $secret);
    foreach ($sigs as $s) { if (hash_equals($expected, $s)) return true; }
    return false;
}

if ($webhook_secret && !verify_stripe_sig($payload, $sig_header, $webhook_secret)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$event = json_decode($payload, true);
if (!$event) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

try {
// ── Idempotency check via stripe_events ───────────────────
$event_id = $event['id'] ?? '';
if ($event_id) {
    $exists = db()->prepare("SELECT id FROM stripe_events WHERE event_id=:e LIMIT 1");
    $exists->execute(['e' => $event_id]);
    if ($exists->fetch()) {
        echo json_encode(['received' => true, 'skipped' => 'duplicate']);
        exit;
    }
    db()->prepare("INSERT INTO stripe_events (event_id, event_type, created_at) VALUES (:e,:t,NOW())")
       ->execute(['e' => $event_id, 't' => $event['type']]);
}

$obj  = $event['data']['object'] ?? [];
$meta = $obj['metadata'] ?? [];
$type = $event['type'] ?? '';

switch ($type) {

    // ── Checkout completed (one-time payment OR subscription trial start) ──
    case 'checkout.session.completed':
        $session_id = $obj['id'] ?? '';
        $pay_status = $obj['payment_status'] ?? '';
        $sub_id     = $obj['subscription'] ?? '';

        if (($meta['type'] ?? '') === 'feature_job' && $pay_status === 'paid') {
            $job_id       = (int)($meta['job_id'] ?? 0);
            $feature_days = (int)app_setting('payment', 'stripe_feature_days', '30');
            if ($job_id) {
                db()->prepare("UPDATE jobs SET is_featured=1, featured_until=DATE_ADD(NOW(),INTERVAL :d DAY)
                    WHERE id=:id AND is_featured=0")->execute(['d' => $feature_days, 'id' => $job_id]);
                db()->prepare("UPDATE payments SET status='paid', updated_at=NOW()
                    WHERE stripe_session_id=:s AND status='pending'")->execute(['s' => $session_id]);
                $user_id   = (int)($meta['user_id'] ?? 0);
                $user_type = $meta['user_type'] ?? 'employer';
                if ($user_id) {
                    notify_user($user_id, $user_type, 'subscription',
                        'Job Boost Activated!',
                        'Your featured job boost is now live for ' . $feature_days . ' days.',
                        app_url('employer/jobs.php'));
                }
            }
        }

        // Subscription created via checkout
        if ($sub_id && in_array($meta['type'] ?? '', ['seeker_subscription','employer_subscription'], true)) {
            $user_id   = (int)($meta['user_id']   ?? 0);
            $user_type = $meta['user_type']  ?? '';
            $plan      = $meta['plan']        ?? '';
            if ($user_id && $user_type && $plan) {
                _activate_subscription($user_id, $user_type, $plan, $sub_id, 'trialing');
                db()->prepare("UPDATE payments SET status='pending', stripe_session_id=:s, updated_at=NOW()
                    WHERE stripe_session_id=:s2 AND status='pending'")->execute(['s'=>$session_id,'s2'=>$session_id]);
            }
        }
        break;

    // ── Subscription goes active (trial ended, first payment succeeded) ──
    case 'customer.subscription.updated':
        $sub_id     = $obj['id'] ?? '';
        $status     = $obj['status'] ?? '';
        $sub_meta   = $obj['metadata'] ?? [];
        $user_id    = (int)($sub_meta['user_id']   ?? 0);
        $user_type  = $sub_meta['user_type']   ?? '';
        $plan       = $sub_meta['plan']         ?? '';
        $period_end = isset($obj['current_period_end']) ? date('Y-m-d H:i:s', $obj['current_period_end']) : null;
        if ($user_id && $user_type) {
            db()->prepare("UPDATE subscriptions SET status=:st, current_period_end=:pe, updated_at=NOW()
                WHERE stripe_subscription_id=:sid")
               ->execute(['st' => $status, 'pe' => $period_end, 'sid' => $sub_id]);
            if ($status === 'active') {
                notify_user($user_id, $user_type, 'subscription',
                    'Subscription Active',
                    plan_label($plan) . ' plan is now active. Thank you!',
                    $user_type === 'seeker' ? app_url('subscription.php') : app_url('employer/subscription.php'));
            } elseif ($status === 'past_due') {
                notify_user($user_id, $user_type, 'subscription',
                    'Payment Past Due',
                    'Your payment is past due. Please update your billing information to avoid service interruption.',
                    $user_type === 'seeker' ? app_url('billing.php') : app_url('employer/billing.php'));
            }
        }
        break;

    // ── Invoice paid – mark payment as paid ───────────────
    case 'invoice.payment_succeeded':
        $sub_id    = $obj['subscription'] ?? '';
        $amount    = (int)($obj['amount_paid'] ?? 0);
        $receipt   = $obj['hosted_invoice_url'] ?? '';
        $inv_id    = $obj['id'] ?? '';
        if ($sub_id) {
            // Find our subscription record
            $sub_row = (function() use ($sub_id) { $s=db()->prepare("SELECT * FROM subscriptions WHERE stripe_subscription_id=:sid LIMIT 1"); $s->execute(['sid'=>$sub_id]); return $s->fetch(); })();
            if ($sub_row) {
                $uid  = (int)$sub_row['subscriber_id'];
                $utyp = $sub_row['subscriber_type'];
                $eid  = $utyp === 'employer' ? $uid : null;
                $sid  = $utyp === 'seeker'   ? $uid : null;
                db()->prepare("INSERT INTO payments (employer_id, job_seeker_id, stripe_session_id, plan, amount, currency, type, status, receipt_url, description, created_at)
                    VALUES (:eid,:sid,:inv,:pl,:amt,'usd','subscription','paid',:rcp,:desc,NOW())")
                   ->execute([
                       'eid'=>$eid,'sid'=>$sid,'inv'=>$inv_id,
                       'pl'=>$sub_row['plan'],'amt'=>$amount,
                       'rcp'=>$receipt,
                       'desc'=>plan_label($sub_row['plan']) . ' Subscription',
                   ]);
            }
        }
        break;

    // ── Invoice payment failed ────────────────────────────
    case 'invoice.payment_failed':
        $sub_id = $obj['subscription'] ?? '';
        if ($sub_id) {
            $sub_row = (function() use ($sub_id) { $s=db()->prepare("SELECT * FROM subscriptions WHERE stripe_subscription_id=:sid LIMIT 1"); $s->execute(['sid'=>$sub_id]); return $s->fetch(); })();
            if ($sub_row) {
                db()->prepare("UPDATE subscriptions SET status='past_due', updated_at=NOW() WHERE stripe_subscription_id=:sid")
                   ->execute(['sid' => $sub_id]);
                notify_user((int)$sub_row['subscriber_id'], $sub_row['subscriber_type'], 'subscription',
                    'Payment Failed',
                    'We could not process your subscription payment. Please update your billing details.',
                    $sub_row['subscriber_type'] === 'seeker' ? app_url('billing.php') : app_url('employer/billing.php'));
            }
        }
        break;

    // ── Subscription canceled ─────────────────────────────
    case 'customer.subscription.deleted':
        $sub_id = $obj['id'] ?? '';
        if ($sub_id) {
            db()->prepare("UPDATE subscriptions SET status='canceled', canceled_at=NOW(), updated_at=NOW()
                WHERE stripe_subscription_id=:sid")->execute(['sid' => $sub_id]);
        }
        break;
}

echo json_encode(['received' => true, 'type' => $type]);
exit;

} catch (Throwable $ex) {
    error_log('stripe-webhook error: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
    exit;
}
// ── Helper: activate/create subscription record ───────────
function _activate_subscription(int $user_id, string $user_type, string $plan, string $stripe_sub_id, string $status): void {
    $stmt = db()->prepare("SELECT id FROM subscriptions WHERE subscriber_id=:id AND subscriber_type=:t LIMIT 1");
    $stmt->execute(['id' => $user_id, 't' => $user_type]);
    $existing = $stmt->fetch();
    if ($existing) {
        db()->prepare("UPDATE subscriptions SET plan=:p, status=:s, stripe_subscription_id=:si, trial_ends_at=DATE_ADD(NOW(),INTERVAL 14 DAY), updated_at=NOW()
            WHERE id=:id")->execute(['p'=>$plan,'s'=>$status,'si'=>$stripe_sub_id,'id'=>$existing['id']]);
    } else {
        db()->prepare("INSERT INTO subscriptions (subscriber_id, subscriber_type, plan, status, stripe_subscription_id, trial_ends_at, created_at, updated_at)
            VALUES (:id,:t,:p,:s,:si,DATE_ADD(NOW(),INTERVAL 14 DAY),NOW(),NOW())")
           ->execute(['id'=>$user_id,'t'=>$user_type,'p'=>$plan,'s'=>$status,'si'=>$stripe_sub_id]);
    }
}
