<?php
// ============================================================
// Job Seeker – Resume Builder
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('resume-builder.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];
$errors = [];

// Load sections (JSON stored in profile fields)
$work_exp  = json_decode($seeker['work_experience']  ?? '[]', true) ?: [];
$education = json_decode($seeker['education']        ?? '[]', true) ?: [];
$skills    = array_filter(array_map('trim', explode(',', $seeker['skills'] ?? '')));

$page_title = 'Resume Builder';

// Handle POST saves
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $section = $_POST['section'] ?? '';

    if ($section === 'basics') {
        $headline  = trim($_POST['headline']  ?? '');
        $bio       = trim($_POST['bio']       ?? '');
        $location  = trim($_POST['location']  ?? '');
        $phone     = trim($_POST['phone']     ?? '');
        $linkedin  = trim($_POST['linkedin']  ?? '');
        $github    = trim($_POST['github']    ?? '');
        $portfolio = trim($_POST['portfolio'] ?? '');
        try {
            db()->prepare("UPDATE job_seekers SET headline=:h, bio=:b, location=:l, phone=:p,
                linkedin_url=:li, github_url=:gi, portfolio_url=:po WHERE id=:id")
               ->execute(['h'=>$headline,'b'=>$bio,'l'=>$location,'p'=>$phone,
                          'li'=>$linkedin,'gi'=>$github,'po'=>$portfolio,'id'=>$id]);
            flash('success', 'Basic info saved.');
        } catch (Throwable $ex) {
            flash('error', 'Could not save basic info.');
            error_log('resume-builder basics: ' . $ex->getMessage());
        }
    }

    if ($section === 'skills') {
        $skill_str = implode(', ', array_unique(array_filter(array_map('trim', explode(',', $_POST['skills'] ?? '')))));
        db()->prepare("UPDATE job_seekers SET skills=:s WHERE id=:id")->execute(['s'=>$skill_str,'id'=>$id]);
        flash('success', 'Skills saved.');
    }

    if ($section === 'experience') {
        $exps = [];
        $titles   = (array)($_POST['exp_title']   ?? []);
        $comps    = (array)($_POST['exp_company']  ?? []);
        $starts   = (array)($_POST['exp_start']    ?? []);
        $ends     = (array)($_POST['exp_end']      ?? []);
        $current  = (array)($_POST['exp_current']  ?? []);
        $descs    = (array)($_POST['exp_desc']     ?? []);
        foreach ($titles as $i => $title) {
            if (!trim($title)) continue;
            $exps[] = [
                'title'     => trim($title),
                'company'   => trim($comps[$i] ?? ''),
                'start'     => trim($starts[$i] ?? ''),
                'end'       => !empty($current[$i]) ? 'Present' : trim($ends[$i] ?? ''),
                'current'   => !empty($current[$i]),
                'desc'      => trim($descs[$i] ?? ''),
            ];
        }
        db()->prepare("UPDATE job_seekers SET work_experience=:w WHERE id=:id")
           ->execute(['w'=>json_encode($exps),'id'=>$id]);
        $work_exp = $exps;
        flash('success', 'Work experience saved.');
    }

    if ($section === 'education') {
        $edus = [];
        $degrees  = (array)($_POST['edu_degree']     ?? []);
        $schools  = (array)($_POST['edu_school']     ?? []);
        $fields   = (array)($_POST['edu_field']      ?? []);
        $starts   = (array)($_POST['edu_start']      ?? []);
        $ends     = (array)($_POST['edu_end']        ?? []);
        $gpa      = (array)($_POST['edu_gpa']        ?? []);
        foreach ($degrees as $i => $degree) {
            if (!trim($degree)) continue;
            $edus[] = [
                'degree' => trim($degree),
                'school' => trim($schools[$i] ?? ''),
                'field'  => trim($fields[$i]  ?? ''),
                'start'  => trim($starts[$i]  ?? ''),
                'end'    => trim($ends[$i]    ?? ''),
                'gpa'    => trim($gpa[$i]     ?? ''),
            ];
        }
        db()->prepare("UPDATE job_seekers SET education=:e WHERE id=:id")
           ->execute(['e'=>json_encode($edus),'id'=>$id]);
        $education = $edus;
        flash('success', 'Education saved.');
    }

    if ($section === 'resume_upload') {
        $file = $_FILES['resume'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf','doc','docx'])) {
                flash('error', 'Only PDF, DOC, DOCX files allowed.');
            } elseif ($file['size'] > 10 * 1024 * 1024) {
                flash('error', 'File too large. Max 10 MB.');
            } else {
                $upload_dir = resume_upload_dir() . '/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $filename = 'resume_' . $id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                    db()->prepare("UPDATE job_seekers SET resume_path=:r WHERE id=:id")
                       ->execute(['r' => 'resumes/' . $filename, 'id' => $id]);
                    flash('success', 'Resume uploaded successfully.');
                    $seeker['resume_path'] = 'resumes/' . $filename;
                } else {
                    flash('error', 'Upload failed. Please try again.');
                }
            }
        }
    }

    // Reload seeker
    $stmt = db()->prepare("SELECT * FROM job_seekers WHERE id=:id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $seeker = $stmt->fetch();
    redirect_to('resume-builder.php');
}

