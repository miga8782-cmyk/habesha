<?php
// ============================================================
// Job Seeker – Subscription & Plan Selection
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('subscription.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];
$sub    = get_subscription($id, 'seeker');
$plan   = seeker_plan($id);
$limits = seeker_monthly_apps($id);

$plans = [
    'free' => [
        'label'    => 'Free',
        'price'    => '$0',
        'period'   => 'forever',
        'color'    => 'plan-card--muted',
        'features' => [
            '5 applications per month',
            'Basic profile page',
            'Save up to 10 jobs',
            'Email alerts (weekly)',
        ],
        'limitations' => ['No resume visibility boost','No priority placement'],
    ],
    'pro' => [
        'label'    => 'Pro',
        'price'    => '$9.99',
        'period'   => '/month',
        'color'    => 'plan-card--primary',
        'popular'  => true,
        'features' => [
            'Unlimited applications',
            'Priority profile visibility',
            'Unlimited saved jobs',
            'Daily job alerts',
            'Resume download tracking',
            'Application status notifications',
            'Profile seen by employers',
        ],
    ],
    'premium' => [
        'label'    => 'Premium',
        'price'    => '$19.99',
        'period'   => '/month',
        'color'    => 'plan-card--gold',
        'features' => [
            'Everything in Pro',
            'Featured profile badge',
            'AI-powered job matching',
            'Interview coaching tips',
            'Career advisor access',
            'Salary insights',
            'Priority customer support',
        ],
    ],
];

$page_title = 'My Subscription';
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>
  <div class="portal-content">
    <header class="portal-header">
      <h1>Subscription</h1>
    </header>

    <?php flash_render(); ?>

    <!-- Current plan banner -->
    <div class="current-plan-banner">
      <div class="current-plan-info">
        <span class="current-plan-label">Current Plan</span>
        <span class="badge <?= plan_badge_class($plan) ?>"><?= plan_label($plan) ?></span>
        <?php if ($sub): ?>
          <span class="status-badge status-<?= $sub['status'] ?>"><?= ucfirst(str_replace('_',' ',$sub['status'])) ?></span>
          <?php if ($sub['trial_ends_at'] && strtotime($sub['trial_ends_at']) > time()): ?>
            <span class="trial-badge">🎉 Trial ends <?= date('M j, Y', strtotime($sub['trial_ends_at'])) ?></span>
          <?php endif; ?>
          <?php if ($sub['current_period_end']): ?>
            <span class="text-muted" style="font-size:0.85em">Renews <?= date('M j, Y', strtotime($sub['current_period_end'])) ?></span>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <a href="billing.php" class="btn btn-ghost btn-sm">Billing History</a>
    </div>

    <!-- Monthly usage -->
    <div class="usage-bar-card">
      <div class="usage-bar-header">
        <span>Applications This Month</span>
        <span><?= $limits['used'] ?> / <?= $limits['limit'] >= 9999 ? '∞' : $limits['limit'] ?></span>
      </div>
      <div class="usage-bar-wrap">
        <?php $pct = $limits['limit'] >= 9999 ? 10 : min(100, round($limits['used'] / $limits['limit'] * 100)); ?>
        <div class="usage-bar" style="width:<?= $pct ?>%;background:<?= $pct >= 80 ? 'var(--danger)' : 'var(--primary)' ?>"></div>
      </div>
      <?php if (!$limits['can_apply'] && $plan === 'free'): ?>
        <p class="usage-warning">You've used all 5 free applications this month. Upgrade to Pro for unlimited applications.</p>
      <?php endif; ?>
    </div>

    <!-- Plan cards -->
    <div class="plan-grid plan-grid--3">
      <?php foreach ($plans as $pk => $p): ?>
        <div class="plan-card <?= $p['color'] ?> <?= $plan === $pk ? 'plan-card--current' : '' ?>">
          <?php if (!empty($p['popular'])): ?><div class="plan-popular-badge">Most Popular</div><?php endif; ?>
          <?php if ($plan === $pk): ?><div class="plan-current-badge">Current Plan</div><?php endif; ?>
          <div class="plan-header">
            <h3 class="plan-name"><?= $p['label'] ?></h3>
            <div class="plan-price">
              <?= $p['price'] ?><span class="plan-period"><?= $p['period'] ?></span>
            </div>
          </div>
          <ul class="plan-features">
            <?php foreach ($p['features'] as $f): ?>
              <li><i data-lucide="check-circle" width="14" style="color:var(--success)"></i> <?= e($f) ?></li>
            <?php endforeach; ?>
            <?php foreach ($p['limitations'] ?? [] as $lim): ?>
              <li class="plan-feature--no"><i data-lucide="x-circle" width="14" style="color:var(--danger)"></i> <?= e($lim) ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="plan-action">
            <?php if ($plan === $pk): ?>
              <?php if ($pk !== 'free'): ?>
                <form method="post" action="<?= app_url('cancel-subscription.php') ?>" onsubmit="return confirm('Cancel and downgrade to Free?')">
                  <?= csrf_field() ?>
                  <button class="btn btn-ghost btn-block">Cancel Subscription</button>
                </form>
              <?php else: ?>
                <button class="btn btn-ghost btn-block" disabled>Active Plan</button>
              <?php endif; ?>
            <?php elseif ($pk === 'free'): ?>
              <form method="post" action="<?= app_url('cancel-subscription.php') ?>" onsubmit="return confirm('Downgrade to Free? You will lose Pro/Premium features.')">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-block">Downgrade to Free</button>
              </form>
            <?php else: ?>
              <form method="post" action="<?= app_url('create-checkout.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="plan" value="<?= $pk ?>">
                <input type="hidden" name="type" value="seeker_subscription">
                <button class="btn btn-primary btn-block">
                  <?= $plan === 'free' ? 'Start Free Trial' : 'Switch to ' . $p['label'] ?>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <p class="plan-footer-note">
      <i data-lucide="shield-check" width="14"></i>
      All paid plans include a 14-day free trial. Cancel anytime. Secure billing via Stripe.
      <a href="<?= app_url('contact.php') ?>">Questions? Contact us.</a>
    </p>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
