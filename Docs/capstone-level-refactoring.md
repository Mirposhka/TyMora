# TYMORA DTR — CAPSTONE ENHANCEMENT BRIEF (RIGHT-SIZED)

## Role

You are a senior Laravel engineer. Implement the changes below in the existing Tymora DTR repository. Work in small phases, inspect before changing, and run the test suite after every phase.

This brief supersedes the earlier enterprise roadmap. Do not build a payroll engine, RBAC, audit logs, notifications, API, or live wall. Those are out of scope.

## Repository

- **Path:** `C:\Users\Admin\PHP-LARAVEL-PROJECTS\Tymora-DTR`
- **Stack:** Laravel 8.83.29, PHP 8.5, SQLite by default, Blade, Bootstrap 4, custom `public/assets/css/tymora.css`, PHPUnit, `rats/zkteco`.
- **Demo admin:** `admin@tymora.test` / `Tymora@2026`.
- **Demo employees:** Use PIN `1234`.
- **Existing tests:** `tests/Feature/CoreWorkflowsTest.php` — verify the count and keep them green.

---

## 1. Current-State Audit — Verified Findings

Read the code first and confirm these findings before changing anything.

1. `EmployeeRequestController::approve()` handles `kind = correction` by upserting attendance/time-out rows. For `kind = time_off`, it only changes the request status.
2. Approved time-off does not create leave records, deduct credits, affect the DTR, affect reports, or stop the employee from being counted absent.
3. The `leaves` table currently represents TIME-OUTS (`type = 1`), not leave of absence. The `attendances` table represents TIME-INS (`type = 0`).
4. There is no leave-type, leave-credit, or holiday module.
5. The dashboard absent count and monthly sheet/report treat approved time-off as absence because they only look at attendance rows.
6. `README.md` still documents the old default admin (`admin@mail.com` / `codeastro.com`) — fix this.
7. The app already has a strong foundation: admin dashboard, employee portal, public kiosk, biometric sync, attendance sheet/logs, CSV/XLSX reports, dark mode, and tests. Do not rewrite these.

---

## 2. Objective

Make the leave workflow correct and visible, then package the system for a capstone defense and portfolio.

The capstone story is:

> “A self-service DTR system that turns manual attendance into approved leave records, accurate reports, and employee-visible time records.”

Do not add unrelated modules. The feature scope below is final.

---

## 3. Non-Negotiable Rules

- Inspect the repository and run `php artisan test` before changes. Report the baseline.
- Preserve existing routes, kiosk, employee portal, biometric sync, CSV/XLSX exports, and dark mode. Do not regress them.
- Use existing layouts, Blade patterns, Bootstrap 4 classes, `badge-soft-*` styles, tables, cards, and design tokens. No new frontend framework, npm build, or CSS framework.
- Do not edit `vendor/`.
- Do not add dependencies.
- Use `DB::transaction()` for multi-table writes.
- Validate at every request boundary.
- Use `firstOrCreate` / `updateOrCreate` in seeders. Seeding must be idempotent.
- Keep SQLite compatibility.
- Do not rename existing tables or columns. Keep `leaves` as time-outs; add a separate `leave_entries` table.
- All new code must follow Laravel 8 conventions and PSR-4.
- Do not commit `.env`. Do not expose credentials in logs or UI.
- Work in phases. After each phase, run the full test suite and a manual smoke test. Do not continue if the suite is red.

---

## 4. Phase 1 — Leave Foundation and Approval Loop

### 4.1 Migrations and Models

Create migrations and Eloquent models for:

- **`leave_types`**
  - `id`, `name`, `slug` unique, `annual_credits` decimal(6,2) default 0, `is_paid` boolean default true, `color` nullable, `is_active` boolean default true, timestamps.

- **`leave_credits`**
  - `id`, `emp_id` FK cascade, `leave_type_id` FK cascade, `year` smallint, `allocated` decimal(6,2) default 0, timestamps.
  - **Unique:** `(emp_id, leave_type_id, year)`.
  - Do not store `used`; compute it from approved `leave_entries` to avoid drift.

- **`leave_entries`**
  - `id`, `emp_id` FK cascade, `leave_type_id` FK, `employee_request_id` nullable FK set null, `leave_date` date, `credits` decimal(4,2) default 1, `is_paid` boolean, `note` nullable, timestamps.
  - **Unique:** `(emp_id, leave_date)`.
  - One row per working day of approved leave.

- **`holidays`**
  - `id`, `name`, `holiday_date` date unique, `type` string (`regular` or `special`), `is_paid` boolean default true, timestamps.
  - Store specific dates per year. No recurrence engine.

Add a nullable `leave_type_id` FK to `employee_requests`. Keep the existing `category` field populated with the leave type slug for backward compatibility.

