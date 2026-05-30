<?php
// ============================================================
// Habesha Jobs – Application Page
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$page_title      = 'Apply for a Job';
$meta_description = 'Submit your application securely to a verified Habesha Jobs listing.';
$job             = null;
$setup_error     = null;
$errors          = [];
$success         = false;
$id              = (int)($_GET['job_id'] ?? $_POST['job_id'] ?? 0);

// Pre-fill from seeker profile if logged in
$_seeker_prefill = seeker_logged_in() ? current_seeker() : [];
$form = [
  'full_name'    => trim($_POST['full_name']    ?? $_seeker_prefill['name']  ?? ''),
  'email'        => trim($_POST['email']        ?? $_seeker_prefill['email'] ?? ''),
  'phone'        => trim($_POST['phone']        ?? $_seeker_prefill['phone'] ?? ''),
  'cover_letter' => trim($_POST['cover_letter'] ?? ''),
];

try {
  $stmt = db()->prepare("
    SELECT id, slug, title, company, location, job_type, deadline,
           application_method, application_url
    FROM jobs WHERE id = :id AND status = 'published' LIMIT 1
  ");
  $stmt->execute(['id' => $id]);
  $job = $stmt->fetch();

  if ($job) {
    $page_title = 'Apply for ' . $job['title'];
    if (($job['application_method'] ?? 'internal') === 'external' && !empty($job['application_url'])) {
      header('Location: ' . $job['application_url']);
      exit;
    }
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && $job) {
    verify_csrf();

    // Validate
    if ($form['full_name'] === '') {
      $errors[] = 'Full name is required.';
    } elseif (mb_strlen($form['full_name']) > 160) {
      $errors[] = 'Full name is too long.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'A valid email address is required.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[\d\s\+\-\(\)]{6,30}$/', $form['phone'])) {
      $errors[] = 'Phone number format is invalid.';
    }
    if (is_expired($job['deadline'] ?? null)) {
      $errors[] = 'This job listing has expired and is no longer accepting applications.';
    }

    // Resume upload
    $resume_path = $resume_original = $resume_mime = null;
    $resume_size = 0;
    $resume = $_FILES['resume'] ?? null;

    if (!$resume || $resume['error'] === UPLOAD_ERR_NO_FILE) {
      $errors[] = 'Please upload your resume (PDF, DOC, or DOCX).';
    } elseif ($resume['error'] !== UPLOAD_ERR_OK) {
      $errors[] = 'Upload failed (error code ' . $resume['error'] . '). Please try again.';
    } else {
      $max_bytes = (int)app_setting('app', 'max_upload_mb', 5) * 1024 * 1024;
      $ext       = strtolower(pathinfo($resume['name'], PATHINFO_EXTENSION));
      $allowed   = ['pdf', 'doc', 'docx'];
      $allowed_mimes = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
      ];

      if (!in_array($ext, $allowed, true)) {
        $errors[] = 'Resume must be a PDF, DOC, or DOCX file.';
      } elseif ((int)$resume['size'] > $max_bytes) {
        $errors[] = 'Resume must be smaller than ' . (int)app_setting('app', 'max_upload_mb', 5) . ' MB.';
      } else {
        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
          $fi   = finfo_open(FILEINFO_MIME_TYPE);
          $det  = $fi ? finfo_file($fi, $resume['tmp_name']) : false;
          if ($fi) finfo_close($fi);
          if ($det) $mime = $det;
          if (!in_array($mime, $allowed_mimes[$ext] ?? [], true)) {
            $errors[] = 'File type verification failed. Please upload a valid PDF, DOC, or DOCX.';
          }
        }
        if (!$errors) {
          $upload_dir = resume_upload_dir();
          if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
          $filename  = 'resume-' . $job['id'] . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
          $target    = $upload_dir . DIRECTORY_SEPARATOR . $filename;
          if (!move_uploaded_file($resume['tmp_name'], $target)) {
            $errors[] = 'Could not save the uploaded file. Please try again.';
          } else {
            chmod($target, 0644);
            $resume_path     = 'uploads/resumes/' . $filename;
            $resume_original = safe_download_name($resume['name']);
            $resume_mime     = $mime;
            $resume_size     = (int)$resume['size'];
          }
        }
      }
    }

    if (!$errors) {
      $ins = db()->prepare("
        INSERT INTO applications
          (job_id, full_name, email, phone, cover_letter, resume_path, resume_original_name, resume_mime, resume_size)
        VALUES
          (:job_id, :full_name, :email, :phone, :cover_letter, :resume_path, :resume_original_name, :resume_mime, :resume_size)
      ");
      $ins->execute([
        'job_id'               => $job['id'],
        'full_name'            => $form['full_name'],
        'email'                => $form['email'],
        'phone'                => $form['phone'] ?: null,
        'cover_letter'         => $form['cover_letter'] ?: null,
        'resume_path'          => $resume_path,
        'resume_original_name' => $resume_original,
        'resume_mime'          => $resume_mime,
        'resume_size'          => $resume_size,
      ]);
      $success = true;
    }
  }
} catch (Throwable $ex) {
  $setup_error = db_error_message($ex);
}

