# Habesha Jobs v2.0 — World-Class Job Board SaaS

> **Live Site:** https://habeshajob.site  
> **Stack:** PHP 8.0+ · MySQL 5.7+ · Stripe · PHPMailer · Chart.js · Lucide Icons

---

## ✨ Feature Overview

### Public Platform
| Feature | Detail |
|---|---|
| **Job Search** | Keyword, category, location, type, salary filters + pagination |
| **Job Detail** | Full job page, apply button, "Save Job", share, related jobs |
| **Company Pages** | Employer profile with logo, about, all open roles |
| **Pricing Page** | Seeker / Employer toggle, plan cards, FAQ, feature comparison |
| **Legal Pages** | Terms of Service, Privacy Policy (GDPR), Disclaimer |
| **Job Alerts** | Email subscribe with category/keyword/location, daily/weekly digest |
| **Cookie Consent** | GDPR-compliant banner, Accept All / Essential Only |
| **Sitemap** | Auto-generated XML sitemap |
| **Contact** | Contact form with validation, email delivery |

### Job Seeker Portal
| Feature | Detail |
|---|---|
| **Registration** | Email + password, email verification required |
| **Profile** | Photo upload, headline, bio, skills, social links |
| **Resume Builder** | Multi-tab: basics, skills, experience, education, file upload |
| **Apply to Jobs** | One-click apply with cover letter, stored in DB |
| **My Applications** | Track all applications with status history |
| **Saved Jobs** | Bookmark and manage saved listings |
| **Notifications** | In-app notification center with clear/dismiss |
| **Subscription** | Free / Pro / Premium plans, usage bars, trial badges |
| **Billing** | Payment history, receipt links |
| **Cancel Sub** | Downgrade to Free anytime |

### Employer Portal
| Feature | Detail |
|---|---|
| **Registration** | Company signup with industry/size, email verification |
| **Post a Job** | Rich form: title, type, salary, category, skills, benefits, deadline |
| **Admin Approval** | All jobs go to `pending` → admin approves → `published` |
| **Manage Jobs** | View, edit, pause, delete listings |
| **ATS Kanban Board** | Drag-drop applicant pipeline: New → Reviewed → Shortlisted → Interview → Offer → Rejected |
| **Private Notes** | Per-applicant notes visible only to employer |
| **Download Resumes** | Secure, auth-gated resume download for each applicant |
| **Analytics** | 30-day job views, CTR, application trends, pipeline breakdown |
| **Feature Boost** | Pay to feature a job listing for 7/14/30 days via Stripe |
| **Subscription** | Starter / Business / Enterprise plans, usage limits |
| **Billing** | Invoice history, receipt links |
| **Messages** | Internal messaging with job seekers |
| **Cancel Sub** | Downgrade anytime |

### Admin Panel
| Feature | Detail |
|---|---|
| **Dashboard** | KPIs, MRR, signups chart, recent activity |
| **Pending Jobs** | Approve / Reject employer job posts with notes |
| **All Jobs** | View, edit, toggle featured, delete any listing |
| **Job Seekers** | View profiles, subscription status, suspend accounts |
| **Employers** | Manage employer accounts, plans, verification |
| **Subscriptions** | MRR summary, plan distribution, bulk updates |
| **Messages** | View all internal messages |
| **Settings** | Site name, contact email, Stripe keys, SMTP config |
| **Analytics** | Site-wide traffic, conversion, revenue charts |

### Payments (Stripe)
| Feature | Detail |
|---|---|
| **Subscription Checkout** | Stripe Checkout for all subscription plans |
| **Feature Boost Purchase** | One-time payment for featured job listings |
| **Webhook Handler** | `checkout.session.completed`, `customer.subscription.*`, `invoice.*`, refunds |
| **Idempotency** | `stripe_events` table deduplicates all webhook events |
| **Cancel Flow** | Cancel via portal → Stripe API → DB downgrade → notification |
| **Grace Period** | Past-due subscriptions downgraded after 7 days via cron |

---

## 🗂 Project Structure

