# Habesha Jobs — cPanel Deployment Guide

Complete step-by-step guide to deploying Habesha Jobs on cPanel shared hosting.

---

## Prerequisites

| Requirement | Version |
|---|---|
| PHP | 8.0 or higher |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache | 2.4+ with mod_rewrite |
| cPanel | Any modern version |
| SSL Certificate | Recommended (Let's Encrypt, free) |

---

## Step 1 — Prepare the ZIP

On your local machine, zip the project (excluding `config.php` and `uploads/`):

```bash
cd habesha-jobs/
zip -r ../habesha-jobs-deploy.zip . \
  --exclude "config/config.php" \
  --exclude "uploads/*" \
  --exclude ".git/*" \
  --exclude "*.DS_Store"
```

---

## Step 2 — Create MySQL Database (cPanel)

1. Log into **cPanel → MySQL Databases**
2. Create a new database, e.g. `yourusername_habeshajobs`
3. Create a new MySQL user with a strong password
4. Add the user to the database — grant **All Privileges**
5. Note down: database name, username, password, host (`localhost`)

---

## Step 3 — Upload Files

1. Go to **cPanel → File Manager**
2. Navigate to `public_html/` (or a subdirectory if preferred, e.g. `public_html/jobs/`)
3. Click **Upload** → select `habesha-jobs-deploy.zip`
4. Right-click the ZIP → **Extract** into the target folder
5. Delete the ZIP file after extraction

---

## Step 4 — Import Database

1. Go to **cPanel → phpMyAdmin**
2. Click your newly created database in the left sidebar
3. Click the **Import** tab
4. Import `database/schema.sql` first — click **Go**
5. Import `database/seed.sql` second — click **Go**
6. Verify tables exist: `users`, `categories`, `jobs`, `applications`, `messages`, `settings`

---

## Step 5 — Configure the Application

1. In **File Manager**, navigate to `config/`
2. Rename `config.example.php` → `config.php`
3. Click **Edit** on `config.php` and update all values:

```php
'app' => [
    'url'   => 'https://yourdomain.com',  // Your full domain, no trailing slash
    'env'   => 'production',
    'debug' => false,
],
'db' => [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'yourusername_habeshajobs',
    'user' => 'yourusername_dbuser',
    'pass' => 'YourStrongPassword123!',
],
'uploads' => [
    'resume_dir' => '/home/yourusername/public_html/uploads/resumes',
    'max_mb'     => 5,
],
```

> 💡 **Tip**: Find your absolute path in cPanel → Terminal or by checking the File Manager address bar.

---

## Step 6 — Create Uploads Directory

1. In **File Manager**, navigate to your site root
2. Create folder: `uploads/`
3. Inside `uploads/`, create folder: `resumes/`
4. Right-click `uploads/` → **Change Permissions** → set to `755`
5. Right-click `resumes/` → **Change Permissions** → set to `755`

---

## Step 7 — Set PHP Version

1. Go to **cPanel → Select PHP Version** (or MultiPHP Manager)
2. Set PHP version to **8.0, 8.1, 8.2, or 8.3**
3. Ensure these extensions are enabled: `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `json`

---

## Step 8 — Enable SSL (HTTPS)

1. Go to **cPanel → SSL/TLS** or **AutoSSL**
2. Install a free Let's Encrypt certificate for your domain
3. Once installed, uncomment these lines in `.htaccess`:

```apache
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

---

## Step 9 — Verify Deployment

Visit your site and check:

- [ ] **Home page** loads with hero and job listings
- [ ] **Job listings** page filters work (`/find-jobs.php` or `/jobs`)
- [ ] **Admin login** works at `/admin/login.php`
  - Email: `admin@habeshajob.site` / Password: `Admin@2024`
- [ ] **Dashboard** shows stats and charts
- [ ] **Create a test job** and verify it appears on public site
- [ ] **Submit a test application** with a PDF resume
- [ ] **Theme toggle** switches dark/light mode
- [ ] **PWA** shows "Add to Home Screen" prompt on mobile

---

## Step 10 — Post-Deployment Security

1. **Change admin password** — Admin → Settings → Admin Password
2. **Set a strong DB password** if you haven't already
3. **Protect config.php** — verify it returns 403 (`.htaccess` blocks `config/` folder)
4. **Test robots.txt** — visit `/robots.txt` to confirm it's served
5. **Test sitemap** — visit `/sitemap.php` to confirm XML output
6. **Review error_log** in cPanel periodically

---

## Troubleshooting

| Problem | Fix |
|---|---|
| **Blank page / 500 error** | Enable `display_errors` temporarily in `config.php` (`'debug' => true`) |
| **Database connection failed** | Check `config.php` credentials; verify DB user has privileges |
| **File upload fails** | Check `uploads/resumes/` permissions (755); check PHP `upload_max_filesize` |
| **404 on pretty URLs** | Enable `mod_rewrite` in cPanel; confirm `.htaccess` is in site root |
| **Admin redirect loop** | Clear cookies; check session settings in `bootstrap.php` |
| **CSS / JS not loading** | Verify `app.url` in `config.php` matches your domain exactly |
| **Theme flicker on load** | Normal on first load; FOUC script in `<head>` prevents it on subsequent visits |

---

## Updating

To update Habesha Jobs:
1. Back up `config/config.php` and `uploads/` folder
2. Upload and extract the new ZIP (overwrite all files except `config.php`)
3. If the schema changed, run the migration SQL in phpMyAdmin
4. Clear your browser cache

---

## Directory Permissions Reference

| Path | Permission |
|---|---|
| `public_html/` (site root) | `755` |
| `uploads/` | `755` |
| `uploads/resumes/` | `755` |
| `config/config.php` | `640` |
| All `.php` files | `644` |
| All `.htaccess` files | `644` |