$completeness = profile_completeness($seeker);
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>
  <div class="portal-content">
    <header class="portal-header">
      <h1>Resume Builder</h1>
      <?php if ($seeker['resume_path']): ?>
        <a href="<?= e(app_url('uploads/' . $seeker['resume_path'])) ?>" target="_blank" class="btn btn-ghost btn-sm">
          <i data-lucide="download" width="14"></i> Download Current Resume
        </a>
      <?php endif; ?>
    </header>

    <?php flash_render(); ?>

    <!-- Completeness -->
    <div class="completeness-bar-card">
      <div class="completeness-info-row">
        <span>Profile Completeness</span>
        <strong><?= $completeness ?>%</strong>
      </div>
      <div class="completeness-bar-wrap"><div class="completeness-bar" style="width:<?= $completeness ?>%"></div></div>
      <?php if ($completeness < 100): ?>
        <p class="completeness-tip">Complete your profile to get noticed by top employers.</p>
      <?php endif; ?>
    </div>

    <!-- Tabs -->
    <div class="resume-tabs" id="resume-tabs">
      <button class="rtab rtab--active" onclick="showTab('basics',this)">Basics</button>
      <button class="rtab" onclick="showTab('skills',this)">Skills</button>
      <button class="rtab" onclick="showTab('experience',this)">Experience</button>
      <button class="rtab" onclick="showTab('education',this)">Education</button>
      <button class="rtab" onclick="showTab('upload',this)">Upload CV</button>
    </div>

    <!-- BASICS -->
    <div class="resume-section" id="tab-basics">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="basics">
        <div class="form-card">
          <h2 class="form-card-title">Basic Information</h2>
          <div class="form-row-2">
            <div class="form-group">
              <label>Professional Headline</label>
              <input type="text" name="headline" value="<?= e($seeker['headline'] ?? '') ?>"
                     placeholder="e.g. Senior Software Engineer with 5+ years experience">
            </div>
            <div class="form-group">
              <label>Location</label>
              <input type="text" name="location" value="<?= e($seeker['location'] ?? '') ?>"
                     placeholder="City, Country">
            </div>
          </div>
          <div class="form-group">
            <label>Professional Bio</label>
            <textarea name="bio" rows="4" placeholder="Describe your professional background, strengths, and career goals…"><?= e($seeker['bio'] ?? '') ?></textarea>
          </div>
          <div class="form-row-2">
            <div class="form-group">
              <label>Phone Number</label>
              <input type="tel" name="phone" value="<?= e($seeker['phone'] ?? '') ?>" placeholder="+1 555 000 0000">
            </div>
          </div>
          <div class="form-row-3">
            <div class="form-group">
              <label>LinkedIn URL</label>
              <input type="url" name="linkedin" value="<?= e($seeker['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/…">
            </div>
            <div class="form-group">
              <label>GitHub URL</label>
              <input type="url" name="github" value="<?= e($seeker['github_url'] ?? '') ?>" placeholder="https://github.com/…">
            </div>
            <div class="form-group">
              <label>Portfolio URL</label>
              <input type="url" name="portfolio" value="<?= e($seeker['portfolio_url'] ?? '') ?>" placeholder="https://yoursite.com">
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Save Basics</button>
        </div>
      </form>
    </div>

    <!-- SKILLS -->
    <div class="resume-section" id="tab-skills" style="display:none">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="skills">
        <div class="form-card">
          <h2 class="form-card-title">Skills</h2>
          <p class="form-hint">Enter skills separated by commas. e.g. Python, React, Project Management, AWS</p>
          <div class="form-group">
            <textarea name="skills" rows="4" id="skills-input" placeholder="Python, JavaScript, React, AWS, Project Management…"><?= e(implode(', ', $skills)) ?></textarea>
          </div>
          <!-- Tag preview -->
          <div class="skills-preview" id="skills-preview">
            <?php foreach ($skills as $sk): ?>
              <span class="skill-chip"><?= e($sk) ?></span>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:12px">Save Skills</button>
        </div>
      </form>
    </div>

    <!-- EXPERIENCE -->
    <div class="resume-section" id="tab-experience" style="display:none">
      <form method="post" id="exp-form">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="experience">
        <div class="form-card">
          <div class="form-card-title-row">
            <h2 class="form-card-title">Work Experience</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="addExpRow()">+ Add</button>
          </div>
          <div id="exp-list">
            <?php if (empty($work_exp)): ?>
              <p class="text-muted" id="exp-empty">No experience added yet. Click "+ Add" to begin.</p>
            <?php endif; ?>
            <?php foreach ($work_exp as $i => $exp): ?>
              <div class="exp-row" data-index="<?= $i ?>">
                <?= renderExpRow($i, $exp) ?>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($work_exp)): ?>
            <button type="submit" class="btn btn-primary" style="margin-top:16px">Save Experience</button>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- EDUCATION -->
    <div class="resume-section" id="tab-education" style="display:none">
      <form method="post" id="edu-form">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="education">
        <div class="form-card">
          <div class="form-card-title-row">
            <h2 class="form-card-title">Education</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="addEduRow()">+ Add</button>
          </div>
          <div id="edu-list">
            <?php if (empty($education)): ?>
              <p class="text-muted" id="edu-empty">No education added yet. Click "+ Add" to begin.</p>
            <?php endif; ?>
            <?php foreach ($education as $i => $edu): ?>
              <div class="edu-row"><?= renderEduRow($i, $edu) ?></div>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($education)): ?>
            <button type="submit" class="btn btn-primary" style="margin-top:16px">Save Education</button>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <!-- UPLOAD -->
    <div class="resume-section" id="tab-upload" style="display:none">
      <div class="form-card">
        <h2 class="form-card-title">Upload Your CV / Resume</h2>
        <p class="form-hint">PDF, DOC, or DOCX only. Max 10 MB. Your uploaded file will be visible to employers when you apply.</p>
        <?php if ($seeker['resume_path']): ?>
          <div class="current-resume-box">
            <i data-lucide="file-text" width="20"></i>
            <span>Current file: <?= e(basename($seeker['resume_path'])) ?></span>
            <a href="<?= e(app_url('uploads/' . $seeker['resume_path'])) ?>" target="_blank" class="btn btn-xs btn-ghost">Preview</a>
          </div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="section" value="resume_upload">
          <div class="upload-drop-zone" id="drop-zone">
            <i data-lucide="upload-cloud" width="36" style="color:var(--primary)"></i>
            <p>Drag &amp; drop your CV here, or</p>
            <label for="resume-file" class="btn btn-primary">Choose File</label>
            <input type="file" id="resume-file" name="resume" accept=".pdf,.doc,.docx" style="display:none" onchange="updateFileName(this)">
            <p id="file-name-display" class="text-muted" style="font-size:0.85em;margin-top:8px"></p>
          </div>
          <button type="submit" class="btn btn-primary" style="margin-top:12px">Upload CV</button>
        </form>
      </div>
    </div>
  </div>
