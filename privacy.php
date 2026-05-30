<?php
// ============================================================
// Public – Privacy Policy + GDPR Info
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = 'Privacy Policy';
$company = app_setting('app','name','Habesha Jobs');
$email   = app_setting('app','contact_email','privacy@habeshajob.site');
require_once __DIR__ . '/includes/header.php';
?>
<main class="container" style="max-width:860px;margin:0 auto;padding:2rem 1rem">
  <h1 style="font-size:2rem;font-weight:900;margin-bottom:.5rem">Privacy Policy</h1>
  <p class="text-muted" style="margin-bottom:2rem">Last updated: <?= date('F j, Y') ?></p>

  <div class="form-card">
    <p><?= e($company) ?> ("we", "our", "us") is committed to protecting your personal data in accordance with the EU General Data Protection Regulation (GDPR) and other applicable privacy laws.</p>
  </div>

  <?php
  $sections = [
    '1. Data We Collect' => '
<ul>
  <li><strong>Job Seekers:</strong> Name, email address, phone number, resume/CV, cover letters, profile photo, portfolio links, employment history, education history, skills, and your application activity.</li>
  <li><strong>Employers:</strong> Company name, contact email, company logo, job postings, billing information (processed by Stripe — we do not store card details).</li>
  <li><strong>All Visitors:</strong> Page views, search queries, browser/device type (anonymised), and cookies for session management and A/B testing.</li>
</ul>',
    '2. How We Use Your Data' => '
<ul>
  <li>To provide and operate the job board service.</li>
  <li>To connect job seekers with employers.</li>
  <li>To send email notifications about applications, job alerts, and account activity.</li>
  <li>To process featured-listing payments via Stripe.</li>
  <li>To improve the platform through analytics and A/B testing (always anonymised).</li>
  <li>To comply with legal obligations.</li>
</ul>',
    '3. Legal Basis for Processing' => '
<ul>
  <li><strong>Contract performance:</strong> Processing necessary to provide the service you signed up for.</li>
  <li><strong>Legitimate interests:</strong> Analytics, fraud prevention, platform security.</li>
  <li><strong>Consent:</strong> Job alert emails (you may unsubscribe at any time).</li>
  <li><strong>Legal obligation:</strong> Tax records, anti-fraud obligations.</li>
</ul>',
    '4. Data Sharing' => '
<p>We <strong>do not sell</strong> your personal data. We share data only with:</p>
<ul>
  <li><strong>Employers</strong> — your application data when you apply for a job.</li>
  <li><strong>Stripe</strong> — payment information for featured listings (Stripe is PCI DSS Level 1 certified).</li>
  <li><strong>Email service providers</strong> — transactional emails only.</li>
  <li><strong>Legal authorities</strong> — when required by law.</li>
</ul>',
    '5. Data Retention' => '
<p>We retain your data for as long as your account is active or as needed to provide services. After account deletion:</p>
<ul>
  <li>Profile data is deleted immediately.</li>
  <li>Application data is anonymised (not deleted) to preserve employer records.</li>
  <li>Payment records are retained for 7 years for tax compliance.</li>
  <li>Analytics data is aggregated and anonymised within 90 days.</li>
</ul>',
    '6. Your GDPR Rights' => '
<p>You have the right to:</p>
<ul>
  <li><strong>Access</strong> — request a copy of your personal data (available in your dashboard under "Export Data").</li>
  <li><strong>Rectification</strong> — correct inaccurate data via your profile page.</li>
  <li><strong>Erasure</strong> — delete your account and personal data ("Right to be Forgotten"), available in your dashboard.</li>
  <li><strong>Restriction</strong> — request we limit processing of your data.</li>
  <li><strong>Portability</strong> — receive your data in a machine-readable format (JSON/CSV export).</li>
  <li><strong>Object</strong> — opt out of marketing emails via unsubscribe links or your profile settings.</li>
</ul>
<p>To exercise any right, email us at <a href="mailto:' . e($email) . '">' . e($email) . '</a>. We respond within 30 days.</p>',
    '7. Cookies' => '
<p>We use the following cookies:</p>
<ul>
  <li><strong>Session cookie</strong> (PHPSESSID) — strictly necessary for login and CSRF protection. No personal data stored.</li>
  <li><strong>Language preference</strong> (hj_lang) — remembers your language choice. Expires in 1 year.</li>
  <li><strong>A/B test assignment</strong> (hj_ab_*) — remembers which test variant you were shown. Anonymous. Expires in 30 days.</li>
  <li><strong>Cookie consent</strong> (hj_cookie_ok) — records your consent decision. Expires in 1 year.</li>
</ul>
<p>We do <strong>not</strong> use third-party advertising cookies or tracking pixels.</p>',
    '8. Security' => '
<p>We protect your data using:</p>
<ul>
  <li>HTTPS / TLS encryption for all data in transit.</li>
  <li>Bcrypt password hashing (never stored in plaintext).</li>
  <li>CSRF tokens on all forms.</li>
  <li>Optional two-factor authentication (TOTP).</li>
  <li>Prepared statements to prevent SQL injection.</li>
</ul>',
    '9. Changes to This Policy' => '<p>We may update this policy periodically. We will notify registered users of significant changes by email.</p>',
    '10. Contact Us' => '<p>For privacy enquiries or to exercise your GDPR rights:<br><strong>Email:</strong> <a href="mailto:' . e($email) . '">' . e($email) . '</a></p>',
  ];
  foreach ($sections as $title => $body): ?>
    <div class="form-card" style="margin-top:1rem">
      <h2 class="form-card-title"><?= $title ?></h2>
      <?= $body ?>
    </div>
  <?php endforeach; ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
