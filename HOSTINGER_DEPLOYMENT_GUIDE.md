# BHWMS - Hostinger & Shared Hosting Deployment Guide

Barangay Health Worker Information Management System (**BHWMS**) has been completely overhauled into **Native PHP (Procedural/OOP with PDO)**. It requires **no Composer, no Artisan, no Node.js/NPM, and no virtual host modifications**. It works straight out of the box when uploaded into Hostinger's `public_html` directory or any subfolder.

---

## 🚀 3-Step Hostinger Deployment Instructions

### Step 1: Upload Files to Hostinger `public_html`
1. Log in to your **Hostinger hPanel** (or cPanel).
2. Go to **Files** &rarr; **File Manager** (or use FTP / FileZilla).
3. Navigate to `public_html/`.
4. Upload all files from this project directory into `public_html/` (or into a subfolder like `public_html/bhwms/`).

### Step 2: Create Database & Import SQL Dump
1. In Hostinger hPanel, navigate to **Databases** &rarr; **Management** &rarr; **MySQL Databases**.
2. Create a new database:
   - **Database Name**: e.g., `u123456789_bhwms`
   - **Username**: e.g., `u123456789_admin`
   - **Password**: Set a strong password (copy this password).
3. Click **Enter phpMyAdmin** next to your new database.
4. Click the **Import** tab at the top.
5. Select the database dump file: `bhwms_database.sql` (found in the root directory).
6. Click **Go** / **Import**. All tables, settings, zones, households, and seed records will be created.

### Step 3: Configure Database Connection
1. In Hostinger File Manager, open `config/database.php`.
2. Update the credentials with the ones you created in Step 2:
   ```php
   define('DB_HOST', 'localhost'); // Hostinger MySQL Host
   define('DB_PORT', '3306');
   define('DB_NAME', 'u123456789_bhwms'); // Your Hostinger Database Name
   define('DB_USER', 'u123456789_admin'); // Your Hostinger Database User
   define('DB_PASS', 'Your_Hostinger_Password_Here'); // Your Hostinger Database Password
   ```
3. Save the file.

🎉 **Deployment Complete!** Open your domain in any browser (e.g., `https://yourdomain.com/` or `https://yourdomain.com/bhwms/`).

---

## 🔑 Default Login Credentials

All accounts come pre-configured with the default password: **`password`**

| Role | Name | Official Email | Default Password | Sector Coverage |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Hon. Jose R. Maravilla (Punong Barangay) | `admin@newlucena.gov.ph` | `password` | Barangay Pasil |
| **Supervisor**| Dr. Maria Santos (Health Supervisor / MHO)| `supervisor@newlucena.gov.ph` | `password` | Rural Health Unit |
| **BHW Worker**| Ana Garcia | `bhw1@newlucena.gov.ph` | `password` | Zone 1 - Sitio Turil & Zone 2 - Sitio Ubos |
| **BHW Worker**| Maria Clara | `bhw2@newlucena.gov.ph` | `password` | Zone 3 - Sitio Takas & Zone 4 - Sitio Bangga |
| **BHW Worker**| Juana Dela Cruz | `bhw3@newlucena.gov.ph` | `password` | Zone 5 - Sitio Kakugnan |

*(Demo login buttons are also provided directly on `login.php` for 1-click access during panel presentations).*

---

## 📁 System Architecture Overview