</main>

<?php
function renderExpRow(int $i, array $exp = []): string {
    $title   = htmlspecialchars($exp['title']   ?? '', ENT_QUOTES, 'UTF-8');
    $company = htmlspecialchars($exp['company'] ?? '', ENT_QUOTES, 'UTF-8');
    $start   = htmlspecialchars($exp['start']   ?? '', ENT_QUOTES, 'UTF-8');
    $end     = ($exp['end'] ?? '') === 'Present' ? '' : htmlspecialchars($exp['end'] ?? '', ENT_QUOTES, 'UTF-8');
    $current = !empty($exp['current']) ? 'checked' : '';
    $desc    = htmlspecialchars($exp['desc']    ?? '', ENT_QUOTES, 'UTF-8');
    return "
    <div class='exp-entry'>
      <div class='form-row-2'>
        <div class='form-group'><label>Job Title *</label><input type='text' name='exp_title[]' value='$title' placeholder='Senior Engineer' required></div>
        <div class='form-group'><label>Company *</label><input type='text' name='exp_company[]' value='$company' placeholder='Acme Corp' required></div>
      </div>
      <div class='form-row-3'>
        <div class='form-group'><label>Start</label><input type='month' name='exp_start[]' value='$start'></div>
        <div class='form-group'><label>End</label><input type='month' name='exp_end[]' value='$end' id='exp-end-$i'></div>
        <div class='form-group form-group--check'><label><input type='checkbox' name='exp_current[$i]' value='1' $current onchange='toggleCurrent(this, \"exp-end-$i\")'> Currently working here</label></div>
      </div>
      <div class='form-group'><label>Description</label><textarea name='exp_desc[]' rows='3' placeholder='Key responsibilities and achievements…'>$desc</textarea></div>
      <button type='button' class='btn btn-ghost btn-xs btn-danger' onclick='this.closest(\".exp-entry\").remove()'>Remove</button>
    </div>
    <hr style='margin:16px 0;opacity:0.2'>";
}

