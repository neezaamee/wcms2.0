# Project Blueprint & Context: WCMS (E-Challan & Medical System)

## 1. Project Overview & Tech Stack
- **Application**: Electronic Traffic Challan & Citizen Medical Examination System.
- **Framework**: Laravel 11.x, Livewire 3.x, Alpine.js.
- **UI Theme**: Falcon Admin Theme (Bootstrap 5, FontAwesome 5).
- **Database**: MySQL (Local Laragon `wcms`, Live Shared Hosting via cPanel).
- **Timezone**: `Asia/Karachi` (Pakistan Standard Time, UTC+5) configured in `config/app.php`.
- **Git Branch**: Working branch is `home-laptop-red` on `origin` (`https://github.com/neezaamee/EchallanApp.git`).

---

## 2. Core Modules & Domain Architecture

### A. Citizen Medical Examination Requests (`MedicalRequest`, `Citizen`, `MedicalCenter`)
- **Workflow**:
  1. Super Admin or authorized Staff creates a Medical Examination request for a Citizen (`/medical-requests/create`).
  2. System generates a 24-digit 1Bill PSID under category `MEDICAL`.
  3. Citizen receives a printable 1Bill Challan Slip/Voucher or 80mm Thermal Receipt.
  4. Citizen pays via 1Link 1Bill in banking apps/ATM or at the medical center desk.
  5. Doctor reviews citizen vitals and completes the medical fitness report.
- **Key URLs & Views**:
  - Details Page: `/medical-requests/{id}` (`resources/views/app/medical-requests/show.blade.php`)
  - 80mm Thermal Receipt: `/medical-requests/{id}/thermal` (`?print=1` auto-triggers print; designed for continuous roll 72mm printable width, zero-margin `@page`).
  - 1Bill Voucher (A4 3-copy): `/medical-requests/{id}/voucher` & `/medical-requests/{id}/voucher/pdf`.

### B. Traffic Violations & Challans (`Challan`, `DumpingPoint`, `PickUpPoint`)
- **Workflow**: Traffic officers issue challans against vehicles (Cars, Bikes, Others) at designated dumping/pickup points.
- **Status lifecycle**: `pending` -> `paid` (or `impounded` -> `released`).
- **PSID Heads**: `TRAFFIC_CAR` (Car fines) and `TRAFFIC_BIKE` (Motorcycle fines).

### C. Warnings Management (`Warning`)
- Warning notices issued to vehicle owners with photo evidence, circle/sector tracking, and exportable reports.

### D. User Roles & Access Control (`spatie/laravel-permission`)
- Roles: `Super Admin`, `CTO`, `Doctor`, `Duty Officer`, `Staff`, `Citizen`.

### E. Reports & Analytics Module
- **Endpoints & Permissions**:
  - Analytics Dashboard: `/reports` & `/reports/analytics` (`reports:view` or `reports:analytics`)
  - Citizen Medical Examination Reports: `/reports/medical` (`reports:medical`)
  - Traffic Violations & Challans Report: `/reports/challans` (`reports:challans` or `reports:lifter-squad`)
  - Traffic Warnings Summary & Detailed Log: `/reports/warnings` (`reports:warnings`)
  - Financial & Revenue Collection Reports: `/reports/finance` & `/reports/payments/*` (`reports:finance` or `reports:view`)
- **Permission Management**:
  - Permissions are prefixed with `reports:` and grouped under "Reports Module" in `/admin/roles/{id}/edit` and `/admin/users/{id}/edit`.
  - Super Admin can grant or revoke specific report access individually to any role or user.
  - Sidebar dynamically hides unpermitted report links and hides the entire Reports & Analytics group if user has zero reports permissions.

---

## 3. 1Bill PSID Architecture & Bank Integration

