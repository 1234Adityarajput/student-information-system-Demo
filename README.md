# Student Information System (SIS)

A complete web-based **Student Information System** built using PHP, **Cloudflare D1 (SQLite)**, Bootstrap 4, and AdminLTE 3.

---

## 🌐 Live Application Link

- **Live URL:** [https://student-information-system-5wqk.onrender.com/](https://student-information-system-5wqk.onrender.com/)
- **Admin Login:** [https://student-information-system-5wqk.onrender.com/admin/login.php](https://student-information-system-5wqk.onrender.com/admin/login.php)
- **Database Setup & Health Check:** [https://student-information-system-5wqk.onrender.com/db_setup.php](https://student-information-system-5wqk.onrender.com/db_setup.php)

---

## 🔑 Admin Login Credentials

| Role | Username | Password | Access URL |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | [Open Login Page](https://student-information-system-5wqk.onrender.com/admin/login.php) |

---

## 🛠️ Technology Stack & Deployment Architecture

- **Backend:** PHP 8.2 (with Cloudflare D1 REST API driver `D1Client.php` + local `mysqli` fallback)
- **Hosting Platform:** [Render](https://render.com) (Docker Container Web Service)
- **Database:** [Cloudflare D1](https://developers.cloudflare.com/d1/) (Serverless SQLite database)
- **Frontend Framework:** AdminLTE 3, Bootstrap 4, FontAwesome 5, jQuery, DataTables, SweetAlert2
- **Dynamic Port & Routing:** Dynamic Render `$PORT` binding via Apache startup script (`start.sh`)

---

## ⚙️ Environment Variables (Render Web Service)

Configure the following Environment Variables in the Render Dashboard:

| Variable | Description | Example Value |
| :--- | :--- | :--- |
| `CF_API_TOKEN` | Cloudflare API Token with D1 Edit permission | `cfat_...` |
| `CF_ACCOUNT_ID` | Cloudflare Account ID | `32cbc60d58af68dc6887fa102e910269` |
| `CF_D1_DATABASE_ID` | Cloudflare D1 Database UUID | `0fd3dce3-8a2f-45e9-a234-5c1a448d9693` |
| `BASE_URL` | Base Application URL | `https://student-information-system-5wqk.onrender.com/` |

---

## 🚀 Database Migration & Verification (CLI)

To verify your Cloudflare D1 connection:

```bash
php test_d1.php
```

To import/re-seed the schema and initial data into Cloudflare D1:

```bash
php migrate_d1.php
```

---

## 📁 Repository Structure

```text
├── Dockerfile                  # Production Docker container configuration (PHP 8.2 + Apache)
├── render.yaml                 # Render Blueprint deployment definition
├── start.sh                    # Dynamic Apache PORT startup script
├── test_d1.php                 # Cloudflare D1 CLI connection verification tool
├── migrate_d1.php              # CLI importer for sis_db_d1.sql -> Cloudflare D1
├── README.md                   # Project documentation & credentials
└── sis/                        # Main Application Code
    ├── admin/                  # Admin Dashboard, Student management, Departments, Courses
    ├── classes/                # Business logic (D1Client.php, DBConnection.php, Login.php, Master.php, SystemSettings.php, Users.php)
    ├── database/               # Database SQL schemas (sis_db_d1.sql for D1, sis_db.sql for MySQL)
    ├── db_setup.php            # 1-Click Database Setup & Health Check tool
    ├── dist/                   # AdminLTE 3 CSS, JS & theme assets
    ├── plugins/                # Bootstrap, jQuery, FontAwesome, DataTables libraries
    ├── uploads/                # User avatars, logos, and system images
    ├── initialize.php          # Dynamic configuration & environment variables loader
    └── index.php               # Main landing redirect
```