```
habesha-jobs/
├── index.php                  # Homepage
├── find-jobs.php              # Job search with filters
├── job-detail.php             # Individual job page
├── pricing.php                # Pricing page (seekers + employers)
├── terms.php                  # Terms of Service
├── privacy-policy.php         # Privacy Policy (GDPR)
├── disclaimer.php             # Disclaimer
├── contact.php                # Contact form
├── register.php               # Job seeker registration
├── login.php                  # Job seeker login
├── verify-email.php           # Email verification
├── dashboard.php              # Seeker dashboard
├── profile.php                # Seeker profile editor
├── resume-builder.php         # Multi-tab resume builder
├── my-applications.php        # Application tracker
├── saved-jobs.php             # Saved jobs manager
├── notifications.php          # Notification center
├── subscription.php           # Seeker subscription/plans
├── billing.php                # Seeker billing/payment history
├── cancel-subscription.php    # Cancel/downgrade (shared)
├── messages.php               # Seeker messaging
├── apply.php                  # Job application form
├── create-checkout.php        # Stripe checkout handler
├── payment-success.php        # Post-payment confirmation
├── stripe-webhook.php         # Stripe webhook endpoint
├── cron.php                   # Cron job (*/15 min)
│
├── employer/
│   ├── register.php           # Employer registration
│   ├── login.php              # Employer login
│   ├── verify-email.php       # Employer email verification
│   ├── index.php              # Employer dashboard
│   ├── post-job.php           # Post/edit job listings
│   ├── jobs.php               # Manage job listings
│   ├── applicants.php         # ATS kanban board
│   ├── analytics.php          # Job & application analytics
│   ├── subscription.php       # Employer plans & usage
│   ├── billing.php            # Invoice history
│   ├── messages.php           # Internal messaging
│   ├── profile.php            # Company profile
│   ├── download-resume.php    # Secure resume download
│   └── create-checkout.php    # Employer Stripe checkout
│
├── admin/
│   ├── index.php              # Admin dashboard
│   ├── pending-jobs.php       # Job approval queue
│   ├── jobs.php               # All jobs management
│   ├── job-seekers.php        # Seeker accounts
│   ├── employers.php          # Employer accounts
│   ├── subscriptions.php      # Subscription management + MRR
│   ├── messages.php           # Message oversight
│   ├── analytics.php          # Site-wide analytics
│   ├── settings.php           # App configuration
│   └── login.php              # Admin login
│
├── includes/
│   ├── bootstrap.php          # App entry point, session, helpers
│   ├── db.php                 # PDO singleton
│   ├── auth.php               # Auth guards, current_seeker(), etc.
│   ├── functions.php          # All helper functions
│   ├── mailer.php             # PHPMailer wrapper
│   ├── header.php             # Global HTML header
│   ├── footer.php             # Global footer + cookie banner
│   ├── seeker-nav.php         # Seeker portal sidebar
│   └── job-card.php           # Reusable job card component
│
├── config/
│   └── config.example.php     # Copy to config.php and fill in values
│
├── database/
│   ├── schema.sql             # Full v2.0 schema (25 tables)
│   ├── schema-delta-v2.sql    # Delta migration from v1
│   └── migrate_v2_additions.sql # Additional v2 columns + tables
│
└── assets/
    ├── css/
    │   ├── styles.css         # Main design system (1900+ lines)
    │   └── admin.css          # Admin panel styles
    └── js/
        └── main.js            # Theme toggle, nav, interactions
```

---

## 🚀 Setup Instructions

### 1. Upload Files
Upload the entire `habesha-jobs/` folder to your web root (e.g., `public_html/`).

### 2. Create Database
```sql
CREATE DATABASE habeshajobs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Then import in this order:
```bash
mysql -u user -p habeshajobs < database/schema.sql
# For fresh install only ↑

