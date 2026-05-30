#!/usr/bin/env php
<?php
// ============================================================
// Habesha Jobs – Cron Job (v2.0)
// Schedule: */15 * * * *
// Usage: /usr/bin/php /path/to/habesha-jobs/cron.php >> /tmp/habesha_cron.log 2>&1
// ============================================================
define('HABESHA_CLI', true);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/mailer.php';

$start = microtime(true);
$log   = [];

function clog(string $msg): void {
    global $log;
    $log[] = $msg;
    echo '[' . date('H:i:s') . '] ' . $msg . "\n";
}

// ── 1. Auto-close expired jobs ─────────────────────────────
$expired = db()->query("SELECT id, title, employer_id FROM jobs
    WHERE status='published' AND deadline IS NOT NULL AND deadline < CURDATE()")->fetchAll();
if ($expired) {
    $ids = implode(',', array_map('intval', array_column($expired, 'id')));
    db()->exec("UPDATE jobs SET status='expired' WHERE id IN ($ids)");
    clog('[auto-close] Expired ' . count($expired) . ' jobs.');
    foreach ($expired as $job) {
        try {
            $se = db()->prepare("SELECT id, email, company_name FROM employers WHERE id=:id LIMIT 1");
            $se->execute(['id' => (int)$job['employer_id']]);
            $emp = $se->fetch();
            if ($emp) {
                send_mail($emp['email'],
                    "Your job listing has expired – {$job['title']}",
                    "<p>Hi {$emp['company_name']},</p>
                     <p>Your job listing <strong>" . htmlspecialchars($job['title']) . "</strong> has expired.</p>
                     <p><a href='" . app_url('employer/post-job.php?id=' . $job['id']) . "'>Renew or repost it here.</a></p>");
                notify_user((int)$emp['id'], 'employer', 'alert',
                    'Job listing expired: ' . $job['title'],
                    'Your posting has expired. Renew it to keep receiving applications.',
                    app_url('employer/jobs.php'));
            }
        } catch (Throwable $e) { clog('[auto-close] Email error: ' . $e->getMessage()); }
    }
}

// ── 2. Auto-expire featured status ────────────────────────
$unfeatured = db()->query("SELECT id, title FROM jobs
    WHERE featured=1 AND featured_until IS NOT NULL AND featured_until < NOW()")->fetchAll();
if ($unfeatured) {
    $ids = implode(',', array_map('intval', array_column($unfeatured, 'id')));
    db()->exec("UPDATE jobs SET featured=0, featured_until=NULL WHERE id IN ($ids)");
    clog('[feature-expire] Unfeatured ' . count($unfeatured) . ' jobs.');
}

// ── 3. Grace period: downgrade past-due subscriptions ─────
$past_due = db()->query("SELECT * FROM subscriptions
    WHERE status='past_due' AND updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchAll();
foreach ($past_due as $sub) {
    $free = $sub['subscriber_type'] === 'seeker' ? 'free' : 'starter';
    db()->prepare("UPDATE subscriptions SET plan=:p, status='canceled', updated_at=NOW() WHERE id=:id")
       ->execute(['p' => $free, 'id' => $sub['id']]);
    notify_user((int)$sub['subscriber_id'], $sub['subscriber_type'], 'subscription',
        'Subscription downgraded',
        'Your payment was past due for 7 days. You have been moved to the Free plan.',
        app_url($sub['subscriber_type'] === 'seeker' ? 'subscription.php' : 'employer/subscription.php'));
    clog('[sub-downgrade] Downgraded sub #' . $sub['id'] . ' to ' . $free);
}

// ── 4. Job alert digests (daily frequency) ────────────────
$daily_subs = db()->query("SELECT * FROM job_alerts_subscribers WHERE verified=1 AND frequency='daily'")->fetchAll();
foreach ($daily_subs as $sub) {
    try {
        $conds  = ["j.status='published'", "j.created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"];
        $params = [];
        if (!empty($sub['category_id'])) { $conds[] = "j.category_id=:cat"; $params['cat'] = $sub['category_id']; }
        if (!empty($sub['keywords']))    { $conds[] = "(j.title LIKE :kw OR j.description LIKE :kw)"; $params['kw'] = '%' . $sub['keywords'] . '%'; }
        $stmt = db()->prepare("SELECT j.title, j.location, j.job_type, j.slug, e.company_name AS company
            FROM jobs j JOIN employers e ON e.id=j.employer_id WHERE " . implode(' AND ', $conds) . " ORDER BY j.created_at DESC LIMIT 5");
        $stmt->execute($params);
        $matches = $stmt->fetchAll();
        if ($matches) {
            $html = '<p>New jobs matching your alert:</p><ul>';
            foreach ($matches as $m) {
                $url   = app_url('job-detail.php?slug=' . urlencode($m['slug']));
                $html .= "<li><a href='{$url}'>{$m['title']}</a> at {$m['company']} — {$m['location']}</li>";
            }
            $html .= '</ul><p><a href="' . app_url('job-alerts.php?unsubscribe=' . urlencode($sub['unsubscribe_token'])) . '">Unsubscribe</a></p>';
            send_mail($sub['email'], 'Daily Job Alert – ' . count($matches) . ' new jobs', $html);
        }
    } catch (Throwable $e) { clog('[daily-alert] Error: ' . $e->getMessage()); }
}

// ── 5. Job alert digests (weekly frequency – Mondays) ─────
if (date('N') === '1') {
    $weekly_subs = db()->query("SELECT * FROM job_alerts_subscribers WHERE verified=1 AND frequency='weekly'")->fetchAll();
    foreach ($weekly_subs as $sub) {
        try {
            $conds  = ["j.status='published'", "j.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"];
            $params = [];
            if (!empty($sub['category_id'])) { $conds[] = "j.category_id=:cat"; $params['cat'] = $sub['category_id']; }
            if (!empty($sub['location']))    { $conds[] = "j.location LIKE :loc"; $params['loc'] = '%' . $sub['location'] . '%'; }
            if (!empty($sub['keywords']))    { $conds[] = "(j.title LIKE :kw OR j.description LIKE :kw)"; $params['kw'] = '%' . $sub['keywords'] . '%'; }
            $stmt = db()->prepare("SELECT j.title, j.location, j.job_type, j.slug, e.company_name AS company
                FROM jobs j JOIN employers e ON e.id=j.employer_id WHERE " . implode(' AND ', $conds) . "
                ORDER BY j.is_featured DESC, j.created_at DESC LIMIT 10");
            $stmt->execute($params);
            $matches = $stmt->fetchAll();
            if ($matches) {
                $html = '<p>Your weekly job digest — ' . count($matches) . ' new jobs:</p><ul>';
                foreach ($matches as $m) {
                    $url   = app_url('job-detail.php?slug=' . urlencode($m['slug']));
                    $html .= "<li><a href='{$url}'><strong>{$m['title']}</strong></a> at {$m['company']} — {$m['location']}</li>";
                }
                $html .= '</ul><p><a href="' . app_url('job-alerts.php?unsubscribe=' . urlencode($sub['unsubscribe_token'])) . '">Unsubscribe</a></p>';
                send_mail($sub['email'], 'Weekly Job Alert — habeshajob.site', $html);
                clog('[weekly-alert] Sent to ' . $sub['email']);
            }
        } catch (Throwable $e) { clog('[weekly-alert] Error: ' . $e->getMessage()); }
    }
}

// ── 6. Clean up old unread notifications (>90 days) ───────
$deleted = db()->exec("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY) AND read_at IS NOT NULL");
if ($deleted > 0) clog('[cleanup] Deleted ' . $deleted . ' old read notifications.');

// ── 7. Clean up old stripe_events (>30 days) ──────────────
$del_events = db()->exec("DELETE FROM stripe_events WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
if ($del_events > 0) clog('[cleanup] Deleted ' . $del_events . ' old stripe events.');

// ── 8. Remove stale unverified accounts (>48h) ────────────
$stale_seekers = db()->exec("DELETE FROM job_seekers WHERE email_verified=0 AND created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)");
$stale_emp     = db()->exec("DELETE FROM employers WHERE status='pending' AND verify_token IS NOT NULL AND created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)");
if ($stale_seekers + $stale_emp > 0) clog('[cleanup] Removed ' . ($stale_seekers + $stale_emp) . ' unverified accounts.');

// ── 9. Log execution ───────────────────────────────────────
$elapsed = round((microtime(true) - $start) * 1000);
db()->prepare("INSERT INTO cron_log (task, detail, status) VALUES ('main', :m, 'ok')")
   ->execute(['m' => implode("\n", $log) ?: 'No actions taken.']);

echo '[' . date('Y-m-d H:i:s') . "] Cron completed in {$elapsed}ms\n";
