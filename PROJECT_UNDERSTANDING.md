# PROJECT_UNDERSTANDING.md — FinFriend

> **Analysis Notice:** This document is based on a read-only static analysis of the source code and database schema in `d:\Downloads\finfriend files\files` (plus local runtime verification of the login/landing pages on PHP 8.2.12 and MariaDB). No passwords, API keys, or customer personal data are included. Every finding is labeled **Confirmed**, **Assumption**, or **Unknown**.

---

## 1. Project Summary and Business Purpose

- **Project Name:** FinFriend (`FinFriend.co.in`, footer copyright mentions ABC Infomedia Pvt Ltd — `files/admin_panel/footer.php:6`). **[Confirmed]**
- **Business Purpose:** A micro-lending / short-term personal loan management platform built around a partner-funded loan pool model:
  - **Partners** deposit funds into branch loan pools in multiples of Rs. 4,500 (`files/partner_panel/add-deposit.php:35`, `files/admin_panel/add-deposit.php:35`). **[Confirmed]**
  - **Customers** (self-registered or onboarded by **Agents**) complete KYC (Aadhaar, PAN, bank account, photo) and request a fixed short-term loan (`files/customer_app/apply-loan2.php`, `files/agent_app/request-loan.php`). **[Confirmed]**
  - **Admins** verify KYC documents, approve/reject loan requests, disburse loans (Rs. 4,500 principal), and manage late-fee reduction requests (`files/admin_panel/customer-verify.php`, `files/admin_panel/approve-loan.php`, `files/admin_panel/fine-request-approved.php`). **[Confirmed]**
  - **Agents** collect repayments (two bi-weekly installments of Rs. 2,500 = Rs. 5,000 total, plus overdue fines) in Cash or UPI/GPay (`files/agent_app/collection.php`, `files/agent_app/collection-confirm.php`). **[Confirmed]**
- **Client Complaints:** **Unknown** — specific client complaints have not yet been provided. However, severe code-quality, security, and logic bugs found in the codebase (listed in Sections 11–13) strongly explain client dissatisfaction. **[Unknown]**
- **Available Material:** Full PHP source code (1,062 `.php` files across 4 panels, libraries, and backups), SQL schema + dump (`files/u259202658_fin_friend.sql`), uploaded media/KYC folders (`files/uploads/`, `files/profile/`). No requirements document, API spec, or automated test suite was found. **[Confirmed]**

---

## 2. User Roles and Permissions

| Role | Login Table | Web Panel | Intended Permissions | Actual Enforcement |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | `admin` (`users_type = 'Admin'`) | `files/admin_panel/` | Verify KYC, approve/reject/disburse loans, manage agents/customers/deposits, approve fine reductions, view cash/interest/outstanding reports. **[Confirmed]** | `User_privilege::check_privilege()` exists in `files/library/databaseclass.php:267-314` using `privilege_main`, `privilege_sub`, and `user_privilege` tables, **but it is never called anywhere in `admin_panel/`**. All logged-in admins see the full static menu (`files/admin_panel/sidebar.php`). **[Confirmed]** |
| **Partner** | `partner` | `files/partner_panel/` | Deposit funds into loan pools, create/manage branches and branch admins, view branch-level loans, collections, and daily reports (`files/partner_panel/sidebar.php`). **[Confirmed]** | No role/privilege check is enforced (`$privilege_class` is instantiated in `files/partner_panel/admin-session-header.php:6` and unused). **[Confirmed]** |
| **Agent** | `agent` | `files/agent_app/` | Onboard customers & upload KYC, submit loan requests, collect repayments (Cash/GPay), request late-fee reductions, view daily/past collections (`files/agent_app/sidebar.php`). **[Confirmed]** | Scoped mostly by `agent_branch_id` / `agent_id` in SQL queries, **but** cookie auto-login (`files/agent_app/index.php:5-9`) skips setting `$_SESSION['agent_branch_id']` and has no token verification. **[Confirmed]** |
| **Customer** | `customer` | `files/customer_app/` | Register via mobile OTP, upload/re-upload KYC documents, apply for a loan, view loan schedule and dues (`files/customer_app/sidebar.php`). **[Confirmed]** | Uses `$_SESSION['customer_session']` (`files/customer_app/admin-session-header.php`). Pages without redirect (`index.php`) use `admin-session-header-noredirect.php`. **[Confirmed]** |

- **Legacy / Unused Role Artifacts:** `files/library/confic.php` defines `Privileges_Heading_DB` only for `"Clients"` (`add clients`, `view clients`, etc.), and `files/admin_panel/ggmt-user.php` / `files/partner_panel/ggmt-user.php` reference a legacy "GGMT" role from an earlier Gold Crest project. **[Confirmed]**

---

## 3. Technology Stack and Versions