# OR for upgrade from v1:
mysql -u user -p habeshajobs < database/schema-delta-v2.sql
mysql -u user -p habeshajobs < database/migrate_v2_additions.sql
```

### 3. Configure
```bash
cp config/config.example.php config/config.php
```
Edit `config/config.php`:
```php
'db' => [
    'host'     => 'localhost',
    'name'     => 'habeshajobs',
    'user'     => 'your_db_user',
    'pass'     => 'your_db_pass',
],
'site' => [
    'url'  => 'https://habeshajob.site',
    'name' => 'Habesha Jobs',
],
'smtp' => [
    'host'     => 'mail.habeshajob.site',
    'user'     => 'noreply@habeshajob.site',
    'pass'     => 'your_smtp_pass',
    'port'     => 587,
    'from'     => 'noreply@habeshajob.site',
    'from_name'=> 'Habesha Jobs',
],
'stripe' => [
    'publishable_key' => 'pk_live_...',
    'secret_key'      => 'sk_live_...',
    'webhook_secret'  => 'whsec_...',
],
```

### 4. Set Up Stripe
1. Create products/prices in your Stripe dashboard matching plan slugs
2. Set webhook endpoint: `https://habeshajob.site/stripe-webhook.php`
3. Enable events: `checkout.session.completed`, `customer.subscription.*`, `invoice.*`

### 5. Set Up Cron
In cPanel → Cron Jobs, add:
```
*/15 * * * * /usr/bin/php /home/youraccount/public_html/cron.php >> /tmp/habesha_cron.log 2>&1
```

### 6. Create Admin Account
```sql
INSERT INTO admins (name, email, password_hash, role, created_at)
VALUES ('Admin', 'admin@habeshajob.site', '$2y$12$HASH_HERE', 'super_admin', NOW());
```
Generate hash: `php -r "echo password_hash('your_password', PASSWORD_BCRYPT, ['cost'=>12]);"`

### 7. File Permissions
```bash
chmod 755 uploads/
chmod 644 config/config.php
```

---

## 💳 Subscription Plans

### Job Seekers
| Plan | Price | Features |
|---|---|---|
| **Free** | $0/mo | 3 applications/mo, basic profile |
| **Pro** | $9/mo | 20 applications/mo, resume builder, priority listing |
| **Premium** | $19/mo | Unlimited applications, featured profile, AI suggestions |

### Employers
| Plan | Price | Features |
|---|---|---|
| **Starter** | $0/mo | 2 active jobs, basic applicant view |
| **Business** | $49/mo | 10 active jobs, ATS kanban, analytics, messaging |
| **Enterprise** | $149/mo | Unlimited jobs, featured boosts, priority support |

---

## 🔒 Security Features
- CSRF tokens on all forms
- Password hashing with `password_hash()` (bcrypt cost 12)
- Prepared statements (PDO) throughout — SQL injection proof
- Email verification for both seekers and employers
- Stripe webhook signature verification (`HMAC-SHA256`)
- Session regeneration on login
- XSS prevention via `htmlspecialchars()` on all output
- Secure resume download (auth-gated, path traversal safe)
- Rate limiting ready (hooks in `auth.php`)

---

## 🌐 URL Structure

```
https://habeshajob.site/                    → Homepage
https://habeshajob.site/find-jobs.php       → Job search
https://habeshajob.site/job-detail.php?slug=... → Job detail
https://habeshajob.site/pricing.php         → Plans & pricing
https://habeshajob.site/register.php        → Seeker registration
https://habeshajob.site/login.php           → Seeker login
https://habeshajob.site/dashboard.php       → Seeker dashboard
https://habeshajob.site/employer/register.php → Employer signup
https://habeshajob.site/employer/           → Employer dashboard
https://habeshajob.site/admin/              → Admin panel
https://habeshajob.site/terms.php           → Terms of Service
https://habeshajob.site/privacy-policy.php  → Privacy Policy
https://habeshajob.site/disclaimer.php      → Disclaimer
```

---

## 📋 Cron Tasks (runs every 15 min)
1. Auto-close jobs past their deadline → status `expired`
2. Unfeature jobs past `featured_until` timestamp
3. Downgrade `past_due` subscriptions after 7-day grace period
4. Send daily job alert digest emails
5. Send weekly job alert digest emails (Mondays)
6. Delete read notifications older than 90 days
7. Delete Stripe event log entries older than 30 days
8. Remove unverified accounts older than 48 hours

---

## 📞 Support
- **Email:** info@habeshajob.site
- **Legal:** legal@habeshajob.site
- **Privacy:** privacy@habeshajob.site
