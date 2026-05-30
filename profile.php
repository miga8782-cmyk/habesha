<?php
// ============================================================
// Habesha Jobs – Job Seeker Profile
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('profile.php');

$page_title = 'My Profile';
$seeker = current_seeker();
$id     = (int)$seeker['id'];
$errors = [];

// Decode JSON fields
$work_exp   = json_decode($seeker['work_experience'] ?? '[]', true) ?: [];
$education  = json_decode($seeker['education']       ?? '[]', true) ?: [];
$port_links = json_decode($seeker['portfolio_links'] ?? '[]', true) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['_action'] ?? 'profile';

    // ── Language switch ─────────────────────────────────────
    if ($action === 'language') {
        set_lang($_POST['lang'] ?? 'en');
        flash('success', 'Language updated.');
        redirect_to('profile.php');
    }

    // ── Profile save ────────────────────────────────────────
    $data = [
        'name'         => trim($_POST['name']        ?? ''),
        'headline'     => trim($_POST['headline']    ?? ''),
        'bio'          => trim($_POST['bio']         ?? ''),
        'location'     => trim($_POST['location']    ?? ''),
        'phone'        => trim($_POST['phone']       ?? ''),
        'linkedin_url' => trim($_POST['linkedin_url']?? ''),
        'skills'       => trim($_POST['skills']      ?? ''),
        'language_pref'=> in_array($_POST['language_pref']??'en',['en','am']) ? $_POST['language_pref'] : 'en',
    ];

    if (mb_strlen($data['name']) < 2) $errors[] = 'Name is required.';

    // Work experience (JSON)
    $exp_titles = $_POST['exp_title'] ?? [];
    $exp_cos    = $_POST['exp_company'] ?? [];
    $exp_starts = $_POST['exp_start']   ?? [];
    $exp_ends   = $_POST['exp_end']     ?? [];
    $exp_descs  = $_POST['exp_desc']    ?? [];
    $work_exp   = [];
    foreach ($exp_titles as $i => $t) {
        if (trim($t)) {
            $work_exp[] = [
                'title'   => trim($t),
                'company' => trim($exp_cos[$i]    ?? ''),
                'start'   => trim($exp_starts[$i] ?? ''),
                'end'     => trim($exp_ends[$i]   ?? ''),
                'desc'    => trim($exp_descs[$i]  ?? ''),
            ];
        }
    }

    // Education (JSON)
    $edu_degrees = $_POST['edu_degree'] ?? [];
    $edu_insts   = $_POST['edu_inst']   ?? [];
    $edu_years   = $_POST['edu_year']   ?? [];
    $education   = [];
    foreach ($edu_degrees as $i => $d) {
        if (trim($d)) {
            $education[] = [
                'degree'      => trim($d),
                'institution' => trim($edu_insts[$i] ?? ''),
                'year'        => trim($edu_years[$i] ?? ''),
            ];
        }
    }

    // Portfolio links (JSON)
    $pl_titles = $_POST['pl_title'] ?? [];
    $pl_urls   = $_POST['pl_url']   ?? [];
    $pl_descs  = $_POST['pl_desc']  ?? [];
    $port_links = [];
    foreach ($pl_titles as $i => $t) {
        if (trim($t) && filter_var(trim($pl_urls[$i]??''), FILTER_VALIDATE_URL)) {
            $port_links[] = [
                'title' => trim($t),
                'url'   => trim($pl_urls[$i]),
                'desc'  => trim($pl_descs[$i] ?? ''),
            ];
        }
    }
    if (count($port_links) > 5) $port_links = array_slice($port_links, 0, 5);

    // ── File uploads ─────────────────────────────────────────
    $upload_dir = __DIR__ . '/uploads/profiles/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    $max_bytes  = (int)app_setting('app','max_upload_mb','10') * 1024 * 1024;

    // Photo
    $photo_path = $seeker['photo_path'];
    if (!empty($_FILES['photo']['tmp_name'])) {
        $f = $_FILES['photo'];
        if ($f['size'] > $max_bytes)                                    $errors[] = 'Photo must be under ' . app_setting('app','max_upload_mb','10') . 'MB.';
        elseif (!in_array($f['type'], ['image/jpeg','image/png','image/webp','image/gif'])) $errors[] = 'Photo must be JPEG, PNG, WebP or GIF.';
        else {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $fn  = 'photo_' . $id . '_' . time() . '.' . strtolower($ext);
            if (move_uploaded_file($f['tmp_name'], $upload_dir . $fn)) $photo_path = 'uploads/profiles/' . $fn;
            else $errors[] = 'Photo upload failed.';
        }
    }

    // Resume
    $resume_path = $seeker['resume_path'];
    $resume_name = $seeker['resume_name'];
    if (!empty($_FILES['resume']['tmp_name'])) {
        $f = $_FILES['resume'];
        $allowed_mime = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if ($f['size'] > $max_bytes)                $errors[] = 'Resume must be under ' . app_setting('app','max_upload_mb','10') . 'MB.';
        elseif (!in_array($f['type'], $allowed_mime)) $errors[] = 'Resume must be PDF, DOC, or DOCX.';
        else {
            $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
            $fn  = 'resume_' . $id . '_' . time() . '.' . strtolower($ext);
            if (move_uploaded_file($f['tmp_name'], $upload_dir . $fn)) {
                $resume_path = 'uploads/profiles/' . $fn;
                $resume_name = $f['name'];
            } else { $errors[] = 'Resume upload failed.'; }
        }
    }

    // Video (MP4, max 50MB)
    $video_path = $seeker['video_path'];
    if (!empty($_FILES['video']['tmp_name'])) {
        $f = $_FILES['video'];
        if ($f['size'] > 50 * 1024 * 1024)         $errors[] = 'Intro video must be under 50MB.';
        elseif ($f['type'] !== 'video/mp4')         $errors[] = 'Intro video must be an MP4 file.';
        else {
            $fn = 'video_' . $id . '_' . time() . '.mp4';
            if (move_uploaded_file($f['tmp_name'], $upload_dir . $fn)) $video_path = 'uploads/profiles/' . $fn;
            else $errors[] = 'Video upload failed.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare("UPDATE job_seekers SET
                name=:n, headline=:h, bio=:b, location=:l, phone=:p,
                linkedin_url=:li, skills=:sk, language_pref=:lang,
                photo_path=:ph, resume_path=:rp, resume_name=:rn,
                video_path=:vp, work_experience=:we, education=:ed,
                portfolio_links=:pl
                WHERE id=:id");
            $stmt->execute([
                'n'  => $data['name'],              'h'  => $data['headline'] ?: null,
                'b'  => $data['bio'] ?: null,        'l'  => $data['location'] ?: null,
                'p'  => $data['phone'] ?: null,      'li' => $data['linkedin_url'] ?: null,
                'sk' => $data['skills'] ?: null,     'lang'=> $data['language_pref'],
                'ph' => $photo_path,                 'rp' => $resume_path,
                'rn' => $resume_name,                'vp' => $video_path,
                'we' => json_encode($work_exp),      'ed' => json_encode($education),
                'pl' => json_encode($port_links),    'id' => $id,
            ]);
            set_lang($data['language_pref']);
            flash('success', 'Profile updated successfully.');
            redirect_to('profile.php');
        } catch (Throwable $ex) {
            $errors[] = 'Failed to save profile. Please try again.';
            error_log('profile.php save error: ' . $ex->getMessage());
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content">
    <header class="portal-header">
      <h1>My Profile</h1>
    </header>

    <?php flash_render(); ?>
    <?php if ($errors): ?>
      <div class="flash flash-error"><?php foreach ($errors as $e): ?><p><?= e($e) ?></p><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" action="profile.php" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="_action" value="profile">

      <!-- Basic Info -->
      <div class="form-card">
        <h2 class="form-card-title">Basic Information</h2>
        <div class="form-row">
          <div class="form-group form-group--photo">
            <label>Profile Photo</label>
            <?php if ($seeker['photo_path']): ?>
              <img src="<?= e($seeker['photo_path']) ?>" alt="Profile photo" class="profile-photo-preview">
            <?php endif; ?>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <small>JPEG, PNG or WebP, max <?= app_setting('app','max_upload_mb','10') ?>MB</small>
          </div>
          <div class="form-group-col">
            <div class="form-group">
              <label for="name">Full Name *</label>
              <input type="text" id="name" name="name" value="<?= e($seeker['name']) ?>" required>
            </div>
            <div class="form-group">
              <label for="headline">Professional Headline</label>
              <input type="text" id="headline" name="headline"
                     value="<?= e($seeker['headline'] ?? '') ?>"
                     placeholder="e.g. Senior Software Engineer | Open to Remote">
            </div>
          </div>
        </div>
        <div class="form-group">
          <label for="bio">Bio / Summary</label>
          <textarea id="bio" name="bio" rows="4" placeholder="A short professional summary..."><?= e($seeker['bio'] ?? '') ?></textarea>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="<?= e($seeker['location'] ?? '') ?>" placeholder="City, Country">
          </div>
          <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" value="<?= e($seeker['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label for="linkedin_url">LinkedIn URL</label>
            <input type="url" id="linkedin_url" name="linkedin_url" value="<?= e($seeker['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/...">
          </div>
          <div class="form-group">
            <label for="skills">Skills</label>
            <input type="text" id="skills" name="skills" value="<?= e($seeker['skills'] ?? '') ?>" placeholder="PHP, Python, Project Management, …">
            <small>Comma-separated</small>
          </div>
        </div>
        <div class="form-group">
          <label for="language_pref">Language Preference</label>
          <select id="language_pref" name="language_pref">
            <option value="en" <?= ($seeker['language_pref']??'en')==='en'?'selected':'' ?>>English</option>
            <option value="am" <?= ($seeker['language_pref']??'en')==='am'?'selected':'' ?>>አማርኛ (Amharic)</option>
          </select>
        </div>
      </div>

      <!-- Resume & Video -->
      <div class="form-card">
        <h2 class="form-card-title">Resume &amp; Portfolio Media</h2>
        <div class="form-group">
          <label>Resume / CV (PDF, DOC, DOCX)</label>
          <?php if ($seeker['resume_path']): ?>
            <p class="file-current">Current: <a href="<?= e($seeker['resume_path']) ?>" target="_blank"><?= e($seeker['resume_name'] ?? 'resume') ?></a></p>
          <?php endif; ?>
          <input type="file" name="resume" accept=".pdf,.doc,.docx,application/pdf,application/msword">
        </div>
        <div class="form-group">
          <label>Intro Video (MP4, max 60s, 50MB)</label>
          <?php if ($seeker['video_path']): ?>
            <video src="<?= e($seeker['video_path']) ?>" controls class="profile-video-preview"></video>
          <?php endif; ?>
          <input type="file" name="video" accept="video/mp4">
        </div>

        <!-- Portfolio links -->
        <label class="form-label-section">Portfolio Links (up to 5)</label>
        <div id="portfolio-links-list">
          <?php
          $port_links_display = count($port_links) ? $port_links : [['title'=>'','url'=>'','desc'=>'']];
          foreach ($port_links_display as $pl):
          ?>
            <div class="portfolio-link-row">
              <input type="text"  name="pl_title[]" value="<?= e($pl['title']) ?>" placeholder="Title">
              <input type="url"   name="pl_url[]"   value="<?= e($pl['url'])   ?>" placeholder="https://...">
              <input type="text"  name="pl_desc[]"  value="<?= e($pl['desc'])  ?>" placeholder="Short description">
            </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-sm btn-ghost" id="add-portfolio-link">+ Add Link</button>
      </div>

      <!-- Work Experience -->
      <div class="form-card">
        <h2 class="form-card-title">Work Experience</h2>
        <div id="experience-list">
          <?php
          $exp_display = count($work_exp) ? $work_exp : [['title'=>'','company'=>'','start'=>'','end'=>'','desc'=>'']];
          foreach ($exp_display as $exp):
          ?>
            <div class="experience-entry">
              <div class="form-row-2">
                <div class="form-group">
                  <label>Job Title</label>
                  <input type="text" name="exp_title[]"   value="<?= e($exp['title']  ) ?>" placeholder="Software Engineer">
                </div>
                <div class="form-group">
                  <label>Company</label>
                  <input type="text" name="exp_company[]" value="<?= e($exp['company']) ?>" placeholder="Acme Corp">
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-group">
                  <label>Start Date</label>
                  <input type="month" name="exp_start[]"  value="<?= e($exp['start']  ) ?>">
                </div>
                <div class="form-group">
                  <label>End Date</label>
                  <input type="month" name="exp_end[]"    value="<?= e($exp['end']    ) ?>">
                  <small>Leave blank if current</small>
                </div>
              </div>
              <div class="form-group">
                <label>Description</label>
                <textarea name="exp_desc[]" rows="3" placeholder="Key responsibilities and achievements..."><?= e($exp['desc']) ?></textarea>
              </div>
              <button type="button" class="btn btn-sm btn-danger entry-remove">Remove</button>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-sm btn-ghost" id="add-experience">+ Add Experience</button>
      </div>

      <!-- Education -->
      <div class="form-card">
        <h2 class="form-card-title">Education</h2>
        <div id="education-list">
          <?php
          $edu_display = count($education) ? $education : [['degree'=>'','institution'=>'','year'=>'']];
          foreach ($edu_display as $edu):
          ?>
            <div class="education-entry">
              <div class="form-row-3">
                <div class="form-group">
                  <label>Degree</label>
                  <input type="text" name="edu_degree[]"  value="<?= e($edu['degree']     ) ?>" placeholder="B.Sc. Computer Science">
                </div>
                <div class="form-group">
                  <label>Institution</label>
                  <input type="text" name="edu_inst[]"    value="<?= e($edu['institution']) ?>" placeholder="Addis Ababa University">
                </div>
                <div class="form-group">
                  <label>Year</label>
                  <input type="number" name="edu_year[]"  value="<?= e($edu['year']        ) ?>" min="1960" max="2030" placeholder="2022">
                </div>
              </div>
              <button type="button" class="btn btn-sm btn-danger entry-remove">Remove</button>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="button" class="btn btn-sm btn-ghost" id="add-education">+ Add Education</button>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Profile</button>
        <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>

    <!-- GDPR section -->
    <div class="form-card form-card--danger">
      <h2 class="form-card-title">Data &amp; Privacy</h2>
      <div class="gdpr-actions">
        <a href="export-data.php" class="btn btn-ghost"><?= __t('gdpr.export') ?></a>
        <a href="delete-account.php" class="btn btn-danger"><?= __t('gdpr.delete') ?></a>
      </div>
    </div>
  </div>
</main>

<template id="tpl-exp">
  <div class="experience-entry">
    <div class="form-row-2">
      <div class="form-group"><label>Job Title</label><input type="text" name="exp_title[]" placeholder="Software Engineer"></div>
      <div class="form-group"><label>Company</label><input type="text" name="exp_company[]" placeholder="Acme Corp"></div>
    </div>
    <div class="form-row-2">
      <div class="form-group"><label>Start Date</label><input type="month" name="exp_start[]"></div>
      <div class="form-group"><label>End Date</label><input type="month" name="exp_end[]"><small>Leave blank if current</small></div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="exp_desc[]" rows="3"></textarea></div>
    <button type="button" class="btn btn-sm btn-danger entry-remove">Remove</button>
  </div>
</template>

<template id="tpl-edu">
  <div class="education-entry">
    <div class="form-row-3">
      <div class="form-group"><label>Degree</label><input type="text" name="edu_degree[]" placeholder="B.Sc. Computer Science"></div>
      <div class="form-group"><label>Institution</label><input type="text" name="edu_inst[]" placeholder="University"></div>
      <div class="form-group"><label>Year</label><input type="number" name="edu_year[]" min="1960" max="2030" placeholder="2022"></div>
    </div>
    <button type="button" class="btn btn-sm btn-danger entry-remove">Remove</button>
  </div>
</template>

<template id="tpl-pl">
  <div class="portfolio-link-row">
    <input type="text" name="pl_title[]" placeholder="Title">
    <input type="url"  name="pl_url[]"   placeholder="https://...">
    <input type="text" name="pl_desc[]"  placeholder="Short description">
  </div>
</template>

<script>
function addEntry(btnId, listId, tplId) {
  document.getElementById(btnId)?.addEventListener('click', () => {
    const t = document.getElementById(tplId);
    document.getElementById(listId).appendChild(t.content.cloneNode(true));
  });
}
addEntry('add-experience','experience-list','tpl-exp');
addEntry('add-education','education-list','tpl-edu');
addEntry('add-portfolio-link','portfolio-links-list','tpl-pl');

document.addEventListener('click', e => {
  if (e.target.classList.contains('entry-remove')) {
    e.target.closest('[class$="-entry"],[class$="-row"]')?.remove();
  }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