- **Backend Language:** Procedural PHP (written for PHP 7.x; currently tested locally on **PHP 8.2.12**, where uninitialized variables/keys trigger PHP 8 warnings and `number_format()` + integer addition triggers a fatal `TypeError` in `files/admin_panel/search-customer2.php:280-281`). **[Confirmed]**
- **Database:** MySQL / MariaDB (`InnoDB` engine across all 14 tables; mixed `latin1_swedish_ci` and `utf8mb4_unicode_ci` collations in `files/u259202658_fin_friend.sql`; connection charset `utf8` in `files/library/databaseclass.php:20`). **[Confirmed]**
- **Frontend UI:**
  - **Admin / Partner / Agent / Customer Theme:** "Sash" Bootstrap 5 Admin & Dashboard Template (`files/assets/`). **[Confirmed]**
  - **JS / CSS Libraries:** Bootstrap 5, jQuery, DataTables (with Bootstrap 5, Buttons, JSZip, pdfmake, Responsive), Select2, `bootstrap-datepicker`, `jquery.mask`, `perfect-scrollbar`, `pinch-zoom` (`files/admin_panel/header.php`, `files/admin_panel/footer.php`, `files/library/zoom/`). **[Confirmed]**
- **Bundled PHP Libraries (`files/library/`):**
  - `mpdf/` (PDF generation) **[Confirmed]**
  - `phpexcel/` (Excel export) **[Confirmed]**
  - `jqwidgets/` and `datepicker/` (also left as `.zip` files in `files/library/`) **[Confirmed]**
  - `ssp.class.php` (DataTables Server-Side Processing) **[Confirmed]**
- **Hosting / Deployment Target:** Originally hosted on Hostinger (`default.php` Hostinger placeholder page; domain `finfriend.co.in` referenced in `files/library/abc_functions.php:13` and cookie domain in `files/agent_app/index.php:63`). Exact production PHP/MySQL versions are **Unknown**. **[Confirmed / Unknown]**

---

## 4. Architecture

The application is a **multi-panel monolithic PHP application** with no MVC framework, no central router, and no REST API layer. Each `.php` page mixes HTML, CSS, JavaScript, SQL queries, and business logic in one file, sharing a single MySQL database and a small `library/` folder.

```mermaid
flowchart TD
    subgraph Clients["Web Browsers / Mobile Webviews"]
        C1["Admin Browser"]
        C2["Partner Browser"]
        C3["Agent Browser"]
        C4["Customer Browser"]
    end

    subgraph WebRoot["PHP Monolith (files/)"]
        AP["admin_panel/ (54 PHP files)"]
        PP["partner_panel/ (168 PHP files: ~35 active + ~130 legacy GGMT)"]
        AA["agent_app/ (38 PHP files)"]
        CA["customer_app/ (29 PHP files)"]
        LIB["library/ (databaseclass.php, abc_functions.php, mpdf, phpexcel)"]
        UPL["uploads/ & profile/ (KYC & profile images)"]
    end

    subgraph External["External Services"]
        SMS["BulkSMSInd HTTP API (sms.bulksmsind.in)"]
        GM["Google Maps JS API"]
        MAIL["PHP mail()"]
    end

    DB[("MySQL: u259202658_fin_friend (14 tables)")]

    C1 --> AP
    C2 --> PP
    C3 --> AA
    C4 --> CA

    AP --> LIB
    PP --> LIB
    AA --> LIB
    CA --> LIB

    AP --> UPL
    AA --> UPL
    CA --> UPL

    LIB --> DB
    LIB --> SMS
    AP --> GM
    PP --> GM
    AA --> GM
    CA --> MAIL
```

*(Diagram is **Confirmed** based on file structure and include dependencies.)*

---

## 5. Folder Structure and Main Modules

| Path | Purpose | Notes |
| :--- | :--- | :--- |
| `files/` | Web root | Contains `contact.php`, `privacy.html`, `u259202658_fin_friend.sql` (exposed in web root!), `default.php`, `test.php`, `index22.html`. **[Confirmed]** |
| `files/admin_panel/` | Back-office Admin portal (54 PHP files) | Auth, Admin/Agent/Customer CRUD, KYC verification, Deposit/Loan pool, Loan approval/rejection, Collections, Fine requests, Cash-in-out & Interest/Outstanding reports. **[Confirmed]** |
| `files/partner_panel/` | Partner portal (168 PHP files) | ~35 active FinFriend files (deposits, branches, admins, daily/agent/client reports) + **~130+ leftover Gold Crest (GGMT) bullion/salesbook/invoice/PRNO files** not linked in `sidebar.php`. **[Confirmed]** |
| `files/agent_app/` | Field Agent portal (38 PHP files) | Customer onboarding + KYC upload, Loan requests, Collections (Cash/GPay), Fine reduction requests, Daily/Past collection views. **[Confirmed]** |
| `files/customer_app/` | Customer portal (29 PHP files) | Mobile OTP registration, Password reset, 4-step KYC upload + re-uploads, Loan application, Due/Fine viewer (`pay.php`). **[Confirmed]** |
| `files/library/` | Shared DB & utilities | `databaseclass.php`, `databaseclass2.php` (legacy `kuttybilling`/`gold_crest`), `abc_functions.php` (SMS), `confic.php`, `data-table-dbconnect*.php`, `mpdf/`, `phpexcel/`, `jqwidgets/`, `datepicker/`, `zoom/`. **[Confirmed]** |
| `files/bkp/` | Backup / leftover scripts | `cron-job-interest.php`, `cron-job-salesbook.php`, `default.php`, `test.php` (all legacy Gold Crest scripts). **[Confirmed]** |
| `files/uploads/`, `files/profile/` | Uploaded KYC & profile images | Stores Aadhaar, PAN, passbook, nominee, and profile photos. **[Confirmed]** |
| `files/assets/`, `files/email_images/` | Static UI assets | Sash theme CSS/JS/plugins/icons and email images. **[Confirmed]** |

