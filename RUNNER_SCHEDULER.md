# Runner & Scheduler — User Guide

**Module:** QA System Pilot → **2. Runner & Scheduler**  
**URL:** `/qa-pilot?tab=runner`  
**Project:** PlumbersStock.com QA System & Pilot Plan (`QA-PS-001`)  
**Document Version:** 1.4 · December 17, 2026

This page is where operators trigger release-gate suites, watch live console output, manage recurring smoke-check schedules, and review run history.

### Simulation mode (default)

When `QA_SIMULATION_MODE=true` (default), suite tiles and scheduled jobs run the **in-desk catalog** (`App\Services\QaSuiteRunner` + `QaDeployCheckPlan`). Console lines include `[simulation]`. A yellow **Simulation mode** banner appears on Pilot pages.

Set `QA_SIMULATION_MODE=false` only after a real pnpm/Playwright worker host is wired to the desk.

---

## 1. How to open it

1. Sign in to the QA Dashboard (`/login`).
2. Open **QA System Pilot** in the top navigation.
3. In the left sidebar, choose **2. Runner & Scheduler**.

You can also go directly to:

```text
/qa-pilot?tab=runner
```

---

## 2. Quick start — run a suite

1. Set **Target Environment**
   - `Live` → `https://www.plumbersstock.com` (`live`)
   - `Dev / Staging` → `http://dev.lite.plumbersstock.com` (`dev`)
   - `Local` → `http://localhost:3000` (`local`)

| Environment | Key | Target URL |
| :--- | :--- | :--- |
| **Local** | `local` | `http://localhost:3000` |
| **Dev / Staging** | `dev` | `http://dev.lite.plumbersstock.com` |
| **Live Production** | `live` | `https://www.plumbersstock.com` |

2. Set **Cache Mode**
   - `Normal Cache` — default cached asset behavior
   - `No-Cache (Fresh Assets)` — appends a no-cache style pass (useful after deploys / ChunkLoadError hunts)
3. Click one of the suite tiles:
   - **Full Deploy Check**
   - **Playwright Live Smoke & Link Crawl**
   - **No-Cache ChunkLoadError & Asset Integrity**
   - **SEO, Legacy Redirects & HTTP 410 Check**
   - **Compile Failed Tests PDF**
4. Watch the **Live Console** stream lines as the run progresses.
5. When finished, note the gate summary in the console status bar (for example `Finished — Gate: CONDITIONAL (678/681, 99.56%)`).
6. Optionally click **Refresh history** to reload the page and see the new row in **Run History**.

### Console controls

| Control | What it does |
| :--- | :--- |
| **Filter logs...** | Client-side filter over the lines already streamed for this run |
| **Stop Run** | Closes the SSE connection and marks the console as cancelled by the operator |
| **Refresh history** | Reloads the Runner page so Run History / schedules refresh from the database |

Color cues in the console:

- Green-ish lines for `[PASS]` / `GO`
- Red-ish lines for `FAIL` / `[MAJOR]` / `NO-GO`
- Amber-ish lines for Cloudflare / `CONDITIONAL`

---

## 3. Available suites

| Tile | Runner key | Command shown in UI | Purpose |
| :--- | :--- | :--- | :--- |
| Full Deploy Check | `deploy_check` | `pnpm run test:deploy` | 7 core suites (Login, Registration, Search, Category, Checkout, Orders, Navigation) plus named cases / edge cases |
| Playwright Live Smoke & Link Crawl | `playwright_smoke` | `pnpm run test:e2e:live` | Site-page smoke + header/nav/footer crawl health |
| No-Cache ChunkLoadError & Asset Integrity | `chunk_check` | `scripts/check-chunk-integrity.ts --no-cache` | Fresh HTML/JS chunk integrity after deploy |
| SEO, Legacy Redirects & HTTP 410 Check | `seo_redirect_check` | `/cart`, `/checkout` & retired categories | Legacy redirect and retired-category checks |
| Compile Failed Tests PDF | `compile_pdf` | `scripts/compile-failed-tests-pdf.ts` | Compile the failed-tests PDF artifact |

### Full Deploy Check detail

The deploy check catalog lives in `App\Services\QaDeployCheckPlan` and currently covers **~681 assertions** across 7 suites.

While a deploy check streams, the console emits:

- `[suite n/7] …` — suite rollup
- `[case] …` — sample happy-path cases
- `[edge-case] …` — edge scenarios (session recovery, tracking-param isolation, checkout intent expiry, CMS rewrite, etc.)
- `[fail] …` — live-known failures (when environment is Live)
- `[edge] …` — Cloudflare Turnstile / no-cache notes
- `[gate] …` — final pass rate + Critical/Major/Minor + gate

On **Live**, the seeded / simulated plan currently surfaces:

