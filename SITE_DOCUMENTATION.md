# QA Dashboard — Site Documentation

**Project:** PlumbersStock.com QA System & Release Management Dashboard (`QA-PS-001`)  
**Repository:** `https://github.com/doerrosales-dot/QA_Dashboard_Dev`  
**Stack:** Laravel 13 · PHP 8.3 · SQLite · Tailwind CSS v4 · Vite 8

---

## 1. Overview

The **QA Dashboard** is a centralized web application for tracking bugs and non-bug project work from Trello, managing QA documentation, logging Excel-aligned incident bug reports with email delivery, running and comparing automated release-gate suites, diagnosing errors with replication steps, and recording manual release sign-offs for **PlumbersStock.com (PSLite)**.

---

## 2. Authentication & Security

- **Login (`/login`):** Protected by a shared password configured via `ADMIN_PASSWORD` in `.env` (supports both plaintext and bcrypt hashes).
- **Session Guard:** Custom `auth.desk` middleware protects all dashboard routes.
- **CSRF & Cross-Site Protection:** `RejectCrossSiteWrites` middleware and Laravel CSRF tokens protect all write operations.
- **Rate Limiting:** Dedicated throttles for `login`, `desk`, `sync`, and `comments`.
- **Credential Hygiene:** Trello API keys, tokens, and mail credentials remain server-side in `.env` and are never exposed to the browser.

---

## 3. Site Pages & Features

### 3.1 Bug List (`/`)
- **Trello Integration:** Syncs open cards labeled `bug` or `bugfix` from the configured Trello board (default: `DevDenPH Scrum Board`, ID `5oj0clmi`). Falls back to sample board data when Trello credentials are not configured.
- **KPIs:** Open cards, Bugs, Bugfixes, **Completion** (`bugfixes ÷ (bugs + bugfixes)`), and Overdue.
- **Bug & Bugfix Trend Chart:** Interactive line chart tracking bug volume over **Day**, **Week**, or **Quarter** periods, with a completion-rate series for the same window.
- **Search & Filters:** Filter cards by keyword, Trello list, due state, label (`bug` / `bugfix`), and sort.
- **Card Details & Comments:** View Markdown-rendered descriptions (sanitized), checklists, attachments, and post comments back to Trello (when write-enabled token is configured).

### 3.2 Project List (`/projects`)
- Lists **non-bug** Trello cards whose custom field **Type** is one of:
  - `Marketplaces`
  - `PS & SWP: Frontend`
  - `PS & SWP: Back-end`
  - `GO Green`
- Cards that also carry a `bug` or `bugfix` label remain on **Bug List** only.
- Same search / list / due / sort filters as Bug List; Sync returns to Project List when used from this page.
- Opening a project card keeps **Project List** highlighted in the nav (`?from=projects`).

### 3.3 Documents (`/documents`)
- **Multi-File Upload:** Upload multiple QA specifications, SOPs, Word documents (`.doc`, `.docx`), PDFs, Markdown, or text files at once.
- **Full-Screen Reader Modal:** Open any uploaded document in a distraction-free reading view.

### 3.4 Bug Reports (`/bug-reports`)
- Excel-aligned **QA Report Tracking Table** fields: Test Case ID, Module / Feature, Description, Status, Page Link, Test Procedure, Expected / Actual Result, Conclusion, Environment, Tester, Test Date, Remarks.
- Maintain a **Recipient List** and send selected reports by email.
- Outbound mail uses the incident format:
  - Subject: `[QA] Incident Report - {Test Case ID} [{Status}]`
  - Field table + View Report link + “QA Report Automation” sign-off
- One email per report; all selected recipients share the same To line.
- Configure real delivery with SMTP (for example Gmail). `MAIL_MAILER=log` writes messages to `storage/logs/laravel.log` instead of inboxes and surfaces a UI warning.

### 3.5 QA System Pilot (`/qa-pilot`)
Organized into 9 modules accessible from the left sidebar:

1. **Dashboard & Release Gate (`overview`):**
   - Computes the live release gate automatically:
     - **NO-GO:** Any open Critical defect.
     - **CONDITIONAL:** Zero Critical, one or more open Major defects.
     - **GO:** Zero Critical and zero Major defects.
   - Displays latest pass rates across **Local**, **Dev**, and **Live** environments, the **7 Core Functional Suites** (Login, Registration, Search, Category, Checkout, Orders, Navigation), Playwright smoke status, and **Flake Intelligence** across the last 10 runs.
2. **Test Runner & Scheduler (`runner`):**
   - Live SSE streaming console with log filtering, cache mode toggle (`Normal` vs `No-Cache`), and Stop Run control.
   - Supports 5 runner categories:
     - `deploy_check` — Full Deploy Check (7 Core Suites)
     - `playwright_smoke` — Playwright Live Smoke & Link Crawl
     - `chunk_check` — No-Cache ChunkLoadError & Asset Integrity
     - `seo_redirect_check` — SEO, Legacy Redirects & HTTP 410 Check
     - `compile_pdf` — Compile Failed Tests PDF
   - **Scheduled Runs Manager:** Create, pause/enable, and delete cron-scheduled test runs.
   - **Run History:** Full table of executed runs.
3. **Run Comparison & Regression Diff (`compare`):**
   - Strictly separated by suite category (e.g., Deploy Check runs are only compared against other Deploy Check runs).
   - Compact failure-focused table (baseline fails → target fails, change, status) with auto-compare on dropdown change while preserving scroll position.
