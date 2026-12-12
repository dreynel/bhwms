# Barangay Health Worker Information Management System (BHWMS)
### Barangay Pasil, Municipality of New Lucena, Province of Iloilo
**Community Health Services Information & Field Monitoring Portal**

---

## 🎯 Primary Purpose of the Project
The primary purpose of the **BHWMS** is **informing residents with healthcare services to be offered** by the Barangay Health Station and Local Government Unit (LGU). 

Residents are kept proactively updated on schedules, requirements, target demographics, and venues for upcoming immunization drives, maternal care, senior citizen wellness checkups, dental missions, and disease prevention programs. The platform bridges the communication gap between barangay officials and community families while equipping frontline Barangay Health Workers (BHWs) with GPS-audited field visit tracking.
---

## 🌐 Public Portal & Entry Routes Architecture

The web application is architected with a default public-facing portal and specialized role gateways:

1. **Default Entry Point: Public Health Services Portal (`/` or `index.php`)**
   - By default, the web application loads the **Public Community Health Services Portal** without requiring authentication.
   - Residents, visitors, and community families can directly view offered health programs, target demographics, required documents, weekly clinic schedule matrix, 7 Sitios directory, and emergency hotlines.
   - Includes a **Public Health Service / Home Visit Request Modal** where residents can request assistance routed directly to their designated Sitio BHW.

2. **Official Management Console (`/admin` or `admin/index.php`)**
   - Accessing `/admin` routes directly to the **Admin Executive & Field Management Console**.
   - Strictly protected: unauthenticated requests are redirected to `login_admin.php`.
   - Access is restricted exclusively to official personnel: **Barangay Captain / Admin**, **Barangay Secretary**, and **Barangay Health Workers (BHWs)**.

3. **Separated Login Gateways**
   - **Resident Sign In (`login_resident.php`)**: Dedicated, family-friendly gateway for Pasil residents. Successful authentication redirects directly to the personalized **Resident Health Portal (`portal_resident.php`)**.
   - **Official / Personnel Sign In (`login_admin.php`)**: Official Republic of the Philippines branded gateway for Captain, Secretary, and BHW workers. Redirects directly to `admin/index.php`.
   - **Dual Gateway Selector (`login.php`)**: Side-by-side selection gateway allowing users to choose between the Resident Portal and the Admin & BHW Console.

---

## 👥 User Roles & Access Architecture
The system features **4 dedicated user roles** tailored for barangay-level healthcare governance:

| Role | Title / Persona | Primary Responsibilities |
| :--- | :--- | :--- |
| **1. Captain / Admin** | Barangay Captain / Punong Barangay | Manages user accounts (Secretary, BHWs, Residents), system configuration, and manages where each BHW is officially assigned across the 7 Zones/Sitios. Reviews executive statistics and health program coverage. |
| **2. Secretary** | Barangay Secretary | Oversees official health bulletins and posts healthcare service offerings (dates, requirements, venues). Processes and monitors resident health assistance/visit requests. |
| **3. BHW User Role** | Barangay Health Worker | Frontline health monitor assigned to a specific Sitio/Zone. Conducts household profiling, logs house-to-house check-ups with device GPS verification, tracks patient vitals, and responds to resident visit requests in their Sitio. |
| **4. Resident Role** | Barangay Resident / Beneficiary | Primary beneficiary. Directly views offered health services, requirements, and schedules; views assigned BHW contact details for their specific Sitio; submits home visit and health assistance requests. |

*(Note: There is **no nurse role**; the workflow is directly organized around the Barangay Captain, Secretary, frontline BHWs, and community Residents).*

---

## 🗺️ Official 7 Zones & Sitios Coverage
BHW assignments and resident households are officially mapped to the 7 Sitios of Barangay Pasil:
- **Zone 1** – *Sitio Turil*
- **Zone 2** – *Sitio Ubos*
- **Zone 3** – *Sitio Takas*
- **Zone 4** – *Sitio Bangga*
- **Zone 5** – *Sitio Kakugnan*
- **Zone 6** – *Sitio Kigyan*
- **Zone 7** – *Sitio Kanyugan*

---

## 🌟 Key Functional Modules

1. **Health Services Offered Catalog (`services/`)**
   - High-visibility public and resident portal listing upcoming healthcare programs (Immunization Caravans, Senior BP Screening, Operation Timbang Plus, Dengue Mist Fogging, Dental Missions).
   - Details venue, dates, target purok, requirements to bring, and registration status.
   - Resident "Request Visit" feature with automatic detection of their Sitio's assigned BHW.

