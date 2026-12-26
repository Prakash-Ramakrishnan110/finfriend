# Devasena — Complete Project Documentation & Flow

**Live Web Portal:** `https://devasena.fusionengine.in/index.php`  
**Customer Android APK:** `https://devasena.fusionengine.in/downloads/devasena-passbook.apk`  
**Production Branch:** `main` (latest commit `53b3b24`)  

---

## 1. Project Overview & Tech Stack

**Devasena** is a franchise-based micro-lending and repayment management platform operated by **Fusion Engine Technology** (`devasena.fusionengine.in`).

- **Backend:** PHP 8.2+ (procedural panels + shared helpers in `files/library/`)
- **Database:** MySQL / MariaDB (`InnoDB`, prepared statements via `DatabaseClass` in `files/library/databaseclass.php`)
- **Web UI:** Custom responsive UI (`files/assets/css/finfriend-ui.css`, `files/library/ui_components.php`) with:
  - **Desktop (`>= 1200px`):** Full sidebar (`256px`)
  - **Tablet (`768px – 1199px`):** Compact icon sidebar (`76px`)
  - **Mobile (`< 768px`):** Bottom navigation bar + **More** drawer
- **Customer Mobile App:** Flutter Android app (`mobile_app/lib/main.dart`) communicating with REST JSON APIs under `files/api/v1/`
- **Hosting:** Railway (auto-deploys from GitHub `main` branch + Railway MySQL)

---

## 2. Role Hierarchy & Access Control

```text
Super Admin
  ├── Districts (create & manage districts)
  ├── Branches (create & manage branches under districts)
  ├── Admins / District Admins (assigned 1, 2, 3+ branches)
  ├── Partners (assigned to branches; fund deposits & view reports)
  └── Agents (assigned to a branch; onboard customers & collect dues)
        └── Customers (Android App only)
```

| Role | Login Table | Web / App Entry | Scope & Permissions |
| --- | --- | --- | --- |
| **Super Admin** | `admin` (`users_type = 'Super Admin'`) | `files/index.php` -> `admin_panel/` | Full access across all districts, branches, admins, partners, agents, master reports, audit log, and settings. |
| **District Admin** | `admin` (`users_type = 'Admin'`) | `files/index.php` -> `admin_panel/` | Scoped strictly to assigned branches (`admin_branches` table). Manages customers, loans, collections, deposits, agents, support, and branch reports. Blocked from Districts, Branches, Partners, Admins, Master Reports, and Audit Log. |
| **Partner** | `partner` | `files/index.php` -> `partner_panel/` | Scoped to owned branches (`branch.partner_id`). Views branches, adds/views deposits, views loans (read-only), views reports, and submits support tickets. Blocked from Admin, Agent, and Customer management. |
| **Agent** | `agent` | `files/index.php` -> `agent_app/` | Scoped to assigned branch & assigned customers. Onboards customers, submits loan requests, records collections, submits cash handovers and fine requests, and raises support tickets. |
| **Customer** | `customer` | Android App (`mobile_app/`) -> `files/api/v1/` | Views account progress, loan schedule, receipts (and No Dues when fully paid), KYC status (view-only), and payment options. |

Server-side access control is enforced in `files/library/auth_scope.php` (`ff_require_super_admin`, `ff_admin_branch_ids`, `ff_partner_branch_ids`, `ff_branch_scope_clause`, `ff_can_access_branch`, `ff_can_access_customer`).

---

## 3. End-to-End Business Flow

```mermaid
flowchart TD
    A["1. Super Admin creates District & Branch"] --> B["2. Super Admin creates District Admin, Partner & Agents"]
    B --> C["3. Partner / Admin adds Deposit into Branch Pool"]
    C --> D["4. Customer requests account or Agent onboards Customer"]
    D --> E["5. Admin verifies Customer KYC (Aadhaar, PAN, Bank)"]
    E --> F["6. Agent submits Loan Request for Customer"]
    F --> G["7. Super Admin / District Admin approves & disburses Loan"]
    G --> H["8. Customer repays via Agent (Cash/UPI) or App"]
    H --> I{"Overdue / Fine?"}
    I -- Yes --> J["Agent submits Fine Request -> Admin approves/rejects"]
    I -- No --> K["Agent submits Cash Handover -> Admin approves"]
    J --> K
    K --> L["All installments + fines paid -> No Dues Receipt unlocked"]
```

### Step-by-Step Operational Flow
1. **Franchise Setup (Super Admin):**
   - `Settings > Districts`: Create districts.
   - `Settings > Branches`: Create branches linked to a district and optionally a partner.
   - `People > Admins`: Create District Admins and assign 1 or more branches (`admin_branches`).
   - `People > Partners` & `People > Agents`: Create Partners and Agents.