---

## 6. Features and Current Status

| Feature | Module / Path | Status | Evidence / Notes |
| :--- | :--- | :--- | :--- |
| **Admin / Partner / Agent / Customer Login** | `*/index.php`, `customer_app/login.php` | **Partly working** | Login pages load (after fixing PHP 8 undefined-variable warnings locally), **but** use unsalted MD5 and `agent_app` has an insecure cookie bypass. **[Confirmed]** |
| **Customer Self-Registration & OTP** | `customer_app/register.php`, `register2.php`, `resend-code.php` | **Partly working** | Sends OTP via BulkSMSInd, **but** OTP is passed in request/hidden params (`send_otp`), allowing client-side bypass. **[Confirmed]** |
| **Customer KYC Onboarding & Re-upload** | `customer_app/add-customer*.php`, `agent_app/add-customer*.php`, `*-reupload.php` | **Partly working** | Multi-step forms & image uploads exist; `add-customer2.php` is a blank redirect (skipped step). **[Confirmed]** |
| **Admin KYC Verification** | `admin_panel/customer-verify.php` | **Not verified** | Approves/rejects Aadhaar, PAN, and Bank docs manually; contains SQL injection and unverified runtime behavior. **[Confirmed]** |
| **Partner Deposit / Loan Pool Creation** | `partner_panel/add-deposit.php`, `admin_panel/add-deposit.php` | **Partly working** | Creates `partner_investment` + `loan` rows (multiples of 4,500), **but** `partner_panel/add-deposit.php:63,77` ignores user-selected date and checks `$dep_amountErr` twice. **[Confirmed]** |
| **Loan Request (Customer & Agent)** | `customer_app/apply-loan2.php`, `agent_app/request-loan.php` | **Partly working** | `agent_app/request-loan.php:23` has an SQL `AND`/`OR` precedence bug (picks `Re-Sales` loans across all branches) and ignores the selected `loan_id`. **[Confirmed]** |
| **Loan Approval & Disbursement** | `admin_panel/approve-loan.php`, `reject-loan.php` | **Partly working** | Approves request, marks `loan_disbursed` (4,500), creates 2 `loan_schedule` rows (2,500 each). Lacks transaction wrapping (`BEGIN/COMMIT`) and `exit()` after auth redirect. **[Confirmed]** |
| **Agent Collection & Handover** | `agent_app/collection.php`, `collection-confirm.php`, `daily-collection.php` | **Broken** | `collection-confirm.php:62` writes `collection_status = 'paid'`, `userwelcome.php` sums `'paid'`, **but** `daily-collection.php:153` queries `'collected'` (shows empty). **[Confirmed]** |
| **Late Fee Calculation & Reduction** | `agent_app/view-loan.php`, `collection.php`, `customer_app/pay.php`, `admin_panel/fine-request2.php` | **Broken** | Inconsistent daily fine rates across files (Rs. 70/day vs Rs. 30/day) and PHP 8 fatal `TypeError` in `admin_panel/search-customer2.php:280-281`. **[Confirmed]** |
| **Customer Online Loan Repayment** | `customer_app/pay.php` | **Broken** | Only displays due amounts and fines; the Pay button is a dummy `<a href="#">` link with **no payment gateway**. **[Confirmed]** |
| **Admin Change Password** | `admin_panel/topbar.php` link to `change-password.php` | **Broken** | Link exists in topbar, **but** `admin_panel/change-password.php` does not exist. **[Confirmed]** |
| **Role-Based Access Control (RBAC)** | `library/databaseclass.php` (`User_privilege`) | **Broken** | Tables and class exist, **but** `check_privilege()` is never called in any panel. **[Confirmed]** |
| **Financial & Aging Reports** | `admin_panel/cash-in-out.php`, `interest-report.php`, `outstanding-amount.php`, `partner_panel/daily-report*.php` | **Not verified** | Queries exist, **but** `interest-report.php` uses a hardcoded `13.8%` formula that conflicts with actual `4,500 -> 5,000` (11.11%) loan terms. **[Confirmed]** |
| **Legacy Gold Crest (GGMT) Modules** | ~130+ files in `partner_panel/`, `files/bkp/cron-job-*.php` | **Broken / Dead** | Reference non-existent tables (`sales_booking`, `invoice`, `interest_invoice`) and wrong DB (`u331589849_gold_crest`). **[Confirmed]** |

---

## 7. Business Workflows (Step by Step)

### Workflow A: Partner Funding -> Loan Pool Creation
1. Partner or Admin opens `add-deposit.php` (`files/partner_panel/add-deposit.php` or `files/admin_panel/add-deposit.php`). **[Confirmed]**
2. Enters a deposit amount divisible by **4,500** (validated in JS and PHP: `$dep_amount % 4500 != 0`). **[Confirmed]**
3. System inserts 1 record into `partner_investment` (`no_loans = $dep_amount / 4500`) and inserts `$no_loan` individual rows into `loan` (`amount = '4500'`, `loan_status = 'Sales'`). **[Confirmed]**

