<?php
// ============================================================
// Habesha Jobs – Job Seeker Notification & Alert Settings
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('notification-settings.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];
$errors = [];

$page_title = 'Notification Settings';

// ── Handle form save (POST first, before loading prefs) ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'alert_new_jobs' => isset($_POST['alert_new_jobs']) ? 1 : 0,
        'alert_status'   => isset($_POST['alert_status'])   ? 1 : 0,
        'alert_messages' => isset($_POST['alert_messages']) ? 1 : 0,
        'alert_digest'   => isset($_POST['alert_digest'])   ? 1 : 0,
        'digest_freq'    => in_array($_POST['digest_freq'] ?? '', ['daily','weekly']) ? $_POST['digest_freq'] : 'weekly',
        'keywords'       => mb_substr(trim($_POST['keywords'] ?? ''), 0, 255) ?: null,
        'category_id'    => (int)($_POST['category_id'] ?? 0) ?: null,
        'location'       => mb_substr(trim($_POST['location'] ?? ''), 0, 160) ?: null,
    ];
    try {
        $exists = db()->prepare("SELECT id FROM seeker_notif_prefs WHERE job_seeker_id=:id LIMIT 1");
        $exists->execute(['id' => $id]);
        if ($exists->fetchColumn()) {
            db()->prepare("UPDATE seeker_notif_prefs SET
                    alert_new_jobs=:anj, alert_status=:as, alert_messages=:am,
                    alert_digest=:ad, digest_freq=:df,
                    keywords=:kw, category_id=:cat, location=:loc
                WHERE job_seeker_id=:id")->execute([
                    'id'=>$id,'anj'=>$data['alert_new_jobs'],'as'=>$data['alert_status'],
                    'am'=>$data['alert_messages'],'ad'=>$data['alert_digest'],
                    'df'=>$data['digest_freq'],'kw'=>$data['keywords'],
                    'cat'=>$data['category_id'],'loc'=>$data['location'],
                ]);
        } else {
            db()->prepare("INSERT INTO seeker_notif_prefs
                    (job_seeker_id,alert_new_jobs,alert_status,alert_messages,
                     alert_digest,digest_freq,keywords,category_id,location)
                VALUES (:id,:anj,:as,:am,:ad,:df,:kw,:cat,:loc)")->execute([
                    'id'=>$id,'anj'=>$data['alert_new_jobs'],'as'=>$data['alert_status'],
                    'am'=>$data['alert_messages'],'ad'=>$data['alert_digest'],
                    'df'=>$data['digest_freq'],'kw'=>$data['keywords'],
                    'cat'=>$data['category_id'],'loc'=>$data['location'],
                ]);
        }
        flash('success', 'Notification preferences saved.');
    } catch (Throwable $ex) {
        flash('error', 'Could not save preferences. Please try again.');
        error_log('notification-settings save error: ' . $ex->getMessage());
    }
    redirect_to('notification-settings.php');
}