### PSID Structure (V2 - 1Link 1Bill Compliant)
- **Total Length**: 24 digits (`[Bank Prefix (12)][Core PSID (12)]`).
- **Active Version**: Configured via `PSID_VERSION=12` in `.env` (`config/bank.php`).
- **12-Digit Core Breakdown**:
  `[Category(1)][Year yy(2)][DayOfYear ddd(3)][Random(5)][Luhn CheckDigit(1)]`
- **Category Codes (1st digit of Core)**:
  - `1` = Medical Examination (`MEDICAL`)
  - `2` = Car Traffic Challan (`TRAFFIC_CAR` / `CAR`)
  - `3` = Bike Traffic Challan (`TRAFFIC_BIKE` / `BIKE`)
  - `4` = Other (`TRAFFIC_OTHER` / `OTHER`)

### Category-Specific Bank Prefixes (`config/bank.php`)
- The system supports distinct bank prefixes per category with fallback to `BANK_PREFIX`:
  ```dotenv
  BANK_PREFIX=111787477101
  BANK_PREFIX_CAR=111787477101
  BANK_PREFIX_BIKE=111787477101
  BANK_PREFIX_MEDICAL=111787477101
  ```
- **`App\Services\BankService` Core Methods**:
  - `generatePsid(string $headType, float $amount, $cityId = null): string`: Generates full 24-digit PSID with category-specific prefix.
  - `getBankPrefix(?string $headType = null): string`: Resolves category prefix (supports aliases `CAR`, `BIKE`, `MEDICAL`, `OTHER`).
  - `getAllBankPrefixes(): array`: Returns unique list of all configured prefixes sorted by length descending.
  - `normalizePsid(string $consumerNumber): string`: Strips whichever category prefix matches, extracting the 12-digit core.
  - `validatePsid(string $psid): bool`: Validates PSID using Luhn checksum (works on 12-digit cores, 24-digit prefixed numbers, and legacy 20-digit V1).
  - `format1BillNumber(string $psid, ?string $headType = null): string`: Formats for 1Bill presentation without double-prefixing.

### 1Link Inbound APIs
- **Inquiry**: `POST /api/payment/inquiry` and `POST /api/1link/inquiry`
- **Payment**: `POST /api/payment/callback` and `POST /api/1link/payment`
- **Candidate Matching**: Resolves PSID against database by checking `$rawPsid`, normalized `$psid`, and all `$prefix . $psid` variations.
- **Validation Rule**: `App\Rules\ValidPsid` ensures incoming consumer numbers are numeric, match expected lengths (12, 20, or 12+prefixLen), and pass Luhn verification.

---

## 4. UI & Printing Conventions
- **Thermal Receipts**:
  - Designed strictly for 80mm POS thermal printers (printable body width: `72mm`, margins `0 auto`, font size `11px - 13px`).
  - Uses CSS `@media print` with `@page { size: 80mm auto; margin: 0; }`.
  - When `?print=1` is present in URL, auto-invokes `window.print()` after load.
- **1Bill Slips & PDF Generation**:
  - Generates barcodes via `App\Services\BarcodeService` or Code128 format (`*PSID*`).
  - Uses `chunk_split($psid, 4, ' ')` for human readability in bank apps.

---

## 5. Deployment & Shared Hosting Guidelines
- **Live Environment**: cPanel Shared Hosting.
- **Workflow**:
  1. Commit and push tested changes to `origin home-laptop-red`.
  2. Upload modified files to live hosting.
  3. Ensure server `.env` matches required variables.
  4. Always clear Laravel caches after deploying:
     ```bash
     php artisan config:clear
     php artisan route:clear
     php artisan view:clear
     ```
- **Local Testing Note**: When running artisan tests or scripts connecting to MySQL on Windows, run with elevated access (`BypassSandbox: true`) if standard sandbox blocks localhost socket connections.

---