### Workflow B: Customer Onboarding & KYC
1. **Self-signup:** Customer registers on `customer_app/register.php` -> receives 5-digit SMS OTP -> confirms on `register2.php` -> row inserted into `customer`. **[Confirmed]**
   - **Agent signup:** Agent enters customer Name + Aadhaar + Mobile on `agent_app/add-customer.php` -> sends OTP -> verifies on `add-customer31.php`. **[Confirmed]**
2. Customer/Agent completes 4 KYC steps: Aadhaar (`add-customer.php`) -> Personal/Nominee/Photo (`add-customer3.php`) -> Bank/UPI (`add-customer4.php`) -> PAN (`add-customer5.php`). All verification flags are set to `'N'` and `active_sts = 'N'`. **[Confirmed]**
3. Admin reviews and approves/rejects each document (`'Y'` / `'R'`) in `admin_panel/customer-verify.php`. Rejected documents can be re-uploaded via `*-reupload.php`. **[Confirmed]**

### Workflow C: Loan Request -> Approval -> Disbursement
1. Customer (`customer_app/apply-loan2.php`) or Agent (`agent_app/request-loan.php`) submits a loan request. System picks an available `loan` row (`Sales` or `Re-Sales`), inserts into `loan_request` (`request_status = 'Requested'`), and updates `loan.loan_status = 'Requested'`. **[Confirmed]**
2. Admin opens `admin_panel/loan-request.php` / `loan-request2.php` and clicks Approve (`approve-loan.php`) or Reject (`reject-loan.php`). **[Confirmed]**
3. On approval (`files/admin_panel/approve-loan.php:39-70`), system:
   - Inserts into `loan_disbursed` (`disbursed_amount = 4500`, `status = 'disbursed'`).
   - Inserts **2 rows** into `loan_schedule`: Due 1 at `+14 days` for `2500`, and Due 2 at `+29 days` for `2500`.
   - Updates `loan_request.request_status = 'Approved'` and `loan.loan_status = 'Sold'`. **[Confirmed]**

### Workflow D: Repayment Collection & Fine Reduction
1. Agent views pending schedules on `agent_app/collection.php` (overdue schedules add daily fine). **[Confirmed]**
2. If customer requests a fine waiver/reduction, Agent submits `agent_app/loan-reduction-request.php` (`fine_request_status = 'Requested'`, minimum `2500`). Admin approves/rejects via `admin_panel/fine-request2.php` / `fine-request-approved.php`. **[Confirmed]**
3. Agent collects Cash or GPay and confirms on `agent_app/collection-confirm.php`: updates `loan_schedule` to `'Paid'`, inserts into `loan_collection` (`collection_status = 'paid'`), and closes `loan_disbursed` (`status = 'Paid'`) when no `'pending'` schedules remain. **[Confirmed]**

---

## 8. Financial Calculations: Formulas, Locations, and Possible Errors

| Calculation | Formula in Code | File Location(s) | Possible Errors / Risks |
| :--- | :--- | :--- | :--- |
| **Loan Pool Unit & Count** | `no_loans = deposit_amount / 4500` (must have `deposit_amount % 4500 == 0`) | `admin_panel/add-deposit.php:35,54`<br>`partner_panel/add-deposit.php:35,51` | Hardcoded Rs. 4,500 unit size; changing loan product amount requires code edits across multiple files. **[Confirmed]** |
| **Disbursed Principal & Installments** | Principal = `4500`<br>Schedule = `2500` at `+14 days` + `2500` at `+29 days` (`5000` total; `500` flat interest = 11.11% flat) | `admin_panel/approve-loan.php:40,53-66` | Hardcoded amounts/dates; no dynamic tenure or interest rate per loan/branch. **[Confirmed]** |
| **Projected Interest (Report)** | `interest_amount = total_disbursed * (13.8 / 100)` | `admin_panel/interest-report.php:265` | **Mismatch:** `13.8%` of `4500` = `621`, whereas actual scheduled interest (`5000 - 4500`) is `500` (`11.11%`). **[Confirmed]** |
| **Actual Interest Earned (Report)** | `total_collection = sum(total_amount) - (2250 * count(*))` | `admin_panel/interest-report.php:276` | Assumes every collected row has exact principal `2250` and counts fines as interest. **[Confirmed]** |
| **Overdue Fine (Admin & Collection)** | `fine_days = diff(due_date, today)`<br>If `fine_days > 0`: `fine = fine_days * 70`; `total = 2500 + fine` | `admin_panel/fine-request.php:166-187`<br>`admin_panel/fine-request2.php:200-221`<br>`admin_panel/search-customer2.php:272-287`<br>`agent_app/collection.php:346-347` | **PHP 8 Fatal Error:** `search-customer2.php:280-281` runs `number_format($fine_days * 70, 2)` then adds `2500 + $fine_amount` (crashes when fine >= 1,000). **[Confirmed]** |
| **Overdue Fine (Agent Loan View)** | `fine = fine_days * 30` (Rs. 30/day instead of Rs. 70/day) | `agent_app/view-loan.php:253` | **Inconsistent rate:** Shows Rs. 30/day on loan view while `collection.php` charges Rs. 70/day. **[Confirmed]** |
| **Overdue Fine (Customer Pay View)** | 1st due: `fine_days * 70`<br>2nd due: `fine_days * 30` | `customer_app/pay.php` (due calculation) | **Inconsistent rate:** Differs from `admin_panel` / `agent_app/collection.php` which charge Rs. 70/day on all overdue schedules. **[Confirmed]** |
| **Cash In / Out Balance** | `Cash In = sum(loan_collection.total_amount)`<br>`Cash Out = sum(loan_disbursed.disbursed_amount)`<br>`Balance = Cash In - Cash Out` | `admin_panel/cash-in-out.php:219-250` | Uses `double(20,2)` columns instead of `DECIMAL`; no accounting ledger/reconciliation. **[Confirmed]** |
| **Tax / GST / Processing Fee / Rounding** | Not implemented in active FinFriend loan flows. | — | No GST, TDS, or processing fee logic exists (`double(20,2)` used in DB). **[Confirmed]** |

