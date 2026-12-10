🏠 Ahmedabad PG Manager

Find Your Perfect PG. Manage Your Property. Simplify Your Stay.

A modern, web-based Paying Guest (PG) Management System designed to connect students, working professionals, and PG property managers across Ahmedabad, Gujarat.

<p align="center">
  <img src="assets/images/ahmedabad_pg_logo.png" alt="Ahmedabad PG Manager Logo" width="180">
</p><p align="center">
  <b>Discover • Book • Manage • Stay</b>
</p><p align="center">
  <img src="https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img src="https://img.shields.io/badge/HTML5-Frontend-E34F26?style=for-the-badge&logo=html5&logoColor=white">
  <img src="https://img.shields.io/badge/CSS3-Styling-1572B6?style=for-the-badge&logo=css3&logoColor=white">
  <img src="https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black">
</p>---

📌 About The Project

Ahmedabad PG Manager is a complete web-based accommodation management platform developed to simplify the process of finding, booking, and managing Paying Guest accommodations.

The platform provides a centralized system where tenants can explore available PG properties, check room and bed availability, submit booking requests, track payments, and raise complaints.

At the same time, PG managers can manage their properties, rooms, beds, tenants, bookings, and payments through a dedicated dashboard.

Administrators have centralized control over users, properties, financial records, facilities, and complaints.

The application uses a role-based architecture with three authenticated user roles: Administrator, PG Manager, and Tenant.

✨ Key Features

🔍 1. PG Discovery & Browsing

- Browse available PG accommodations in Ahmedabad.
- Explore PG properties with detailed information.
- View property photographs and room details.
- Search and filter accommodations.
- Explore facilities and amenities.
- Check room and individual bed availability.

👨‍💼 2. Administrator Dashboard

- Centralized administrative dashboard.
- Manage users and PG managers.
- View and manage PG properties.
- Monitor bookings and payment transactions.
- Manage facilities and amenities.
- Monitor and escalate tenant complaints.
- View occupancy and financial reports.

🏢 3. PG Manager Dashboard

- Dedicated manager dashboard.
- Add and manage PG properties.
- Manage rooms and individual beds.
- Monitor available and occupied beds.
- Approve or reject booking requests.
- Maintain tenant records.
- Record manual payments.
- Manage tenant complaints.
- Generate property-related reports.

👤 4. Tenant Dashboard

- Tenant registration and login.
- Browse available PG accommodations.
- View detailed PG information.
- Select available beds.
- Submit booking requests.
- Track booking status.
- View payment history and receipts.
- Submit and track complaints.
- Manage personal profile information.

🔐 5. Authentication & Security

- Role-based authentication.
- Session-based login management.
- Password hashing using PHP password functions.
- PDO prepared statements.
- Input sanitization and validation.
- Role-based access restrictions.
- Manager-specific property data isolation.
- Tenant-specific booking and payment privacy.

💳 6. Booking & Payment Management

- Bed-level booking requests.
- Booking approval and rejection.
- Booking status tracking.
- Simulated online payment workflow.
- Manual payment entry by PG managers.
- Payment records and receipt generation.

📊 7. Reports & Analytics

- Dashboard statistics.
- Property occupancy information.
- Booking statistics.
- Payment and revenue reports.
- Complaint monitoring.

---

🖥️ Project Preview

🏠 Homepage

<p align="center">
  <img src="assets/images/hero-poster.jpg" alt="Ahmedabad PG Manager Homepage" width="100%">
</p>🏢 PG Accommodation Gallery

<p align="center">
  <img src="assets/images/pg-bodakdev-cover.jpg" width="48%" alt="PG Accommodation">
  <img src="assets/images/pg-bopal-cover.jpg" width="48%" alt="PG Accommodation">
</p><p align="center">
  <img src="assets/images/pg-iscon-cover.jpg" width="48%" alt="PG Accommodation">
  <img src="assets/images/pg-vastrapur-cover.jpg" width="48%" alt="PG Accommodation">
</p>Images shown above are included in the project assets.

---

🛠️ Technology Stack

Technology| Usage
🐘 PHP 8+| Backend development
🐬 MySQL| Relational database
🌐 HTML5| Website structure
🎨 CSS3| Styling and responsive layouts
⚡ JavaScript ES6+| Client-side interactions
🔌 PDO| PHP database connectivity
🖥️ Apache| Web server
⚙️ XAMPP| Local development environment

Development approach: Native PHP, MySQL, HTML, CSS and Vanilla JavaScript without heavy frontend or backend frameworks.

---

📂 Project Structure