## 6. Role-Based Dashboards (`App\Http\Controllers\RoleDashboardController`)
- **Universal Route**: `GET /dashboard` dispatches to role-specific data methods and views in `resources/views/app/dashboards/partials/`:
  - `super_admin` (`_super_admin.blade.php`): Today's system-wide KPIs (Medical, Challans, Warnings, Revenue), infrastructure counts, Medical Centers Activity Today, Recent Audit Logs.
  - `admin` (`_admin.blade.php`): Medical Centers, Staff (`Posted | Unlinked`), Today's Requests & Collection, Dumping Points, Bounded Vehicles, Warnings, Center Queue table, Quick Actions, Recent Activity Logs.
  - `doctor` (`_doctor.blade.php`): Center info, Waiting in Queue, Examined by Me Today (`Passed | Failed`), My Exams This Month (`Pass Rate %`), Actionable Paid Queue with confirmation modal, My Recent Decisions.
  - `medical_assistant` (`_medical_assistant.blade.php`): Today's Live Operations, Monthly Summary (`Pass Rate %`), **Doctor Activity Today (Same Center)** breakdown (`StaffPosting` + today's actions), Recent Medical Requests.
  - `accountant` (`_accountant.blade.php`): Today's Collection, Monthly/Total Revenue, Unpaid Receivables, Pending Refunds, Medical vs Challan revenue, Failed Payments, Recent Successful Payments (`status = 'success'`), This Month by Method, Financial Tools.
- **Note on `HasJurisdiction`**: `Payment`, `MedicalRequest`, `Staff`, etc. apply `App\Traits\HasJurisdiction` global scope. Non-admin roles (`accountant`, `doctor`, `medical_assistant`, etc.) require a `Staff` record and active `StaffPosting` to see scoped data.

---

## 7. Authentication, Registration, Profile & User Management
- **Registration (`/register`)**: `CustomRegisteredUserController` + `resources/views/auth/register.blade.php`
  - CNIC (`33100-1234567-1`) and mobile (`0300-1234567`) input masking; normalized to digits before validation.
  - Session math captcha (`GET /register/captcha-refresh`), hidden honeypot (`website`), password strength & match indicator, and mandatory email verification (`MustVerifyEmail`, `/email/verify`).
- **Account Active Status (`users.is_active`)**:
  - `CustomAuthenticatedSessionController::store()` blocks deactivated users from logging in.
  - `App\Http\Middleware\EnsureUserIsActive` (in `web` middleware group) immediately logs out deactivated users on their next request.
- **Super Admin User Controls (`App\Livewire\Users\UsersTable`)**:
  - Search by Name/Email/CNIC, Role filter, clickable Quick Filter pills (`All`, `Active`, `Deactivated`, `Unverified`), **Activate/Deactivate User**, **Manual Verify Email**, and **Reset Password Modal**.
- **Enhanced Profile (`/profile`)**: `ProfileController` + `resources/views/app/profile/edit.blade.php`
  - Strictly role-aware: `super_admin`/`admin` see **Administrative Access** (never Citizen Details); Staff roles see **Official & Posting Details**; `citizen` sees **Citizen Details** + Portal Summary.
  - Self-deletion ("Danger Zone") removed; non-admin Name/Email updates blocked on both UI and server (`abort(403)`).

---

## 8. Medical Requests UX & Super Admin System Modules
- **Medical Requests (`/medical-requests`)**:
  - Same-day duplicate guard (`Cache::lock` + `startOfDay()`–`endOfDay()` check for `unpaid` + `pending` requests at the same center) + frontend double-submit lock.
  - Index table displays title-cased Citizen names (`Str::title`), **Doctor** column (`doctorActionBy`), quick filter pills (`All`, `Ready for Doctor`, `Passed`, `Failed`, `Unpaid`), and confirmation modals for Doctor Pass/Fail buttons.
  - **Super Admin Status Override** (`/medical-requests/{id}`): Super Admin can change finalized `passed` ↔ `failed` statuses with a mandatory audit `reason` (min 5 chars), preserving the original doctor's `doctor_action_by` and logging to `activity_log` + **Status Override Log**.