---

## 9. Database Tables and Relationships

Database: `u259202658_fin_friend` (`files/u259202658_fin_friend.sql`). All 14 tables use `ENGINE=InnoDB` with **zero `FOREIGN KEY` constraints and zero secondary indexes** (only `PRIMARY KEY`s exist). **[Confirmed]**

| Table | Primary Key | Key Columns & Purpose | Inferred Relationships |
| :--- | :--- | :--- | :--- |
| `branch` | `branch_id` | Branch name, mobile, address, lat/log, status | Parent of `admin`, `agent`, `customer`, `loan`, `partner_investment`, etc. **[Confirmed]** |
| `admin` | `admin_id` | Admin login, `users_original_password`, `users_type`, `branch_id` | `branch_id` -> `branch.branch_id` **[Confirmed]** |
| `partner` | `partner_id` | Partner login, `original_password`, contact info | Referenced by `partner_investment`, `loan` **[Confirmed]** |
| `partner_investment` | `partner_investment_id` | `partner_id`, `batch_id`, `amount`, `no_loans`, `branch_id` | `partner_id` -> `partner.partner_id`; `branch_id` -> `branch.branch_id` **[Confirmed]** |
| `agent` | `agent_id` | Agent login, `original_password`, KYC/bank fields, `branch_id` | `branch_id` -> `branch.branch_id` **[Confirmed]** |
| `customer` | `customer_id` | Name, mobile, `original_password`, `otp`, KYC/bank/CIBIL/nominee, `agent_id`, `branch_id` | `agent_id` -> `agent.agent_id`; `branch_id` -> `branch.branch_id` **[Confirmed]** |
| `loan` | `loan_id` | Pre-funded loan slots (`amount`, `loan_status`: Sales/Requested/Sold/Re-Sales) | `partner_id` -> `partner.partner_id`; `batch_id` -> `partner_investment.batch_id`; `branch_id` -> `branch.branch_id` **[Confirmed]** |
| `loan_request` | `loan_request_id` | `loan_id`, `customer_id`, `requested_by`, `request_status`, lat/long | `loan_id` -> `loan.loan_id`; `customer_id` -> `customer.customer_id` **[Confirmed]** |
| `loan_disbursed` | `loan_disbursed_id` | `loan_request_id`, `loan_id`, `customer_id`, `disbursed_amount`, `status` | `loan_request_id` -> `loan_request.loan_request_id`; `loan_id` -> `loan.loan_id` **[Confirmed]** |
| `loan_schedule` | `loan_schedule_id` | `loan_disbursed_id`, `loan_due_date`, `loan_due_amount`, `fine_*`, `loan_payment_status` | `loan_disbursed_id` -> `loan_disbursed.loan_disbursed_id`; `customer_id` -> `customer.customer_id` **[Confirmed]** |
| `loan_collection` | `loan_collection_id` | `loan_schedule_id`, `loan_payment_type` (cash/gpay), `total_amount`, `collection_status` | `loan_schedule_id` -> `loan_schedule.loan_schedule_id`; `loan_disbursed_id` -> `loan_disbursed.loan_disbursed_id` **[Confirmed]** |
| `privilege_main` | `privilege_main_heading_id` | Menu group headings | Parent of `privilege_sub` **[Confirmed]** |
| `privilege_sub` | `privilege_sub_heading_id` | Sub-menu items | `privilege_main_heading_id` -> `privilege_main.privilege_main_heading_id` **[Confirmed]** |
| `user_privilege` | `user_privilege_id` | `user_id`, `user_privilege_sub_heading_id`, active flag | `user_id` -> `admin.admin_id`; `user_privilege_sub_heading_id` -> `privilege_sub` **[Confirmed]** |

---

## 10. APIs and Third-Party Integrations

