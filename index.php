<?php
// ============================================================
// Habesha Jobs – Home Page
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$featured    = [];
$recent      = [];
$categories  = [];
$total_jobs  = 0;
$total_cats  = 0;
$total_apps  = 0;
$setup_error = '';

$page_title       = app_name();
$meta_description = app_description();
$canonical_url    = app_url();

try {
  $total_jobs = (int) db()->query("SELECT COUNT(*) FROM jobs WHERE status='published'")->fetchColumn();
  $total_cats = (int) db()->query("SELECT COUNT(*) FROM categories")->fetchColumn();
  $total_apps = (int) db()->query("SELECT COUNT(*) FROM applications")->fetchColumn();

  $featured = db()->query("
    SELECT j.*, c.name AS category_name, c.slug AS category_slug
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE j.status='published' AND j.featured=1
    ORDER BY j.created_at DESC LIMIT 6
  ")->fetchAll();

  $recent = db()->query("
    SELECT j.*, c.name AS category_name
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE j.status='published'
    ORDER BY j.created_at DESC LIMIT 6
  ")->fetchAll();

  $categories = all_categories();
  $setup_error = null;
} catch (Throwable $ex) {
  $setup_error = db_error_message($ex);
  $featured = $recent = $categories = [];
  $total_jobs = $total_cats = $total_apps = 0;
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($setup_error): ?>
<div class="container" style="padding-top:100px">
  <div class="alert alert-danger"><?= e($setup_error) ?></div>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     HERO — 3D ANIMATED SECTION
══════════════════════════════════════════════════════════ -->
<section class="hero" id="hero" aria-label="Hero">
  <canvas id="hero-canvas" aria-hidden="true" style="position:absolute;inset:0;width:100%;height:100%;z-index:0;pointer-events:auto"></canvas>

  <!-- Floating badges -->
  <div class="hero-badge hero-badge-1" aria-hidden="true">
    <span style="font-size:1.2rem">🌍</span>
    <div>
      <div style="font-weight:800;font-size:0.9rem;color:var(--text)"><?= $total_jobs ?>+ Active Jobs</div>
      <div style="font-size:0.72rem;color:var(--text-muted)">Updated daily</div>
    </div>
  </div>
  <div class="hero-badge hero-badge-2" aria-hidden="true">
    <span style="font-size:1.2rem">✅</span>
    <div>
      <div style="font-weight:800;font-size:0.9rem;color:var(--text)">Verified Employers</div>
      <div style="font-size:0.72rem;color:var(--text-muted)">Trusted community</div>
    </div>
  </div>

  <div class="hero-content" style="position:relative;z-index:2">
    <div class="hero-eyebrow">
      <svg width="8" height="8" viewBox="0 0 8 8" aria-hidden="true"><circle cx="4" cy="4" r="4" fill="currentColor"/></svg>
      Built for the Ethiopian &amp; Eritrean Diaspora
    </div>

    <h1 class="hero-title text-balance">
      Your <span class="accent">Dream Career</span><br>
      Starts Here
    </h1>

    <p class="hero-subtitle text-pretty">
      Connecting diaspora professionals with verified opportunities worldwide.
      <?= $total_jobs ?>+ active jobs across <?= $total_cats ?> industries.
    </p>

    <form class="hero-search-box" action="<?= e(app_url('find-jobs.php')) ?>" method="get" role="search">
      <label class="sr-only" for="hero-search">Search jobs</label>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--text-light)" stroke-width="2" aria-hidden="true" style="flex-shrink:0;margin-left:16px"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" id="hero-search" name="q" placeholder="Job title, company, or keyword…" autocomplete="off">
      <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <!-- Role selector cards -->
    <div class="hero-roles">
      <a href="<?= e(app_url(seeker_logged_in() ? 'dashboard.php' : 'login.php')) ?>" class="hero-role-card">
        <div class="hero-role-icon">🔍</div>
        <div class="hero-role-title">Job Seekers</div>
        <div class="hero-role-desc">Browse &amp; apply to hundreds of opportunities</div>
        <div class="hero-role-cta"><?= seeker_logged_in() ? 'Go to Dashboard →' : 'Sign In / Register →' ?></div>
      </a>
      <a href="<?= e(app_url(employer_logged_in() ? 'employer/' : 'employer/login.php')) ?>" class="hero-role-card employer">
        <div class="hero-role-icon">🏢</div>
        <div class="hero-role-title">Employers</div>
        <div class="hero-role-desc">Post jobs &amp; connect with top diaspora talent</div>
        <div class="hero-role-cta"><?= employer_logged_in() ? 'Employer Dashboard →' : 'Post a Job →' ?></div>
      </a>
    </div>

    <!-- Stats -->
    <div class="hero-stats" style="margin-top:40px">
      <div class="hero-stat">
        <div class="hero-stat-value"><?= number_format($total_jobs) ?>+</div>
        <div class="hero-stat-label">Active Jobs</div>
      </div>
      <div class="hero-stat" style="color:var(--border-strong);font-size:1.5rem" aria-hidden="true">·</div>
      <div class="hero-stat">
        <div class="hero-stat-value"><?= number_format($total_cats) ?></div>
        <div class="hero-stat-label">Categories</div>
      </div>
      <div class="hero-stat" style="color:var(--border-strong);font-size:1.5rem" aria-hidden="true">·</div>
      <div class="hero-stat">
        <div class="hero-stat-value"><?= number_format($total_apps) ?>+</div>
        <div class="hero-stat-label">Applications</div>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     HOW IT WORKS
══════════════════════════════════════════════════════════ -->
<section class="section" id="how-it-works" aria-labelledby="how-title">
  <div class="container">
    <div class="section-header reveal">
      <span class="eyebrow">Simple Process</span>
      <h2 id="how-title">Get Started in Minutes</h2>
      <p>Three simple steps to your next opportunity or your next great hire.</p>
    </div>
    <div class="grid-3">
      <div class="feature-card tilt-card reveal reveal-delay-1">
        <div class="feature-icon feature-icon-primary">👤</div>
        <h3>1. Create Your Profile</h3>
        <p>Sign up as a job seeker or employer. Complete your profile with your experience, skills, or company details.</p>
      </div>
      <div class="feature-card tilt-card reveal reveal-delay-2">
        <div class="feature-icon feature-icon-accent">🔍</div>
        <h3>2. Discover Opportunities</h3>
        <p>Browse hundreds of verified openings filtered by role, location, and salary. Employers browse top talent profiles.</p>
      </div>
      <div class="feature-card tilt-card reveal reveal-delay-3">
        <div class="feature-icon feature-icon-info">🚀</div>
        <h3>3. Apply &amp; Connect</h3>
        <p>Apply with one click, track your application status in real time, and receive interview invitations directly.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     CATEGORIES
══════════════════════════════════════════════════════════ -->
<?php if ($categories): ?>
<section class="section" style="background:var(--bg-alt);border-top:1px solid var(--border);border-bottom:1px solid var(--border)" aria-labelledby="cats-title">
  <div class="container">
    <div class="section-header reveal">
      <span class="eyebrow">Browse by Industry</span>
      <h2 id="cats-title">Explore Job Categories</h2>
      <p>Find roles in your field across all major industries.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center">
      <?php foreach ($categories as $i => $cat): ?>
      <a href="<?= e(app_url('find-jobs.php?category=' . urlencode($cat['slug']))) ?>"
         class="tag reveal reveal-delay-<?= min($i % 4 + 1, 4) ?>"
         style="padding:10px 18px;font-size:0.9rem;border-radius:var(--r-xl)">
        <?= e($cat['name']) ?>
        <?php if (!empty($cat['job_count'])): ?>
          <span class="badge badge-primary" style="font-size:0.7rem"><?= (int)$cat['job_count'] ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     FEATURED JOBS
══════════════════════════════════════════════════════════ -->
<?php if ($featured): ?>
<section class="section" aria-labelledby="featured-title">
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:36px">
      <div class="reveal">
        <span style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--primary);display:block;margin-bottom:4px">⭐ Hand-Picked</span>
        <h2 id="featured-title" style="margin:0">Featured Opportunities</h2>
      </div>
      <a href="<?= e(app_url('find-jobs.php?featured=1')) ?>" class="btn btn-secondary reveal">View All →</a>
    </div>
    <div class="jobs-grid">
      <?php foreach (array_slice($featured, 0, 6) as $i => $job): ?>
      <div class="job-card tilt-card reveal reveal-delay-<?= min($i % 3 + 1, 3) ?>">
        <div class="job-card-header">
          <div class="job-logo" aria-hidden="true"><?= strtoupper(mb_substr($job['company'] ?? 'J', 0, 1)) ?></div>
          <div class="job-card-meta">
            <div class="job-card-title"><?= e($job['title']) ?></div>
            <div class="job-card-company"><?= e($job['company']) ?></div>
          </div>
          <?php if ($job['featured']): ?><span class="badge badge-primary">Featured</span><?php endif; ?>
        </div>
        <div class="job-card-tags">
          <?php if (!empty($job['job_type'])): ?><span class="tag"><?= e(ucfirst($job['job_type'])) ?></span><?php endif; ?>
          <?php if (!empty($job['category_name'])): ?><span class="tag"><?= e($job['category_name']) ?></span><?php endif; ?>
          <?php if (!empty($job['location'])): ?><span class="tag">📍 <?= e($job['location']) ?></span><?php endif; ?>
        </div>
        <div class="job-card-footer">
          <span class="job-card-salary">
            <?php if (!empty($job['salary_min']) && !empty($job['salary_max'])): ?>
              $<?= number_format($job['salary_min']) ?> – $<?= number_format($job['salary_max']) ?>
            <?php elseif (!empty($job['salary_min'])): ?>
              From $<?= number_format($job['salary_min']) ?>
            <?php else: ?>
              <span style="color:var(--text-light)">Competitive</span>
            <?php endif; ?>
          </span>
          <a href="<?= e(app_url('job/' . $job['slug'])) ?>" class="btn btn-primary btn-sm">Apply Now →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     LATEST JOBS
══════════════════════════════════════════════════════════ -->
<?php if ($recent): ?>
<section class="section" style="background:var(--bg-alt);border-top:1px solid var(--border)" aria-labelledby="recent-title">
  <div class="container">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:36px">
      <div class="reveal">
        <h2 id="recent-title" style="margin:0">Latest Openings</h2>
        <p style="margin:4px 0 0;font-size:0.875rem">Freshly posted this week</p>
      </div>
      <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-ghost reveal">Browse All Jobs →</a>
    </div>
    <div class="jobs-grid">
      <?php foreach (array_slice($recent, 0, 6) as $i => $job): ?>
      <div class="job-card reveal reveal-delay-<?= min($i % 3 + 1, 3) ?>">
        <div class="job-card-header">
          <div class="job-logo" aria-hidden="true"><?= strtoupper(mb_substr($job['company'] ?? 'J', 0, 1)) ?></div>
          <div class="job-card-meta">
            <div class="job-card-title"><?= e($job['title']) ?></div>
            <div class="job-card-company"><?= e($job['company']) ?></div>
          </div>
        </div>
        <div class="job-card-tags">
          <?php if (!empty($job['job_type'])): ?><span class="tag"><?= e(ucfirst($job['job_type'])) ?></span><?php endif; ?>
          <?php if (!empty($job['location'])): ?><span class="tag">📍 <?= e($job['location']) ?></span><?php endif; ?>
          <?php if (!empty($job['deadline'])): ?><span class="tag">⏰ <?= date('M d', strtotime($job['deadline'])) ?></span><?php endif; ?>
        </div>
        <div class="job-card-footer">
          <span style="font-size:0.78rem;color:var(--text-light)">Posted <?= time_ago($job['created_at']) ?></span>
          <a href="<?= e(app_url('job/' . $job['slug'])) ?>" class="btn btn-secondary btn-sm">View →</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     DUAL CTA SECTION
══════════════════════════════════════════════════════════ -->
<section class="section" aria-label="Call to action">
  <div class="container">
    <div class="grid-2" style="gap:24px">
      <!-- Seekers CTA -->
      <div class="plan-card reveal" style="background:linear-gradient(145deg,var(--primary) 0%,#7A1F1F 100%);color:#fff;border-color:transparent">
        <div style="font-size:2.5rem;margin-bottom:8px">🔍</div>
        <h3 style="color:#fff;font-size:1.5rem">Looking for Work?</h3>
        <p style="color:rgba(255,255,255,0.8);margin-bottom:24px">Browse <?= number_format($total_jobs) ?>+ verified job listings. Create a free profile and start applying today.</p>
        <div style="display:flex;flex-direction:column;gap:10px">
          <a href="<?= e(app_url(seeker_logged_in() ? 'find-jobs.php' : 'register.php')) ?>" class="btn" style="background:#fff;color:var(--primary);font-weight:700">
            <?= seeker_logged_in() ? 'Browse Jobs →' : 'Create Free Account →' ?>
          </a>
          <?php if (!seeker_logged_in()): ?>
          <a href="<?= e(app_url('login.php')) ?>" class="btn btn-ghost" style="border-color:rgba(255,255,255,0.4);color:#fff">
            Already have an account? Sign in
          </a>
          <?php endif; ?>
        </div>
      </div>
      <!-- Employers CTA -->
      <div class="plan-card reveal reveal-delay-1" style="background:linear-gradient(145deg,var(--accent) 0%,#1A4F37 100%);color:#fff;border-color:transparent">
        <div style="font-size:2.5rem;margin-bottom:8px">🏢</div>
        <h3 style="color:#fff;font-size:1.5rem">Hiring Talent?</h3>
        <p style="color:rgba(255,255,255,0.8);margin-bottom:24px">Post jobs and connect with skilled diaspora professionals. Fast, affordable, targeted hiring.</p>
        <div style="display:flex;flex-direction:column;gap:10px">
          <a href="<?= e(app_url(employer_logged_in() ? 'employer/post-job.php' : 'employer/register.php')) ?>" class="btn" style="background:#fff;color:var(--accent);font-weight:700">
            <?= employer_logged_in() ? 'Post a New Job →' : 'Start Hiring →' ?>
          </a>
          <?php if (!employer_logged_in()): ?>
          <a href="<?= e(app_url('employer/login.php')) ?>" class="btn btn-ghost" style="border-color:rgba(255,255,255,0.4);color:#fff">
            Employer sign in
          </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

$load_threejs = true;
$page_title   = app_name();
$meta_description = app_description();
$canonical_url    = app_url();

try {
  // Stats
  $total_jobs  = (int) db()->query("SELECT COUNT(*) FROM jobs WHERE status='published'")->fetchColumn();
  $total_cats  = (int) db()->query("SELECT COUNT(*) FROM categories")->fetchColumn();
  $total_apps  = (int) db()->query("SELECT COUNT(*) FROM applications")->fetchColumn();

  // Featured jobs (max 6)
  $featured = db()->query("
    SELECT j.*, c.name AS category_name, c.slug AS category_slug
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE j.status='published' AND j.featured=1
    ORDER BY j.created_at DESC
    LIMIT 6
  ")->fetchAll();

  // Recent jobs (latest 3 non-featured)
  $recent = db()->query("
    SELECT j.*, c.name AS category_name
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE j.status='published'
    ORDER BY j.created_at DESC
    LIMIT 3
  ")->fetchAll();

  $categories = all_categories();
  $setup_error = null;
} catch (Throwable $ex) {
  $setup_error = db_error_message($ex);
  $featured = $recent = $categories = [];
  $total_jobs = $total_cats = $total_apps = 0;
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($setup_error): ?>
<div class="container" style="padding-top:100px">
  <div class="alert alert-danger" style="margin-top:20px"><?= e($setup_error) ?></div>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     HERO SECTION
═══════════════════════════════════════════════════════ -->
<section class="hero" id="hero" aria-label="Hero">
  <canvas id="hero-canvas" aria-hidden="true"></canvas>
  <div class="hero-content">
    <p class="hero-eyebrow reveal">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
      <?= $total_jobs ?> Active Opportunities
    </p>
    <h1 class="hero-title reveal reveal-delay-1 text-balance">
      Your <span class="accent">Career</span> in the<br>Diaspora Starts Here
    </h1>
    <p class="hero-subtitle reveal reveal-delay-2 text-pretty">
      Discover verified job opportunities for Ethiopian and Eritrean professionals worldwide. Trusted by thousands of community members.
    </p>

    <form class="hero-search-box reveal reveal-delay-3" action="<?= e(app_url('find-jobs.php')) ?>" method="get" role="search">
      <label class="sr-only" for="hero-search">Search jobs</label>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--text-light)" stroke-width="2" aria-hidden="true" style="flex-shrink:0;margin-left:8px"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" id="hero-search" name="q" placeholder="Job title, company, or keyword…" autocomplete="off">
      <button type="submit" class="btn btn-primary">Search Jobs</button>
    </form>

    <div class="hero-stats reveal reveal-delay-4" role="region" aria-label="Platform statistics">
      <div class="hero-stat">
        <div class="hero-stat-value" data-counter data-target="<?= $total_jobs ?>" data-suffix="+">0</div>
        <div class="hero-stat-label">Active Jobs</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-value" data-counter data-target="<?= $total_cats ?>">0</div>
        <div class="hero-stat-label">Categories</div>
      </div>
      <div class="hero-stat">
        <div class="hero-stat-value" data-counter data-target="<?= $total_apps ?>" data-suffix="+">0</div>
        <div class="hero-stat-label">Applications</div>
      </div>
    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════════════════
     CATEGORIES
═══════════════════════════════════════════════════════ -->
<?php if ($categories): ?>
<section class="section section-sm" aria-labelledby="categories-title">
  <div class="container">
    <div style="text-align:center;margin-bottom:40px" class="reveal">
      <h2 class="section-title text-balance" id="categories-title">Browse by Category</h2>
      <p class="section-subtitle">Find roles in your field across all industries</p>
    </div>
    <div class="category-grid">
      <?php foreach ($categories as $i => $cat): ?>
      <a href="<?= e(app_url('find-jobs.php?category=' . $cat['slug'])) ?>"
         class="category-card reveal reveal-delay-<?= min($i + 1, 4) ?>"
         aria-label="Browse <?= e($cat['name']) ?> jobs">
        <?php if (!empty($cat['image_url'])): ?>
        <div class="category-card-img" aria-hidden="true">
          <img src="<?= e($cat['image_url']) ?>" alt="" loading="lazy" width="280" height="160"
               style="width:100%;height:100%;object-fit:cover;display:block;border-radius:var(--radius-lg) var(--radius-lg) 0 0">
        </div>
        <?php endif; ?>
        <div class="category-icon" aria-hidden="true">
          <i data-lucide="<?= e($cat['icon'] ?? 'briefcase') ?>" width="20" height="20"></i>
        </div>
        <span class="category-name"><?= e($cat['name']) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     FEATURED JOBS
═══════════════════════════════════════════════════════ -->
<?php if ($featured): ?>
<section class="section" style="background:var(--bg-alt);border-top:1px solid var(--border);border-bottom:1px solid var(--border);" aria-labelledby="featured-title">
  <div class="container">
    <div class="flex items-center justify-between mb-8" style="flex-wrap:wrap;gap:12px">
      <div class="reveal">
        <p style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--accent);margin-bottom:4px">⭐ Hand-Picked</p>
        <h2 class="section-title text-balance" id="featured-title" style="margin-bottom:0">Featured Opportunities</h2>
      </div>
      <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-secondary reveal">View All Jobs →</a>
    </div>
    <div class="jobs-grid">
      <?php foreach ($featured as $i => $job): ?>
      <?php include __DIR__ . '/includes/job-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     RECENT JOBS
═══════════════════════════════════════════════════════ -->
<?php if ($recent): ?>
<section class="section" aria-labelledby="recent-title">
  <div class="container">
    <div class="flex items-center justify-between mb-8" style="flex-wrap:wrap;gap:12px">
      <div class="reveal">
        <h2 class="section-title text-balance" id="recent-title" style="margin-bottom:4px">Latest Openings</h2>
        <p class="section-subtitle" style="margin-bottom:0">Freshly posted this week</p>
      </div>
      <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-ghost reveal">See all →</a>
    </div>
    <div class="jobs-grid">
      <?php foreach ($recent as $i => $job): ?>
      <?php include __DIR__ . '/includes/job-card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════
     CTA BANNER
═══════════════════════════════════════════════════════ -->
<section class="section section-sm" style="background:var(--primary);color:#fff" aria-label="Call to action">
  <div class="container" style="text-align:center">
    <h2 class="reveal text-balance" style="color:#fff;font-size:clamp(1.4rem,3vw,2rem);margin-bottom:12px">Ready to Find Your Next Role?</h2>
    <p class="reveal reveal-delay-1" style="color:rgba(255,255,255,0.8);max-width:480px;margin:0 auto 28px">Join thousands of diaspora professionals who have found their dream jobs through Habesha Jobs.</p>
    <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn reveal reveal-delay-2"
       style="background:#fff;color:var(--primary);font-weight:700;padding:14px 36px;font-size:1rem">
      Browse All Jobs →
    </a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