// ── Load or initialise prefs ──────────────────────────────
$prefs = [
    'alert_new_jobs' => 1, 'alert_status' => 1, 'alert_messages' => 1,
    'alert_digest'   => 1, 'digest_freq'  => 'weekly',
    'keywords'       => '', 'category_id' => null, 'location' => '',
];
$categories = [];
try {
    $stmt = db()->prepare("SELECT * FROM seeker_notif_prefs WHERE job_seeker_id=:id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if ($row) $prefs = $row;
    $categories = all_categories();
} catch (Throwable $ex) {
    flash('error', 'Could not load preferences. Please try again.');
    error_log('notification-settings.php load error: ' . $ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <main class="portal-content" id="main-content">
    <div class="portal-header">
      <h1>Notification Settings</h1>
      <p class="portal-subtitle">Choose which alerts you receive and configure your job digest.</p>
    </div>

    <?php flash_render(); ?>

    <form method="post" action="notification-settings.php" novalidate>
      <?= csrf_field() ?>

      <!-- ── Notification Toggles ──────────────────────────── -->
      <div class="settings-card">
        <h2 class="settings-section-title">Alert Preferences</h2>

        <div class="settings-toggle-row">
          <div class="settings-toggle-info">
            <span class="settings-toggle-label">New Job Matches</span>
            <span class="settings-toggle-desc">Get notified when a new job matching your preferences is posted.</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" name="alert_new_jobs" value="1" <?= $prefs['alert_new_jobs'] ? 'checked' : '' ?>>
            <span class="toggle-slider"></span>
          </label>
        </div>

        <div class="settings-toggle-row">
          <div class="settings-toggle-info">
            <span class="settings-toggle-label">Application Status Updates</span>
            <span class="settings-toggle-desc">Be informed when an employer reviews, shortlists, or changes your application status.</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" name="alert_status" value="1" <?= $prefs['alert_status'] ? 'checked' : '' ?>>
            <span class="toggle-slider"></span>
          </label>
        </div>

        <div class="settings-toggle-row">
          <div class="settings-toggle-info">
            <span class="settings-toggle-label">New Messages</span>
            <span class="settings-toggle-desc">Receive alerts when an employer sends you a message.</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" name="alert_messages" value="1" <?= $prefs['alert_messages'] ? 'checked' : '' ?>>
            <span class="toggle-slider"></span>
          </label>
        </div>

        <div class="settings-toggle-row">
          <div class="settings-toggle-info">
            <span class="settings-toggle-label">Job Digest Emails</span>
            <span class="settings-toggle-desc">Receive a periodic email digest of new jobs matching your criteria.</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" name="alert_digest" value="1" id="toggle-digest" <?= $prefs['alert_digest'] ? 'checked' : '' ?>>
            <span class="toggle-slider"></span>
          </label>
        </div>
      </div>

      <!-- ── Digest Frequency ──────────────────────────────── -->
      <div class="settings-card" id="digest-options" <?= $prefs['alert_digest'] ? '' : 'style="display:none"' ?>>
        <h2 class="settings-section-title">Job Digest Frequency</h2>
        <div class="radio-group">
          <label class="radio-option <?= $prefs['digest_freq'] === 'daily' ? 'radio-option--active' : '' ?>">
            <input type="radio" name="digest_freq" value="daily" <?= $prefs['digest_freq'] === 'daily' ? 'checked' : '' ?>>
            <div>
              <span class="radio-label">Daily</span>
              <span class="radio-desc">Get a digest every morning with the latest matching jobs.</span>
            </div>
          </label>
          <label class="radio-option <?= $prefs['digest_freq'] === 'weekly' ? 'radio-option--active' : '' ?>">
            <input type="radio" name="digest_freq" value="weekly" <?= $prefs['digest_freq'] === 'weekly' ? 'checked' : '' ?>>
            <div>
              <span class="radio-label">Weekly</span>
              <span class="radio-desc">Receive a weekly roundup every Monday.</span>
            </div>
          </label>
        </div>
      </div>

      <!-- ── Job Match Criteria ────────────────────────────── -->
      <div class="settings-card">
        <h2 class="settings-section-title">Job Match Criteria</h2>
        <p class="settings-section-desc">These filters are used to personalise your new-job alerts and digest emails.</p>

        <div class="form-row">
          <div class="form-group">
            <label for="keywords">Keywords</label>
            <input type="text" id="keywords" name="keywords"
                   value="<?= e($prefs['keywords'] ?? '') ?>"
                   placeholder="e.g. nurse, software engineer, accountant">
            <span class="form-hint">Separate multiple keywords with commas.</span>
          </div>
          <div class="form-group">
            <label for="location">Preferred Location</label>
            <input type="text" id="location" name="location"
                   value="<?= e($prefs['location'] ?? '') ?>"
                   placeholder="e.g. Washington DC, London, Remote">
          </div>
        </div>

        <div class="form-group">
          <label for="category_id">Job Category</label>
          <select id="category_id" name="category_id">
            <option value="0">— All Categories —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (int)($prefs['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Preferences</button>
        <a href="dashboard.php" class="btn btn-ghost">Cancel</a>
      </div>
    </form>
  </main>
</div>

<script>
(function () {
  const toggle = document.getElementById('toggle-digest');
  const opts   = document.getElementById('digest-options');
  if (!toggle || !opts) return;
  toggle.addEventListener('change', () => {
    opts.style.display = toggle.checked ? '' : 'none';
  });
  // Highlight active radio
  document.querySelectorAll('.radio-option input[type=radio]').forEach(r => {
    r.addEventListener('change', () => {
      document.querySelectorAll('.radio-option').forEach(el => el.classList.remove('radio-option--active'));
      if (r.checked) r.closest('.radio-option').classList.add('radio-option--active');
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