1. **BulkSMSInd SMS Gateway (`sms.bulksmsind.in`):**
   - `files/library/abc_functions.php:8-37` calls `http://sms.bulksmsind.in/v2/sendSMS` over **unencrypted HTTP** via `curl_init()` to send OTPs. Called from `customer_app/register.php`, `forgot-password.php`, `resend-code.php`, `agent_app/add-customer.php`, `agent_app/resend-code.php`, `admin_panel/resend-code.php`. **[Confirmed]**
   - `files/test.php:12-60` tests `sendSMS` / `getDLR` over HTTPS using a different account (`prakritistores`) from another project. **[Confirmed]**
   - **API Key Status (Real vs Dummy):** The key in `abc_functions.php` is a real UUID-format credential (not a dummy placeholder like `YOUR_API_KEY`), and `sms.bulksmsind.in` is reachable. However, calling the read-only `getDLR` endpoint with `msgid=0` returns `INVALID MESSAGE ID` before checking key validity, so **whether this key is currently active and has SMS credits is Unknown** without sending a live test SMS. **[Confirmed / Unknown]**
2. **Google Maps JavaScript API & Map Links:**
   - Embedded JS maps (`maps.googleapis.com/maps/api/js`) in `admin_panel/fine-request2.php`, `admin_panel/loan-request2.php`, `admin_panel/search-customer2.php`, `agent_app/search-customer2.php`, `partner_panel/loan-request2.php`. **[Confirmed]**
   - Direct coordinate links (`maps.google.com/?q=...`) in `*/view-customer.php`. **[Confirmed]**
   - **API Key Status (Real vs Dummy):** The key in `loan-request2.php:501` is a real Google API key format (`AIzaSy...`, not a dummy placeholder), and `maps.googleapis.com/maps/api/js` returns the full Maps JS v3.66 script (325 KB) without an immediate `InvalidKey` loader error. **Whether Google Cloud billing and HTTP referrer restrictions allow map rendering in production/localhost is Unknown** without opening a map page in a live browser session. **[Confirmed / Unknown]**
3. **Email (`mail()`):**
   - Built-in PHP `mail()` in `customer_app/forgot-password.php:97` and `contact.php:38` (no SMTP/PHPMailer configured; likely fails on local/modern hosts without mail relay). **[Confirmed]**
4. **Missing Integrations:** No payment gateway (Razorpay, Cashfree, Paytm, etc.), no automated Aadhaar/PAN eKYC API, no CIBIL bureau API, no WhatsApp Business API. **[Confirmed]**

---

## 11. Security Assessment

| Area | Finding | Risk | Evidence |
| :--- | :--- | :--- | :--- |
| **Auth Redirect Bypass** | `header("Location: index.php");` is called **without `exit()`** in session headers; unauthenticated requests still execute the page body and DB writes. | **Critical** | `admin_panel/admin-session-header.php:18`, `partner_panel/admin-session-header.php:16`, `agent_app/admin-session-header.php:18,25` **[Confirmed]** |
| **Cookie Impersonation** | `agent_app/index.php` blindly trusts `$_COOKIE["agent_uid"]` with no signature/HMAC and logs the user in as that agent ID. | **Critical** | `files/agent_app/index.php:5-9` **[Confirmed]** |
| **SQL Injection** | Raw SQL string concatenation/interpolation across almost all files; `DatabaseClass` has zero prepared statements. | **Critical** | `files/library/databaseclass.php:32-180`, `admin_panel/approve-loan.php`, `agent_app/collection-confirm.php`, etc. **[Confirmed]** |
| **Unauthenticated Endpoints** | `profile-upload.php`, `nominee-upload.php`, and `resend-code.php` do not include session checks; base64 uploaders write `.png` files directly to `../profile/` and `resend-code.php` relays SMS. | **Critical** | `admin_panel/profile-upload.php`, `admin_panel/nominee-upload.php`, `admin_panel/resend-code.php`, `agent_app/resend-code.php` **[Confirmed]** |
| **Plaintext Passwords & MD5** | Passwords are hashed with unsalted `md5()` **and** stored in plaintext in `users_original_password` / `original_password` (even rendered in HTML in `partner_panel/admin.php:130,153`). | **Critical** | `admin_panel/index.php:37`, `u259202658_fin_friend.sql`, `partner_panel/admin.php:130,153` **[Confirmed]** |
| **Exposed Secrets & DB Dump** | Full SQL dump (`u259202658_fin_friend.sql`) sits inside the public web root `files/`. Hardcoded DB credentials, SMS API key, and Google Maps API key are in source files. | **Critical** | `files/u259202658_fin_friend.sql`, `files/library/databaseclass.php:5-8`, `files/library/abc_functions.php:11-14` **[Confirmed]** |
| **OTP Bypass** | Registration and password-reset OTPs are passed via `$_REQUEST` / hidden HTML fields (`send_otp` / `vc`) and checked client-side or against request input. | **High** | `customer_app/register2.php`, `customer_app/forgot-password1.php` **[Confirmed]** |
| **XSS & Missing CSRF** | Unescaped `$_GET`/`$_REQUEST` and DB strings echoed in HTML; zero CSRF tokens on any form or state-changing GET endpoint. | **High** | `admin_panel/agent-collection.php:41`, `partner_panel/deposit.php:38`, `agent_app/collection.php:146` **[Confirmed]** |
| **Audit Logs** | Tables have `created_*`, `edited_*`, and `last_login_*` columns, **but** no immutable audit log table exists for financial transactions or privilege changes. | **Medium** | `files/u259202658_fin_friend.sql` **[Confirmed]** |

