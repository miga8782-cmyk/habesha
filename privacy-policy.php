<?php
// ============================================================
// Habesha Jobs – Privacy Policy
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = 'Privacy Policy – Habesha Jobs';
require_once __DIR__ . '/includes/header.php';
?>

<main class="legal-page">
  <div class="container container--narrow">
    <div class="legal-header">
      <h1>Privacy Policy</h1>
      <p class="legal-date">Last updated: May 2025</p>
      <p>
        At Habesha Jobs ("<strong>we</strong>", "<strong>us</strong>", or "<strong>our</strong>"), we take your
        privacy seriously. This Privacy Policy explains how we collect, use, disclose, and safeguard your
        information when you use <strong>habeshajob.site</strong>.
      </p>
    </div>

    <div class="legal-body">

      <section>
        <h2>1. Information We Collect</h2>

        <h3>1.1 Information You Provide</h3>
        <ul>
          <li><strong>Account data:</strong> Name, email address, password (hashed), phone number.</li>
          <li><strong>Profile data:</strong> Professional headline, bio, location, skills, work experience, education, profile photo, resume/CV file.</li>
          <li><strong>Employer data:</strong> Company name, company logo, website URL, business description, billing information (processed by Stripe — we never store raw card data).</li>
          <li><strong>Communications:</strong> Messages sent via our platform messaging system, contact form submissions.</li>
          <li><strong>Payment data:</strong> Subscription plan, billing address. Payment card details are handled exclusively by Stripe and are never stored on our servers.</li>
        </ul>

        <h3>1.2 Information Collected Automatically</h3>
        <ul>
          <li><strong>Usage data:</strong> Pages visited, job views, clicks, session duration, search queries.</li>
          <li><strong>Device data:</strong> IP address (anonymized after 30 days), browser type, operating system, language settings.</li>
          <li><strong>Cookies:</strong> Session cookies (required for login), preference cookies (theme, language), analytics cookies (see Section 6).</li>
        </ul>
      </section>

      <section>
        <h2>2. How We Use Your Information</h2>
        <ul>
          <li>To create and manage your account.</li>
          <li>To display your profile to potential employers (job seekers) or to job seekers (employers).</li>
          <li>To facilitate job applications and employer-candidate communication.</li>
          <li>To process subscription payments via Stripe.</li>
          <li>To send transactional emails (application updates, job alerts, verification emails).</li>
          <li>To improve Platform functionality through anonymized analytics.</li>
          <li>To comply with legal obligations and protect against fraud or abuse.</li>
        </ul>
        <p>We do <strong>not</strong> sell your personal information to third parties.</p>
      </section>

      <section>
        <h2>3. How We Share Your Information</h2>
        <h3>3.1 With Employers</h3>
        <p>
          When you apply for a job, your profile, resume, and cover letter are shared with the relevant employer.
          You control which information appears on your public profile.
        </p>
        <h3>3.2 With Service Providers</h3>
        <p>
          We engage trusted third-party service providers to help operate the Platform:
        </p>
        <ul>
          <li><strong>Stripe</strong> — payment processing</li>
          <li><strong>SMTP provider</strong> — transactional email delivery</li>
          <li><strong>Hosting provider</strong> — server infrastructure</li>
        </ul>
        <p>All service providers are contractually required to handle your data securely and only as instructed.</p>
        <h3>3.3 Legal Requirements</h3>
        <p>We may disclose your information when required by law, court order, or to protect the rights, property, or safety of Habesha Jobs, our users, or the public.</p>
      </section>

      <section>
        <h2>4. Data Retention</h2>
        <p>
          We retain your account data for as long as your account is active. If you delete your account, we will
          remove your personally identifiable information within 30 days, except where retention is required by
          law. Anonymized or aggregated data may be retained indefinitely for analytics purposes.
        </p>
        <p>
          Job application records are retained for 24 months after the application date to enable employers to
          fulfill legal obligations related to hiring decisions.
        </p>
      </section>

      <section>
        <h2>5. Your Rights</h2>
        <p>Depending on your jurisdiction, you may have the right to:</p>
        <ul>
          <li><strong>Access</strong> — request a copy of the personal data we hold about you.</li>
          <li><strong>Correction</strong> — request correction of inaccurate or incomplete data.</li>
          <li><strong>Deletion</strong> — request deletion of your data ("right to be forgotten").</li>
          <li><strong>Portability</strong> — receive your data in a structured, machine-readable format.</li>
          <li><strong>Objection / Restriction</strong> — object to or restrict certain processing activities.</li>
          <li><strong>Withdraw Consent</strong> — withdraw consent at any time for consent-based processing.</li>
        </ul>
        <p>
          To exercise any of these rights, contact us at
          <a href="mailto:privacy@habeshajob.site">privacy@habeshajob.site</a>.
          We will respond within 30 days.
        </p>
        <p>
          You can delete your account and all associated data at any time from
          <a href="<?= app_url('delete-account.php') ?>">Account Settings → Delete Account</a>.
        </p>
      </section>

      <section>
        <h2>6. Cookies</h2>
        <p>We use the following types of cookies:</p>
        <table class="legal-table">
          <thead>
            <tr><th>Cookie</th><th>Type</th><th>Purpose</th><th>Duration</th></tr>
          </thead>
          <tbody>
            <tr><td>hj_sess</td><td>Essential</td><td>Maintains your login session</td><td>Session</td></tr>
            <tr><td>hj_theme</td><td>Preference</td><td>Remembers dark/light mode preference</td><td>1 year</td></tr>
            <tr><td>ab_*</td><td>Analytics</td><td>A/B testing variant assignment</td><td>30 days</td></tr>
            <tr><td>cookie_consent</td><td>Functional</td><td>Records your cookie consent choice</td><td>1 year</td></tr>
          </tbody>
        </table>
        <p>You can control cookie preferences via the banner shown on your first visit, or by adjusting your browser settings.</p>
      </section>

      <section>
        <h2>7. Security</h2>
        <p>
          We implement industry-standard security measures including HTTPS encryption, bcrypt password hashing,
          CSRF token protection, rate limiting, and regular security reviews. However, no system is 100% secure.
          If you believe your account has been compromised, contact us immediately.
        </p>
      </section>

      <section>
        <h2>8. Children's Privacy</h2>
        <p>
          Habesha Jobs is not directed at individuals under the age of 16. We do not knowingly collect personal
          information from children. If we discover that a child under 16 has provided us personal data, we will
          promptly delete it.
        </p>
      </section>

      <section>
        <h2>9. International Users</h2>
        <p>
          Habesha Jobs serves a global diaspora community. By using the Platform, you acknowledge that your data
          may be transferred to and processed in servers located outside your home country, where data protection
          laws may differ from those in your jurisdiction.
        </p>
      </section>

      <section>
        <h2>10. Changes to This Policy</h2>
        <p>
          We may update this Privacy Policy periodically. Material changes will be communicated via email or a
          prominent notice on the Platform at least 14 days before taking effect. Continued use of the Platform
          after the effective date constitutes acceptance of the updated policy.
        </p>
      </section>

      <section>
        <h2>11. Contact Us</h2>
        <p>For privacy-related questions or requests:</p>
        <address>
          Habesha Jobs – Privacy Team<br>
          <a href="mailto:privacy@habeshajob.site">privacy@habeshajob.site</a><br>
          <a href="https://habeshajob.site">habeshajob.site</a>
        </address>
      </section>

    </div>

    <div class="legal-nav">
      <a href="<?= app_url('disclaimer.php') ?>">Disclaimer →</a>
      <a href="<?= app_url('terms.php') ?>">Terms of Service →</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
