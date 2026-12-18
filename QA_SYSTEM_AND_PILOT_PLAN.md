# Quality Assurance (QA) System & Pilot Plan — PlumbersStock.com

**Project Code:** `QA-PS-001`  
**Product:** PlumbersStock Lite (PSLite) — https://www.plumbersstock.com  
**Dashboard:** QA Dashboard (`/qa-pilot`)  
**Repository:** `https://github.com/doerrosales-dot/QA_Dashboard_Dev`  
**Document Version:** 1.5 · December 17, 2026

---

## 1. Purpose

This document defines the **Quality Assurance (QA) System** and the **4-Week Pilot Plan** for PlumbersStock.com. It describes how releases are verified through a five-layer pipeline, how the automated **Release Gate** is computed, how defects are triaged, and how the pilot rolls out across four weeks with measurable KPIs.

The live operator surface for this plan is the **QA System Pilot** module in the QA Dashboard (`/qa-pilot`).

**Desk execution note:** By default the dashboard runner and scheduled jobs use **simulation mode** (`QA_SIMULATION_MODE=true`) — an in-desk assertion catalog that records gates and history for training and pilot UX. Layers 2–3 in the storefront repo (`pnpm run test:deploy`, Playwright) remain the source of truth for production release evidence until a real suite worker is connected and simulation mode is turned off.

---

## 2. Scope

| In scope | Out of scope |
| :--- | :--- |
| Deploy-check suites (~681 assertions + edge cases) across Local, Dev, and Live | Full load / performance testing |
| Playwright live smoke & link crawl | Penetration testing |
| ChunkLoadError / asset integrity & SEO redirect checks | Vendor payment-processor certification |
| Defect triage, SLA, diagnostics, and copy-ready Trello reports | Automatic Trello card creation |
| Manual real-browser sign-off (wallets, freight, Cloudflare) | Changing storefront application code |
| Post-Deployment and Failed Tests PDF reports | Customer support tooling |
| 4-week pilot milestones and KPI audit | Permanent org-wide process redesign beyond pilot sign-off |

---

## 3. Roles

| Role | Responsibilities |
| :--- | :--- |
| **QA Lead** | Owns gate decision inputs, PDF attachment discipline, pilot KPI audit, SOP training; sole owner of **Admin** (approve registrations, manage users) |
| **QA Tester** | Executes suites, logs defects with BR IDs / steps, toggles pilot milestones |
| **Release Manager** | Schedules pre-deploy Dev and post-deploy Live verification windows |
| **Frontend / Backend / Edge owners** | Accept triage ownership, fix within SLA, request re-test |
| **Ops Approver** | Records release sign-off for production |
| **Product Owner** | Training, pilot sign-off presentation to Ecommerce Operations |

### 3.1 Dashboard sign-in

Operators sign in with a **named account** (`DeskOperatorSeeder`; default password `admin`) or the shared `ADMIN_PASSWORD` (default `admin`) plus **name + role**. Audit log entries use `DeskActor` so actions are attributable.

New operators can **register** at `/register`; accounts stay **pending** until a **QA Lead** approves them in **Admin** (`/admin/users`). Only QA Lead can open the Admin panel.

---

## 4. Release Gate Logic

The dashboard computes a live gate from **open** defects:

| Gate | Rule |
| :--- | :--- |
| **NO-GO** | Any open **Critical** defect |
| **CONDITIONAL** | Zero Critical, one or more open **Major** defects |
| **GO** | Zero Critical and zero Major defects |

Cloudflare Turnstile challenges (`HTTP 403` / `cf-mitigated: challenge`) on headless probes are **not** automatic crash blockers. They are flagged for **Manual Browser Verification** and checked during Layer 5 sign-off.

---

## 5. Five-Layer QA Pipeline (SOP)

| Layer | Scope | Tooling / Scripts | Cadence |
| :--- | :--- | :--- | :--- |
| **1. Static & Unit** | Type safety, linting, buy-box/pricing helpers | TypeScript, ESLint, Vitest | Every PR / commit |
| **2. Automated Deploy-Check** | 7 suites (~681 assertions + edge cases): Login, Registration, Search, Category, Checkout, Orders, Navigation | `scripts/qa-deploy-check.ts` / `pnpm run test:deploy` | Pre-deploy (Dev) & post-deploy (Live) |
| **3. Playwright E2E Smoke** | HTTP health, ChunkLoadError, soft-404s, header/nav/footer crawl | `e2e/smoke/site-pages.spec.ts` / `pnpm run test:e2e:live` | Post-deploy & daily |
| **4. Automated Reporting** | Post-Deployment PDF + Failed Tests PDF + Trello summary | `scripts/compile-failed-tests-pdf.ts` / Dashboard PDF builders | After every deploy-check |
| **5. Manual Exploratory Sign-Off** | Worldpay, Stripe wallets, Express Checkout, freight liftgate, Cloudflare sessions | Real browser + `docs/STORE_BUSINESS_LOGIC.md` | Every production release |