- 1 Minor Search failure (`LIVE-SRCH08`)
- 2 Major Checkout failures (`LIVE-CO002 / NL012`, `NL146b / NL146`)
- Cloudflare Turnstile challenge flagged for **manual browser verification**

On **Local** / **Dev**, the same catalog runs green (GO).

---

## 4. How the Test Runner works

### 4.1 Browser → server flow

```text
Suite tile click
    → EventSource GET /qa-pilot/runs/stream
         ?runner=...
         &environment=...
         &cache_mode=...
    → Server streams SSE events:
         event: log   data: {"line":"..."}
         event: done  data: {"id":..., "gate":..., "passed":..., "total":..., "pass_rate":...}
    → Browser appends lines to #live-console-output
    → On done: status bar updates; Stop hides; Refresh history appears
```

Key route:

- `GET /qa-pilot/runs/stream` → `QaPilotController@streamRun` (`qa-pilot.runs.stream`)

### 4.2 What the server does during a run

1. `QaPilotController@streamRun` delegates to `QaSuiteRunner::simulate()` (while simulation mode is on).
2. Validates / normalizes environment, runner key, and cache mode.
3. Streams progress lines over **Server-Sent Events** (`event: log` / `event: done`).
4. Computes totals, severity counts, pass rate, and release gate:
   - **NO-GO** if Critical > 0
   - **CONDITIONAL** if Critical = 0 and Major > 0
   - **GO** otherwise
5. Persists a `qa_test_runs` row and an audit entry via `DeskActor` (`run.completed`).
6. Calls `QaWebhookDispatcher::dispatchForRun()` for enabled alert rules.
7. Emits the final `done` SSE payload (includes `simulation: true` when applicable).

### 4.3 Important behavior notes

- Results are stored in SQLite so Overview, Compare, Artifacts, and Sign-Off can use them.
- Stopping a run closes the browser SSE connection; a cancelled stream may not finish a complete `done` payload.
- Invalid runner/environment query values fall back to safe defaults.

---

## 5. Scheduled Runs Manager — how to use it

The lower half of the Runner tab manages recurring smoke-check **definitions**.

### 5.1 Seeded examples

On first seed, the desk creates sample jobs such as:

| Name | Env | Suite | Cron | Label | Default |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Daily Live Production Smoke Check | live | deploy_check | `0 8 * * *` | Daily at 8:00 AM | Active |
| Post-Deploy No-Cache Chunk Integrity Check | live | chunk_check | `*/30 * * * *` | Every 30 min (Post-Deploy Window) | Active |
| Pre-Deploy Dev Regression Gate | dev | playwright_smoke | `0 14 * * 1-5` | Weekdays at 2:00 PM | Paused |

### 5.2 Add a schedule

1. Expand **+ Add Scheduled Smoke Check**.
2. Fill in:
   - **Job Name** — human label
   - **Environment** — `local` (`http://localhost:3000`) / `dev` (`http://dev.lite.plumbersstock.com`) / `live` (`https://www.plumbersstock.com`)
   - **Suite** — deploy check, Playwright smoke, chunk check, or SEO/redirect check
   - **Cache Mode** — normal or no-cache
   - **Cron Expression** — e.g. `0 8 * * *`
   - **Human Schedule Label** — e.g. `Daily at 8:00 AM`
3. Click **Save Schedule**.

The new job starts **enabled**, with `next_run_at` set about one hour ahead, and an audit log entry is recorded.

### 5.3 Pause / enable / delete

| Action | Effect |
| :--- | :--- |
| **Pause** | Sets `enabled = false`, clears `next_run_at` |
| **Enable** | Sets `enabled = true`, sets `next_run_at` about one hour ahead |
| **Delete** | Removes the scheduled job row |

Routes:

- `POST /qa-pilot/schedules` → create
- `PATCH /qa-pilot/schedules/{schedule}/toggle` → pause/enable
- `DELETE /qa-pilot/schedules/{schedule}` → delete

### 5.4 Scheduler scope (current desk behavior)

The Scheduled Runs Manager **stores and manages** recurring job configuration in SQLite (`qa_scheduled_jobs`).

It is the operational registry for:

- which suite should run
- against which environment
- on what cadence (cron + human label)
- whether the job is Active or Paused

**Scheduler wiring:** enabled jobs are dispatched by `php artisan qa:dispatch-due-schedules` (every minute via Laravel’s scheduler). Each due job runs the in-desk suite catalog when `QA_SIMULATION_MODE=true` (default), persists a `QaTestRun`, updates `last_run_at` / `next_run_at`, and fires matching webhook rules. Set `QA_SIMULATION_MODE=false` only after a real pnpm/Playwright worker is available. Docker boots a `schedule:run` loop + `queue:work` alongside the HTTP server.

---

## 6. Run History

The **Run History** table lists recent `QaTestRun` records:

