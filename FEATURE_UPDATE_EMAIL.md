# Feature Update Email — Ready to Send

**To:** *[stakeholders / QA team / investors]*  
**From:** Doer Rosales / QA Desk  
**Subject:** QA Dashboard Update — Project List, Bug Reports Email, and Completion Tracking

---

Hi team,

We’ve shipped several new capabilities on the **PlumbersStock QA Dashboard**. Here’s what’s new and how to use it.

### 1. Project List (beside Bug List)
A dedicated **Project List** page now tracks non-bug Trello work separately from bugs.

- Cards appear when their custom field **Type** is one of:
  - Marketplaces
  - PS & SWP: Frontend
  - PS & SWP: Back-end
  - GO Green
- Cards labeled `bug` / `bugfix` stay on **Bug List** only (bug labels take priority).
- Same search, list, due, and sort filters as Bug List; Sync from this page returns you to Project List.
- Nav correctly highlights Project List when you open a project card.

### 2. Bug Reports + Incident Email Delivery
**Bug Reports** lets you log incidents in the Excel QA Report Tracking format and email them out.

- Fields: Test Case ID, Module / Feature, Description, Status, Page Link, Test Procedure, Expected / Actual, Conclusion, Environment, Tester, Test Date, Remarks
- Maintain a **Recipient List**, select reports, and use **Send Selected**
- Each report goes out as an incident-style email:
  - Subject: `[QA] Incident Report - {Test Case ID} [{Status}]`
  - Field summary + View Report link + QA sign-off
- Real delivery uses SMTP (e.g. Gmail). Log mode writes to the app log instead of inboxes.

### 3. Bug List — Completion Rate & Trend Chart
Bug List KPIs now include **Completion**:

- Formula: `bugfixes ÷ (bugs + bugfixes)`
- The trend chart shows bugs reported over Day / Week / Quarter **and** a completion-rate series for the same window
- Chart layout is full-width and compact so the board view stays readable

### 4. Run Comparison — Clearer Regression Diff
The Pilot **Run Comparison** table is denser and lighter: baseline fails → target fails, change, and status — focused on failures, with auto-compare when you change the run dropdowns.

### 5. Updated Documentation
Accompanying materials are refreshed for this release:

- `SITE_DOCUMENTATION.md`
- `QA_Dashboard_Site_Documentation.pdf`
- `QA_Dashboard_Visual_Walkthrough.pdf` (live screenshots of the new pages)

### Where to look
| Feature | Path |
| :--- | :--- |
| Bug List | `/` |
| Project List | `/projects` |
| Bug Reports | `/bug-reports` |
| Run Comparison | `/qa-pilot` → Compare |
| Docs / Walkthrough | Project root PDFs |

Repo: https://github.com/doerrosales-dot/QA_Dashboard_Dev

Happy to walk through any of these live or answer questions.

Best regards,  
Doer Rosales  
QA Desk — PlumbersStock.com
