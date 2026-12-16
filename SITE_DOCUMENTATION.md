# QA Dashboard — Site Documentation

**Project:** PlumbersStock.com QA System & Release Management Dashboard (`QA-PS-001`)  
**Repository:** `https://github.com/doerrosales-dot/QA_Dashboard_Dev`  
**Stack:** Laravel 13 · PHP 8.3 · SQLite · Tailwind CSS v4 · Vite 8  
**Document Version:** 1.2 · December 16, 2026

---

## 1. Overview

The **QA Dashboard** is a centralized web application for tracking bugs and non-bug project work from Trello, managing QA documentation, logging Excel-aligned incident bug reports with email delivery, running and comparing release-gate suites, diagnosing errors with replication steps, and recording manual release sign-offs for **PlumbersStock.com (PSLite)**.

---

## 2. Authentication & Security

- **Login (`/login`)** supports two paths:
  1. **Operator account** — email + password (seed with `php artisan db:seed --class=DeskOperatorSeeder`; defaults include `qa.lead@desk.local` / `password`).
  2. **Shared desk password** — `ADMIN_PASSWORD` in `.env` (plaintext or bcrypt), plus required **name** and **role** so actions are attributable.
- Session stores `desk.authenticated`, `desk.actor_name`, and `desk.actor_role` (`DeskActor`). The header shows the current operator.
- **Session Guard:** Custom `auth.desk` middleware protects all dashboard routes.
- **CSRF & Cross-Site Protection:** `RejectCrossSiteWrites` middleware and Laravel CSRF tokens protect write operations.
- **Rate Limiting:** Dedicated throttles for `login`, `desk`, `sync`, and `comments`.
- **Credential Hygiene:** Trello API keys, tokens, and mail credentials remain server-side in `.env`.

---

## 3. Site Pages & Features

### 3.1 Bug List (`/`)
- **Trello Integration:** Syncs open cards labeled `bug` or `bugfix` from the configured Trello board (default: `DevDenPH Scrum Board`, ID `5oj0clmi`). Falls back to sample board data when Trello credentials are not configured.
- **KPIs:** Open cards, Bugs, Bugfixes, **Completion** (`bugfixes ÷ (bugs + bugfixes)`), and Overdue.
- **Bug & Bugfix Trend Chart:** Interactive line chart for **Day**, **Week**, or **Quarter**, with a completion-rate series.
- **Search & Filters:** Keyword, Trello list, due state, label (`bug` / `bugfix`), and sort.
- **Card Details & Comments:** Markdown descriptions (sanitized), checklists, attachments, and comments back to Trello when a write-capable token is configured.

### 3.2 Project List (`/projects`)
- Lists **non-bug** Trello cards whose custom field **Type** is one of:
  - `Marketplaces`
  - `PS & SWP: Frontend`
  - `PS & SWP: Back-end`
  - `GO Green`
- Cards that also carry a `bug` or `bugfix` label remain on **Bug List** only.
- **Blocked** cards are excluded from Project List.
- Same search / list / due / sort filters as Bug List; Sync returns here when used from this page.
- Opening a project card keeps **Project List** highlighted (`?from=projects`).

### 3.3 Documents (`/documents`)
- **Multi-File Upload:** PDF, Word, Markdown, text, and related office formats (up to 20 MB each, up to 20 files).
- **Full-Screen Reader:** PDF iframe preview; text/Markdown book view; download for unsupported preview types.

### 3.4 Bug Reports (`/bug-reports`)
- Excel-aligned **QA Report Tracking Table** fields: Test Case ID, Module / Feature, Description, Status, Page Link, Test Procedure, Expected / Actual Result, Conclusion, Environment, Tester, Test Date, Remarks.
- Optional **screenshots** (PNG/JPG/WebP) attached to incident emails.
- **Recipient List** with Select all / Clear helpers; send selected reports by email.
- Subject: `[QA] Incident Report - {Test Case ID} [{Status}]`.
- Configure real delivery with SMTP. `MAIL_MAILER=log` writes to `storage/logs/laravel.log` and shows a UI warning.

### 3.5 QA System Pilot (`/qa-pilot`)
Nine modules in the left sidebar. A **Simulation mode** banner appears when `QA_SIMULATION_MODE=true` (default): runner tiles and schedules use the in-desk catalog (`QaDeployCheckPlan` / `QaSuiteRunner`), not a live pnpm/Playwright checkout.

1. **Dashboard & Release Gate (`overview`):**
   - Gate from open defects: **NO-GO** (any Critical), **CONDITIONAL** (Major only), **GO** (none).
   - Local / Dev / Live pass rates, 7 Core Suites, Playwright smoke, Flake Intelligence (last 10 runs).
2. **Test Runner & Scheduler (`runner`):**
   - SSE live console, cache mode, Stop Run / Refresh history.
   - Suites: `deploy_check`, `playwright_smoke`, `chunk_check`, `seo_redirect_check`, `compile_pdf`.
   - **Scheduled Runs Manager:** CRUD + pause/enable. Due jobs: `schedule:run` → `qa:dispatch-due-schedules` → `RunScheduledQaSuite`.
   - Completed runs can auto-fire enabled webhooks (`QaWebhookDispatcher`).
   - Operator guide: [RUNNER_SCHEDULER.md](RUNNER_SCHEDULER.md) / [Runner_Scheduler.pdf](Runner_Scheduler.pdf).