---

## 12. Bugs, Code Quality, and Performance Problems

- **Critical:**
  1. Missing `exit()` after auth redirects (`*/admin-session-header.php`) allows unauthenticated execution of admin/partner/agent actions. **[Confirmed]**
  2. Cookie auth bypass in `agent_app/index.php:5-9` + missing `agent_branch_id` session variable on cookie login. **[Confirmed]**
  3. SQL injection + plaintext password storage + public SQL dump in web root. **[Confirmed]**
  4. `customer_app/pay.php` has no payment gateway (dummy `#` link). **[Confirmed]**
- **High:**
  1. `agent_app/daily-collection.php:153` filters `collection_status = 'collected'` while `collection-confirm.php:62` inserts `'paid'` -> empty daily collection list. **[Confirmed]**
  2. Inconsistent overdue fine rates: Rs. 70/day (`admin_panel`, `agent_app/collection.php`, `customer_app/pay.php` 1st due) vs Rs. 30/day (`agent_app/view-loan.php:253`, `customer_app/pay.php` 2nd due). **[Confirmed]**
  3. PHP 8 fatal `TypeError` in `admin_panel/search-customer2.php:280-281` (`2500 + number_format(...)`). **[Confirmed]**
  4. `agent_app/request-loan.php:23` SQL `AND`/`OR` precedence bug without parentheses leaks `Re-Sales` loans across branches and ignores selected `loan_id`. **[Confirmed]**
  5. `approve-loan.php` performs multi-table inserts/updates without DB transactions (partial failure leaves corrupted loan state). **[Confirmed]**
- **Medium:**
  1. Massive file duplication (~130+ unused Gold Crest files in `partner_panel/`, numbered copies `add-customer.php`..`5.php`, `view-interest-payout.php`..`4.php`, `bkp/`). **[Confirmed]**
  2. `partner_panel/add-deposit.php:63,77` ignores selected deposit date and validates `$dep_amountErr` twice. **[Confirmed]**
  3. `admin_panel/interest-report.php:265` uses `13.8%` vs actual `11.11%` (`500/4500`). **[Confirmed]**
  4. `admin_panel/topbar.php:55` queries `partner` table with admin `$uid` and links to missing `change-password.php`. **[Confirmed]**
  5. `agent_app/collection.php:206-220` has 3 duplicate `$_GET['r']=="today"` branches (dead code). **[Confirmed]**
- **Low / Performance:**
  1. Zero secondary indexes or foreign keys on all 14 InnoDB tables (`u259202658_fin_friend.sql`) — full table scans as data grows. **[Confirmed]**
  2. `DataValidation_Class::PrepSQL()` opens a brand-new MySQL connection on every single call (`library/databaseclass.php:208`). **[Confirmed]**
  3. `admin_panel/index.php:46-54` runs the exact same `SELECT *` login query 3 times in a row. **[Confirmed]**
  4. PHP 8 undefined variable/array key warnings across inner pages (we fixed the 4 landing/login pages during initial setup, but inner pages still need auditing). **[Confirmed]**

---

## 13. Client Complaints, Likely Causes, and Suggested Fixes

- **Client Complaints:** **Unknown** (not yet provided by the client). **[Unknown]**
- **Likely Pain Points Already Visible in Code:**
  1. *"Daily collections don't show up / numbers don't match"* -> Caused by `'paid'` vs `'collected'` mismatch (`agent_app/daily-collection.php:153`) and `13.8%` vs `11.11%` formula mismatch (`admin_panel/interest-report.php:265`). **Fix:** Standardize `collection_status` and align report formulas with actual loan terms. **[Confirmed]**
  2. *"Late fine amount changes between screens"* -> Caused by Rs. 70/day vs Rs. 30/day mismatch across `view-loan.php`, `collection.php`, and `pay.php`. **Fix:** Centralize fine calculation in one shared helper function. **[Confirmed]**
  3. *"Customers can't pay online / errors on PHP 8"* -> Caused by dummy `#` button in `customer_app/pay.php` and PHP 8 warnings / `number_format` `TypeError`. **Fix:** Integrate a real payment gateway or clarify offline-only requirement; fix PHP 8 types. **[Confirmed]**

---

## 14. Missing Features and Documents

- **Missing Features:**
  - Real online payment gateway integration (`customer_app/pay.php`) **[Confirmed]**
  - Working Role-Based Access Control enforcement (`User_privilege::check_privilege()` is unused) **[Confirmed]**
  - `admin_panel/change-password.php` (broken link in `topbar.php`) **[Confirmed]**
  - Automated KYC/CIBIL verification (fields exist, manual only) **[Confirmed]**
  - Financial audit trail / double-entry ledger & automated tests **[Confirmed]**
- **Missing Documents:**
  - Business Requirements Document (BRD) / Loan product rules (interest %, fine/day, tenure) **[Confirmed]**
  - Deployment & environment documentation (`.env` template, cron setup, PHP/MySQL version requirements) **[Confirmed]**

---