### 5.1 Core functional suites (Layer 2)

Target aggregate pass rate **≥ 99.0%** across approximately **681** assertions (including expanded edge cases).

1. Login  
2. Registration  
3. Search  
4. Category  
5. Checkout  
6. Orders  
7. Navigation  

### 5.2 Additional runner categories (Dashboard)

| Runner | Purpose |
| :--- | :--- |
| `deploy_check` | Full Deploy Check (7 Core Suites) |
| `playwright_smoke` | Playwright Live Smoke & Link Crawl |
| `chunk_check` | No-Cache ChunkLoadError & Asset Integrity |
| `seo_redirect_check` | SEO, Legacy Redirects & HTTP 410 Check |
| `compile_pdf` | Compile Failed Tests PDF |

---

## 6. Environments

| Environment | Key | Typical target | When to run |
| :--- | :--- | :--- | :--- |
| **Local** | `local` | `http://localhost:3000` | Developer / QA sandbox |
| **Dev / Staging** | `dev` | `http://dev.lite.plumbersstock.com` | Pre-deploy regression before promoting a build |
| **Live Production** | `live` | `https://www.plumbersstock.com` | Within **15 minutes** after deploy |

Runner **Target Environment** in `/qa-pilot?tab=runner` maps to these keys. Invalid values fall back to `live`.

---

## 7. Defect Triage & Diagnostics

### 7.1 Severity & SLA

| Severity | SLA target | Gate impact |
| :--- | :--- | :--- |
| **Critical** | +1 hour | Forces **NO-GO** while open |
| **Major** | +1 day | Forces **CONDITIONAL** while open |
| **Minor** | Best effort | Does not alone block GO |

### 7.2 Ownership buckets

- Frontend - PSLite  
- Backend / API  
- Edge / CDN / Nginx  

### 7.3 Status workflow

`Open` → `In Progress` → `Ready for Re-Test` → `Verified Closed`

### 7.4 Required diagnostic fields

Every logged defect should include:

- Business Rule ID (`BR-*`)  
- Expected vs Actual  
- Steps to Replicate  
- Possible Cause & Recommended Fix  
- Stack Trace (when available)  
- Screenshot (optional, lightbox / upload in dashboard)  

### 7.5 Trello reporting rule

The dashboard generates **copy-ready Markdown** Trello card reports. It does **not** auto-create Trello cards. Operators paste summaries manually to keep the board free of noise.

---

## 8. Manual Release Sign-Off (Layer 5)

Recorded in `/qa-pilot?tab=signoff` with an audit trail entry (`QaAuditLog`, actor from `DeskActor`).

### 8.1 Real-browser checklist

1. **Express Checkout wallets** — Google Pay, Apple Pay, Amazon Pay, Link, PayPal launch and return valid shipping/payment states.  
2. **Standard Checkout** — Worldpay Card + Stripe “More ways to pay” (Affirm, Cash App Pay, Crypto) without duplicate-charge risk.  
3. **Freight residential & liftgate** — Oversized items trigger freight quotes and liftgate selection accurately.  
4. **Cloudflare-verified browser session** — Turnstile/WAF does not block real shoppers on checkout or login.  

### 8.2 Sign-off fields

- Release tag (e.g. `v2026.12.14-pslite`)  
- Environment (`live` / `dev`)  
- Reviewer name & role (`QA Engineer`, `Developer`, `Ops Approver`)  
- Decision (`GO` / `CONDITIONAL` / `NO-GO`)  
- Notes / fix ETA  

---

## 9. Pilot KPIs

| KPI | Target |
| :--- | :---: |
| Suite pass rate | ≥ **99.0%** |
| Critical escapes | **0** |
| Post-deploy verification time | ≤ **15 minutes** |
| PDF compilation success | **100%** |
| Triage SLA compliance | Crit **&lt;1h** · Maj **&lt;1d** |

---

## 10. Four-Week Pilot Plan

Interactive tracker: `/qa-pilot?tab=pilot`.

### Week 1 — Baseline & Tooling Freeze

| Milestone | Owner |
| :--- | :--- |
| Freeze the 7 deploy-check suites and Playwright smoke route catalog (`e2e/smoke/routes.ts`) | QA Lead |
| Document & ticket known baseline defects (e.g. LIVE-CO002 / NL012, NL146b / NL146) | QA Tester |
| Verify auto-generation of `post-deployment-report-latest.pdf` and `failed-tests-latest.pdf` | QA Lead |