2. **Capital / Pool Funding (Partner or Admin):**
   - `Finance > Deposits` (Admin) or `Deposits` (Partner): Add branch deposits to fund loan slots.
3. **Customer Onboarding & KYC (Agent / Admin):**
   - Customers can submit an account request from the Android app (`api/v1/account_request.php`), or an Agent can onboard them in `agent_app/add-customer.php`.
   - Admin verifies Aadhaar, PAN, and Bank details in `admin_panel/customer-verify.php`.
   - In the Android app, KYC is **view-only** (shows status and rejection reason; customers are instructed to contact their branch/agent for updates).
4. **Loan Request & Disbursement (Agent -> Admin):**
   - Agent submits a loan request in `agent_app/request-loan.php`.
   - Admin reviews `Loans > Requests` (`admin_panel/loan-request.php`) and approves/disburses (`approve-loan.php`) or rejects (`reject-loan.php`).
5. **Collections, Fine Requests & Cash Handover (Agent -> Admin):**
   - Agent records collections in `Collections > Today / Due` (`agent_app/collection.php`) and reviews history in `Collections > Past Collections` (`agent_app/past-collection.php`).
   - For overdue fine waivers/adjustments, Agent submits a request for an assigned customer (`agent_app/fine-request.php`); Admin approves/rejects in `Loans > Fine Requests`.
   - Agent submits collected cash in `Cash Handover` (`agent_app/cash-handover.php`); Admin verifies and approves in `Collections > Cash Handover` (`admin_panel/cash-handover.php`).
6. **Receipts & No Dues (Customer App):**
   - Receipts appear in the app's **Receipts** tab (`files/receipt.php`).
   - **No Dues** (`files/no-dues.php`) is unlocked only after the entire loan balance **including fines** is paid.

---

## 4. Authentication & Security Architecture

### Unified Staff Login (`files/index.php`)
- All staff (`Super Admin`, `District Admin`, `Partner`, `Agent`) sign in through one page: `https://devasena.fusionengine.in/index.php`.
- Old panel login URLs (`admin_panel/index.php`, `partner_panel/index.php`, `agent_app/index.php`) redirect to `../index.php`.
- **Cross-role duplicate username protection:**
  - `ff_is_staff_username_taken()` in `files/library/auth_scope.php` prevents creating a new Admin, Partner, or Agent with a username already used in any of the three staff tables (`add-admin.php`, `add-partner.php`, `add-agent.php`).
  - At login, if a username matches more than one role table, login is blocked and logged as `ambiguous_staff_username`.
- **Generic error & rate limiting:** Wrong username, wrong password, inactive account, and ambiguous username all return `"Invalid username or password."`, protected by `ff_check_login_rate_limit()` and CSRF tokens (`ff_csrf_field()`, `ff_verify_csrf()`).

### Session, Token & Password Hardening
- **Active-user check on every request:** All staff session headers and `api/v1/_bootstrap.php` verify `active_sts = 'Y'` on every request; deactivated users are immediately logged out (`302` on web, `401` on API).
- **Idle timeout:** Staff sessions expire after **30 minutes (`1800` seconds)** of inactivity (`ff_enforce_staff_idle_timeout(1800)` in `files/library/security_helper.php`).
- **Forced password change (`must_change_password = 1`):**
  - Newly created Partners, Agents, District Admins, and Customers with `must_change_password = 1` are redirected to change their password before accessing dashboards or app endpoints (`403` on protected APIs until changed).
- **Session & token revocation (`session_version`):**
  - Changing or resetting a password increments `session_version` (invalidating all older web sessions) and deletes old `api_tokens` rows.
- **Full logout & cache protection:**
  - `ff_send_no_cache_headers()` prevents browser Back-button access after logout.
  - Web `logout.php` calls `ff_destroy_web_session()` (destroys session data + cookie).
  - App **Sign Out** calls `POST api/v1/logout.php` to revoke the bearer token in `api_tokens`.
- **Topbar identity badge:** Every staff page displays `Name`, `Role`, and `District` (or `All Districts` for Super Admin) via `ff_render_topbar()` in `files/library/ui_components.php`.

### Secure Super Admin Recovery (CLI Only)
Super Admin accounts have no public self-reset endpoint. To recover a locked-out Super Admin from the Railway service console:
```bash
php -r '
require "files/library/databaseclass.php";
$db = new DatabaseClass();
$hash = DatabaseClass::hashPassword("NEW_16_PLUS_CHAR_PASSWORD");
$db->prepareAndExecute(
  "UPDATE admin SET users_login_password=?, users_active_sts=\"Y\", must_change_password=0, session_version=session_version+1 WHERE users_type=\"Super Admin\" AND admin_id=1",
  [$hash]
);
echo "Recovered\n";
'
```