## 15. How to Set Up and Run the Project (Local)

*(Verified locally on Windows with XAMPP PHP 8.2.12 and MariaDB.)* **[Confirmed]**

1. **Prerequisites:** PHP (7.4–8.2) and MySQL/MariaDB. **[Confirmed]**
2. **Database Setup:**
   - Start MySQL on `localhost:3306`.
   - Create database `u259202658_fin_friend` and import `files/u259202658_fin_friend.sql`.
   - Create the local DB user matching `files/library/databaseclass.php` (or update `databaseclass.php` locally for dev). **[Confirmed]**
3. **Run PHP Server:**
   - Set web root to `files/` (NOT the parent folder, because panels use `../library/` and `../assets/`):
     ```powershell
     C:\xampp\php\php.exe -S 127.0.0.1:8000 -t "d:\Downloads\finfriend files\files"
     ```
4. **Access Panels:**
   - Admin: `http://127.0.0.1:8000/admin_panel/`
   - Partner: `http://127.0.0.1:8000/partner_panel/`
   - Agent: `http://127.0.0.1:8000/agent_app/`
   - Customer: `http://127.0.0.1:8000/customer_app/`

---

## 16. Recommendation: Repair, Partly Rebuild, or Fully Rebuild?

**Recommendation: Partly Rebuild (Stabilize & Lock Down Immediately, Then Incrementally Rebuild Core Modules).** **[Confirmed]**

- **Why not "just repair"?** The codebase has 1,062 PHP files (~130+ from an unrelated Gold Crest project), no prepared statements, plaintext passwords, missing `exit()` on auth redirects, and inconsistent money formulas copied across dozens of files. Patching every file one by one is slow and error-prone. **[Confirmed]**
- **Why not "full rebuild from scratch" immediately?** The client already has an active database schema, 4 working UI flows, and ongoing operations (or existing data in `u259202658_fin_friend.sql`). A full rewrite from zero delays fixes for months. **[Assumption]**
- **Best Path:**
  1. **Immediate (1–2 weeks):** Stop-the-bleeding security & bug fixes on the existing PHP app (remove `files/u259202658_fin_friend.sql` and `bkp/`/`GGMT` dead files from web root, add `exit()` to auth headers, fix `agent_uid` cookie bypass, rotate exposed credentials, fix PHP 8 crashes and `'paid'`/`'collected'` mismatch).
  2. **Short-term:** Centralize DB access (PDO prepared statements) and centralize financial calculations into one shared service file.
  3. **Medium-term:** Incrementally migrate panels/APIs onto a clean framework (e.g., Laravel) sharing the cleaned MySQL database.

---

## 17. Questions to Ask the Client

1. What are the exact **complaints and bugs** your team and customers are facing today? **[Unknown]**
2. What are the **official loan rules**: principal amount (4,500 vs 5,000), tenure (14/29 days), interest rate (11.11% vs 13.8%), and exact late fine per day (Rs. 70 vs Rs. 30)? **[Unknown]**
3. Should customers be able to **pay online** (`customer_app/pay.php`), and if so, which payment gateway (Razorpay, Cashfree, UPI, etc.) do you have an account for? **[Unknown]**
4. Are any of the **Gold Crest (GGMT) / Salesbook / Bullion** pages in `partner_panel/` still used, or can all ~130+ of those files be archived and removed? **[Unknown]**
5. Do you have **production server access** (Hostinger/VPS), and have the exposed DB/SMS/Google Maps keys in this repo been rotated? **[Unknown]**
6. Which **user roles/privileges** should be restricted per admin/branch user? **[Unknown]**

---

## 18. Action Plan in Phases

- **Phase 1 — Emergency Security & Cleanup (Week 1):**
  - Remove `u259202658_fin_friend.sql`, `.zip` archives, `bkp/`, and unused GGMT files from the public web root; move DB/API credentials to environment config.
  - Rotate all exposed DB, SMS gateway, and Google Maps credentials.
  - Add `exit()` to all `admin-session-header.php` redirects; remove/secure `agent_uid` cookie auto-login; protect `profile-upload.php`, `nominee-upload.php`, and `resend-code.php`.
- **Phase 2 — Critical Bug & Financial Consistency Fixes (Week 2):**
  - Fix `agent_app/daily-collection.php` (`'paid'` vs `'collected'`), `agent_app/request-loan.php` SQL precedence, and `admin_panel/search-customer2.php` PHP 8 `TypeError`.
  - Standardize late-fee rate and interest reporting formulas in one shared PHP helper after client confirmation.
  - Fix OTP verification so OTPs are never trusted from request/hidden fields.
- **Phase 3 — Database & Password Hardening (Weeks 3–4):**
  - Drop `users_original_password` / `original_password` plaintext columns and migrate logins to `password_hash()` / `password_verify()`.
  - Add missing indexes and `DECIMAL(12,2)` types for money columns; migrate SQL queries to PDO prepared statements starting with auth, loan approval, and collections.
- **Phase 4 — Feature Completion & Modernization (Weeks 5+):**
  - Implement payment gateway in `customer_app/pay.php` (if required), enforce `User_privilege` RBAC, add audit logging for all money transactions, and plan incremental migration to a structured framework.
