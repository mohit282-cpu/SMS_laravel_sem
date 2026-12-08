<div align="center">

# 🎓 SMS Academy — CTEVT Semester-System College Management System
### *CTEVT 6-Semester Diploma & Collegiate ERP. Simplified.*

[![Laravel](https://img.shields.io/badge/Laravel-8.40-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B%20%2F%208.4-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%20InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![CTEVT Diploma](https://img.shields.io/badge/CTEVT-6_Semester_Diploma-0F4C81?style=for-the-badge)](https://ctevt.org.np)
[![PWA Ready](https://img.shields.io/badge/PWA-Installable%20%2B%20Offline-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white)](https://web.dev/progressive-web-apps/)
[![Nepal Localization](https://img.shields.io/badge/Nepal_Engine-Bikram_Sambat_BS%20%2B%20AD-DC143C?style=for-the-badge)](https://en.wikipedia.org/wiki/Bikram_Sambat)
[![RBAC Security](https://img.shields.io/badge/RBAC-7%20User%20Roles-0D9488?style=for-the-badge)](https://en.wikipedia.org/wiki/Role-based_access_control)
[![License](https://img.shields.io/badge/License-MIT-3B82F6?style=for-the-badge)](LICENSE)

<br/>

**SMS Academy (Semester Edition)** is an enterprise-grade, multi-role **College Management System** engineered specifically for **Nepal CTEVT 3-Year (6-Semester) Diploma & Technical Colleges** (`DCOM`, `DIT`, `DCE`, `DEE`). It manages the complete academic hierarchy—Faculties, Departments, Programs, Semesters, Core & Elective Courses, Internal/Final Assessments, SGPA/CGPA + CTEVT Division calculation, Backlogs/Retake clearance, Semester Billing, Official Academic Transcripts (HTML & PDF), **dual BS/AD calendars**, **Nepal 7-Province / 753-Palika localization**, **Progressive Web App (PWA)** offline readiness, and **VAPID Web Push notifications**.

[📐 System Architecture](#-system-architecture) • [✨ Feature Modules](#-comprehensive-feature-modules) • [🔄 Semester Workflows](#-core-workflows--lifecycle-diagrams) • [👥 Role Matrix](#-role-based-access-control-matrix) • [🚀 Quick Start](#-installation--quick-start) • [🛡️ Security](#-security-architecture--hardening) • [📖 Documentation](#-documentation-hub)

---

</div>

## 📌 Executive Feature Overview

```
┌─────────────────────────────────────────────────────────────────────────────────────────────┐
│                         CTEVT SEMESTER-SYSTEM COLLEGE ECOSYSTEM                             │
├───────────────────────────────┬───────────────────────────────┬─────────────────────────────┤
│   🎓 PROGRAM & SEMESTER CORE  │   📊 CTEVT EXAM & TRANSCRIPT  │   💳 SEMESTER FEE LEDGER    │
│   • Faculties & Departments   │   • Theory + Practical split  │   • Program & Sem billing   │
│   • 6-Sem Diploma (DCOM/DIT/  │   • Internal + Final Board    │   • Batch semester invoices │
│     DCE/DEE) auto-provisioning│   • SGPA, CGPA & Percentage   │   • Idempotent row-locked   │
│   • Core & Elective courses   │   • CTEVT Division (Dist/1st) │     MySQL payment engine    │
│   • Batch/Cohort & Symbol No. │   • Backlogs & Retake tracker │   • Dual-dated BS/AD PDFs   │
├───────────────────────────────┼───────────────────────────────┼─────────────────────────────┤
│   🇳🇵 NEPAL LOCALIZATION       │   📱 PWA & BRANDING SYNC      │   🔐 ENTERPRISE SECURITY    │
│   • Dual BS / AD Datepicker   │   • Installable PWA app       │   • 7-role isolated RBAC    │
│   • 7 Provinces, 77 Districts │   • Site Favicon -> PWA sync  │   • Anti-SSRF WebPush guard │
│   • 753 Palikas & Wards       │   • VAPID Web Push alerts     │   • Private Cache-Control   │
│   • Official PDF Transcripts  │   • Offline role page cache   │   • Super Admin audit logs  │
└───────────────────────────────┴───────────────────────────────┴─────────────────────────────┘
```

---

## 📐 System Architecture

SMS Academy (Semester Edition) is built on **Laravel 8**, **PHP 8.2+ / 8.4**, and **MySQL 8.0 InnoDB** with service-driven academic computation (`SemesterAcademicService`) and automated brand icon synchronization (`BrandIconSyncService`).

```mermaid
flowchart TD
    subgraph CLIENTS["🌐 Multi-Device Client Layer"]
        A1["💻 Desktop Web Browsers\n(Chrome, Firefox, Safari, Edge)"]
        A2["📱 Mobile Devices & Tablets\n(PWA Touch Dock & Offline Cache)"]
    end

    subgraph SECURITY["🛡️ Security & Gateway Layer"]
        B1["🔒 HTTPS / TLS 1.3 Termination"]
        B2["🛡️ CSRF & Secure Cookie Protection"]
        B3["🚫 NoStorePrivateResponses Middleware\n(Cache-Control: no-store, private)"]
        B4["🔍 Anti-SSRF PushEndpointValidator\n(Blocks RFC1918 / Loopback / Metadata)"]
        B5["👥 Multi-Role Authorization Gates & RBAC"]
    end

    subgraph CORE["⚙️ Core College Semester Engines"]
        C1["🎓 Program, Department & Semester Engine\n(6-Sem Provisioning, Batches, Electives)"]
        C2["📊 SemesterAcademicService\n(Internal+Final, SGPA, CGPA, CTEVT Division, Backlogs)"]
        C3["💳 Financial Billing & Ledger\n(Semester Invoices, Receipts, lockForUpdate)"]
        C4["🇳🇵 Nepal Localization Engine\n(Dual BS/AD Converter, 753 Palika Cascade)"]
        C5["📚 Library & Circulation Engine\n(Book Loans, Reservations, Overdue Fines)"]
        C6["🕒 Timetable & Attendance Engine\n(Semester Slot Builder, Daily Attendance)"]
        C7["📢 Notice Board, Branding & VAPID Push\n(BrandIconSyncService, PwaService)"]
    end

    subgraph STORAGE["💾 Data & Storage Layer"]
        D1[("🗄️ MySQL 8.0 / MariaDB\n(SMS_Lav-Sem InnoDB)")]
        D2["📁 Private & Public Storage\n(Transcripts, Uploads, Synced PWA Icons)"]
        D3["🔑 VAPID Cryptographic Keyring\n(Web Push Protocol RFC8292)"]
    end

    CLIENTS --> SECURITY
    SECURITY --> CORE
    CORE --> STORAGE

    style CLIENTS fill:#F8FAFC,stroke:#CBD5E1,stroke-width:2px;
    style SECURITY fill:#EFF6FF,stroke:#3B82F6,stroke-width:2px;
    style CORE fill:#FFF7ED,stroke:#FF5700,stroke-width:2px;
    style STORAGE fill:#F0FDF4,stroke:#16A34A,stroke-width:2px;
```

---

## 👥 Role-Based Access Control Matrix

The system enforces strict boundary separation across **7 user roles**:

| Feature Module | Super Admin | Admin | Accountant | Librarian | Teacher | Student | Parent |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **System & Landing Settings** | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Audit Logs & Security Trail** | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Programs, Departments & HODs** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | ❌ | ❌ |
| **Semesters, Batches & Electives** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Enrolled | ❌ |
| **Student Registration (Reg/Symbol No.)** | ✅ Full | ✅ Full | 👁️ Read | 👁️ Read | 👁️ Assigned | 👁️ Self | 👁️ Linked Children |
| **Semester Promotion & Probation (PB)** | ✅ Full | ✅ Full | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Class & Exam Timetables** | ✅ Full | ✅ Full | 👁️ Read | 👁️ Read | 👁️ Assigned | 👁️ Enrolled | 👁️ Linked Children |
| **Student & Staff Attendance** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Mark/Edit | 👁️ Self | 👁️ Linked Children |
| **Board / Internal Exam Setup** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Read | 👁️ Read |
| **Internal + Final Marks Entry** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Assigned Courses | ❌ | ❌ |
| **Backlog & Re-exam Clearance Tracker** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Self Backlogs | ❌ |
| **Official Semester Transcript & PDF** | ✅ Full | ✅ Full | ❌ | ❌ | 👁️ Read | 👁️ Self (with PIN) | 👁️ Linked (with PIN) |
| **Semester Fee Billing & Invoices** | ✅ Full | 👁️ Read | ✅ Full | ❌ | ❌ | 👁️ Self Invoices | 👁️ Linked Children |
| **Payment Recording & Receipts** | ✅ Full | ❌ | ✅ Full | ❌ | ❌ | 👁️ Download | 👁️ Download |
| **Library Catalog, Loans & Fines** | ✅ Full | 👁️ Read | ❌ | ✅ Full | 👁️ Request | 👁️ Request | ❌ |
| **Study Materials & Syllabus** | ✅ Full | ✅ Full | ❌ | ❌ | ✅ Upload/Edit | 👁️ Download | 👁️ Download |
| **Notices & VAPID Push Alerts** | ✅ Publish | ✅ Publish | 👁️ Read | 👁️ Read | 👁️ Read | 👁️ Read | 👁️ Read |

*Legend: ✅ Full Access & Mutations • 👁️ Read-Only Scope • ❌ Access Prohibited*

---

## 🔄 Core Workflows & Lifecycle Diagrams

### 1. CTEVT Student Semester Lifecycle

From program admission (`Reg No.`, `Symbol No.`, `Batch Year`) through 6 semesters, backlog clearance, and graduation:

```mermaid
flowchart LR
    A["1. Program Admission\n(Program, Batch Year,\nCTEVT Reg & Symbol No.)"] --> B["2. Semester I Enrollment\n(Core Courses +\nElective Registration)"]
    B --> C["3. Semester Operations\n(Attendance, Timetable,\nSemester Fee Billing)"]
    C --> D["4. Assessments\n(Theory/Practical\nInternal + Final Board)"]
    D --> E["5. SGPA / CGPA &\nCTEVT Division\n+ Transcript PDF"]
    E --> F{"Semester Result"}
    F -->|"All Passed"| G["6a. Promote to Next\nSemester (Same Session)"]
    F -->|"Failed / NG Paper"| H["6b. Auto-Logged Backlog\n(Retake / Re-exam Clearance)"]
    H -->|"Cleared in Re-exam"| E
    G -->|"Sem VI Complete"| I["7. Graduated Diploma\nAlumni Archive"]

    style A fill:#EBF5FF,stroke:#3B82F6,stroke-width:1px
    style B fill:#EBF5FF,stroke:#3B82F6,stroke-width:1px
    style C fill:#FFF7ED,stroke:#FF5700,stroke-width:1px
    style D fill:#FFF7ED,stroke:#FF5700,stroke-width:1px
    style E fill:#FFF7ED,stroke:#FF5700,stroke-width:1px
    style G fill:#F0FDF4,stroke:#16A34A,stroke-width:2px
    style H fill:#FEF2F2,stroke:#EF4444,stroke-width:2px
    style I fill:#F5F3FF,stroke:#8B5CF6,stroke-width:2px
```

---

### 2. Semester Fee Billing & Idempotent Payment Flow

```mermaid
sequenceDiagram
    autonumber
    actor Student as Student / Parent
    actor Accountant as College Accountant
    participant Controller as PaymentController
    participant DB as MySQL Ledger (InnoDB)
    participant Receipt as PDF Receipt Engine

    Accountant->>Controller: Configure Program / Semester Tuition Fees
    Accountant->>Controller: POST /payments/semester-billing (Generate Batch Invoices)
    Controller->>DB: Batch Insert Semester Invoices (status: unpaid, balance: total)
    Student->>Accountant: Submits Fee Payment (Cash / Bank / Portal)
    Accountant->>Controller: POST /payments/{id}/pay_now (amount, idempotency_key)
    activate Controller
    Note over Controller,DB: Open DB Transaction with row-level lock (lockForUpdate)
    Controller->>DB: SELECT * FROM payments WHERE id = ? FOR UPDATE
    alt Duplicate Request / Already Paid
        Controller-->>Accountant: 409 Conflict / Return Cached Receipt
    else Valid Transaction
        Controller->>DB: INSERT INTO payment_records (amt_paid, balance, ref_no, paid_date_bs)
        Controller->>DB: UPDATE payments SET amt_paid = amt_paid + ?, balance = ?
        Controller->>DB: COMMIT Transaction
        Controller->>Receipt: Generate Dual-Dated Official Receipt (BS & AD, NPR)
        Receipt-->>Student: Download / Print Watermarked Receipt
    end
    deactivate Controller
```

---

### 3. Nepal Dual-Calendar & Administrative Cascading Engine

```mermaid
flowchart TD
    subgraph CALENDAR["📅 Dual Calendar Synchronization"]
        D1["Gregorian (AD)\nISO 8601 YYYY-MM-DD"] <-->|"NepaliDateHelper Engine\n(Bilingual English & Devanagari)"| D2["Bikram Sambat (BS)\nYYYY-MM-DD BS"]
        D2 --> D3["FullCalendar Event Visualizer"]
        D2 --> D4["Nepali Datepicker Component"]
        D2 --> D5["Semester Exam & Academic Schedules"]
    end

    subgraph LOCATION["🇳🇵 Nepal Local Government Administrative Cascade"]
        L1["7 Provinces\n(Koshi, Madhesh, Bagmati, Gandaki,\nLumbini, Karnali, Sudurpashchim)"]
        L1 --> L2["77 Districts\n(Kathmandu, Lalitpur, Morang, Kaski, etc.)"]
        L2 --> L3["753 Local Governments\n(Metropolitan, Sub-Metro, Municipality, Gaunpalika)"]
        L3 --> L4["Wards (1-35) & Tole / Street Addresses"]
    end

    style CALENDAR fill:#FFFBEB,stroke:#F59E0B,stroke-width:2px
    style LOCATION fill:#FEF2F2,stroke:#DC143C,stroke-width:2px
```

---

## ✨ Comprehensive Feature Modules

### 🎓 1. Programs, Departments & 6-Semester Hierarchy
- **Departments & HODs**: Manage academic departments (`COMP`, `CIVIL`, `ELEC`, `SCI`) with Head of Department assignments.
- **CTEVT Diploma Programs**: Pre-configured 3-Year / 6-Semester CTEVT Diploma programs (`DCOM`, `DIT`, `DCE`, `DEE`) with automated semester (`Sem I` – `Sem VI`) and section/cohort provisioning.
- **Course & Elective Catalog**: Course codes, credit hours, lecture/tutorial/practical hours (`L-T-P`), compulsory vs. elective flags, and per-course Internal + Final marking schemes.
- **Course Enrollments**: Manage student registrations for electives and semester course rosters.

### 📊 2. CTEVT Grading, SGPA/CGPA, Division & Transcripts
- **Internal + Final Evaluation**: Separate entry and pass-threshold checks for Theory Internal, Theory Final, Practical Internal, and Practical Final assessments.
- **Semester & Cumulative Metrics (`SemesterAcademicService`)**: Automatic computation of **SGPA**, **CGPA**, **Aggregate Percentage**, **Earned Credits**, and official **CTEVT Division** (*Distinction ≥ 80%*, *First Division ≥ 65%*, *Second Division ≥ 50%*, *Pass Division ≥ 40%*).
- **Backlog & Re-exam Tracker**: Automatically flags failed/`NG` papers into `student_backlogs`, supports supplementary/retake exam scheduling, and clears backlogs into updated CGPA & transcript status.
- **Official Academic Transcripts**: Viewable and printable HTML & DomPDF official semester-by-semester transcripts (`/marks/transcript/{student_id}`).

### 👨‍🎓 3. Student Lifecycle & Semester Promotion
- **College Admission Fields**: Captures `University / CTEVT Reg. No.`, `Board Symbol No.`, `Program`, `Current Semester`, and `Batch Year (BS)` alongside standard demographic and Nepal Palika address fields.
- **Same-Session Semester Promotion**: Supports promoting students across odd/even semesters (`Sem I -> Sem II`, etc.) within the same academic session (`same_session`) as well as Probation (`PB`) status tracking and Graduation archiving.

### 💳 4. Semester Fee Billing & Financial Ledger
- **Semester Billing Generator (`/payments/semester-billing`)**: Batch-generate tuition, lab, exam, and hostel invoices per Program and Semester.
- **Idempotent Ledger**: MySQL `lockForUpdate` transactions prevent double billing and support partial payments, discounts, and dual-dated BS/AD PDF receipts.

### 🏫 5. Institutional Branding, Favicons & PWA Sync
- **School Logo vs. Site Favicon Separation (`/landing-settings`)**:
  - **School Logo (`landing_logo`)** updates the institutional crest across the landing page, top navbar, login screen, error pages, and documents without altering favicons.
  - **Site Favicon (`landing_favicon`)** updates all site favicons (`favicon.ico`, `global_assets/images/favicon.png`, `apple-touch-icon.png`) and automatically regenerates all PWA manifest icons (`72x72` through `512x512` + maskable) via `BrandIconSyncService`.
- **VAPID Web Push & Offline PWA**: RFC8292 Web Push notifications (`Minishlink\WebPush`), role-scoped offline page caching, and mobile touch dock (`sw.js`).

### 🇳🇵 6. Nepal Localization, Library, Hostel, Attendance & Timetable
- **Dual BS/AD Calendar**: Algorithmic Bikram Sambat conversion across admissions, holidays, notices, receipts, and exam schedules.
- **Nepal 753-Palika Cascade**: Province → District → Local Government → Ward mapping.
- **Library, Hostel, Attendance & Timetables**: Complete book circulation & overdue fines, dormitory bed allocation, daily roll call, and conflict-free semester timetables.

---

## 💾 Database Schema & Key Entities

Configured cleanly in its dedicated MySQL database (`SMS_Lav-Sem` locally / `smsacademy_lavsem` in production):

```mermaid
erDiagram
    DEPARTMENTS ||--o{ PROGRAMS : "manages"
    PROGRAMS ||--o{ MY_CLASSES : "contains_semesters"
    PROGRAMS ||--o{ STUDENT_RECORDS : "enrolls"

    MY_CLASSES ||--o{ SECTIONS : "has_batches"
    MY_CLASSES ||--o{ SUBJECTS : "offers_courses"
    MY_CLASSES ||--o{ STUDENT_RECORDS : "current_semester"
    MY_CLASSES ||--o{ PAYMENTS : "semester_bills"

    USERS ||--o{ STUDENT_RECORDS : "profile"
    STUDENT_RECORDS ||--o{ STUDENT_COURSE_ENROLLMENTS : "registers"
    SUBJECTS ||--o{ STUDENT_COURSE_ENROLLMENTS : "enrolled_in"

    STUDENT_RECORDS ||--o{ MARKS : "receives"
    EXAMS ||--o{ MARKS : "evaluates"
    SUBJECTS ||--o{ MARKS : "assessed_in"

    STUDENT_RECORDS ||--o{ STUDENT_BACKLOGS : "tracks"
    SUBJECTS ||--o{ STUDENT_BACKLOGS : "retake_for"

    STUDENT_RECORDS ||--o{ EXAM_RECORDS : "sgpa_cgpa"
    PAYMENTS ||--o{ PAYMENT_RECORDS : "receipts"

    PROGRAMS {
        bigint id PK
        string code UK "DCOM|DIT|DCE|DEE"
        string name
        bigint department_id FK
        string degree_level "diploma"
        tinyint total_semesters "6"
        decimal total_credits
    }

    MY_CLASSES {
        bigint id PK
        string name "DCOM - Semester I"
        bigint program_id FK
        tinyint semester_number "1..6"
        string semester_code
    }

    SUBJECTS {
        bigint id PK
        string name
        string course_code
        decimal credit_hour
        string course_type "core|elective|lab|project"
        boolean use_internal_final
    }

    STUDENT_RECORDS {
        bigint id PK
        bigint user_id FK
        bigint program_id FK
        bigint my_class_id FK
        tinyint current_semester
        string university_reg_no
        string symbol_no
        string batch_year
    }

    STUDENT_BACKLOGS {
        bigint id PK
        bigint student_id FK
        bigint subject_id FK
        bigint my_class_id FK
        string status "pending|registered|cleared"
        string attempt_session
    }
```

---

## 🗂️ Project Structure & Directory Layout

```
SMS_laravel_sem/
├── app/
│   ├── Console/Commands/        # Artisan CLI (college:seed, sms:install, db:backup, etc.)
│   ├── Helpers/                 # Qs (getSchoolLogo, getSiteFavicon), Pay, NepaliDateHelper, Mark
│   ├── Http/Controllers/        # Program, Department, CourseEnrollment, Backlog, Mark, Payment, LandingSettings
│   ├── Models/                  # Department, Program, StudentCourseEnrollment, StudentBacklog, MyClass, Subject, etc.
│   ├── Repositories/            # Data access repository layer
│   └── Services/                # SemesterAcademicService, BrandIconSyncService, PwaService, PushEndpointValidator
├── config/                      # Application, database, PWA & VAPID push config
├── database/
│   ├── migrations/              # Includes 2026_12_07_100000_create_college_semester_system_tables.php
│   └── seeders/                 # CollegeSemesterSeeder, ProductionReferenceSeeder, UsersTableSeeder
├── docs/                        # Audit, deployment, and handover guides
├── public/
│   ├── assets/                  # CSS (sms-design-system.css), JS (pwa.js), synced PWA icons
│   ├── landing_assets/          # Landing crest, uploads, favicons
│   ├── manifest.json            # PWA Web Application Manifest
│   └── sw.js                    # Service Worker (Offline cache & Web Push handler)
├── resources/
│   ├── lang/                    # English & Nepali (Devanagari) translations
│   └── views/                   # Programs, Departments, Enrollments, Backlogs, Transcripts, Semester Billing
├── routes/                      # Web & API routes
└── tests/                       # CollegeSemesterSystemTest, PwaFeatureTest, SchoolBrandingTest, etc.
```

---

## 🚀 Installation & Quick Start

### 📋 Prerequisites
- **PHP**: `8.2+` / `8.4` (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`)
- **Web Server**: Apache 2.4+ / Nginx 1.20+ with `mod_rewrite` pointing to `public/`
- **Database**: MySQL `8.0+` or MariaDB `10.4+` (`InnoDB`, `utf8mb4`)
- **Composer**: `2.x`

### 💻 Step-by-Step Setup

#### 1. Install Dependencies & Configure `.env`
```bash
composer install --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Configure your dedicated semester database in `.env`:
```ini
APP_NAME="Apex Polytechnic & Technical Institute"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=SMS_Lav-Sem
DB_USERNAME=root
DB_PASSWORD=
```

#### 2. Create Database, Migrate & Seed CTEVT Diploma Structure
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS \`SMS_Lav-Sem\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --force
php artisan db:seed --class=ProductionReferenceSeeder --force
php artisan db:seed --class=DormsTableSeeder --force
php artisan college:seed --full
```

To provision the initial Super Admin on a clean production database:
```bash
INITIAL_ADMIN_NAME="CTEVT Super Admin" \
INITIAL_ADMIN_USERNAME="admin" \
INITIAL_ADMIN_EMAIL="admin@yourcollege.edu.np" \
INITIAL_ADMIN_PASSWORD="YourStrongPassword123!" \
php artisan db:seed --class=UsersTableSeeder --force
```

#### 3. Generate Web Push VAPID Keys
```bash
php -r "require 'vendor/autoload.php'; echo json_encode(\Minishlink\WebPush\VAPID::createVapidKeys()), PHP_EOL;"
```
Add `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, and `VAPID_SUBJECT` to `.env`.

#### 4. Link Storage & Optimize Caches
```bash
php artisan storage:link
php artisan config:cache
php artisan view:cache
```
*(Note: `routes/web.php` contains a `/sitemap.xml` closure route, so use `config:cache` and `view:cache` rather than `route:cache`.)*

#### 5. Launch Local Server
```bash
php artisan serve
```
Visit `http://localhost:8000`.

---

## 🛡️ Security Architecture & Hardening

1. **Anti-SSRF Push Validation (`PushEndpointValidator`)**: Validates Web Push endpoints against private/loopback/link-local IP ranges and cloud metadata hosts.
2. **Strict Private Response Caching (`NoStorePrivateResponses`)**: Authenticated routes and PDF downloads emit `Cache-Control: private, no-store, no-cache, must-revalidate`.
3. **Row-Level Financial Locking**: Payment mutations use InnoDB `lockForUpdate` and idempotency keys to prevent duplicate charges.
4. **Role-Isolated Access**: Teachers manage only their assigned courses/semesters; students and parents only access their own records and transcripts.
5. **Audit Trail**: Administrative actions and setting updates are logged with user ID, IP address, and timestamp.

---

## 🧪 Testing & Quality Assurance

Tests run against the isolated `sms_laravel_test` database configured in `.env`:

```bash
# Prepare isolated test database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS sms_laravel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run core Semester, Branding, PWA, and UI test suites
php artisan test tests/Feature/CollegeSemesterSystemTest.php
php artisan test tests/Feature/LandingSettingsTest.php
php artisan test tests/Feature/SchoolBrandingTest.php
php artisan test tests/Feature/PwaFeatureTest.php
php artisan test tests/Feature/UiShellAndNavigationTest.php
```

---

## 📖 Documentation Hub

For operational guides and technical reports, see [`docs/`](docs/):
- 📋 [**School Handover Checklist**](docs/handover/SCHOOL_HANDOVER_CHECKLIST.md)
- 🛠️ [**School Configuration Guide**](docs/handover/SCHOOL_CONFIGURATION_GUIDE.md)
- 💾 [**Backup & Disaster Recovery Guide**](docs/handover/BACKUP_AND_RESTORE_GUIDE.md)
- 👮 [**Super Administrator Operations Guide**](docs/handover/SUPER_ADMIN_GUIDE.md)
- 🇳🇵 [**Nepal Administrative & Location System**](docs/NEPAL_LOCATION_SYSTEM.md)
- 🔒 [**System Security Architecture**](docs/handover/SECURITY_AND_PRIVACY_GUIDE.md)
- 🛡️ [**Vulnerability Disclosure Policy**](SECURITY.md)

---

## 📄 License & Attribution

Licensed under the [MIT License](LICENSE).  
Copyright &copy; 2021 **Chinedu Okemiri** &bull; Copyright &copy; 2026 **SMS Academy / Sovryx Tech Pvt. Ltd.** &bull; Adapted for CTEVT Semester-System Colleges.