### Week 2 — Dev & Pre-Deploy Gate Integration

| Milestone | Owner |
| :--- | :--- |
| Execute full deploy-check on Dev before deploy and Live within 15 min after deploy | Release Manager |
| Enforce Go/No-Go checklist and attach PDF reports to each release card | QA Lead |
| Train QA, Support, and Engineering on failure PDF reports and `STORE_BUSINESS_LOGIC.md` | Product Owner |

### Week 3 — Coverage Expansion

| Milestone | Owner |
| :--- | :--- |
| Add authenticated Playwright smoke tests for Account Overview, Orders, Address Book & Lists | QA Tester |
| Add no-cache ChunkLoadError / asset integrity checks post-deployment | Frontend - PSLite |
| Standardize manual checks for Express Checkout wallets and Worldpay/Stripe returns | QA Lead |

### Week 4 — Pilot Review, KPI Audit & Full Rollout

| Milestone | Owner |
| :--- | :--- |
| Audit all 4 weeks of release reports against Pilot KPIs | QA Lead |
| Tune flaky checks and finalize Cloudflare bot-challenge handling rules | Engineering |
| Present Pilot Sign-Off Report & permanent QA SOP to Ecommerce Operations | Product Owner |

---

## 11. Dashboard Module Map

All modules live under `/qa-pilot` (left sidebar tabs):

| Tab | Function |
| :--- | :--- |
| `overview` | Live gate, Local/Dev/Live pass rates, 7-suite breakdown, flake intelligence |
| `runner` | SSE live runner, cache mode, stop control, scheduled jobs, run history |
| `compare` | Category-scoped regression diff (compact failure table) |
| `defects` | Triage, SLA, Copy Trello Summary, copy-ready card report modal |
| `artifacts` | Download Post-Deployment & Failed Tests PDFs |
| `signoff` | Manual checklist + immutable audit trail |
| `alerts` | Slack / Teams / custom JSON webhooks |
| `pilot` | 4-week milestone tracker + KPI cards |
| `guide` | In-app 5-Layer SOP reference |

Related desk pages outside Pilot:

- Bug List `/` · Project List `/projects` · Documents `/documents`  
- Bug Reports `/bug-reports` · Error Diagnostics `/error-diagnostics` · Saved Triages `/saved-triages`  

---

## 12. Suggested Operating Cadence

1. **Every PR** — Layer 1 (unit / lint / types).  
2. **Pre-deploy (Dev)** — Layer 2 deploy-check; gate must not be NO-GO.  
3. **Post-deploy (Live, ≤15 min)** — Layer 2 + Layer 3 smoke; compile Layer 4 PDFs.  
4. **Same window** — Triage new defects; attach PDFs to the release card.  
5. **Production cut** — Complete Layer 5 checklist; record sign-off.  
6. **Daily** — Keep Live smoke schedules enabled; host must run `schedule:work` + `queue:work` (or Docker entrypoint loops). Watch webhook alerts for NO-GO / pass-rate / regression.  
7. **Weekly** — Update pilot milestones; review SLA compliance.  

---

## 13. Exit Criteria (Pilot Complete)

The pilot is ready for permanent rollout when:

1. All Week 1–4 milestones are completed or formally deferred with owners.  
2. KPI targets in Section 9 are met for a consecutive release window agreed by QA Lead + Ops Approver.  
3. Cloudflare challenge handling rules are documented and trained.  
4. Permanent SOP (this document + in-app Guide tab) is accepted by Ecommerce Operations.  

---

## 14. Related Artifacts

| Artifact | Location |
| :--- | :--- |
| Site Documentation | `SITE_DOCUMENTATION.md` / `QA_Dashboard_Site_Documentation.pdf` |
| Visual Walkthrough | `QA_Dashboard_Visual_Walkthrough.pdf` |
| This Pilot Plan | `QA_SYSTEM_AND_PILOT_PLAN.md` / `QA_System_and_Pilot_Plan.pdf` |
| Runner & Scheduler guide | `RUNNER_SCHEDULER.md` / `Runner_Scheduler.pdf` |
| In-app SOP | `/qa-pilot?tab=guide` |
| In-app Pilot Tracker | `/qa-pilot?tab=pilot` |
| Store business logic (manual checks) | `docs/STORE_BUSINESS_LOGIC.md` (storefront repo) |

---

*PlumbersStock.com · QA-PS-001 · Confidential — Internal & Investor Documentation*
