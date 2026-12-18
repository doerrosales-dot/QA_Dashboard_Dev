# QA Dashboard — Site Documentation

**Project:** PlumbersStock.com QA System & Release Management Dashboard (`QA-PS-001`)  
**Repository:** `https://github.com/doerrosales-dot/QA_Dashboard_Dev`  
**Stack:** Laravel 13 · PHP 8.3 · SQLite · Tailwind CSS v4 · Vite 8  
**Document Version:** 1.7 · December 17, 2026

---

## 1. Overview

The **QA Dashboard** is a centralized web application for tracking bugs and non-bug project work from Trello, managing QA documentation, logging Excel-aligned incident bug reports with email delivery, running and comparing release-gate suites, diagnosing errors with replication steps, recording manual release sign-offs, and administering operator accounts for **PlumbersStock.com (PSLite)**.

### 1.1 Quick navigation map

| Where | URL | Who can open it |
| :--- | :--- | :--- |
| Sign in | `/login` | Everyone |
| Bug List | `/` | Any signed-in desk session |
| Project List | `/projects` | Any signed-in desk session |
| Documents | `/documents` | Any signed-in desk session |
| QA System Pilot | `/qa-pilot` | Any signed-in desk session |
| Error Diagnostics | `/error-diagnostics` | Any signed-in desk session |
| Saved Triages | `/saved-triages` | Any signed-in desk session |
| Bug Reports | `/bug-reports` | Any signed-in desk session |
| **Register** | `/register` | Guests (creates pending account) |
| **Admin · Users** | `/admin/users` | **QA Lead** only |

Top nav order: Bug List → Project List → Documents → QA System Pilot → Error Diagnostics → Saved Triages → Bug Reports → **Admin** (QA Lead only).

### 1.2 System flowcharts

#### Site architecture

Operator entry through `/login`, then the `auth.desk` session guard opens the desk modules. **Admin** appears for QA Lead / Ops Approver roles.

![QA Dashboard site architecture flowchart](public/images/docs/site-architecture.png)

#### Five-layer release pipeline

Layers 1–5 verify the storefront; open defects drive the live **NO-GO / CONDITIONAL / GO** gate; triage and sign-off close the loop in the Pilot desk.

![QA-PS-001 five-layer release pipeline flowchart](public/images/docs/release-pipeline.png)

#### Runner & scheduler

Manual SSE suite runs and cron-driven schedules both execute through `QaSuiteRunner`, then may fire `QaWebhookDispatcher` alerts.

![Test runner and scheduler flowchart](public/images/docs/runner-scheduler.png)

---

## 2. Site instructions (visual aides)

Use this section as the operator how-to. Pair it with the [Visual Walkthrough](QA_Dashboard_Visual_Walkthrough.pdf) for live page screenshots.

### 2.1 How to sign in

1. Open `/login` (local default `http://127.0.0.1:8471/login`).
2. **Operator path:** enter email (`qa.lead@desk.local`) + password `admin`.
3. **Shared path:** leave email blank, enter **name**, **role**, and password `admin`.
4. Click **Open QA Dashboard**. The header shows the current `DeskActor` (name · role).

| Path | Fill these fields | Typical use |
| :--- | :--- | :--- |
| Operator account | Email + password | Named seeded users (`DeskOperatorSeeder`) |
| Shared desk password | Name + role + password | Quick desk access; pick **QA Lead** or **Ops Approver** to unlock Admin |

![How to sign in flowchart](public/images/docs/how-to-login.png)

### 2.2 Registration (QA Lead approval)

1. From `/login`, open **Register for QA Lead approval** (or go to `/register`).
2. Enter name, email, requested role (**not** QA Lead), and password (8+ characters).
3. Submit — account is created as **pending** and cannot sign in yet.
4. A **QA Lead** opens **Admin** → **Pending registrations** → **Approve** (optionally change role) or **Reject**.

### 2.3 Admin panel — manage users

1. Sign in as **QA Lead** (operator `qa.lead@desk.local` *or* shared password + role **QA Lead**).
2. Click **Admin** in the top navigation (after Bug Reports), or open `/admin/users`.
3. **Pending registrations** — approve or reject public sign-ups.
4. **Approved & rejected accounts** — edit credentials (name, email, role; blank password keeps current).
5. **Create user** — QA Lead can create an already-approved operator immediately.

Ops Approver, QA Engineer, and Developer cannot open Admin (`403`).

![Admin panel navigation flowchart](public/images/docs/admin-panel.png)

### 2.4 Daily desk workflow

Recommended order for a release-day or triage shift:

