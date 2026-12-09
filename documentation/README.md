# Ahmedabad PG Manager (College-Level Individual Project)

A complete, professional, responsive, and visually modern web-based PG management and booking system designed specifically for managing independent Paying Guest accommodations across prime localities in Ahmedabad (Navrangpura, Satellite, Vastrapur, Bopal, Maninagar, Prahlad Nagar, Chandkheda).

Built cleanly in native **PHP 8+**, **MySQL**, **HTML5**, **CSS3**, and **Vanilla JavaScript** without heavy frameworks, designed to run out of the box on **XAMPP / Apache**.

---

## 🚀 Key Features

1. **Exact 3-Role Access Control Matrix:**
   - **Administrator:** Master control over users, managers, PGs, global finances, facilities catalog, and grievance escalations.
   - **PG Manager:** Autonomous management of owned properties, rooms, beds, tenant records, booking approvals, cash payments, and complaints.
   - **Tenant / Booker:** Profile, browse/search, bed-level interactive booking, simulated online payments, and grievance tickets.
   - *Public Visitors:* Seamless unauthenticated browsing with automatic login redirect on booking intent.

2. **3D Visual Experience:**
   - 3D card tilt & hover dynamics using pure CSS3 3D perspective transforms and vanilla pointer tracking.
   - Fluid page transitions, statistics counter animations, depth layers, and glass-morphism dashboard cards.
   - Fully accessible with `@media (prefers-reduced-motion: reduce)` fallbacks.

3. **AI-Generated Hero Media Ready:**
   - Integrated HTML5 video background container in `index.php` (`/assets/videos/pg-hero.mp4`) with smooth loop, auto-play, fallback poster image, and high-contrast readable overlay.

4. **Multi-Tenancy Security:**
   - Strict manager isolation: Managers can never view, update, or delete another manager's PG records.
   - Tenant isolation: Tenants can strictly only access their own bookings, receipts, and complaints.
   - Password encryption with PHP `password_hash()` (BCRYPT) and verification with `password_verify()`.
   - PDO Prepared SQL Statements preventing SQL Injection.

---

## 🛠️ Technology Stack
- **Backend:** PHP 8.0+ (Native procedural & PDO object-oriented database layer)
- **Database:** MySQL 8.0 / MariaDB (InnoDB engine with Foreign Keys)
- **Frontend:** Semantic HTML5, Custom CSS3 (with CSS Variables & 3D transforms), Vanilla JavaScript (ES6+)
- **Server:** Apache HTTP Server via XAMPP
- **No external frameworks used:** (Zero Laravel, React, Node.js, Bootstrap, or Tailwind in the PHP package).

---

## 📂 Project Directory Structure

```text
C:\xampp\htdocs\ahmedabad-pg-manager\
├── admin/                     # Administrator portal scripts
│   ├── dashboard.php
│   ├── users.php
│   ├── pgs.php
│   ├── bookings.php
│   ├── payments.php
│   ├── complaints.php
│   ├── facilities.php
│   └── reports.php
├── manager/                   # PG Manager portal scripts
│   ├── dashboard.php
│   ├── my-pgs.php
│   ├── rooms-beds.php
│   ├── bookings.php
│   ├── tenants.php
│   ├── payments.php
│   ├── complaints.php
│   └── reports.php
├── tenant/                    # Tenant portal scripts
│   ├── dashboard.php
│   ├── bookings.php
│   ├── payments.php
│   ├── complaints.php
│   └── profile.php
├── config/                    # Configuration files
│   └── database.php           # PDO MySQL connection
├── includes/                  # Common layout & security scripts
│   ├── header.php
│   ├── footer.php
│   ├── auth.php               # Session & role verification
│   └── functions.php          # Helper sanitation & formatting routines
├── assets/
│   ├── css/style.css          # Modern 3D responsive stylesheet
│   ├── js/main.js             # Vanilla JS interactions, 3D tilt, validation
│   ├── images/                # Local photos & placeholders
│   └── videos/                # AI-generated hero video location (pg-hero.mp4)
├── uploads/
│   └── pg_images/             # Uploaded property photos
├── database/
│   └── ahmedabad_pg_manager.sql # Full database schema & seed data
├── documentation/             # Academic project documentation
│   ├── data-dictionary.md
│   ├── database-design.md
│   ├── user-roles.md
│   ├── system-workflow.md
│   └── README.md
├── index.php                  # Public homepage with hero video
├── browse-pg.php              # Filterable listing of Ahmedabad PGs
├── pg-details.php             # Detailed view with bed availability & booking
├── login.php                  # Secure multi-role authentication
├── register.php               # Tenant registration
└── logout.php                 # Safe session destruction
```

---

## ⚙️ Step-by-Step XAMPP Setup & Installation

### Step 1: Install XAMPP
Download and install XAMPP for Windows (PHP 8.0 or higher) from [Apache Friends](https://www.apachefriends.org/).

### Step 2: Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to:
- **Apache**
- **MySQL**

### Step 3: Copy Files into htdocs
Copy this entire project folder into your XAMPP web root directory:
```text
C:\xampp\htdocs\ahmedabad-pg-manager
```

### Step 4: Import MySQL Database
1. Open your browser and navigate to:
   ```text
   http://localhost/phpmyadmin/
   ```
2. Click on **Databases** tab.
3. Enter database name: `ahmedabad_pg_db` and collation `utf8mb4_unicode_ci`, then click **Create**.
4. Select the newly created `ahmedabad_pg_db` database on the left panel.
5. Click on the **Import** tab at the top.
6. Click **Choose File** and select:
   ```text
   C:\xampp\htdocs\ahmedabad-pg-manager\database\ahmedabad_pg_manager.sql
   ```
7. Click the **Import** button at the bottom. You will see success messages confirming all 10 tables and initial seed data have been imported.

### Step 5: Verify Database Configuration
Open `config/database.php` in a text editor to verify the database credentials (default XAMPP credentials):
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ahmedabad_pg_db');
```

### Step 6: Launch Application
Open your browser and navigate to:
```text
http://localhost/ahmedabad-pg-manager/
```

---

## 🔑 Pre-Seeded Sample Accounts & Login Credentials

All sample accounts are pre-configured with secure bcrypt-hashed passwords:

| Role | Name | Email | Password | Scope / Property |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | Harshil Patel | `admin@ahmedabadpg.com` | `admin123` | System-wide master administrator |
| **PG Manager 1** | Rajesh Swastik | `rajesh@swastikpg.com` | `manager123` | Swastik Boys PG (Navrangpura) & Heritage PG (Vastrapur) |
| **PG Manager 2** | Priya Sharma | `priya@shreeji.com` | `manager123` | Shreeji Executive Girls PG (Satellite) |
| **PG Manager 3** | Jignesh Shah | `jignesh@apexpg.com` | `manager123` | Apex Youth PG (Bopal) |
| **Tenant 1** | Aarav Mehta | `aarav@student.com` | `tenant123` | Engineering student at LD College |
| **Tenant 2** | Diya Trivedi | `diya@pro.com` | `tenant123` | IT professional in Satellite |
