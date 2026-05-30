<?php
// ============================================================
// Habesha Jobs – Contact Page
// Supports both regular POST and AJAX (X-Requested-With)
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$page_title       = 'Contact Us';
$meta_description = 'Get in touch with the Habesha Jobs team. We\'re here to help.';
$canonical_url    = app_url('contact.php');

$errors  = [];
$success = false;
$form    = [
  'name'    => trim($_POST['name']    ?? ''),
  'email'   => trim($_POST['email']   ?? ''),
  'subject' => trim($_POST['subject'] ?? ''),
  'message' => trim($_POST['message'] ?? ''),
];

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();

  if ($form['name'] === '')                               $errors[] = 'Your name is required.';
  if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
  if ($form['subject'] === '')                            $errors[] = 'Subject is required.';
  if (mb_strlen($form['message']) < 10)                   $errors[] = 'Message must be at least 10 characters.';

  if (!$errors) {
    try {
      db()->prepare("
        INSERT INTO messages (name, email, subject, message) VALUES (:name, :email, :subject, :message)
      ")->execute($form);
      $success = true;
    } catch (Throwable $ex) {
      $errors[] = db_error_message($ex);
    }
  }

  if ($is_ajax) {
    header('Content-Type: application/json');
    if ($success) {
      echo json_encode(['success' => true,  'message' => 'Thanks! Your message has been sent.']);
    } else {
      echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    }
    exit;
  }
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1 class="section-title text-balance reveal">Get in Touch</h1>
    <p class="text-muted reveal reveal-delay-1">Have a question, partnership inquiry, or need support? We'd love to hear from you.</p>
  </div>
</div>

<div class="container section" style="max-width:960px">
  <div style="display:grid;grid-template-columns:1fr;gap:40px">
    <style>@media(min-width:768px){.contact-grid{grid-template-columns:1fr 1.6fr!important}}</style>
    <div class="contact-grid" style="display:grid;grid-template-columns:1fr;gap:40px">

      <!-- Info column -->
      <div style="display:flex;flex-direction:column;gap:24px">
        <div class="card card-body reveal" style="gap:16px;display:flex;flex-direction:column">
          <h2 style="font-size:1.1rem;margin-bottom:4px">Contact Information</h2>
          <?php
          $info_items = [
            ['✉️', 'Email', app_setting('app', 'contact_email', 'info@habeshajob.site')],
            ['📍', 'Serving', 'Global diaspora community'],
            ['🕒', 'Response', 'Within 1–2 business days'],
          ];
          foreach ($info_items as [$icon, $label, $value]): ?>
          <div style="display:flex;align-items:flex-start;gap:14px">
            <span style="font-size:1.2rem;margin-top:2px" aria-hidden="true"><?= $icon ?></span>
            <div>
              <p style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-light);margin-bottom:2px"><?= e($label) ?></p>
              <p style="font-size:.9rem;color:var(--text);margin:0"><?= e($value) ?></p>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="card card-body reveal reveal-delay-1">
          <h3 style="font-size:1rem;margin-bottom:12px">For Employers</h3>
          <p style="font-size:.875rem;color:var(--text-muted);line-height:1.7">Interested in posting a job for the diaspora community? Contact our admin team to get your listing published.</p>
          <a href="mailto:<?= e(app_setting('app', 'contact_email', 'info@habeshajob.site')) ?>" class="btn btn-primary btn-sm" style="margin-top:14px;align-self:flex-start">Email Us Directly</a>
        </div>
      </div>

      <!-- Form column -->
      <div class="reveal reveal-delay-1">
        <?php if ($success && !$is_ajax): ?>
        <div class="card card-body" style="text-align:center;padding:48px 24px">
          <div style="width:60px;height:60px;border-radius:50%;background:var(--success-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:1.8rem" aria-hidden="true">✓</div>
          <h2 style="font-size:1.3rem;color:var(--success);margin-bottom:12px">Message Sent!</h2>
          <p style="color:var(--text-muted)">Thanks for reaching out. We'll get back to you within 1–2 business days.</p>
        </div>
        <?php else: ?>

        <?php if ($errors && !$is_ajax): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:20px">
          <ul style="padding-left:18px">
            <?php foreach ($errors as $e_msg): ?><li><?= e($e_msg) ?></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <form id="contact-form" action="contact.php" method="post"
              class="card card-body" style="display:flex;flex-direction:column;gap:20px"
              novalidate aria-label="Contact form">
          <?= csrf_field() ?>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="contact-name">Your Name</label>
              <input class="form-input" type="text" id="contact-name" name="name"
                     value="<?= e($form['name']) ?>" placeholder="John Doe" required autocomplete="name">
            </div>
            <div class="form-group">
              <label class="form-label" for="contact-email">Email Address</label>
              <input class="form-input" type="email" id="contact-email" name="email"
                     value="<?= e($form['email']) ?>" placeholder="you@example.com" required autocomplete="email">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact-subject">Subject</label>
            <input class="form-input" type="text" id="contact-subject" name="subject"
                   value="<?= e($form['subject']) ?>" placeholder="How can we help?" required>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact-message">Message</label>
            <textarea class="form-textarea" id="contact-message" name="message" rows="6"
                      placeholder="Tell us more about your inquiry…" required><?= e($form['message']) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-lg" style="align-self:flex-end">Send Message →</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