1. Sign in → 2. Sync **Bug List** → 3. Review **Project List** → 4. Upload/read **Documents** → 5. Check Pilot **gate** → 6. **Run** a suite → 7. **Compare** runs → 8. **Triage** defects → 9. Fill **Diagnostics** → 10–11. Log & email **Bug Reports** → 12. Record **Sign-off**.

![Daily desk workflow flowchart](public/images/docs/daily-desk-workflow.png)

### 2.5 Bug Reports — create and send

1. Open `/bug-reports` → **Recipients** → add emails.
2. **New report** → fill Excel-aligned fields (Test Case ID, Module, Procedure, Expected/Actual, etc.).
3. Attach up to 5 screenshots → **Save Bug Report**.
4. In **Send reports**, select reports + recipients → **Send Bug Reports**.
5. With `MAIL_MAILER=smtp`, mail goes to inboxes; with `log`, check `storage/logs/laravel.log` (UI shows a warning).

![Bug report create and send flowchart](public/images/docs/bug-report-flow.png)

### 2.6 Defect triage loop

1. From a suite failure (or manual find), open **Defect Triage** (`/qa-pilot?tab=defects`).
2. Set severity, ownership, status, SLA.
3. Use **Copy Trello Summary** / Markdown modal — paste into Trello yourself (no auto card create).
4. Complete **Error Diagnostics** (steps, cause, fix, screenshot).
5. Confirm the record on **Saved Triages**.
6. Watch the overview **gate**: Critical → NO-GO, Major only → CONDITIONAL, none → GO.

![Defect triage loop flowchart](public/images/docs/triage-loop.png)

### 2.7 Local setup & start

![Local setup and start flowchart](public/images/docs/local-setup.png)

---

## 3. Authentication & Security

- **Login (`/login`)** supports two paths:
  1. **Operator account** — email + password (seed with `php artisan db:seed --class=DeskOperatorSeeder`; defaults include `qa.lead@desk.local` / `admin`).
  2. **Shared desk password** — `ADMIN_PASSWORD` in `.env` (default `admin`; plaintext or bcrypt), plus required **name** and **role** so actions are attributable.
- Session stores `desk.authenticated`, `desk.actor_name`, and `desk.actor_role` (`DeskActor`). The header shows the current operator.
- **Admin access:** `DeskActor::canManageUsers()` — **QA Lead only** (approved `qa_lead` operator, or shared-password desk role **QA Lead**). Guarded by `desk.admin` middleware.
- **Registration:** `/register` creates `status=pending` users; they cannot sign in until a QA Lead approves them.
- **Session Guard:** Custom `auth.desk` middleware protects all dashboard routes.
- **CSRF & Cross-Site Protection:** `RejectCrossSiteWrites` middleware and Laravel CSRF tokens protect write operations.
- **Rate Limiting:** Dedicated throttles for `login`, `desk`, `sync`, and `comments`.
- **Credential Hygiene:** Trello API keys, tokens, and mail credentials remain server-side in `.env`.

| Seeded operator | Email | Default password | Desk admin? |
| :--- | :--- | :---: | :---: |
| QA Lead | `qa.lead@desk.local` | `admin` | Yes |
| QA Tester | `qa.tester@desk.local` | `admin` | No |
| Ops Approver | `ops@desk.local` | `admin` | No |

---

## 4. Site Pages & Features

### 4.1 Bug List (`/`)
- **Trello Integration:** Syncs open cards labeled `bug` or `bugfix` from the configured Trello board (default: `DevDenPH Scrum Board`, ID `5oj0clmi`). Falls back to sample board data when Trello credentials are not configured.
- **KPIs:** Open cards, Bugs, Bugfixes, **Completion** (`bugfixes ÷ (bugs + bugfixes)`), and Overdue.
- **Bug & Bugfix Trend Chart:** Interactive line chart for **Day**, **Week**, or **Quarter**, with a completion-rate series.
- **Search & Filters:** Keyword, Trello list, due state, label (`bug` / `bugfix`), and sort.
- **Card Details & Comments:** Markdown descriptions (sanitized), checklists, attachments, and comments back to Trello when a write-capable token is configured.

### 4.2 Project List (`/projects`)
- Lists **non-bug** Trello cards whose custom field **Type** is one of:
  - `Marketplaces`
  - `PS & SWP: Frontend`
  - `PS & SWP: Back-end`
  - `GO Green`
- Cards that also carry a `bug` or `bugfix` label remain on **Bug List** only.
- **Blocked** cards are excluded from Project List.
- Same search / list / due / sort filters as Bug List; Sync returns here when used from this page.
- Opening a project card keeps **Project List** highlighted (`?from=projects`).