4. **Defect Triage & Trello Card Reports (`defects`):**
   - Triage severity (`Critical`, `Major`, `Minor`), ownership (`Frontend - PSLite`, `Backend / API`, `Edge / CDN / Nginx`), and status (`Open`, `In Progress`, `Ready for Re-Test`, `Verified Closed`).
   - Automatic SLA tracking (Critical: +1 hour, Major: +1 day).
   - **Copy Trello Summary** button for quick run summaries.
   - **View Trello Card Report** modal on every defect: generates copy-and-paste Trello Markdown (including Business Rule ID, steps to replicate, expected/actual, cause, fix, and stack trace) without auto-creating Trello cards.
5. **Artifacts & PDF Reports (`artifacts`):**
   - Generates downloadable PDFs formatted to the **PlumbersStock Employee Guide** standard:
     - Post-Deployment Report (`post-deployment-report-latest.pdf`)
     - Failed Tests Report (`failed-tests-latest.pdf`)
6. **Manual Sign-Off & Immutable Audit Trail (`signoff`):**
   - Record release sign-offs with release tag, environment (`dev` / `live`), approver name & role (`QA Engineer`, `Developer`, `Ops Approver`), decision (`GO`, `CONDITIONAL`, `NO-GO`), and a 4-item manual real-browser checklist (Express Wallets, Worldpay/Stripe, Freight/Liftgate, Cloudflare Browser Verification).
   - Every run, triage change, and sign-off is appended to the **Immutable Audit Trail**.
7. **Alerting & Webhooks (`alerts`):**
   - Configure Slack, Microsoft Teams, or Custom JSON webhooks with trigger toggles, **Send Test Alert**, Enable/Disable, and Delete.
8. **4-Week QA Pilot Tracker (`pilot`):**
   - Interactive milestone checklist tracking Weeks 1–4 of the QA-PS-001 rollout.
9. **QA-PS-001 SOP (`guide`):**
   - Reference guide for the 5-Layer QA Pipeline.

### 3.6 Error Diagnostics (`/error-diagnostics`)
- Standalone diagnostic view pairing each failure with:
  - **Business Rule ID** (`BR-*`)
  - **Expected vs. Actual Error**
  - **Steps to Replicate**
  - **Possible Cause** & **Recommended Fix / Approach**
  - **Stack Trace**
  - **Screenshot Lightbox & Upload** (attach or replace annotated screenshots per defect).

### 3.7 Saved Triages (`/saved-triages`)
- Dedicated filterable ledger of all triaged defects with KPI counts and filters for search, severity, ownership, status, and environment.

---

## 4. Environment Variables

| Variable | Required | Default | Description |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Yes | Auto-generated if omitted | Laravel encryption key |
| `APP_URL` | Yes | `http://127.0.0.1:8471` | Public base URL of the app |
| `ADMIN_PASSWORD` | Yes | *(none)* | Shared login password for `/login` |
| `DB_CONNECTION` | No | `sqlite` | Database driver (`sqlite`, `mysql`, `pgsql`) |
| `DB_DATABASE` | No | `database/database.sqlite` | Path to SQLite file or DB name |
| `TRELLO_API_KEY` | No | *(empty)* | Trello REST API key for live Bug List sync |
| `TRELLO_TOKEN` | No | *(empty)* | Trello REST API token |
| `TRELLO_BOARD_ID` | No | `5oj0clmi` | Target Trello board ID |
| `TRELLO_CACHE_SECONDS` | No | `180` | Cache TTL for Trello API responses |
| `MAIL_MAILER` | No | `log` | Mail transport (`log`, `smtp`, …) |
| `MAIL_HOST` / `MAIL_PORT` | No | — | SMTP host/port (e.g. `smtp.gmail.com` / `587`) |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | No | — | SMTP credentials (Gmail App Password recommended) |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | No | — | From identity for incident emails |

---

## 5. Running Locally

### Prerequisites
- PHP 8.3+
- Composer 2+
- Node.js 20+ & npm

### Setup & Start
```bash
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=QaPilotSeeder --force
php artisan serve --host=127.0.0.1 --port=8471
```
Open **http://127.0.0.1:8471** and sign in with `ADMIN_PASSWORD`.

### Running Tests
```bash
php artisan test --compact
```

---

## 6. Deployment

### Option A: Render (Free Tier via Blueprint)
The repository includes `Dockerfile`, `docker-entrypoint.sh`, and `render.yaml`.
1. Sign in at [render.com](https://render.com) with GitHub.
2. Click **+ New → Blueprint** and select `doerrosales-dot/QA_Dashboard_Dev`.
3. Set `ADMIN_PASSWORD` when prompted (Trello / mail keys are optional).
4. Click **Apply**. On each boot, `docker-entrypoint.sh` runs migrations and seeds the QA Pilot demo data automatically.

### Option B: Laravel Cloud
1. Sign in at [cloud.laravel.com](https://cloud.laravel.com) and click **New Application**.
2. Connect `doerrosales-dot/QA_Dashboard_Dev` (`main` branch).
3. Configure:
   - **Build command:** `composer install --no-dev && npm ci && npm run build`
   - **Deploy command:** `php artisan migrate --force`
4. Attach a database, set `ADMIN_PASSWORD` (and optional `TRELLO_*` / `MAIL_*` variables), and deploy.