2. **User Accounts Management (`users/`)**
   - Accessible to Captain / Admin.
   - Create, edit, and deactivate user accounts with role selection (`admin`, `secretary`, `bhw`, `resident`) and zone assignment.

3. **BHW Zone Deployments (`assignments/`)**
   - Admin & Secretary portal to assign frontline BHWs to one or more of the 7 official Sitios.

4. **Household & Resident Registries (`households/`, `residents/`)**
   - Digital profiling of family demographics, sanitation facilities, water sources, and medical vulnerabilities (maternal, infants, seniors, PWDs, chronic illnesses).

5. **Field Visit Logging with GPS Audit (`visits/`, `visit_logs/`)**
   - Frontline BHW home visit logging with HTML5 Geolocation coordinates and Haversine formula proximity verification against registered household coordinates.

6. **Interactive Community Map (`map/`)**
   - Geographic visualization of households, visit coverage, and health service venues.

7. **Printable LGU Reports & ISO Evaluation (`reports/`, `iso_evaluation/`)**
   - Monthly health summaries, priority resident rosters, and ISO/IEC 25010 software quality evaluation metrics.

---

## ⚡ Deployment & Hosting Instructions

This application is written in **Pure Native PHP 8.x** with a single-container SPA architecture (`index.php`), **Bootstrap 5.3**, and MySQL PDO. It contains **no Composer packages, no Node modules, and no vendor dependencies**.

### Hostinger Quick Setup:
1. Upload the entire project directory into your Hostinger `public_html/` (or a subfolder like `public_html/bhwms/`).
2. In Hostinger hPanel, create a MySQL Database and open **phpMyAdmin**.
3. Import the database dump: `bhwms_database.sql`.
4. Open `config/database.php` and update `DB_NAME`, `DB_USER`, and `DB_PASS`.
5. Access your website in any browser.

*For complete, step-by-step instructions, see [HOSTINGER_DEPLOYMENT_GUIDE.md](file:///d:/xampp/htdocs/BHWMS/HOSTINGER_DEPLOYMENT_GUIDE.md).*

---

## 🔑 Demo Login Accounts

All default accounts are configured with the password: **`password`**

| Role | Name | Official Email | Password | Assigned Sector |
| :--- | :--- | :--- | :--- | :--- |
| **Captain / Admin** | Hon. Jose R. Maravilla | `admin@newlucena.gov.ph` | `password` | Barangay Pasil |
| **Secretary** | Elena Gomez | `secretary@newlucena.gov.ph` | `password` | Health Records Desk |
| **BHW Worker** | Ana Garcia | `bhw1@newlucena.gov.ph` | `password` | Zone 1 - Sitio Turil |
| **BHW Worker** | Maria Clara | `bhw2@newlucena.gov.ph` | `password` | Zone 2 - Sitio Ubos |
| **BHW Worker** | Juana Dela Cruz | `bhw3@newlucena.gov.ph` | `password` | Zone 3 - Sitio Takas |
| **Resident** | Juan Dela Cruz | `resident1@newlucena.gov.ph` | `password` | Zone 1 - Sitio Turil |

*(Quick 1-click login buttons are provided on `login.php` for instant demonstration).*

---

## 💻 Local Transfer & Setup (XAMPP / Local MySQL)

### Quick 1-Click Start (Recommended for Students)
1. Install **XAMPP** (PHP 8.x + MySQL/MariaDB).
2. Copy or clone the project folder anywhere (e.g., `C:\xampp\htdocs\BHWMS`).
3. Double-click **`setuprun.bat`**.
   - It automatically detects PHP/XAMPP, starts MySQL if needed, creates the `bhwms` database, imports `bhwms_database.sql` (only if not yet set up), opens your browser to `http://localhost:8000`, and starts the server.

### Manual XAMPP Apache Setup
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Place the project folder inside `htdocs\BHWMS` (e.g., `C:\xampp\htdocs\BHWMS`).
3. Open `http://localhost/phpmyadmin`, create a database named **`bhwms`**, and import **`bhwms_database.sql`**.
4. Open `http://localhost/BHWMS/` in your browser (or double-click **`run.bat`** for `http://localhost:8000/`).

*(Default local database settings in `config/database.php` use host `127.0.0.1`, database `bhwms`, user `root`, empty password `""`. If your local MySQL uses a password, create `config/database.local.php` to override it without affecting git.)*