### 4.3 Documents (`/documents`)
- **Multi-File Upload:** PDF, Word, Markdown, text, and related office formats (up to 20 MB each, up to 20 files).
- **Full-Screen Reader:** PDF iframe preview; text/Markdown book view; download for unsupported preview types.

### 4.4 Bug Reports (`/bug-reports`)
- Excel-aligned **QA Report Tracking Table** fields: Test Case ID, Module / Feature, Description, Status, Page Link, Test Procedure, Expected / Actual Result, Conclusion, Environment, Tester, Test Date, Remarks.
- Optional **screenshots** (PNG/JPG/WebP) attached to incident emails.
- **Recipient List** with Select all / Clear helpers; send selected reports by email.
- Subject: `[QA] Incident Report - {Test Case ID} [{Status}]`.
- Configure real delivery with SMTP. `MAIL_MAILER=log` writes to `storage/logs/laravel.log` and shows a UI warning.

### 4.5 QA System Pilot (`/qa-pilot`)
Nine modules in the left sidebar. A **Simulation mode** banner appears when `QA_SIMULATION_MODE=true` (default): runner tiles and schedules use the in-desk catalog (`QaDeployCheckPlan` / `QaSuiteRunner`), not a live pnpm/Playwright checkout.

1. **Dashboard & Release Gate (`overview`):**
   - Gate from open defects: **NO-GO** (any Critical), **CONDITIONAL** (Major only), **GO** (none).
   - Local / Dev / Live pass rates, 7 Core Suites, Playwright smoke, Flake Intelligence (last 10 runs).
2. **Test Runner & Scheduler (`runner`):**
   - SSE live console, cache mode, Stop Run / Refresh history.
   - **Target Environment:** `local` → `http://localhost:3000`, `dev` → `http://dev.lite.plumbersstock.com`, `live` → `https://www.plumbersstock.com`.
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

### 4.6 Error Diagnostics (`/error-diagnostics`)
Business Rule ID, expected/actual, steps to replicate, cause/fix, stack trace, screenshot lightbox & upload.

### 4.7 Saved Triages (`/saved-triages`)
Filterable ledger of triaged defects with KPI counts.

### 4.8 Admin · Users (`/admin/users`)
- **Nav:** **Admin** link (after Bug Reports) for **QA Lead** only.
- **Pending registrations:** Approve (assign role) or reject public `/register` requests.
- **List:** Approved and rejected operators — name, email, role, status, created time.
- **Edit credentials:** Name, email, role; optional password change (min 8 characters; blank keeps current).
- **Create user:** QA Lead creates an immediately approved operator (`POST /admin/users`).
- **Routes:** `admin.users.index` · `create` · `store` · `edit` · `update` · `approve` · `reject` under `desk.admin` middleware.

### 4.9 Register (`/register`)
Public form to request an operator account. Creates a **pending** user; sign-in is blocked until QA Lead approval. Cannot request the QA Lead role.

---

## 5. Target Environments (Runner)

Suite runs and schedules use a **Target Environment** key. Resolved URLs match `QaSuiteRunner`:

| Environment | Key | Target URL | When to run |
| :--- | :--- | :--- | :--- |
| **Local** | `local` | `http://localhost:3000` | Developer / QA sandbox |
| **Dev / Staging** | `dev` | `http://dev.lite.plumbersstock.com` | Pre-deploy regression before promoting a build |
| **Live Production** | `live` | `https://www.plumbersstock.com` | Within **15 minutes** after deploy |

Invalid environment values fall back to `live`. Overview KPIs show separate Local / Dev / Live pass rates for the latest `deploy_check` runs.

---

## 6. Environment Variables

| Variable | Required | Default | Description |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Yes | Auto-generated if omitted | Laravel encryption key |
| `APP_URL` | Yes | `http://127.0.0.1:8471` | Public base URL |
| `ADMIN_PASSWORD` | No* | `admin` | Shared login password (*or* seed operator users) |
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

## 7. Running Locally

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

## 8. Deployment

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

## 9. Related Documentation

| Document | Files |
| :--- | :--- |
| Site Documentation | `SITE_DOCUMENTATION.md` · `QA_Dashboard_Site_Documentation.pdf` |
| Visual Walkthrough | `QA_Dashboard_Visual_Walkthrough.pdf` |
| QA System & Pilot Plan | `QA_SYSTEM_AND_PILOT_PLAN.md` · `QA_System_and_Pilot_Plan.pdf` |
| Runner & Scheduler | `RUNNER_SCHEDULER.md` · `Runner_Scheduler.pdf` |

---

*PlumbersStock.com · QA-PS-001 · Internal documentation*
