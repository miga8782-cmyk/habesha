<?php
// ============================================================
// Habesha Jobs – Disclaimer
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = 'Disclaimer – Habesha Jobs';
require_once __DIR__ . '/includes/header.php';
?>

<main class="legal-page">
  <div class="container container--narrow">
    <div class="legal-header">
      <h1>Disclaimer</h1>
      <p class="legal-date">Last updated: May 2025</p>
    </div>

    <div class="legal-body">

      <section>
        <h2>1. General Information Only</h2>
        <p>
          The information provided on <strong>habeshajob.site</strong> (the "Platform") is for general informational
          and employment-facilitation purposes only. Nothing on this Platform constitutes legal, financial, career,
          or professional advice of any kind.
        </p>
        <p>
          While we strive to keep all information accurate and up to date, we make no representations or warranties
          of any kind — express or implied — about the completeness, accuracy, reliability, suitability, or
          availability of any job listing, company profile, or user-generated content on the Platform.
        </p>
      </section>

      <section>
        <h2>2. Job Listings</h2>
        <p>
          Job listings published on Habesha Jobs are submitted by third-party employers. We do not endorse,
          validate, or guarantee any job listing, employer, or job offer. We strongly recommend that all job
          seekers independently verify the legitimacy of any employer and any employment offer before providing
          personal information, paying any fees, or signing any agreement.
        </p>
        <p>
          <strong>We will never ask a job seeker to pay money to apply for a job.</strong> If any listing
          requests payment in exchange for employment, please report it to us immediately at
          <a href="mailto:support@habeshajob.site">support@habeshajob.site</a>.
        </p>
      </section>

      <section>
        <h2>3. No Guarantee of Employment</h2>
        <p>
          Access to the Platform, creation of a profile, or submission of applications does not guarantee
          employment, an interview, or any particular outcome. Employment decisions are made solely by employers.
          Habesha Jobs is not a party to any employment agreement between a job seeker and an employer.
        </p>
      </section>

      <section>
        <h2>4. Third-Party Links and Content</h2>
        <p>
          The Platform may contain links to external websites or resources not owned or controlled by Habesha Jobs.
          We have no control over, and assume no responsibility for, the content, privacy policies, or practices
          of any third-party websites. We encourage you to review the privacy policy of every site you visit.
        </p>
      </section>

      <section>
        <h2>5. User-Generated Content</h2>
        <p>
          Job seeker profiles, resumes, cover letters, and employer job postings are user-generated content.
          Habesha Jobs does not pre-screen all user-generated content and is not responsible for any content
          posted by users. We reserve the right to remove any content that violates our
          <a href="<?= app_url('terms.php') ?>">Terms of Service</a> at our sole discretion.
        </p>
      </section>

      <section>
        <h2>6. Limitation of Liability</h2>
        <p>
          To the fullest extent permitted by applicable law, Habesha Jobs, its affiliates, officers, employees,
          agents, partners, and licensors shall not be liable for any indirect, incidental, special, consequential,
          or punitive damages — including, without limitation, loss of income, data, goodwill, or other intangible
          losses — arising out of or in connection with your use of the Platform.
        </p>
      </section>

      <section>
        <h2>7. Changes to This Disclaimer</h2>
        <p>
          We may update this Disclaimer from time to time. Changes will be posted on this page with an updated
          revision date. Continued use of the Platform after any such changes constitutes your acceptance of the
          new Disclaimer.
        </p>
      </section>

      <section>
        <h2>8. Contact Us</h2>
        <p>
          If you have questions about this Disclaimer, please contact us at:
        </p>
        <address>
          Habesha Jobs<br>
          <a href="mailto:legal@habeshajob.site">legal@habeshajob.site</a><br>
          <a href="https://habeshajob.site">habeshajob.site</a>
        </address>
      </section>

    </div>

    <div class="legal-nav">
      <a href="<?= app_url('privacy.php') ?>">Privacy Policy →</a>
      <a href="<?= app_url('terms.php') ?>">Terms of Service →</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