Add relations:
- `Employee::leaveEntries()`, `Employee::leaveCredits()`
- `LeaveType::credits()`, `LeaveType::entries()`
- `EmployeeRequest::leaveType()`, `EmployeeRequest::leaveEntries()`

### 4.2 Fix Time-Off Approval

In `EmployeeRequestController::approve()`:

- For `kind = correction`, preserve the existing behavior.
- For `kind = time_off`:
  1. Load the leave type and validate the request's date range.
  2. Reject cross-year requests with a clear message.
  3. Expand the date range into working days only: Monday–Friday, excluding dates in `holidays`. If no working days remain, reject with a clear message.
  4. Compute the required credits: one full-day credit per working day.
  5. Compute the available balance for that leave type and year:
     $$\text{Available Balance} = \text{allocated} - \sum(\text{leave\_entries.credits for that employee, type, year})$$
  6. If insufficient, return with an error and leave the request pending.
  7. In one transaction:
     - Mark the request approved with reviewer, timestamp, and admin note.
     - Create one `leave_entries` row per working day.
- **Rejection:** no leave entries, no credit changes.

### 4.3 Update DTR, Dashboard, and Reports

Update `CheckController`, `AdminController`, the attendance sheet view, the sheet report view, the portal DTR, and the dashboard:

- Load approved leave entries and holidays for the selected month.
- **Status precedence per employee/day:**
  1. **Present** (attendance exists) — show leave/holiday as a note if relevant.
  2. **Approved leave** (no attendance) — show `Leave: {type}`.
  3. **Paid holiday** (no attendance) — show `Holiday: {name}`.
  4. **Absent**.
- Absence counts and KPIs must exclude approved leave and paid holidays.
- Sheet report summary should include total leave days and holiday days. Keep existing columns stable; add new ones.
- CSV/XLSX exports must include the new labels and keep formula-injection protection.

### 4.4 Tests

Add `tests/Feature/LeaveManagementTest.php` covering:

- Time-off approval creates one leave entry per working day.
- Weekend and holiday dates are skipped.
- Insufficient credits rejects approval and leaves status pending.
- Cross-year request is rejected.
- Approved leave does not count as absent on the dashboard.
- Approved leave appears in DTR/sheet report as Leave.
- Holiday appears as Holiday and is not counted absent.
- Existing suite still passes.

---

## 5. Phase 2 — Admin and Portal UI

### 5.1 Admin

Add routes, controllers, and views for:

- **Leave types CRUD** (`/leave-types`). Use modals, matching existing employee and schedule patterns.
- **Holidays CRUD** (`/holidays`), with month filter.
- **Leave credits:** a compact page or panel to allocate/adjust credits per employee, leave type, and year. Use `updateOrCreate`.
- **Leave calendar:** a simple month grid showing approved leave entries and holidays. No external calendar library.
- **Requests page enhancements:**
  - Show leave type, number of working days, credits required, and balance.
  - Approve/reject with the new validation.
  - Keep the existing correction flow.

Add a **“Leave”** group to the sidebar:
- Leave Types
- Holidays
- Leave Credits
- Leave Calendar

### 5.2 Employee Portal

- Add a leave balance card per leave type.
- **Time-off form:** leave type dropdown, start date, end date, reason, and remaining balance hint.
- **Request history:** type, dates, days, status, admin note.
- **DTR:** show Leave/Holiday labels instead of Absent.

### 5.3 UI Polish

- Use the existing card/table/badge style.
- Add empty states for leave types, holidays, credits, and calendar.
- Make new tables responsive.
- Use clear badges: Leave (`primary`), Holiday (`success`/`neutral`), Absent (`warning`).
- Keep print layouts usable.

### 5.4 Demo Data

Update `DemoDataSeeder` or add a dedicated capstone seeder:

- **Leave types:** Vacation (`15`, paid), Sick (`15`, paid), Personal (`5`, paid), Unpaid (`0`, unpaid).
- **Holidays for the current year:** New Year (`Jan 1`), Labor Day (`May 1`), Independence Day (`Jun 12`), Christmas (`Dec 25`), Rizal Day (`Dec 30`).
- **Credits:** for all seeded employees for the current year.
- **Sample requests:**
  - Approved vacation with leave entries for an employee.
  - Pending sick leave.
  - Rejected personal leave.
- Use dates relative to `now()` so the demo always has upcoming leave.
- Ensure `php artisan migrate:fresh --seed` works and remains idempotent.

### 5.5 Tests

- Leave type CRUD validation.
- Holiday CRUD validation.
- Portal time-off submission with leave type and date range.
- Balance display and insufficient-credit validation.
- Approval/rejection effects.
- Report and portal labels.
- Existing suite still passes.

---

## 6. Phase 3 — Capstone Packaging

### 6.1 Documentation

Update `README.md` and add `docs/` files:

- `docs/USER_MANUAL.md`: admin, employee portal, kiosk.
- `docs/TEST_PLAN.md`: functional, usability, and security test cases/results.
- `docs/CAPSTONE_NOTES.md`: problem, objectives, scope, limitations, assumptions, future work.
- `docs/DEMO_SCRIPT.md`: a 5–7 minute walkthrough.
- Add a simple Mermaid ERD to the README or docs.
- Fix the outdated default admin credentials in the README.
- Document leave rules: Monday–Friday, full-day leave, current-year only, weekends/holidays skipped, credits computed from approved entries.

### 6.2 Screenshot Checklist

Prepare seed data and a checklist for:

1. Admin login.
2. Dashboard with charts and KPIs.
3. Employees list.
4. Schedules.
5. Attendance sheet with Present/Late/Leave/Holiday.
6. Sheet report with summary and export buttons.
7. Requests with pending/approved/rejected.
8. Leave types.
9. Holidays.
10. Leave credits.
11. Leave calendar.
12. Employee portal DTR.
13. Employee portal leave balance and request history.
14. Kiosk time clock.
15. Biometric devices.
16. Mobile and dark-mode views.

### 6.3 Demo Script

Write a 5–7 minute script covering:

- Problem statement.
- Admin dashboard.
- Employee portal and kiosk punch.
- Leave request and approval.
- DTR and sheet report showing Leave/Holiday.
- Reports and exports.
- Closing: real-world value and limitations.

### 6.4 Final QA

- `php artisan migrate:fresh --seed` succeeds on a disposable database.
- `php artisan test` is fully green.
- Smoke test every route manually as admin and employee.
- Verify CSV/XLSX downloads.
- Verify kiosk and portal punches.
- Verify the app works with `APP_DEBUG=false`.
- Verify no sensitive data appears in the UI, logs, or exports.

---

## 7. Optional Stretch — Only If All Must-Haves Pass

Pick at most one:

### Option A — Payslip-lite

Add a print-optimized payslip page based only on the existing monthly sheet report summary. Do not add payroll rates, deductions, or a payroll engine. Include days present, late days, overtime, hours worked, and a clear note that this is an attendance summary, not a statutory payroll document.

### Option B — Live attendance wall

Add an admin-only full-screen page with auto-refresh showing present, late, and absent employees. No websockets; use meta refresh or a simple polling fetch.

> **Note:** Do not implement both.

---

## 8. Business Rules — Defaults

- **Workweek:** Monday–Friday.
- **Full-day leave only:** Half-day leave is out of scope.
- Leave requests must be within one calendar year.
- Weekend dates inside a leave range are ignored and do not consume credits.
- Holiday dates inside a leave range are ignored and do not consume credits.
- Attendance present overrides leave/holiday display; the leave entry remains.
- No payroll, tax, or statutory deductions.
- Admin-only access remains unchanged.
- No new roles or permissions.

---

## 9. Acceptance Criteria

The work is complete only when:

1. Approving a time-off request creates one leave entry per working day and deducts credits.
2. A leave request with insufficient credits cannot be approved.
3. Cross-year and no-working-day requests are rejected with clear messages.
4. Holidays appear by name and are excluded from absence calculations.
5. DTR, attendance sheet, sheet report, portal, and exports show Leave/Holiday correctly.
6. Admin can manage leave types, credits, holidays, and view a leave calendar.
7. Employee portal shows leave balances, request history, and DTR labels.
8. `php artisan migrate:fresh --seed` works with realistic demo data.
9. The full PHPUnit suite passes, including new tests.
10. `README.md` and `docs/` are updated for a capstone/portfolio audience.
11. Existing kiosk, portal, biometric, report, and dark-mode behavior still works.

---

## 10. Execution Protocol

1. Inspect the repo and run the baseline tests. Report the current state and any discrepancies with this brief.
2. Implement Phase 1. Run tests. Report.
3. Implement Phase 2. Run tests. Report.
4. Implement Phase 3. Run final QA.
5. Implement the optional stretch only if all must-haves pass.
6. Do not skip a phase checkpoint. If tests fail, fix them before continuing.
7. Use a disposable database for `migrate:fresh --seed` verification. Do not destroy the user's current demo data without warning.
8. Keep changes focused. Do not rewrite working modules.

---

## 11. Final Report Format

When finished, provide:

- Summary of what changed, by phase.
- New/changed files.
- New migrations, seeders, and routes.
- Test command and full result summary.
- Demo credentials and seeded data summary.
- Screenshot checklist and demo script location.
- Known limitations and assumptions.
- Anything not implemented, with the reason.

---

## 12. What Not to Do

- Do not build a payroll engine, RBAC, audit log, notifications, API, PWA, or roster planner.
- Do not add AI, face recognition, or gamification.
- Do not add a new frontend build pipeline.
- Do not rename `leaves` to `time_outs`.
- Do not break existing tests, routes, kiosk, portal, biometrics, or exports.
- Do not claim completion without running the suite.