function renderEduRow(int $i, array $edu = []): string {
    $degree = htmlspecialchars($edu['degree'] ?? '', ENT_QUOTES, 'UTF-8');
    $school = htmlspecialchars($edu['school'] ?? '', ENT_QUOTES, 'UTF-8');
    $field  = htmlspecialchars($edu['field']  ?? '', ENT_QUOTES, 'UTF-8');
    $start  = htmlspecialchars($edu['start']  ?? '', ENT_QUOTES, 'UTF-8');
    $end    = htmlspecialchars($edu['end']    ?? '', ENT_QUOTES, 'UTF-8');
    $gpa    = htmlspecialchars($edu['gpa']    ?? '', ENT_QUOTES, 'UTF-8');
    return "
    <div class='edu-entry'>
      <div class='form-row-2'>
        <div class='form-group'><label>Degree *</label><input type='text' name='edu_degree[]' value='$degree' placeholder='Bachelor of Science' required></div>
        <div class='form-group'><label>School *</label><input type='text' name='edu_school[]' value='$school' placeholder='Addis Ababa University' required></div>
      </div>
      <div class='form-row-3'>
        <div class='form-group'><label>Field of Study</label><input type='text' name='edu_field[]' value='$field' placeholder='Computer Science'></div>
        <div class='form-group'><label>Start Year</label><input type='number' name='edu_start[]' value='$start' placeholder='2018' min='1970' max='2030'></div>
        <div class='form-group'><label>End Year</label><input type='number' name='edu_end[]' value='$end' placeholder='2022' min='1970' max='2030'></div>
      </div>
      <div class='form-row-2'>
        <div class='form-group'><label>GPA (optional)</label><input type='text' name='edu_gpa[]' value='$gpa' placeholder='3.8 / 4.0'></div>
      </div>
      <button type='button' class='btn btn-ghost btn-xs btn-danger' onclick='this.closest(\".edu-entry\").remove()'>Remove</button>
    </div>
    <hr style='margin:16px 0;opacity:0.2'>";
}
?>

<script>
let expCount = <?= count($work_exp) ?>;
let eduCount = <?= count($education) ?>;

function showTab(name, btn) {
  document.querySelectorAll('.resume-section').forEach(s => s.style.display = 'none');
  document.querySelectorAll('.rtab').forEach(b => b.classList.remove('rtab--active'));
  document.getElementById('tab-' + name).style.display = 'block';
  btn.classList.add('rtab--active');
}

function addExpRow() {
  const empty = document.getElementById('exp-empty');
  if (empty) empty.remove();
  const div = document.createElement('div');
  div.className = 'exp-row';
  div.innerHTML = <?= json_encode(renderExpRow(0)) ?>.replace(/exp-end-0/g, 'exp-end-' + expCount);
  document.getElementById('exp-list').appendChild(div);
  expCount++;
  // show save button
  let btn = document.querySelector('#exp-form .btn-primary');
  if (!btn) {
    const b = document.createElement('button');
    b.type = 'submit'; b.className = 'btn btn-primary'; b.style.marginTop = '16px';
    b.textContent = 'Save Experience';
    document.querySelector('#exp-form .form-card').appendChild(b);
  }
}

function addEduRow() {
  const empty = document.getElementById('edu-empty');
  if (empty) empty.remove();
  const div = document.createElement('div');
  div.className = 'edu-row';
  div.innerHTML = <?= json_encode(renderEduRow(0)) ?>;
  document.getElementById('edu-list').appendChild(div);
  eduCount++;
  let btn = document.querySelector('#edu-form .btn-primary');
  if (!btn) {
    const b = document.createElement('button');
    b.type = 'submit'; b.className = 'btn btn-primary'; b.style.marginTop = '16px';
    b.textContent = 'Save Education';
    document.querySelector('#edu-form .form-card').appendChild(b);
  }
}

function toggleCurrent(cb, endId) {
  const el = document.getElementById(endId);
  if (el) el.disabled = cb.checked;
}

// Skills live preview
const skillsInput = document.getElementById('skills-input');
if (skillsInput) {
  skillsInput.addEventListener('input', () => {
    const preview = document.getElementById('skills-preview');
    const skills  = skillsInput.value.split(',').map(s => s.trim()).filter(Boolean);
    preview.innerHTML = skills.map(s => `<span class="skill-chip">${s}</span>`).join('');
  });
}

// Upload drop zone
function updateFileName(input) {
  const display = document.getElementById('file-name-display');
  if (input.files[0]) display.textContent = '📄 ' + input.files[0].name;
}

const dropZone = document.getElementById('drop-zone');
if (dropZone) {
  dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drop-zone--over'); });
  dropZone.addEventListener('dragleave', ()  => dropZone.classList.remove('drop-zone--over'));
  dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drop-zone--over');
    const file = e.dataTransfer.files[0];
    if (file) {
      document.getElementById('resume-file').files = e.dataTransfer.files;
      updateFileName(document.getElementById('resume-file'));
    }
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
