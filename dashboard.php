<?php
// ============================================================
// Habesha Jobs – Job Seeker Dashboard
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';
require_seeker('dashboard.php');

$seeker = current_seeker();
$id     = (int)$seeker['id'];

// Profile completeness
$fields   = ['name','headline','bio','location','phone','skills','photo_path','resume_path','work_experience','education'];
$filled   = array_filter($fields, fn($f) => !empty($seeker[$f]));
$pct      = (int)round(count($filled) / count($fields) * 100);

// Recent applications (last 5)
$page_title = 'Dashboard';

$recent_apps   = [];
$saved_count   = 0;
$unread_msgs   = 0;
$status_labels = [
    'new'         => ['label'=>'New',          'class'=>'status-new'],
    'reviewed'    => ['label'=>'Under Review', 'class'=>'status-reviewed'],
    'shortlisted' => ['label'=>'Shortlisted',  'class'=>'status-shortlisted'],
    'rejected'    => ['label'=>'Not Selected', 'class'=>'status-rejected'],
    'withdrawn'   => ['label'=>'Withdrawn',    'class'=>'status-withdrawn'],
];
try {
$stmt = db()->prepare("SELECT a.*, j.title AS job_title, j.company, j.slug AS job_slug
    FROM applications a
    LEFT JOIN jobs j ON j.id = a.job_id
    WHERE a.job_seeker_id = :id
    ORDER BY a.created_at DESC LIMIT 5");
$stmt->execute(['id' => $id]);
$recent_apps = $stmt->fetchAll();

// Saved jobs count
$sc = db()->prepare("SELECT COUNT(*) FROM saved_jobs WHERE job_seeker_id=:id");
$sc->execute(['id'=>$id]);
$saved_count = (int)$sc->fetchColumn();

// Unread messages
$um = db()->prepare("SELECT COUNT(*) FROM application_messages m
    JOIN applications a ON a.id=m.application_id
    WHERE a.job_seeker_id=:id AND m.sender_type != 'job_seeker' AND m.read_at IS NULL");
$um->execute(['id'=>$id]);
$unread_msgs = (int)$um->fetchColumn();

$status_labels = [
    'new'         => ['label'=>'New','class'=>'status-new'],
    'reviewed'    => ['label'=>'Under Review','class'=>'status-reviewed'],
    'shortlisted' => ['label'=>'Shortlisted','class'=>'status-shortlisted'],
    'rejected'    => ['label'=>'Not Selected','class'=>'status-rejected'],
    'withdrawn'   => ['label'=>'Withdrawn','class'=>'status-withdrawn'],
];

} catch (\Throwable $_ex) {
    flash('error', 'A temporary error occurred. Please try again.');
    error_log('Page error in dashboard.php: ' . $_ex->getMessage());
}
require_once __DIR__ . '/includes/header.php';
?>
<main class="portal-layout">
  <?php require_once __DIR__ . '/includes/seeker-nav.php'; ?>

  <div class="portal-content">
    <header class="portal-header">
      <h1><?= __t('dash.welcome') ?>, <?= e($seeker['name']) ?>!</h1>
      <a href="find-jobs.php" class="btn btn-primary"><?= __t('nav.find_jobs') ?></a>
    </header>

    <!-- Profile Completeness -->
    <div class="dashboard-card completeness-card">
      <div class="completeness-info">
        <h3><?= __t('dash.completeness') ?></h3>
        <p class="completeness-pct"><?= $pct ?>%</p>
        <?php if ($pct < 100): ?>
          <p class="completeness-tip">Complete your profile to stand out to employers.
            <a href="profile.php">Update profile →</a></p>
        <?php endif; ?>
      </div>
      <div class="completeness-bar-wrap">
        <div class="completeness-bar" style="width:<?= $pct ?>%"></div>
      </div>
    </div>

    <!-- Stats row -->
    <div class="dashboard-stats">
      <a href="my-applications.php" class="stat-card">
        <span class="stat-icon">📋</span>
        <span class="stat-value"><?= count($recent_apps) ?></span>
        <span class="stat-label"><?= __t('dash.my_apps') ?></span>
      </a>
      <a href="saved-jobs.php" class="stat-card">
        <span class="stat-icon">❤️</span>
        <span class="stat-value"><?= $saved_count ?></span>
        <span class="stat-label"><?= __t('dash.saved') ?></span>
      </a>
      <a href="messages.php" class="stat-card <?= $unread_msgs ? 'stat-card--alert' : '' ?>">
        <span class="stat-icon">✉️</span>
        <span class="stat-value"><?= $unread_msgs ?></span>
        <span class="stat-label"><?= __t('dash.messages') ?><?= $unread_msgs ? ' <span class="badge-dot"></span>' : '' ?></span>
      </a>
    </div>

    <!-- Recent Applications -->
    <section class="dashboard-section">
      <div class="section-head">
        <h2><?= __t('dash.my_apps') ?></h2>
        <a href="my-applications.php" class="link-more">View all →</a>
      </div>
      <?php if ($recent_apps): ?>
        <div class="apps-list">
          <?php foreach ($recent_apps as $app):
            $sl = $status_labels[$app['status']] ?? ['label'=>$app['status'],'class'=>'status-new'];
          ?>
            <div class="app-row">
              <div class="app-info">
                <a href="job/<?= e($app['job_slug']) ?>" class="app-job-title"><?= e($app['job_title']) ?></a>
                <span class="app-company"><?= e($app['company']) ?></span>
              </div>
              <div class="app-meta">
                <span class="status-badge <?= $sl['class'] ?>"><?= $sl['label'] ?></span>
                <span class="app-date"><?= date('M j', strtotime($app['created_at'])) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <p>You haven't applied to any jobs yet.</p>
          <a href="find-jobs.php" class="btn btn-ghost">Browse Jobs</a>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