- **System Migrations & Cache UI (`/system/migrations`)**:
  - `App\Http\Controllers\SystemMigrationController` + `resources/views/admin/migrations/index.blade.php`.
  - Restricted strictly to `super_admin` **AND** permissions `migrations:view`, `migrations:run`, `migrations:cache-clear`.
  - Allows running `php artisan migrate --force` and `php artisan optimize:clear` from the UI on shared hosting without SSH.

---

## 9. Local & Hosting Configuration Quick Reference
- **Laravel / PHP**: Laravel `12.x`, `composer.json` pins `"platform": { "php": "8.3.37" }` to match Hostinger; `maatwebsite/excel` is `^3.1` (`3.1.70`).
- **Local Mailer**: Laragon **Mailpit** (`MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`).
- **Timezone**: `APP_TIMEZONE=Asia/Karachi` and `DB_TIMEZONE=+05:00` (`config/database.php`). MySQL `TIMESTAMP` columns store UTC on disk and convert to `+05:00` on Laravel reads.
- **Deployment**: Hostinger Git Auto-Deployment pulls from `origin/home-laptop-red`; `.github/workflows/main.yml` is set to `workflow_dispatch` (manual-only). Run migrations & cache clear via `/system/migrations` after deploying.
- **Key Test Suites**: `RoleDashboardsTest`, `MedicalAssistantAndRequestsTest`, `EnhancedProfileTest`, `CitizenRegistrationAndVerificationTest`, `SuperAdminUsersManagementTest`, `SystemMigrationModuleTest`, `LifterChallanTest`, `PaymentSearchTest`, `SecurityHardeningTest`, `Phase2ArchitectureTest`, `Phase3ClinicalQrAndDashboardsTest`, `Phase4MobileApiNotificationsAndOpsTest`.

---

## 10. WCMS 2.0 Modernization Architecture (Phases 1–4)
- **Repository**: `C:\laragon\www\wcms20` (`https://github.com/neezaamee/wcms2.0.git`, SHA-256 Git repo, branch `main`).
- **Phase 1 (Security & Hygiene)**:
  - Dropped `users.plain_password`, added `App\Http\Middleware\SecurityHeaders`, dynamic citizen role resolution, and PHP 8.3 GitHub Actions CI (`tests.yml`, `lint.yml`).
- **Phase 2 (Domain Normalization & Performance)**:
  - Dynamic `violation_types` & `fee_schedules` tables (`ViolationType`, `FeeSchedule`, `ViolationTypeAndFeeSeeder`), composite indexes across `medical_requests`, `challans`, and `payments`, request-memoized `HasJurisdiction` trait, and domain services (`MedicalRequestService`, `ChallanService`).
- **Phase 3 (Clinical Vitals, QR Certificates, Public Verification & Full Dashboards)**:
  - `medical_assessments` table & clinical vitals UI, zero-dependency ISO/IEC 18004 `QrCodeService`, official QR-verified A4 Medical Fitness Certificate (`/medical-requests/{id}/certificate` & `/certificate/download`), privacy-masked public verification portal (`/verify/{code?}`), and tailored dashboards for all 17 roles.
- **Phase 4 (Mobile API v2, Queued Notifications, 1Link Reconciliation & Automated Backups)**:
  - Sanctum Field Officer Mobile API (`/api/v2/auth/*`, `/violations`, `/dumping-points`, `/pick-up-points`, idempotent `/challans` & `/warnings` via `client_reference`, `/challans/lookup`, and `/api/v2/health`).
  - Queueable citizen notifications (`MedicalPsidIssuedNotification`, `PaymentConfirmedNotification`, `MedicalExamResultNotification` + `SmsGatewayChannel`).
  - 1Link Settlement Reconciliation & CSV Auto-Sync UI (`/payments/reconciliation`).
  - CLI-safe scheduled backup command (`php artisan wcms:backup --prune-days=30`) + path-traversal hardening in `BackupController`.