---

## 5. Navigation Menus, Tabs & Server Blocks

Defined centrally in `files/library/ui_components.php` (`ff_get_menu_items()` and `ff_get_section_tabs()`):

### Super Admin (9 Main Items)
1. **Dashboard** (`userwelcome.php`)
2. **Customers** (`customer.php`)
3. **Loans** — Tabs: `Requests`, `Active Loans`, `Fine Requests`
4. **Collections** — Tabs: `Agent Collections`, `Past Collections`, `Cash Handover`
5. **Finance** (`deposit.php`)
6. **People** — Tabs: `Agents`, `Partners`, `Admins`
7. **Reports** — Tabs: `Master Reports` (`reports.php`), `Cash In/Out`, `Interest`, `Outstanding`
8. **Support** (`support.php`)
9. **Settings** — Tabs: `Districts`, `Branches`, `Messages`, `Audit Log`, `Profile`

### District Admin (9 Main Items, Assigned Branches Only)
Same top-level menu as Super Admin, except:
- **People:** `Agents` tab only
- **Reports:** `Cash In/Out`, `Interest`, `Outstanding` only (no `Master Reports`)
- **Settings:** `Messages`, `Profile` only
- **Blocked on server (`403`):** `districts.php`, `branch.php`, `admin.php`, `add-admin.php`, `partner.php`, `add-partner.php`, `reports.php`, `audit-log.php`

### Partner (7 Main Items)
1. **Dashboard** (`userwelcome.php`)
2. **My Branches** (`branch.php`)
3. **Deposits** (`deposit.php`)
4. **Loans** (`loan-request.php`, view-only)
5. **Reports** — Tabs: `Daily`, `Agent`, `Client`, `Outstanding`
6. **Support** (`support.php`)
7. **Account** (`profile.php`)
- **Blocked on server (`403`):** `partner_panel/admin.php`, `add-admin.php`, `agent.php`, `add-agent.php`, `customer.php`, `customer-bulk-change.php`, `customer-bulk-change2.php`, `search-agent-json.php`, `search-client1-json.php`

### Agent (8 Main Items)
1. **Dashboard** (`userwelcome.php`)
2. **Customers** (`customer.php`)
3. **Loans** (`loan.php`)
4. **Collections** — Tabs: `Today / Due` (`collection.php`), `Past Collections` (`past-collection.php`)
5. **Fine Requests** (`fine-request.php`)
6. **Cash Handover** (`cash-handover.php`)
7. **Support** (`support.php`)
8. **Account** (`agent-profile.php`)

### Deprecated Page Redirects
- `admin_panel/search-customer.php` & `search-customer2.php` -> redirect to `customer.php` (or `view-customer.php?cid=...`)
- `agent_app/search-customer2.php` -> redirects to `customer.php`
- `agent_app/daily-collection.php` -> redirects to `collection.php`

---

## 6. Customer Android App: Design, Rules, Screens & APIs

- **App Source:** `mobile_app/lib/main.dart`, `mobile_app/lib/api_client.dart` (`DEVASENA_API_BASE` defaults to `https://devasena.fusionengine.in/api/v1`, version label `Devasena Passbook v1.0.2`).

### App Design System (`DevasenaColors`)
- **Theme:** Material 3 (`useMaterial3: true`), light background `#F5F6F8`, white top app bar, rounded `14px` cards with `1px` `#E5E7EB` borders, `10px` rounded primary buttons (`44–48px` height).
- **Color Palette:**
  - `brandRed`: `#FD1717` (primary brand accent & CTAs)
  - `black`: `#111111` (primary text & Sign Out button)
  - `bg`: `#F5F6F8` (scaffold background)
  - `white`: `#FFFFFF` (cards & app bar)
  - `muted`: `#6B7280` (secondary text)
  - `border`: `#E5E7EB` (card borders)
  - `success`: `#16A34A` (paid / verified / No Dues)
  - `warning`: `#F59E0B`
  - `danger`: `#DC2626` (overdue / rejection reason / account deletion)
  - `blue`: `#2563EB`
- **Language:** Bilingual **English / தமிழ்** switcher in the top app bar and **More** tab (persisted via `notifications.php`).

