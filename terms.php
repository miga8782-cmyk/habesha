<?php
// ============================================================
// Habesha Jobs – Terms of Service
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
$page_title = 'Terms of Service – Habesha Jobs';
require_once __DIR__ . '/includes/header.php';
?>

<main class="legal-page">
  <div class="container container--narrow">
    <div class="legal-header">
      <h1>Terms of Service</h1>
      <p class="legal-date">Last updated: May 2025</p>
      <p>
        Please read these Terms of Service ("<strong>Terms</strong>") carefully before using
        <strong>habeshajob.site</strong> (the "<strong>Platform</strong>") operated by Habesha Jobs
        ("<strong>we</strong>", "<strong>us</strong>", "<strong>our</strong>").
        By accessing or using the Platform, you agree to be bound by these Terms.
      </p>
    </div>

    <div class="legal-body">

      <section>
        <h2>1. Eligibility</h2>
        <p>
          You must be at least 16 years old to use this Platform. By registering, you represent and warrant
          that you meet this age requirement and that all information you provide is accurate and truthful.
        </p>
      </section>

      <section>
        <h2>2. Account Types</h2>
        <h3>2.1 Job Seekers</h3>
        <p>
          Job seeker accounts are for individuals seeking employment. You may create one account per person.
          You are responsible for maintaining the confidentiality of your login credentials.
        </p>
        <h3>2.2 Employers</h3>
        <p>
          Employer accounts are for businesses and organizations posting job opportunities. All job postings
          are subject to admin review and approval before going live on the Platform. We reserve the right
          to reject or remove any job post without notice if it violates these Terms or our content policies.
        </p>
      </section>

      <section>
        <h2>3. Job Postings</h2>
        <p>By submitting a job posting, employers agree that:</p>
        <ul>
          <li>The position is a genuine, lawful employment opportunity.</li>
          <li>The posting will not request money from applicants in exchange for employment.</li>
          <li>All job descriptions are accurate and not misleading.</li>
          <li>The role complies with applicable labor laws in the relevant jurisdiction.</li>
          <li>No discriminatory language based on race, religion, sex, national origin, disability, or age is used.</li>
        </ul>
        <p>Violations may result in immediate removal of the posting and termination of the employer account.</p>
      </section>

      <section>
        <h2>4. User Conduct</h2>
        <p>All users agree <strong>not to</strong>:</p>
        <ul>
          <li>Post false, fraudulent, misleading, or spam content.</li>
          <li>Harvest or collect personal data from other users without consent.</li>
          <li>Use automated bots, scrapers, or crawlers on the Platform.</li>
          <li>Impersonate another person or entity.</li>
          <li>Attempt to breach or circumvent platform security.</li>
          <li>Use the Platform for any unlawful purpose.</li>
        </ul>
      </section>

      <section>
        <h2>5. Subscriptions and Payments</h2>
        <p>
          Certain features are available via paid subscription plans. By subscribing, you agree to pay the
          applicable fees as described on the <a href="<?= app_url('pricing.php') ?>">Pricing page</a>.
        </p>
        <ul>
          <li><strong>Billing:</strong> Subscriptions are billed monthly in advance via Stripe.</li>
          <li><strong>Trial:</strong> New paid subscribers receive a 14-day free trial. No charge is made until the trial period ends.</li>
          <li><strong>Cancellation:</strong> You may cancel anytime. Access continues until the end of the billing period.</li>
          <li><strong>Refunds:</strong> We do not offer prorated refunds for partial subscription periods unless required by law.</li>
          <li><strong>Price changes:</strong> We will give 30 days' notice before changing subscription prices.</li>
        </ul>
      </section>

      <section>
        <h2>6. Intellectual Property</h2>
        <p>
          The Platform, including all design, code, text, and graphics, is the property of Habesha Jobs and
          is protected by applicable intellectual property laws. You may not copy, reproduce, or create
          derivative works without written permission.
        </p>
        <p>
          By posting content on the Platform (job listings, profiles, messages), you grant Habesha Jobs a
          non-exclusive, worldwide, royalty-free license to display and distribute that content as part of
          operating the Platform.
        </p>
      </section>

      <section>
        <h2>7. Privacy</h2>
        <p>
          Your use of the Platform is also governed by our
          <a href="<?= app_url('privacy-policy.php') ?>">Privacy Policy</a>, which is incorporated into these
          Terms by reference.
        </p>
      </section>

      <section>
        <h2>8. Disclaimer of Warranties</h2>
        <p>
          The Platform is provided on an "as is" and "as available" basis. We disclaim all warranties,
          express or implied, including warranties of merchantability, fitness for a particular purpose,
          and non-infringement. We do not guarantee uninterrupted access or error-free operation.
        </p>
      </section>

      <section>
        <h2>9. Limitation of Liability</h2>
        <p>
          To the maximum extent permitted by law, Habesha Jobs shall not be liable for any indirect,
          incidental, consequential, or punitive damages arising out of your use of the Platform,
          including but not limited to damages for loss of income, data, or goodwill.
        </p>
        <p>
          Our total liability for any claim related to the Platform shall not exceed the amount you paid
          to us in the twelve months prior to the claim.
        </p>
      </section>

      <section>
        <h2>10. Termination</h2>
        <p>
          We reserve the right to suspend or terminate any account at our sole discretion, with or without
          notice, for conduct that we believe violates these Terms or is harmful to other users, us, or third
          parties, or for any other reason.
        </p>
      </section>

      <section>
        <h2>11. Governing Law</h2>
        <p>
          These Terms shall be governed by and construed in accordance with applicable laws. Any disputes
          shall be resolved through good-faith negotiation, or if unsuccessful, through binding arbitration.
        </p>
      </section>

      <section>
        <h2>12. Changes to These Terms</h2>
        <p>
          We may revise these Terms at any time. Material changes will be communicated with at least 14 days'
          notice. Continued use of the Platform after changes take effect constitutes your acceptance.
        </p>
      </section>

      <section>
        <h2>13. Contact</h2>
        <address>
          Habesha Jobs – Legal<br>
          <a href="mailto:legal@habeshajob.site">legal@habeshajob.site</a><br>
          <a href="https://habeshajob.site">habeshajob.site</a>
        </address>
      </section>

    </div>

    <div class="legal-nav">
      <a href="<?= app_url('privacy-policy.php') ?>">Privacy Policy →</a>
      <a href="<?= app_url('disclaimer.php') ?>">Disclaimer →</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
