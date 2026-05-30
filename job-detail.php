<?php
// ============================================================
// Habesha Jobs – Job Detail Page
// Route: /job.php?slug=web-developer  OR  /job/{slug} via .htaccess
// ============================================================
require_once __DIR__ . '/includes/bootstrap.php';

$page_title      = 'Job Details';
$meta_description = '';
$job             = null;
$related_jobs    = [];
$setup_error     = null;
$slug = trim($_GET['slug'] ?? '');
$id   = (int)($_GET['id'] ?? 0);

try {
  $where  = $slug !== '' ? 'j.slug = :slug' : 'j.id = :id';
  $params = $slug !== '' ? ['slug' => $slug] : ['id' => $id];

  $stmt = db()->prepare("
    SELECT j.*, c.name AS category_name, c.slug AS category_slug
    FROM jobs j
    LEFT JOIN categories c ON c.id = j.category_id
    WHERE $where AND j.status = 'published'
    LIMIT 1
  ");
  $stmt->execute($params);
  $job = $stmt->fetch();

  if ($job) {
    // Increment views
    db()->prepare('UPDATE jobs SET views = views + 1 WHERE id = :id')->execute(['id' => $job['id']]);

    $page_title      = $job['title'] . ' at ' . $job['company'];
    $clean_desc      = strip_tags(html_entity_decode($job['description'] ?? ''));
    $meta_description = excerpt($job['title'] . ' at ' . $job['company'] . ' – ' . $clean_desc, 155);
    $canonical_url   = app_url('job/' . $job['slug']);

    // Related jobs
    $rel_params = ['id' => $job['id']];
    $rel_where  = ["j.status='published'", 'j.id <> :id'];
    if (!empty($job['category_id'])) {
      $rel_where[]            = 'j.category_id = :cat_id';
      $rel_params['cat_id']   = $job['category_id'];
    }
    $relStmt = db()->prepare("
      SELECT j.*, c.name AS category_name
      FROM jobs j
      LEFT JOIN categories c ON c.id = j.category_id
      WHERE " . implode(' AND ', $rel_where) . "
      ORDER BY j.featured DESC, j.created_at DESC
      LIMIT 3
    ");
    $relStmt->execute($rel_params);
    $related_jobs = $relStmt->fetchAll();

    if (!$related_jobs) {
      $fbStmt = db()->prepare("
        SELECT j.*, c.name AS category_name FROM jobs j
        LEFT JOIN categories c ON c.id = j.category_id
        WHERE j.status='published' AND j.id <> :id
        ORDER BY j.featured DESC, j.created_at DESC LIMIT 3
      ");
      $fbStmt->execute(['id' => $job['id']]);
      $related_jobs = $fbStmt->fetchAll();
    }

    // Schema.org JobPosting
    $empTypeMap = ['Full-time'=>'FULL_TIME','Part-time'=>'PART_TIME','Contract'=>'CONTRACTOR','Remote'=>'OTHER','Internship'=>'INTERN','Temporary'=>'TEMPORARY'];
    $structured_data = [
      '@context'           => 'https://schema.org',
      '@type'              => 'JobPosting',
      'title'              => $job['title'],
      'description'        => excerpt($job['description'] . "\n\n" . $job['requirements'], 500),
      'datePosted'         => date('Y-m-d', strtotime($job['created_at'])),
      'employmentType'     => $empTypeMap[$job['job_type']] ?? 'OTHER',
      'hiringOrganization' => ['@type' => 'Organization', 'name' => $job['company']],
      'jobLocation'        => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $job['location']]],
      'url'                => $canonical_url,
      'directApply'        => in_array($job['application_method'], ['internal','instructions'], true),
    ];
    if ($job['deadline'])  $structured_data['validThrough'] = date('c', strtotime($job['deadline'] . ' 23:59:59'));
    if (stripos($job['location'], 'remote') !== false || $job['job_type'] === 'Remote') {
      $structured_data['jobLocationType'] = 'TELECOMMUTE';
    }
    if ($job['salary_min'] !== null || $job['salary_max'] !== null) {
      $sv = ['@type' => 'QuantitativeValue', 'unitText' => 'MONTH'];
      if ($job['salary_min'] !== null) $sv['minValue'] = (float)$job['salary_min'];
      if ($job['salary_max'] !== null) $sv['maxValue'] = (float)$job['salary_max'];
      $structured_data['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => $job['currency'], 'value' => $sv];
    }
  }
} catch (Throwable $ex) {
  $setup_error = db_error_message($ex);
}

require __DIR__ . '/includes/header.php';
$method = $job['application_method'] ?? 'internal';
?>

<div class="container" style="padding-top:88px;padding-bottom:80px">

  <?php if ($setup_error): ?>
    <div class="alert alert-danger" style="margin-top:24px"><?= e($setup_error) ?></div>

  <?php elseif (!$job): ?>
    <div class="empty-state" style="padding:80px 20px">
      <div class="empty-state-icon" aria-hidden="true" style="font-size:2.5rem">🔍</div>
      <h1 style="font-size:1.5rem;margin-bottom:12px">Job Not Found</h1>
      <p>This listing may have been closed or the link is invalid.</p>
      <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-primary" style="margin-top:24px">Browse Active Jobs</a>
    </div>

  <?php else: ?>

    <!-- Breadcrumb -->
    <nav aria-label="Breadcrumb" style="margin-bottom:28px">
      <ol style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:.8rem;color:var(--text-muted)">
        <li><a href="<?= e(app_url()) ?>" style="color:var(--text-muted);text-decoration:none">Home</a></li>
        <li aria-hidden="true">/</li>
        <li><a href="<?= e(app_url('find-jobs.php')) ?>" style="color:var(--text-muted);text-decoration:none">Jobs</a></li>
        <li aria-hidden="true">/</li>
        <li style="color:var(--text);font-weight:500"><?= e($job['title']) ?></li>
      </ol>
    </nav>

    <div class="job-detail-grid">

      <!-- ── Main content ─────────────────────────── -->
      <div style="display:flex;flex-direction:column;gap:24px;min-width:0">

        <article class="card card-body reveal" aria-labelledby="job-main-title">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px">
            <div>
              <h1 id="job-main-title" style="font-size:clamp(1.3rem,3vw,1.9rem);margin-bottom:6px;letter-spacing:-.03em"><?= e($job['title']) ?></h1>
              <p style="font-size:1rem;font-weight:600;color:var(--text-muted)"><?= e($job['company']) ?></p>
            </div>
            <?php if ($job['featured']): ?>
            <span class="badge badge-featured">⭐ Featured</span>
            <?php endif; ?>
          </div>

          <!-- Meta tags -->
          <div class="job-meta" style="margin-bottom:24px">
            <span class="job-meta-item">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
              <?= e($job['location']) ?>
            </span>
            <span class="badge <?= job_type_class($job['job_type']) ?>"><?= e($job['job_type']) ?></span>
            <?php if ($job['category_name']): ?>
            <a href="<?= e(app_url('find-jobs.php?category=' . $job['category_slug'])) ?>" class="badge badge-remote"><?= e($job['category_name']) ?></a>
            <?php endif; ?>
            <?php if (!is_expired($job['deadline'] ?? null) && $job['deadline']): ?>
            <span class="job-meta-item" style="color:var(--danger);font-weight:600">
              ⏰ Closes <?= e(deadline_label($job['deadline'])) ?>
            </span>
            <?php elseif (is_expired($job['deadline'] ?? null)): ?>
            <span class="badge badge-other">Expired</span>
            <?php endif; ?>
          </div>

          <hr class="divider">

          <section aria-labelledby="about-role">
            <h2 id="about-role" style="font-size:1.15rem;margin-bottom:16px">About the Role</h2>
            <p class="body-narrative" style="white-space:pre-wrap;line-height:1.8"><?= e($job['description']) ?></p>
          </section>

          <hr class="divider" style="margin:28px 0">

          <section aria-labelledby="requirements-heading">
            <h2 id="requirements-heading" style="font-size:1.15rem;margin-bottom:16px">Requirements</h2>
            <p class="body-narrative" style="white-space:pre-wrap;line-height:1.8"><?= e($job['requirements']) ?></p>
          </section>

          <?php if ($method === 'instructions' && !empty($job['application_instructions'])): ?>
          <hr class="divider" style="margin:28px 0">
          <section aria-labelledby="how-to-apply">
            <h2 id="how-to-apply" style="font-size:1.15rem;margin-bottom:16px;color:var(--primary)">How to Apply</h2>
            <div style="background:var(--primary-soft);border:1px solid rgba(14,107,86,0.2);border-radius:var(--radius-lg);padding:20px;color:var(--text);white-space:pre-wrap;line-height:1.7">
              <?= e($job['application_instructions']) ?>
            </div>
          </section>
          <?php endif; ?>
        </article>

        <!-- Application tips -->
        <section class="card card-body reveal reveal-delay-1" aria-label="Application tips">
          <h2 style="font-size:1.1rem;margin-bottom:16px">Application Tips</h2>
          <ul style="display:flex;flex-direction:column;gap:10px;color:var(--text-muted);font-size:.9rem;line-height:1.6;padding-left:20px">
            <li>Tailor your resume to highlight skills mentioned in the <em><?= e($job['title']) ?></em> requirements.</li>
            <?php if ($method === 'external'): ?>
            <li><strong style="color:var(--text)">This job uses a company portal.</strong> Follow the external link carefully and complete all required fields.</li>
            <?php else: ?>
            <li><strong style="color:var(--text)">Apply directly on Habesha Jobs</strong> using our secure internal application form.</li>
            <?php endif; ?>
            <?php if ($job['deadline']): ?>
            <li>Submit before <strong style="color:var(--text)"><?= e(date('F j, Y', strtotime($job['deadline']))) ?></strong> to ensure your application is reviewed.</li>
            <?php endif; ?>
          </ul>
        </section>

        <!-- Share -->
        <div class="reveal reveal-delay-2" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <span style="font-size:.85rem;font-weight:600;color:var(--text-muted)">Share this job:</span>
          <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonical_url) ?>"
             target="_blank" rel="noopener" class="btn btn-secondary btn-sm" aria-label="Share on LinkedIn">LinkedIn</a>
          <a href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical_url) ?>&text=<?= urlencode($job['title'] . ' at ' . $job['company']) ?>"
             target="_blank" rel="noopener" class="btn btn-secondary btn-sm" aria-label="Share on Twitter">Twitter</a>
          <button onclick="navigator.clipboard?.writeText('<?= e($canonical_url) ?>').then(()=>HJToast.success('Link copied!'))"
                  class="btn btn-ghost btn-sm" aria-label="Copy link">Copy Link</button>
        </div>
      </div>

      <!-- ── Sidebar ───────────────────────────────── -->
      <aside class="sticky-sidebar" aria-label="Job summary and apply">
        <div class="card card-body reveal" style="display:flex;flex-direction:column;gap:20px">
          <div>
            <span style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted)">Active Vacancy</span>
            <h2 style="font-size:1.25rem;margin:4px 0 2px"><?= e($job['title']) ?></h2>
            <p style="font-size:.95rem;font-weight:600;color:var(--text-muted)"><?= e($job['company']) ?></p>
          </div>

          <div style="display:flex;flex-direction:column;gap:12px;border-top:1px solid var(--border);padding-top:16px">
            <?php $meta_rows = [
              ['Location',    $job['location']],
              ['Type',        $job['job_type']],
              ['Category',    $job['category_name'] ?? '—'],
              ['Salary',      money_range($job['salary_min'] !== null ? (float)$job['salary_min'] : null, $job['salary_max'] !== null ? (float)$job['salary_max'] : null, $job['currency'])],
              ['Posted',      posted_label($job['created_at'])],
            ];
            if ($job['deadline']): $meta_rows[] = ['Deadline', date('M j, Y', strtotime($job['deadline']))]; endif;
            foreach ($meta_rows as [$label, $value]): ?>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;font-size:.875rem">
              <span style="color:var(--text-muted);flex-shrink:0"><?= e($label) ?></span>
              <strong style="color:var(--text);text-align:right;word-break:break-word"><?= e($value) ?></strong>
            </div>
            <?php endforeach; ?>
          </div>

          <!-- CTA -->
          <?php if ($method === 'external'): ?>
            <?php if (!empty($job['application_url'])): ?>
              <a href="<?= e($job['application_url']) ?>" target="_blank" rel="noopener nofollow" class="btn btn-primary btn-lg w-full">
                Apply on Company Site ↗
              </a>
            <?php else: ?>
              <div class="alert alert-warning" style="text-align:center;font-size:.85rem">No application URL configured.</div>
            <?php endif; ?>

          <?php elseif ($method === 'instructions'): ?>
            <div class="alert alert-info">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              See "How to Apply" instructions above.
            </div>

          <?php else: ?>
            <?php if (!is_expired($job['deadline'] ?? null)): ?>
              <a href="<?= e(app_url('apply.php?job_id=' . $job['id'])) ?>" class="btn btn-primary btn-lg w-full">
                Apply Now →
              </a>
            <?php else: ?>
              <button class="btn btn-primary btn-lg w-full" disabled style="opacity:.5;cursor:not-allowed">Applications Closed</button>
            <?php endif; ?>
          <?php endif; ?>

          <p style="text-align:center;font-size:.75rem;color:var(--text-light)"><?= e(posted_label($job['created_at'])) ?></p>
        </div>
      </aside>
    </div>

    <!-- Related jobs -->
    <?php if ($related_jobs): ?>
    <section style="margin-top:64px" aria-labelledby="related-title">
      <div class="flex items-center justify-between mb-6" style="flex-wrap:wrap;gap:12px">
        <h2 id="related-title" style="font-size:1.4rem;font-weight:800;letter-spacing:-.02em" class="reveal">Related Opportunities</h2>
        <a href="<?= e(app_url('find-jobs.php')) ?>" class="btn btn-ghost btn-sm reveal">View All →</a>
      </div>
      <div class="jobs-grid">
        <?php foreach ($related_jobs as $i => $job): ?>
          <?php include __DIR__ . '/includes/job-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