### App Business & Security Rules
1. **Customer-only app login:** Staff roles (`Super Admin`, `District Admin`, `Partner`, `Agent`) sign in on the web portal (`index.php`); customers sign in only in the Android app.
2. **Forced password change:** When `login.php` returns `must_change_password: true`, the app routes to `ForceChangePasswordScreen` and protected APIs return HTTP `403` until the password is changed.
3. **Profile Verification (View Only — no "KYC" wording, no upload):** Customer-facing screens avoid the term "KYC" and do not allow document uploads. The **More** tab shows `Profile Verification (View Only)` (Aadhaar, PAN Card, Bank Account statuses + rejection reason if rejected) and instructs the customer to contact their branch or assigned agent.
4. **No default UPI fallback:** Never shows a hardcoded `devasena@upi`. Hides Razorpay unless `razorpay_enabled == true`, hides Direct UPI unless `upi_id` is non-empty, and shows `"Online Payment Unavailable"` when both are off.
5. **No Dues eligibility:** The **No Dues Certificate** card and dialog in **Receipts** appear only when `noDuesEligible` is true (all installments and applicable fees/fines are fully paid, `₹0` balance).
6. **Server-side token revocation:** Tapping **Sign Out** calls `POST api/v1/logout.php` to delete the active bearer token from `api_tokens` before returning to `AuthScreen`.

### App Screens (`mobile_app/lib/main.dart`)
- **`AuthScreen`:** Mobile Number + Password login, `Request New Account` button, `Privacy Policy`, and `Call Support`.
- **`AccountRequestScreen`:** Public new-account request form submitting to `POST api/v1/account_request.php`.
- **`ForceChangePasswordScreen`:** Enforced password update screen calling `POST api/v1/change_password.php`.
- **`PassbookShell` (5-Tab Bottom Navigation):**
  1. **Home (`_buildHomeTab`):** Progress tracker (`_buildStatusTrackerCard` from account request to loan closed), Quick Payment card, Account Summary (installments paid, branch, settled accounts), and Recent Payments.
  2. **Account (`_buildLoanTab`):** Active/past loan status and installment schedule.
  3. **Pay (`_buildPayTab`):** Razorpay card (when enabled), Direct UPI + 12-digit UTR proof submission (when `upi_id` is configured), or `"Online Payment Unavailable"` notice + confirmation rules.
  4. **Receipts (`_buildReceiptsTab`):** `PAID` / `BALANCE` summary cards, **No Dues Certificate** banner & modal (when eligible), and payment receipts list.
  5. **More (`_buildMoreTab`):** `Profile Verification (View Only)` card, customer/branch summary with **WhatsApp** & **Call Office** buttons, **Language** (`English` / `தமிழ்`), **Due Reminder Alerts** toggle, **Privacy Policy**, **Request Account Deletion**, version footer, and **Sign Out**.

### Key REST API Endpoints (`files/api/v1/`)
- `POST api/v1/login.php` — authenticates active customer, issues bearer token in `api_tokens`, returns `must_change_password` flag.
- `POST api/v1/change_password.php` — updates password, clears `must_change_password`, increments `session_version`, revokes old tokens, returns fresh token.
- `POST api/v1/logout.php` — revokes current bearer token from `api_tokens`.
- `GET api/v1/home.php` — returns profile, active/paid loans, schedule, receipts, KYC status, and `app_config` (`upi_id`, `upi_enabled`, `razorpay_enabled`, support numbers).
- `POST api/v1/payment.php` — payment proof / Razorpay handling (`confirm_razorpay_test` gated for non-staging).
- `POST api/v1/account_request.php` — public new-account request submission.

---

## 7. Database Migrations

Migration scripts live in `files/database/migrations/` (each with a matching `_rollback.sql`):
1. `2026_12_26_district_setup.sql` — creates `districts`, adds `district_id`, `partner_id`, `outlet_code` to `branch`, adds `district_id` to `admin`.
2. `2026_12_26_admin_branches.sql` — creates `admin_branches` multi-branch mapping table.
3. `2026_12_26_step2_auth_hardening.sql` — adds `session_version INT NOT NULL DEFAULT 1` to `admin`, `partner`, `agent`, `customer`.

`ff_ensure_must_change_password_columns()` in `files/library/auth_scope.php` also idempotently checks and creates any missing schema pieces on startup so deployments do not fail with missing-column errors.

---

## 8. Build, Deployment & Rollback

### Build Customer Production APK
```powershell
cd "d:\Downloads\finfriend files\mobile_app"
flutter build apk --release --dart-define=DEVASENA_API_BASE=https://devasena.fusionengine.in/api/v1
Copy-Item -Force "build\app\outputs\flutter-apk\app-release.apk" "..\files\downloads\devasena-passbook.apk"
```

### Deploy Web & APK to Railway
1. Commit changes on `main` and run `git push origin main`.
2. Railway automatically builds and deploys `main` to `https://devasena.fusionengine.in`.

### Rollback
- Roll back code safely with `git revert <commit-sha>` and `git push origin main` (never `git reset --hard` or force push on `main`).
- Roll back database schema using the corresponding `*_rollback.sql` script in `files/database/migrations/` after taking a `mysqldump` backup.