```text
BHWMS/
├── assets/
│   ├── css/app.css            # Custom Bootstrap 5 theme & styling tokens
│   └── js/spa-router.js       # Native PHP SPA Dynamic Router engine
├── config/
│   └── database.php           # Hostinger PDO database connection settings
├── includes/
│   ├── functions.php          # Core helpers, auth guard, Haversine GPS formula, ISO metrics
│   ├── header.php             # Official PH stripe, top navigation, dark/light toggle
│   ├── sidebar.php            # Role-based directory menu
│   ├── footer.php             # Closing scripts & layout elements
│   └── swal.php               # SweetAlert2 notification handler
├── households/
│   ├── index.php              # Household registry with Zone/Sitio filters & search
│   ├── create.php             # Register new household with GPS pin detector
│   ├── edit.php               # Update household details
│   ├── show.php               # Household profile, member list, Leaflet map preview
│   └── delete.php             # Delete household record
├── residents/
│   ├── index.php              # Health masterlist with vulnerability filters
│   ├── create.php             # Add resident (maternal, infant, senior, PWD, HPN, diabetes)
│   ├── edit.php               # Edit resident health record
│   ├── show.php               # Resident health profile, vital signs history, quick schedule
│   └── delete.php             # Delete resident record
├── assignments/
│   ├── index.php              # BHW Sector Deployments across Zones 1–7 (Sitios)
│   ├── store.php              # Assignment handler
│   └── delete.php             # Assignment removal handler
├── visits/
│   ├── index.php              # Scheduled field visits table & status filters
│   ├── create.php             # Schedule visit form
│   ├── store.php              # Save scheduled visit
│   └── status.php             # Update schedule status (completed, rescheduled, cancelled)
├── visit_logs/
│   ├── index.php              # Field visit activity logs with GPS verification status
│   ├── create.php             # Log field visit with live Geolocation capture & vitals
│   ├── store.php              # Haversine formula verification against household bounds
│   └── show.php               # Log audit page with interactive Leaflet map & distance check
├── map/
│   ├── index.php              # Interactive Leaflet map showing household pins & check-ins
├── reports/
│   ├── index.php              # Printable LGU summaries directory
│   ├── completed_visits.php   # Printable completed visits surveillance report
│   ├── pending_followups.php  # Priority health follow-up surveillance roster
│   └── worker_activities.php  # BHW deployment & output summary
├── forms/
│   ├── index.php              # DOH baseline forms & Barangay system settings
│   ├── target_client_maternal.php # DOH Target Client List for Maternal Care
│   ├── child_immunization.php     # DOH Child Immunization Tracker (EPI)
│   ├── household_survey.php       # DOH Environmental Health & Sanitation Survey
│   └── settings.php           # Update Barangay settings handler
├── iso_evaluation/
│   ├── index.php              # ISO/IEC 25010:2011 Quality Evaluation dashboard
│   └── create.php             # 8 Characteristics evaluation survey instrument
├── bhwms_database.sql         # Ready-to-import MySQL database dump (with sample data)
├── index.php                  # Executive Dashboard with analytics, charts, quick actions
├── login.php                  # Authentication portal with demo login buttons
├── logout.php                 # Safe session termination
└── .htaccess                  # Apache / Hostinger server directives
```

---

## 🛡️ Technical Verification Checklist

- [x] **Native PHP 8.0 - 8.3 Compatibility**: Pure PHP with PDO prepared statements (zero SQL injection risks).
- [x] **No Framework Overhead**: No Laravel, vendor, composer, node_modules, or artisan dependencies needed on the server.
- [x] **Dynamic Base URL**: Works in root domain (`example.com`) or subdirectory (`example.com/BHWMS/`) automatically.
- [x] **Database Portability**: Standard MySQL/MariaDB schema with all constraints, foreign keys, and complete seed data.
- [x] **Responsive Mobile UI**: Bootstrap 5 + Alpine.js + FontAwesome 6 for mobile health worker usage in the field.
- [x] **Geolocation & Haversine Distance Audit**: Specific Objective 4 verified (300m boundary checking).
- [x] **ISO/IEC 25010 Quality Engine**: Specific Objective 6 calculated with quantitative mean and verbal interpretation.

---

## 🔧 Troubleshooting Hostinger Deployment

### If you see `{"detail":"Not Found"}` upon opening your domain:
1. **Cause**: `{"detail":"Not Found"}` is a JSON error from a Python FastAPI/Node.js app running on the domain or an external DNS record.
2. **Solution**:
   - In Hostinger hPanel &rarr; **Websites** &rarr; select domain &rarr; check **Python** or **Node.js** under Advanced/Websites. If active, click **Stop** or **Delete Application**.
   - Verify your domain's DNS **A record** points to your Hostinger server IP address.
   - Run the built-in diagnostic tool by visiting:
     ```
     https://yourdomain.com/check_hostinger.php
     ```
     This tests PHP status, MySQL connectivity, and document root paths directly.

