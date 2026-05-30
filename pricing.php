<?php
// ============================================================
// Habesha Jobs – Pricing Page
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = 'Pricing – Plans for Job Seekers & Employers';
require_once __DIR__ . '/includes/header.php';
?>

<main>
  <!-- Hero -->
  <section class="pricing-hero">
    <div class="container">
      <h1 class="pricing-hero-title">Simple, Transparent Pricing</h1>
      <p class="pricing-hero-sub">
        Whether you're looking for your next opportunity or hiring top talent,
        we have a plan that fits your needs.
      </p>
      <div class="pricing-toggle-wrap">
        <button class="pricing-toggle-btn active" id="toggle-seeker" onclick="switchAudience('seeker')">
          For Job Seekers
        </button>
        <button class="pricing-toggle-btn" id="toggle-employer" onclick="switchAudience('employer')">
          For Employers
        </button>
      </div>
    </div>
  </section>

  <!-- ══ JOB SEEKER PLANS ══ -->
  <section class="pricing-section" id="seeker-plans">
    <div class="container">
      <div class="plan-grid plan-grid--3">

        <!-- Free -->
        <div class="plan-card plan-card--muted">
          <div class="plan-header">
            <h3 class="plan-name">Free</h3>
            <div class="plan-price">$0 <span class="plan-period">forever</span></div>
          </div>
          <p class="plan-tagline">Get started with your job search today.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> 5 job applications/month</li>
            <li><i data-lucide="check-circle" width="15"></i> Basic profile page</li>
            <li><i data-lucide="check-circle" width="15"></i> Save up to 10 jobs</li>
            <li><i data-lucide="check-circle" width="15"></i> Weekly job alert digest</li>
            <li class="plan-feature--no"><i data-lucide="x-circle" width="15"></i> No resume visibility boost</li>
            <li class="plan-feature--no"><i data-lucide="x-circle" width="15"></i> No application tracking</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('register.php') ?>" class="btn btn-ghost btn-block">Get Started Free</a>
          </div>
        </div>

        <!-- Pro (Popular) -->
        <div class="plan-card plan-card--primary plan-card--featured">
          <div class="plan-popular-badge">Most Popular</div>
          <div class="plan-header">
            <h3 class="plan-name">Pro</h3>
            <div class="plan-price">$9.99 <span class="plan-period">/month</span></div>
            <div class="plan-trial-note">14-day free trial</div>
          </div>
          <p class="plan-tagline">Unlimited applications + priority visibility.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> <strong>Unlimited</strong> applications</li>
            <li><i data-lucide="check-circle" width="15"></i> Priority profile visibility</li>
            <li><i data-lucide="check-circle" width="15"></i> Unlimited saved jobs</li>
            <li><i data-lucide="check-circle" width="15"></i> Daily job alerts</li>
            <li><i data-lucide="check-circle" width="15"></i> Application status tracking</li>
            <li><i data-lucide="check-circle" width="15"></i> Resume viewed by employers</li>
            <li><i data-lucide="check-circle" width="15"></i> Email support</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('register.php?plan=pro') ?>" class="btn btn-primary btn-block">Start Free Trial</a>
          </div>
        </div>

        <!-- Premium -->
        <div class="plan-card plan-card--gold">
          <div class="plan-header">
            <h3 class="plan-name">Premium</h3>
            <div class="plan-price">$19.99 <span class="plan-period">/month</span></div>
            <div class="plan-trial-note">14-day free trial</div>
          </div>
          <p class="plan-tagline">The full career acceleration package.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> Everything in Pro</li>
            <li><i data-lucide="check-circle" width="15"></i> <strong>Featured</strong> profile badge</li>
            <li><i data-lucide="check-circle" width="15"></i> AI-powered job matching</li>
            <li><i data-lucide="check-circle" width="15"></i> Interview coaching tips</li>
            <li><i data-lucide="check-circle" width="15"></i> Career advisor access</li>
            <li><i data-lucide="check-circle" width="15"></i> Salary insights & benchmarks</li>
            <li><i data-lucide="check-circle" width="15"></i> Priority customer support</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('register.php?plan=premium') ?>" class="btn btn-primary btn-block">Start Free Trial</a>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ══ EMPLOYER PLANS ══ -->
  <section class="pricing-section" id="employer-plans" style="display:none">
    <div class="container">
      <div class="plan-grid plan-grid--3">

        <!-- Starter (Free) -->
        <div class="plan-card plan-card--muted">
          <div class="plan-header">
            <h3 class="plan-name">Starter</h3>
            <div class="plan-price">$0 <span class="plan-period">forever</span></div>
          </div>
          <p class="plan-tagline">Post your first job at zero cost.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> 1 active job posting</li>
            <li><i data-lucide="check-circle" width="15"></i> Basic company listing</li>
            <li><i data-lucide="check-circle" width="15"></i> Applicant management</li>
            <li><i data-lucide="check-circle" width="15"></i> Standard email support</li>
            <li class="plan-feature--no"><i data-lucide="x-circle" width="15"></i> No featured listings</li>
            <li class="plan-feature--no"><i data-lucide="x-circle" width="15"></i> No company branding</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('employer/register.php') ?>" class="btn btn-ghost btn-block">Post for Free</a>
          </div>
        </div>

        <!-- Business (Popular) -->
        <div class="plan-card plan-card--primary plan-card--featured">
          <div class="plan-popular-badge">Most Popular</div>
          <div class="plan-header">
            <h3 class="plan-name">Business</h3>
            <div class="plan-price">$29.99 <span class="plan-period">/month</span></div>
            <div class="plan-trial-note">14-day free trial</div>
          </div>
          <p class="plan-tagline">Hire faster with unlimited postings.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> <strong>10</strong> active job postings</li>
            <li><i data-lucide="check-circle" width="15"></i> Featured job listing badges</li>
            <li><i data-lucide="check-circle" width="15"></i> Company branding page</li>
            <li><i data-lucide="check-circle" width="15"></i> ATS applicant pipeline</li>
            <li><i data-lucide="check-circle" width="15"></i> Applicant analytics</li>
            <li><i data-lucide="check-circle" width="15"></i> Priority support</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('employer/register.php?plan=business') ?>" class="btn btn-primary btn-block">Start Free Trial</a>
          </div>
        </div>

        <!-- Enterprise -->
        <div class="plan-card plan-card--gold">
          <div class="plan-header">
            <h3 class="plan-name">Enterprise</h3>
            <div class="plan-price">$79.99 <span class="plan-period">/month</span></div>
            <div class="plan-trial-note">14-day free trial</div>
          </div>
          <p class="plan-tagline">Scale your entire hiring operation.</p>
          <ul class="plan-features">
            <li><i data-lucide="check-circle" width="15"></i> <strong>Unlimited</strong> job postings</li>
            <li><i data-lucide="check-circle" width="15"></i> Featured + promoted listings</li>
            <li><i data-lucide="check-circle" width="15"></i> Full analytics dashboard</li>
            <li><i data-lucide="check-circle" width="15"></i> Included job boosts ($29/each)</li>
            <li><i data-lucide="check-circle" width="15"></i> Dedicated account manager</li>
            <li><i data-lucide="check-circle" width="15"></i> Priority 24/7 support</li>
          </ul>
          <div class="plan-action">
            <a href="<?= app_url('employer/register.php?plan=enterprise') ?>" class="btn btn-primary btn-block">Start Free Trial</a>
          </div>
        </div>

      </div>

      <!-- Feature job boost add-on -->
      <div class="plan-addon-card">
        <div class="plan-addon-icon"><i data-lucide="zap" width="24" style="color:var(--accent)"></i></div>
        <div class="plan-addon-info">
          <h4>Featured Job Boost</h4>
          <p>Make any individual job post stand out at the top of search results for 30 days.</p>
        </div>
        <div class="plan-addon-price">
          <strong>$29</strong> per listing
          <a href="<?= app_url('employer/index.php') ?>" class="btn btn-ghost btn-sm">Boost a Job</a>
        </div>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section class="pricing-faq">
    <div class="container">
      <h2 class="section-heading">Frequently Asked Questions</h2>
      <div class="faq-grid">
        <div class="faq-item">
          <h4>Can I cancel anytime?</h4>
          <p>Yes. Cancel with one click from your subscription page. Your plan remains active until the end of the billing period — no questions asked.</p>
        </div>
        <div class="faq-item">
          <h4>What happens after my free trial?</h4>
          <p>After 14 days your plan automatically converts to paid. You can cancel before the trial ends and you won't be charged.</p>
        </div>
        <div class="faq-item">
          <h4>Is my payment information secure?</h4>
          <p>All payments are processed by Stripe, the world's most trusted payment platform. We never store your card details.</p>
        </div>
        <div class="faq-item">
          <h4>Can I switch between plans?</h4>
          <p>Absolutely. Upgrade or downgrade at any time from your account settings. Billing adjusts automatically on a pro-rated basis.</p>
        </div>
        <div class="faq-item">
          <h4>Do job seekers always need to pay?</h4>
          <p>No. The Free plan is available indefinitely. Paid plans simply unlock unlimited applications and premium visibility features.</p>
        </div>
        <div class="faq-item">
          <h4>Is there a discount for non-profits?</h4>
          <p>Yes! We offer a 50% discount for registered non-profits and educational institutions. <a href="<?= app_url('contact.php') ?>">Contact us</a> to apply.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- CTA banner -->
  <section class="pricing-cta">
    <div class="container">
      <h2>Ready to get started?</h2>
      <p>Join thousands of professionals and employers on habeshajob.site</p>
      <div class="cta-buttons">
        <a href="<?= app_url('register.php') ?>" class="btn btn-primary btn-lg">Create Free Account</a>
        <a href="<?= app_url('employer/register.php') ?>" class="btn btn-ghost-white btn-lg">Post a Job</a>
      </div>
    </div>
  </section>
</main>

<script>
function switchAudience(type) {
  const seekerPlans   = document.getElementById('seeker-plans');
  const employerPlans = document.getElementById('employer-plans');
  const seekerBtn     = document.getElementById('toggle-seeker');
  const employerBtn   = document.getElementById('toggle-employer');
  if (type === 'seeker') {
    seekerPlans.style.display   = 'block';
    employerPlans.style.display = 'none';
    seekerBtn.classList.add('active');
    employerBtn.classList.remove('active');
  } else {
    seekerPlans.style.display   = 'none';
    employerPlans.style.display = 'block';
    employerBtn.classList.add('active');
    seekerBtn.classList.remove('active');
  }
}

// Check URL hash
if (window.location.hash === '#employers') switchAudience('employer');
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