3. **Run Comparison (`compare`):** Same-`runner_type` only; compact failure-focused diff.
4. **Defect Triage (`defects`):** Severity, ownership, status, SLA; Copy Trello Summary; copy-ready Markdown modal (no auto card create).
5. **Artifacts (`artifacts`):** Post-Deployment and Failed Tests PDFs (Employee Guide style).
6. **Sign-Off (`signoff`):** Release tag, environment, reviewer, decision, 4-item real-browser checklist; audit trail via `QaAuditLog` + `DeskActor`.
7. **Alerting (`alerts`):** Slack / Teams / JSON webhooks; triggers for NO-GO, regression, pass-rate threshold, scheduled fail; Send Test Alert.
8. **4-Week Pilot (`pilot`):** Milestone checklist Weeks 1–4.
9. **QA-PS-001 SOP (`guide`):** 5-Layer pipeline reference.

### 3.6 Error Diagnostics (`/error-diagnostics`)
Business Rule ID, expected/actual, steps to replicate, cause/fix, stack trace, screenshot lightbox & upload.

### 3.7 Saved Triages (`/saved-triages`)
Filterable ledger of triaged defects with KPI counts.

---

## 4. Environment Variables

| Variable | Required | Default | Description |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Yes | Auto-generated if omitted | Laravel encryption key |
| `APP_URL` | Yes | `http://127.0.0.1:8471` | Public base URL |
| `ADMIN_PASSWORD` | No* | *(none)* | Shared login password (*or* seed operator users) |
| `DB_CONNECTION` | No | `sqlite` | `sqlite`, `mysql`, `pgsql` |
| `DB_DATABASE` | No | `database/database.sqlite` | SQLite path or DB name |
| `QUEUE_CONNECTION` | No | `database` (example) | Use `database` for scheduled suite jobs |
| `SESSION_ENCRYPT` | No | `true` (example) | Encrypt session cookies in production |
| `QA_SIMULATION_MODE` | No | `true` | In-desk suite catalog vs real worker |
| `SEED_DEMO_DATA` | No | `false` | Docker boot may seed demo Pilot + operators |
| `QA_PASS_RATE_ALERT_THRESHOLD` | No | `99` | Webhook pass-rate trigger (%) |
| `TRELLO_API_KEY` / `TOKEN` / `BOARD_ID` | No | — | Live Bug/Project sync |
| `TRELLO_CACHE_SECONDS` | No | `180` | Trello response cache TTL |
| `MAIL_MAILER` | No | `log` | Use `smtp` (or similar) for real inboxes |
| `MAIL_*` | No | — | SMTP host, credentials, from identity |

---

## 5. Running Locally

### Prerequisites
- PHP 8.3+ · Composer 2+ · Node.js 20+ & npm

### Setup & Start
```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=DeskOperatorSeeder --force   # named operators
php artisan db:seed --class=QaPilotSeeder --force         # optional demo Pilot data
php artisan serve --host=127.0.0.1 --port=8471
```

For schedules locally (separate terminals):
```bash
php artisan schedule:work
php artisan queue:work
```

Open **http://127.0.0.1:8471**. Sign in with an operator account or `ADMIN_PASSWORD` + name/role.

**Note:** Request handlers do **not** auto-seed demo data. Empty Pilot/Diagnostics views are expected until you seed or create records.

### Tests
```bash
php artisan test --compact
```
CI: `.github/workflows/tests.yml` on push/PR to `main`.

---

## 6. Deployment

### Option A: Render (Blueprint)
Includes `Dockerfile`, `docker-entrypoint.sh`, `render.yaml`.

1. Blueprint from `doerrosales-dot/QA_Dashboard_Dev`.
2. Set `ADMIN_PASSWORD` (and optional Trello/mail).
3. Boot runs **migrate only** (no wipe). Demo seed only if `SEED_DEMO_DATA=true`.
4. Background `schedule:run` loop + `queue:work` for due QA schedules.
5. Prefer a durable volume or managed DB for production data.

### Option B: Laravel Cloud
1. Connect `doerrosales-dot/QA_Dashboard_Dev` (`main`).
2. Build: `composer install --no-dev && npm ci && npm run build`
3. Deploy: `php artisan migrate --force`
4. Attach DB; set secrets; run a scheduler/queue worker for automation.

---

## 7. Related Documentation

| Document | Files |
| :--- | :--- |
| Site Documentation | `SITE_DOCUMENTATION.md` · `QA_Dashboard_Site_Documentation.pdf` |
| Visual Walkthrough | `QA_Dashboard_Visual_Walkthrough.pdf` |
| QA System & Pilot Plan | `QA_SYSTEM_AND_PILOT_PLAN.md` · `QA_System_and_Pilot_Plan.pdf` |
| Runner & Scheduler | `RUNNER_SCHEDULER.md` · `Runner_Scheduler.pdf` |

---

*PlumbersStock.com · QA-PS-001 · Internal documentation*