| Column | Meaning |
| :--- | :--- |
| Timestamp | When the run started (China time formatting) |
| Env | `local` / `dev` / `live` |
| Suite / Command | Command string recorded for the run |
| Pass / Total | Assertion counts and pass rate |
| Duration | Seconds |
| Gate | `GO` / `CONDITIONAL` / `NO-GO` |
| Artifacts | Shortcuts to Post-Deployment PDF and Deploy Check Markdown |

After a successful streamed run, reload the page (or use **Refresh history**) to see the newest row.

Related downloads (also available from Artifacts / Quick Reports):

- Post-Deployment Report PDF → `/qa-pilot/reports/post-deployment`
- Deploy Check Markdown → `/qa-pilot/reports/deploy-check.md`
- Failed Tests PDF → `/qa-pilot/reports/failed-tests`

---

## 7. How results feed the rest of the Pilot

| Downstream module | How Runner data is used |
| :--- | :--- |
| **Dashboard & Gate** | Latest deploy-check runs per environment + gate computation from open Critical/Major defects |
| **Run Comparison** | Compares runs of the **same** `runner_type` only |
| **Defect Triage** | Live failures from deploy check map to known defect codes / triage records |
| **Artifacts** | PDFs/Markdown summarize latest Live deploy-check outcomes |
| **Audit Trail** | Every completed run and schedule create/toggle/delete is logged |

Release gate reminder:

- **NO-GO** → any open Critical defect
- **CONDITIONAL** → no Critical, one or more open Major defects
- **GO** → no open Critical or Major defects

---

## 8. Operator checklist

### Pre-deploy (Dev)

1. Open Runner & Scheduler.
2. Environment = **Dev** (`http://dev.lite.plumbersstock.com`), Cache = **Normal** (or No-Cache if validating a fresh build).
3. Run **Full Deploy Check**.
4. Optionally run **Playwright Smoke**.
5. Confirm gate is not **NO-GO** before promoting.

### Post-deploy (Live, within ~15 minutes)

1. Environment = **Live**.
2. Run **Full Deploy Check** (consider **No-Cache** once).
3. Run **Chunk Integrity** and/or **SEO & Redirect** checks as needed.
4. If Cloudflare Turnstile is flagged, complete **manual browser verification** on Sign-Off.
5. Download Post-Deployment / Failed Tests PDFs from Artifacts.
6. Record Sign-Off with the correct decision.

### Daily cadence

1. Keep a **Daily Live** schedule enabled in Scheduled Runs Manager.
2. Ensure the host runs Laravel’s scheduler + queue worker (`schedule:work` / `queue:work`, or the Docker entrypoint loops).
3. Review Run History, Compare, and webhook delivery status for regressions.

---

## 9. Troubleshooting

| Symptom | What to check |
| :--- | :--- |
| Console stays on “Idle” | Click a suite tile; confirm you are on `?tab=runner` |
| Stream ends immediately | Session may have expired — re-login, then retry |
| Stop Run does nothing visible | Connection already closed; reload and start a new run |
| History missing the latest run | Click **Refresh history** / reload the page |
| Gate is CONDITIONAL on Live | Expected while seeded Major checkout defects remain open — triage or close them |
| Numbers still show old ~599 totals | Existing SQLite seed may pre-date the expanded catalog — reset/migrate local DB or reseed so `QaDeployCheckPlan` totals load |

---

## 10. Code map (for maintainers)

| Piece | Location |
| :--- | :--- |
| Runner UI + console JS + schedule forms | `resources/views/qa-pilot/partials/runner.blade.php` |
| SSE + schedule CRUD + webhook test | `app/Http/Controllers/QaPilotController.php` |
| Suite simulation / persist | `app/Services/QaSuiteRunner.php` |
| Deploy-check case/edge catalog | `app/Services/QaDeployCheckPlan.php` |
| Webhook auto-dispatch | `app/Services/QaWebhookDispatcher.php` |
| Due-schedule command | `app/Console/Commands/DispatchDueQaSchedules.php` (`qa:dispatch-due-schedules`) |
| Scheduled job worker | `app/Jobs/RunScheduledQaSuite.php` |
| Scheduler registration | `routes/console.php` |
| Simulation / seed config | `config/qa.php` |
| Persisted runs / schedules | `QaTestRun` · `QaScheduledJob` |
| Demo seed (explicit only) | `database/seeders/QaPilotSeeder.php` |
| Tests | `QaDeployCheckTest`, `QaPilotTest`, `OfficialReadinessBuildTest`, `QaDeployCheckPlanTest` |

---

## 11. Related docs

- [Runner_Scheduler.pdf](Runner_Scheduler.pdf) — printable operator guide (this document)
- [SITE_DOCUMENTATION.md](SITE_DOCUMENTATION.md) — full site map
- [QA_SYSTEM_AND_PILOT_PLAN.md](QA_SYSTEM_AND_PILOT_PLAN.md) — QA-PS-001 pilot plan & 5-layer pipeline