Ahmedabad-PG-Manager/
│
├── admin/                  # Administrator panel
│   ├── dashboard.php
│   ├── users.php
│   ├── pgs.php
│   ├── bookings.php
│   ├── payments.php
│   ├── complaints.php
│   ├── facilities.php
│   └── reports.php
│
├── manager/                # PG Manager panel
│   ├── dashboard.php
│   ├── my-pgs.php
│   ├── rooms-beds.php
│   ├── bookings.php
│   ├── tenants.php
│   ├── payments.php
│   ├── complaints.php
│   └── reports.php
│
├── tenant/                 # Tenant panel
│   ├── dashboard.php
│   ├── bookings.php
│   ├── payments.php
│   ├── complaints.php
│   └── profile.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
│       ├── panoramas/
│       └── PG images and logos
│
├── config/
│   └── database.php        # Database configuration
│
├── includes/
│   ├── auth.php
│   ├── functions.php
│   ├── header.php
│   ├── footer.php
│   ├── analytics.php
│   └── sidebar files
│
├── database/
│   └── ahmedabad_pg_manager.sql
│
├── documentation/
│   ├── README.md
│   ├── database-design.md
│   ├── data-dictionary.md
│   ├── system-workflow.md
│   └── user-roles.md
│
├── uploads/
│   ├── complaints/
│   ├── pg/
│   ├── profiles/
│   └── qr/
│
├── index.php
├── browse-pg.php
├── pg-details.php
├── login.php
├── register.php
├── profile.php
├── logout.php
│
├── .htaccess
└── README.md

---

⚙️ Installation & Setup

Follow these steps to run Ahmedabad PG Manager on your local computer.

📋 Prerequisites

- XAMPP
- PHP 8.0 or higher
- MySQL / MariaDB
- Web browser

Step 1️⃣: Clone or Download Repository

Download the repository and extract the project folder.

Place it inside your XAMPP "htdocs" directory:

C:\xampp\htdocs\ahmedabad-pg-manager\

Step 2️⃣: Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

Step 3️⃣: Create Database

Open phpMyAdmin:

http://localhost/phpmyadmin/

Create a database named:

ahmedabad_pg_db

Step 4️⃣: Import SQL File

1. Select the "ahmedabad_pg_db" database.
2. Open the Import tab.
3. Choose the SQL file:

database/ahmedabad_pg_manager.sql

4. Click Import.

Step 5️⃣: Configure Database Connection

Open:

config/database.php

Configure your database credentials:

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ahmedabad_pg_db');

These are default XAMPP development credentials. Change them according to your MySQL configuration.

Step 6️⃣: Run The Project


🎉 Your Ahmedabad PG Manager application should now be accessible locally.

---

👥 User Roles

Role| Access
🔑 Administrator| Complete platform administration
🏢 PG Manager| Own property and tenant management
👤 Tenant| PG browsing, bookings and personal records
🌐 Public Visitor| Browse PG properties without login

---

📚 Project Documentation

Detailed technical documentation is available in the "documentation/" directory.

- "Database Design" (documentation/database-design.md)
- "Data Dictionary" (documentation/data-dictionary.md)
- "System Workflow" (documentation/system-workflow.md)
- "User Roles & Security" (documentation/user-roles.md)

---

🔄 Booking Workflow

       🌐 Browse PG Properties
                |
                ▼
       🏠 View PG Details
                |
                ▼
       👤 Login / Register
                |
                ▼
       🛏️ Select Available Bed
                |
                ▼
       📝 Submit Booking Request
                |
                ▼
       🏢 Manager Reviews Request
                |
          ┌─────┴─────┐
          ▼           ▼
       Approved     Rejected
          |
          ▼
       💳 Payment
          |
          ▼
       ✅ Booking Confirmation
          |
          ▼
       🏡 Tenant Stay Management

---

🎯 Project Objectives

- Digitize traditional PG accommodation management.
- Simplify PG discovery and booking.
- Provide separate dashboards for different user roles.
- Improve property and bed availability management.
- Maintain organized tenant and payment records.
- Provide centralized complaint management.
- Demonstrate practical PHP and MySQL web development.

---

🚀 Future Enhancements

- Integration with a real payment gateway.
- Email and SMS notifications.
- Advanced PG recommendation system.
- Online identity and document verification.
- More advanced analytics and reporting.
- Live booking notifications.

---

👨‍💻 Project Information

Detail| Information
Project Name| Ahmedabad PG Manager
Project Type| Web-Based Management System
Domain| PG Accommodation Management
Backend| PHP
Database| MySQL
Frontend| HTML, CSS, JavaScript
Development Environment| XAMPP

---

<p align="center">
  <b>🏠 Ahmedabad PG Manager</b>
  <br>
  Making PG Accommodation Management Simpler.
  <br><br>
  ⭐ If you find this project interesting, consider giving the repository a star!
</p>