require __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width:820px;padding-top:100px;padding-bottom:80px">

  <?php if ($setup_error): ?>
    <div class="alert alert-danger" style="margin-top:24px"><?= e($setup_error) ?></div>

  <?php elseif (!$job): ?>
    <div class="empty-state" style="padding:80px 20px">
      <div class="empty-state-icon" aria-hidden="true">🔍</div>
      <h1 style="font-size:1.5rem;margin-bottom:12px">Job Not Found</h1>
      <p>This position may have closed. Check our active listings.</p>
      <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-primary" style="margin-top:24px">Browse Jobs</a>
    </div>

  <?php elseif ($success): ?>
    <!-- ── Success state ──────────────────────────────────── -->
    <div class="card card-body reveal" style="text-align:center;padding:60px 40px;max-width:560px;margin:0 auto">
      <div style="width:72px;height:72px;border-radius:50%;background:var(--success-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 24px;font-size:2rem" aria-hidden="true">✓</div>
      <h1 style="font-size:1.6rem;margin-bottom:12px;color:var(--success)">Application Submitted!</h1>
      <p style="color:var(--text-muted);margin-bottom:28px">Your application for <strong style="color:var(--text)"><?= e($job['title']) ?></strong> at <strong style="color:var(--text)"><?= e($job['company']) ?></strong> has been received. Good luck!</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="<?= e(job_url($job)) ?>" class="btn btn-secondary">Back to Job</a>
        <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-primary">Browse More Jobs</a>
      </div>
    </div>

  <?php else: ?>
    <!-- ── Application form ──────────────────────────────── -->
    <header style="margin-bottom:32px" class="reveal">
      <a href="<?= e(job_url($job)) ?>" style="display:inline-flex;align-items:center;gap:6px;font-size:.85rem;color:var(--text-muted);text-decoration:none;margin-bottom:16px;transition:color .2s"
         onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'">
        ← Back to job
      </a>
      <div style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:var(--primary-soft);border:1px solid rgba(14,107,86,.2);border-radius:var(--radius-full);font-size:.75rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px">
        ⚡ Internal Application
      </div>
      <h1 style="font-size:clamp(1.5rem,4vw,2rem);letter-spacing:-.03em;margin-bottom:6px"><?= e($job['title']) ?></h1>
      <p style="color:var(--text-muted);font-size:1rem;font-weight:500">
        <?= e($job['company']) ?> <span style="margin:0 8px;color:var(--border-strong)">•</span> <?= e($job['location']) ?>
      </p>
    </header>

    <!-- Errors -->
    <?php if ($errors): ?>
    <div class="alert alert-danger" role="alert" style="margin-bottom:24px">
      <div>
        <strong style="display:block;margin-bottom:6px">Please fix the following:</strong>
        <ul style="padding-left:18px;display:flex;flex-direction:column;gap:4px">
          <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <?php endif; ?>

    <form class="card card-body reveal" method="post" enctype="multipart/form-data"
          style="display:flex;flex-direction:column;gap:22px"
          novalidate aria-label="Job application form">
      <?= csrf_field() ?>
      <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">

      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label" for="full_name">Full Name</label>
          <input class="form-input" type="text" id="full_name" name="full_name"
                 value="<?= e($form['full_name']) ?>" placeholder="Your full name" required autocomplete="name">
        </div>
        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input class="form-input" type="email" id="email" name="email"
                 value="<?= e($form['email']) ?>" placeholder="you@example.com" required autocomplete="email">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="phone">Phone Number <span class="optional">(Optional)</span></label>
        <input class="form-input" type="tel" id="phone" name="phone"
               value="<?= e($form['phone']) ?>" placeholder="+1 202 555 0100" autocomplete="tel">
      </div>

      <div class="form-group">
        <label class="form-label" for="resume">Resume / CV</label>
        <div class="file-input-wrapper">
          <input type="file" id="resume" name="resume" accept=".pdf,.doc,.docx" required aria-describedby="resume-hint">
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--text-light)" stroke-width="1.5" style="margin:0 auto 10px" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
          <p class="file-label" style="font-weight:600;color:var(--text);margin-bottom:4px">Click or drag to upload resume</p>
          <p id="resume-hint" class="form-hint">PDF, DOC, DOCX — max <?= (int)app_setting('app', 'max_upload_mb', 5) ?> MB</p>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="cover_letter">Cover Letter <span class="optional">(Optional)</span></label>
        <textarea class="form-textarea" id="cover_letter" name="cover_letter" rows="6"
                  placeholder="Introduce yourself and explain why you're a great fit for this role…"><?= e($form['cover_letter']) ?></textarea>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding-top:8px">
        <a href="<?= e(job_url($job)) ?>" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg">Submit Application →</button>
      </div>
    </form>

  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
