<div align="center">

<img src="public/assets/images/tymora-logo.svg" alt="Tymora DTR Logo" width="64" height="64" />

# Tymora DTR

**Daily Time Record & Attendance Management — Hybrid Biometrics, Web Kiosk, and Employee Portal**

![Version](https://img.shields.io/badge/version-v1.0-0F766E)
![PHP](https://img.shields.io/badge/PHP-%5E7.3%20%7C%20%5E8.0-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-8.65-FF2D20?logo=laravel&logoColor=white)
![Database](https://img.shields.io/badge/Database-SQLite%20%7C%20MySQL%20%7C%20PgSQL-003B57?logo=sqlite&logoColor=white)
![Hardware](https://img.shields.io/badge/Biometrics-ZKTeco%20TCP%2F4370-0F766E)
![License](https://img.shields.io/badge/License-MIT-15803D)

</div>

---

## Contents

- [Purpose](#purpose)
- [Goal](#goal)
- [What's in the app](#whats-in-the-app)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Run the project](#run-the-project)
- [Connect Database & Biometric Hardware](#connect-database--biometric-hardware)
- [Contributing & Deploy](#contributing--deploy)
- [Repository layout](#repository-layout)
- [Brand](#brand)
- [More documentation](#more-documentation)

---

## Purpose

Small and mid-sized teams running physical biometric scanners alongside remote or hybrid staff often struggle with fragmented attendance sheets, manual late/overtime math, and zero self-service visibility for employees. **Tymora DTR** consolidates biometric logs, front-desk kiosk punches, controlled remote check-ins, and payroll-ready monthly reporting into one server-rendered Laravel application.

### Who it's for
- **HR & Operations Admins** managing employee rosters, shift schedules, daily attendance, leave/correction requests, and monthly payroll exports.
- **On-site & Hybrid/Remote Employees** checking in via office biometrics or approved remote access and tracking their own DTR history.

### What makes it different
1. **Hybrid Punch Control with Source Accountability:** Combines ZKTeco biometric scanners, an IP-lockable front-desk web kiosk (`KIOSK_ALLOWED_IPS`), and a per-employee **Allow Remote / WFH Punch** toggle—tagging every record with its source (`Biometric`, `Kiosk`, `Remote`, `Manual`) and IP address.
2. **Zero Frontend Build Pipeline:** Pure server-rendered Blade, static Bootstrap 4 + custom CSS token theming (with zero-flash Dark Mode), native SVG/CSS analytics, and PHP `ZipArchive` multi-sheet `.xlsx` + CSV exports—no Node/Webpack build step required.
3. **Transactional Integrity by Default:** Database composite unique indexes prevent duplicate daily punches; multi-step mutations (sheet reconciliation, employee/schedule updates, and correction approvals) run inside atomic `DB::transaction()` blocks with configurable per-shift grace periods.

---

## Goal

**Current Stage:** `v1.0` (Local / Self-Hosted Office LAN Release)

| Goal | Success Signal / How Tymora Verifies It |
| --- | --- |
| Eliminate duplicate & corrupted daily logs | Composite unique indexes on `(emp_id, date, type)` + transactional Time In/Out enforcement |
| Fast monthly attendance & payroll exports | Constant-query monthly sheet/report (`<= 10` queries on `/check`) + 1-click CSV & 2-tab `.xlsx` export |
| Transparent hybrid attendance tracking | Every punch tagged with `Biometric`, `Kiosk`, `Remote`, or `Manual` + IP; per-employee remote toggle |
| Employee self-service DTR & corrections | Dedicated `/portal` for personal DTR history, CSV/print, PIN updates, and admin-approved requests |
| Zero-regression core workflows | Automated PHPUnit suite (`tests/Feature/CoreWorkflowsTest.php`, 15 passing tests) |

---

## What's in the app

- **Admin Analytics Dashboard (`/admin`):**
  - KPI cards with period deltas (**Present Today**, **On-Time Rate**, **Late Today**, **MTD Overtime**).
  - Interactive **7D / 30D** stacked attendance chart with hover/focus readout and click-to-drill-down into that date's logs.
  - Native SVG **Today's Breakdown** donut ring, filterable **Today's Check-In Feed**, **Not Checked In Today** list, and **Shift Coverage** bars.
- **Employees & Schedules (`/employees`, `/schedule`):**
  - Full CRUD with optional Kiosk/Portal PIN, **Allow Remote / WFH Punch** toggle, overnight shift support, configurable **Grace Period (`grace_minutes`)**, and schedule deletion guards when staff are assigned.
- **Monthly Attendance Sheet & Payroll Report (`/check`, `/sheet-report`):**
  - Month-selectable sticky-column grid with transactional check/uncheck reconciliation.
  - **Monthly Payroll Summary** (Days Present, Late Days, Late Time, Overtime, Hours Worked), print layout, formula-safe **CSV export**, and native 2-tab **Excel (`.xlsx`)** export (`Payroll Summary` + `Daily Attendance`).
- **Attendance Logs (`/attendance`):**
  - Filter by date range, employee, status (`On Time` / `Late`), and source (`Biometric` / `Kiosk` / `Remote` / `Manual` with IP tooltip), plus manual Add/Edit/Delete with automatic Late/Overtime recalculation.
- **Employee Self-Service Portal (`/portal`):**
  - Rate-limited **ID/Email + PIN** sign-in; personal monthly KPIs, daily DTR history, CSV export, print view, self-service PIN change, and 1-click **Remote Time In / Out** (only when admin-enabled).
- **Time-Off & Missed-Punch Requests (`/requests`):**
  - Employees submit Vacation/Sick/Personal time-off or missed-punch corrections from `/portal`; approving a correction automatically upserts `Attendance`/`Leave` and recalculates Late/Overtime.
- **Biometric Device Sync (`/finger_device`):**
  - Manage ZKTeco devices over TCP/UDP port `4370`: register by IP + serial number, safely push employees without overwriting existing device UIDs, import attendance logs, and clear device memory (`POST` + CSRF protected).
- **Front-Desk Time Clock (`/`) & Theme Support:**
  - Public live clock + rate-limited ID/Email + PIN Time In / Time Out kiosk, plus persistent Light/Dark mode across Admin and Employee Portal.

---

## How it works

Tymora DTR is a monolithic **Laravel 8** application serving Blade views over session-based authentication (standard Laravel auth + `RoleMiddleware` for admins, dedicated session auth for the Employee Portal). All attendance writes—whether from ZKTeco hardware, the public kiosk, the employee portal, or admin corrections—funnel through shared transactional controller logic into SQLite (or MySQL/PostgreSQL), while Excel `.xlsx` and CSV reports are generated directly in PHP using `ZipArchive` and `fputcsv`.

```mermaid
flowchart LR
    subgraph Clients
        A[Admin Browser]
        E[Employee Portal]
        K[Front-Desk Kiosk]
    end

    subgraph Server["Laravel 8 Application (PHP)"]
        R[Web Routes & Middleware]
        C[Controllers & Validation]
        X[Native CSV / XLSX Exporter]
    end

    subgraph Storage["Database"]
        DB[(SQLite / MySQL / PgSQL)]
    end

    subgraph Hardware["Office LAN"]
        ZK[ZKTeco Biometric Devices :4370]
    end

    A -->|HTTPS / Session + Role| R
    E -->|ID/Email + PIN Session| R
    K -->|POST /punch + Optional IP Lock| R
    R --> C
    C --> DB
    C --> X
    C <-->|TCP/UDP rats/zkteco| ZK
```

---

## Requirements

### Local runtime requirements
| Requirement | Version / Notes |
| --- | --- |
| PHP | `^7.3 \| ^8.0` (verified on PHP 8.5) |
| Composer | 2.x |
| PHP Extensions | `pdo_sqlite` (default) or `pdo_mysql` / `pdo_pgsql`, `zip` (`.xlsx` export), `sockets` (ZKTeco sync), `mbstring`, `openssl`, `xml` |

### Full-feature / deploy requirements
| Requirement | Purpose |
| --- | --- |
| Web Server (Nginx / Apache) + HTTPS | Production serving & secure session cookies |
| MySQL / PostgreSQL *(optional)* | Recommended over SQLite for concurrent multi-admin deployments |
| LAN / VPN access to port `4370` | Required only when syncing physical ZKTeco biometric scanners |
| Static Office IP *(optional)* | Required if locking `/` kiosk via `KIOSK_ALLOWED_IPS` |

### Main packages (`composer.json`)
| Package | Version | Role |
| --- | --- | --- |
| `laravel/framework` | `^8.65` | Core MVC framework, Eloquent ORM, routing, auth, migrations |
| `rats/zkteco` | `^002.0` | ZKTeco biometric scanner communication library |
| `laravel/ui` | `^3.3` | Authentication controller scaffolding |
| `laravel/sanctum` | `^2.11` | API token authentication scaffolding |
| `guzzlehttp/guzzle` | `^7.0.1` | HTTP client |
| `phpunit/phpunit` | `^9.5.10` | Feature & unit test runner (dev) |

---

## Run the project

```bash
git clone https://github.com/Mirposhka/TyMora.git
cd TyMora
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windows PowerShell: New-Item database\database.sqlite -ItemType File
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000` (Kiosk), `/portal/login` (Employee Portal), or `/login` (Admin).

> **Default seeded admin (`DatabaseSeeder.php`):** `admin@mail.com` / `codeastro.com`. Change this immediately after signing in via the top-right account menu → **Change Password**.

### CLI commands
| Command | Description |
| --- | --- |
| `php artisan serve` | Start local development server (`http://127.0.0.1:8000`) |
| `php artisan migrate --seed` | Run all database migrations and seed the default admin + role |
| `php artisan test` | Run PHPUnit test suite against `:memory:` SQLite (`15` tests) |
| `php artisan route:list` | Inspect all registered routes and middleware |
| `php artisan view:clear` | Clear compiled Blade template cache |

### Environment variables
| Variable | Default / Example | Where to get / Notes |
| --- | --- | --- |
| `APP_NAME` | `"Tymora DTR"` | Display name for the app |
| `APP_ENV` | `local` | Set to `production` in prod |
| `APP_KEY` | *(generated)* | Generate with `php artisan key:generate` |
| `APP_DEBUG` | `true` | Set to `false` in production |
| `APP_URL` | `http://localhost` | Your deployed base URL |
| `APP_TIMEZONE` | `UTC` | Valid PHP timezone (e.g., `Asia/Manila`) used for attendance timestamps |
| `KIOSK_ALLOWED_IPS` | *(empty)* | Comma-separated office IPs allowed to punch on `/` without remote flag; empty allows any IP |
| `DB_CONNECTION` | `sqlite` | `sqlite`, `mysql`, or `pgsql` (`config/database.php`) |
| `DB_DATABASE` | `database/database.sqlite` | Path (SQLite) or DB name (MySQL/PgSQL); add `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` for MySQL/PgSQL |

---

## Connect Database & Biometric Hardware

### Database setup
1. **SQLite (default):** Ensure `database/database.sqlite` exists and `DB_CONNECTION=sqlite` is set in `.env`.
2. **MySQL / PostgreSQL (optional):** Create an empty database and set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
3. Run migrations and seed the initial admin account:
   ```bash
   php artisan migrate --seed
   ```

### ZKTeco biometric scanner setup
1. Connect the ZKTeco device to the same LAN/VPN as the Laravel server (default TCP/UDP port `4370`) and verify the PHP `sockets` extension is enabled.
2. Sign in as Admin, open **Biometric Devices → Add Device** (`/finger_device/create`), and enter the device name and IPv4 address. Tymora connects and reads the device serial number automatically.
3. Click **Push Staff** to enroll employees onto the scanner safely (preserving existing UIDs), and **Sync Logs** to import attendance and compute late/overtime records.

---

## Contributing & Deploy

```mermaid
flowchart LR
    F[feature/* branch] --> D[development branch]
    D -->|PR + php artisan test| L[Local / Office LAN Server]
```

### How to contribute
1. Branch off `development`: `git checkout -b feature/your-change`.
2. Make focused changes and add/update coverage in `tests/Feature/CoreWorkflowsTest.php`.
3. Run the full test suite before opening a PR:
   ```bash
   php artisan test
   ```
4. Open a pull request against `development` with a short summary of changes and screenshots for UI updates.

### Self-hosting (Local / Office LAN)
This project is designed to run locally or on an office LAN server with zero paid hosting required. Point Nginx/Apache to `public/` (or run `php artisan serve --host=0.0.0.0 --port=8000` on your office host), set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_TIMEZONE` in `.env`, and optionally restrict `/` to your lobby kiosk via `KIOSK_ALLOWED_IPS`.

---

## Repository layout

```text
Tymora-DTR/
├── app/
│   ├── Helpers/FingerHelper.php              # ZKTeco connection & serial helper
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AdminController.php           # Analytics dashboard & admin password update
│   │   │   ├── AttendanceController.php      # Logs CRUD/filters & shared recordPunch()
│   │   │   ├── BiometricDeviceController.php # ZKTeco CRUD, staff push, log sync/clear
│   │   │   ├── CheckController.php           # Monthly sheet, payroll summary, CSV & .xlsx export
│   │   │   ├── EmployeeController.php        # Employee CRUD + PIN & remote punch toggle
│   │   │   ├── EmployeePortalController.php  # Employee portal auth, DTR, remote punch, requests
│   │   │   ├── EmployeeRequestController.php # Admin approve/reject time-off & corrections
│   │   │   ├── LeaveController.php           # Same-day overtime calculator
│   │   │   └── ScheduleController.php        # Shift schedule CRUD + grace period
│   │   ├── Middleware/RoleMiddleware.php     # Admin role enforcement
│   │   └── Requests/                         # FormRequest validators
│   ├── Models/                               # Employee, Schedule, Attendance, Leave, Latetime, Overtime, EmployeeRequest, FingerDevices, User, Role
│   └── Providers/AppServiceProvider.php      # Sidebar pending-request count composer
├── config/                                   # Laravel app, auth, database, session configs
├── database/
│   ├── migrations/                           # Schema + unique indexes, source tracking, grace period, requests
│   └── seeders/DatabaseSeeder.php            # Idempotent default admin & role seeder
├── public/assets/
│   ├── css/tymora.css                        # Design tokens, dark mode, analytics, print styles
│   ├── css/attendanceFront.css               # Time clock kiosk styles
│   ├── js/attendanceFront.js                 # Live 12-hour clock script
│   └── js/app.js                             # Sidebar & layout controls
├── resources/views/
│   ├── admin/                                # Dashboard, employees, schedules, check, sheet-report, attendance, requests, fingerDevices
│   ├── auth/login.blade.php                  # Admin sign-in
│   ├── includes/                             # Employee/schedule modals, flash & validation banners
│   ├── layouts/                              # Master, blank, welcome, head, header, sidebar, footer
│   ├── portal/                               # Employee portal login & DTR dashboard
│   └── welcome.blade.php                     # Public Employee Time Clock kiosk
├── routes/web.php                            # All web, kiosk, portal, and admin routes
└── tests/Feature/CoreWorkflowsTest.php       # End-to-end feature test suite
```

---

## Brand

Defined in `public/assets/css/tymora.css` and `public/assets/css/attendanceFront.css`:

### Color palette
| Token | Light Mode | Dark Mode | Usage |
| --- | --- | --- | --- |
| `--tymora-accent` | `#0f766e` | `#14b8a6` | Primary buttons, active indicators, On-Time bars |
| `--tymora-accent-hover` | `#115e59` | `#0d9488` | Primary hover states |
| `--tymora-bg` | `#f8fafc` | `#0b1120` | Page canvas background |
| `--tymora-surface` | `#ffffff` | `#111827` | Cards, modals, tables, topbar |
| `--tymora-sidebar` | `#0f172a` | `#090e1a` | Navigation sidebar & kiosk backdrop |
| `--tymora-ink` | `#0f172a` | `#f1f5f9` | Primary text |
| `--tymora-muted` | `#475569` | `#94a3b8` | Secondary labels & metadata |
| `--tymora-border` | `#e2e8f0` | `#1f2937` | Card, table, and input borders |
| `--tymora-success` | `#15803d` | `#86efac` | On-time & approved badges |
| `--tymora-warning` | `#d97706` | `#fcd34d` | Late & pending badges |
| `--tymora-danger` | `#dc2626` | `#fca5a5` | Destructive actions & rejected badges |

### Brand assets
- Logo: `public/assets/images/tymora-logo.svg`
- Favicon: `public/assets/images/favicon.ico`
- Default account avatar: `public/assets/images/profile-icon.png`
- Core theme stylesheet: `public/assets/css/tymora.css`
- Kiosk stylesheet: `public/assets/css/attendanceFront.css`

---

## More documentation

| Document / Reference | Purpose |
| --- | --- |
| [`routes/web.php`](routes/web.php) | Complete route map for Kiosk, Employee Portal, and Admin panel |
| [`database/migrations/`](database/migrations/) | Full schema history and uniqueness constraints |
| [`tests/Feature/CoreWorkflowsTest.php`](tests/Feature/CoreWorkflowsTest.php) | Executable specification of core DTR workflows |
| [`.env.example`](.env.example) | Environment configuration reference |

---

<div align="center">

**Tymora DTR** &middot; Built with Laravel 8 &middot; Maintained by [@Mirposhka](https://github.com/Mirposhka)

</div>
