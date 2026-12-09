# Ahmedabad PG Manager — Formal Data Dictionary

**Academic / College Project Report Specification**  
**Project:** Ahmedabad PG Accommodation & Tenancy Management System  
**System Architecture:** PHP 8+ / MySQL 8.0+ / React SPA / Vite / OpenStreetMap  
**Database Engine:** InnoDB  
**Collation / Charset:** utf8mb4_unicode_ci  
**Total Tables:** 10 Core Relational Tables  

---

## Table 4.1: `users`
- **Description:** Stores authenticated user accounts across all 3 roles (Admin, Property Manager, Tenant) with credential hashes and profile metadata.
- **Primary Key:** `user_id`
- **Foreign Key:** None

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `user_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique primary identifier for user account |
| 2 | `name` | VARCHAR | 100 | NOT NULL | No | None | Full legal name of user |
| 3 | `email` | VARCHAR | 100 | UNIQUE, NOT NULL | No | None | Login email address used for authentication |
| 4 | `password` | VARCHAR | 255 | NOT NULL | No | None | Bcrypt hashed password using `password_hash()` |
| 5 | `phone` | VARCHAR | 20 | None | Yes | NULL | Contact mobile number |
| 6 | `role` | ENUM | 10 | NOT NULL | No | 'tenant' | Access privilege level (`'admin'`, `'manager'`, `'tenant'`) |
| 7 | `status` | ENUM | 10 | NOT NULL | No | 'active' | Account status (`'active'`, `'inactive'`) |
| 8 | `avatar` | VARCHAR | 500 | None | Yes | NULL | Profile photo URL or base64 image data |
| 9 | `occupation` | VARCHAR | 100 | None | Yes | NULL | Profession (Student, Software Engineer, etc.) |
| 10 | `emergency_contact` | VARCHAR | 20 | None | Yes | NULL | Emergency guardian contact phone number |
| 11 | `id_proof` | VARCHAR | 100 | None | Yes | NULL | Govt ID reference code (Aadhaar/PAN/Passport) |
| 12 | `created_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Account registration timestamp |
| 13 | `updated_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Last profile modification timestamp |

---

## Table 4.2: `pg_properties`
- **Description:** Registered Paying Guest accommodation listings across Ahmedabad localities.
- **Primary Key:** `pg_id`
- **Foreign Key:** `manager_id` references `users(user_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `pg_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique PG property identifier |
| 2 | `manager_id` | INT | 11 | FOREIGN KEY (`users.user_id`) | No | None | FK referencing property manager account |
| 3 | `pg_name` | VARCHAR | 150 | NOT NULL | No | None | Commercial name of PG accommodation |
| 4 | `description` | TEXT | - | None | Yes | NULL | Overview, house rules, and facilities summary |
| 5 | `address` | VARCHAR | 255 | NOT NULL | No | None | Physical street address |
| 6 | `city` | VARCHAR | 100 | NOT NULL | No | 'Ahmedabad' | City location |
| 7 | `area` | VARCHAR | 100 | NOT NULL | No | None | Locality (Navrangpura, Satellite, Vastrapur, Bopal) |
| 8 | `latitude` | DECIMAL | 10,8 | None | Yes | NULL | GPS Latitude coordinate for navigation map |
| 9 | `longitude` | DECIMAL | 11,8 | None | Yes | NULL | GPS Longitude coordinate for navigation map |
| 10 | `rent_starting` | DECIMAL | 10,2 | NOT NULL | No | None | Minimum starting monthly rent in INR (₹) |
| 11 | `contact_number` | VARCHAR | 20 | NOT NULL | No | None | Front-desk or caretaker contact phone |
| 12 | `status` | ENUM | 10 | NOT NULL | No | 'active' | Listing status (`'active'`, `'inactive'`) |
| 13 | `created_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Property registration timestamp |
| 14 | `updated_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Last modification timestamp |

---

## Table 4.3: `rooms`
- **Description:** Physical rooms located within each PG property specifying sharing type and pricing.
- **Primary Key:** `room_id`
- **Foreign Key:** `pg_id` references `pg_properties(pg_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `room_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique room identifier |
| 2 | `pg_id` | INT | 11 | FOREIGN KEY (`pg_properties.pg_id`) | No | None | FK referencing parent PG property |
| 3 | `room_number` | VARCHAR | 50 | NOT NULL | No | None | Room door number / label (e.g. '101', '204') |
| 4 | `room_type` | ENUM | 20 | NOT NULL | No | None | Sharing layout (`'single'`, `'double'`, `'triple'`, `'four_sharing'`) |
| 5 | `capacity` | INT | 11 | NOT NULL | No | None | Total number of beds / tenants accommodated |
| 6 | `rent` | DECIMAL | 10,2 | NOT NULL | No | None | Monthly rent per bed in INR (₹) |
| 7 | `status` | ENUM | 15 | NOT NULL | No | 'active' | Operational status (`'active'`, `'maintenance'`, `'inactive'`) |

---

## Table 4.4: `beds`
- **Description:** Individual physical beds inside each room. Represents the atomic inventory unit for reservation.
- **Primary Key:** `bed_id`
- **Foreign Key:** `room_id` references `rooms(room_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `bed_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique physical bed identifier |
| 2 | `room_id` | INT | 11 | FOREIGN KEY (`rooms.room_id`) | No | None | FK referencing parent room |
| 3 | `bed_number` | VARCHAR | 50 | NOT NULL | No | None | Bed label inside room (e.g. 'Bed-1', 'Bed-A') |
| 4 | `status` | ENUM | 15 | NOT NULL | No | 'available' | Vacancy state (`'available'`, `'reserved'`, `'occupied'`) |

---

## Table 4.5: `bookings`
- **Description:** Tenant reservation contracts, scheduled stay dates, agreed rent, and manager approval stages.
- **Primary Key:** `booking_id`
- **Foreign Keys:** `tenant_id` references `users(user_id)`, `bed_id` references `beds(bed_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `booking_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique booking reservation ID |
| 2 | `tenant_id` | INT | 11 | FOREIGN KEY (`users.user_id`) | No | None | FK referencing registered tenant |
| 3 | `bed_id` | INT | 11 | FOREIGN KEY (`beds.bed_id`) | No | None | FK referencing allocated bed |
| 4 | `booking_date` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Submission timestamp of booking |
| 5 | `check_in_date` | DATE | - | NOT NULL | No | None | Scheduled move-in date |
| 6 | `check_out_date` | DATE | - | None | Yes | NULL | Scheduled or actual move-out date |
| 7 | `rent_amount` | DECIMAL | 10,2 | NOT NULL | No | None | Contracted monthly rent in INR (₹) |
| 8 | `status` | ENUM | 20 | NOT NULL | No | 'pending' | Workflow status (`'pending'`, `'approved'`, `'rejected'`, `'cancelled'`, `'completed'`) |

---

## Table 4.6: `payments`
- **Description:** Financial transaction ledger for rent and security deposits via UPI QR, cash, or bank transfers.
- **Primary Key:** `payment_id`
- **Foreign Keys:** `booking_id` references `bookings(booking_id)`, `tenant_id` references `users(user_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `payment_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique payment transaction record ID |
| 2 | `booking_id` | INT | 11 | FOREIGN KEY (`bookings.booking_id`) | No | None | FK referencing tenancy contract |
| 3 | `tenant_id` | INT | 11 | FOREIGN KEY (`users.user_id`) | No | None | FK referencing paying tenant |
| 4 | `amount` | DECIMAL | 10,2 | NOT NULL | No | None | Transaction settlement amount in INR (₹) |
| 5 | `payment_method` | ENUM | 20 | NOT NULL | No | None | Payment mode (`'online'`, `'cash'`, `'bank_transfer'`, `'upi'`) |
| 6 | `transaction_id` | VARCHAR | 100 | None | Yes | NULL | Digital UPI reference, UTR, or bank receipt number |
| 7 | `payment_date` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Date and time when transaction settled |
| 8 | `status` | ENUM | 10 | NOT NULL | No | 'paid' | Settlement state (`'paid'`, `'pending'`, `'failed'`) |
| 9 | `notes` | TEXT | - | None | Yes | NULL | Remarks, month breakdown, or receipt details |

---

## Table 4.7: `complaints`
- **Description:** Tenant maintenance grievance tickets and issue resolution workflow.
- **Primary Key:** `complaint_id`
- **Foreign Keys:** `tenant_id` references `users(user_id)`, `pg_id` references `pg_properties(pg_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `complaint_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique grievance ticket identifier |
| 2 | `tenant_id` | INT | 11 | FOREIGN KEY (`users.user_id`) | No | None | FK referencing filing resident |
| 3 | `pg_id` | INT | 11 | FOREIGN KEY (`pg_properties.pg_id`) | No | None | FK referencing affected PG |
| 4 | `subject` | VARCHAR | 200 | NOT NULL | No | None | Grievance headline/summary |
| 5 | `description` | TEXT | - | NOT NULL | No | None | Detailed description of the reported issue |
| 6 | `category` | VARCHAR | 50 | None | Yes | NULL | Category (`Wi-Fi`, `Plumbing`, `AC`, `Food`, `Electrical`) |
| 7 | `status` | ENUM | 15 | NOT NULL | No | 'Open' | Resolution stage (`'Open'`, `'In Progress'`, `'Resolved'`, `'Closed'`) |
| 8 | `created_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Ticket submission timestamp |
| 9 | `resolved_at` | DATETIME | - | None | Yes | NULL | Timestamp when issue was resolved |

---

## Table 4.8: `pg_images`
- **Description:** Visual gallery photos and room assets attached to PG accommodation listings.
- **Primary Key:** `image_id`
- **Foreign Key:** `pg_id` references `pg_properties(pg_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `image_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique image asset ID |
| 2 | `pg_id` | INT | 11 | FOREIGN KEY (`pg_properties.pg_id`) | No | None | FK referencing PG property |
| 3 | `image_path` | VARCHAR | 255 | NOT NULL | No | None | Relative server file path or image URL |
| 4 | `is_cover` | BOOLEAN | 1 | None | Yes | FALSE | Flag indicating if image is primary cover thumbnail |
| 5 | `uploaded_at` | DATETIME | - | NOT NULL | No | CURRENT_TIMESTAMP | Image upload timestamp |

---

## Table 4.9: `facilities`
- **Description:** Master catalog of standardized amenities offered across accommodations.
- **Primary Key:** `facility_id`
- **Foreign Key:** None

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `facility_id` | INT | 11 | PRIMARY KEY, AUTO_INCREMENT | No | None | Unique amenity identifier |
| 2 | `facility_name` | VARCHAR | 100 | NOT NULL | No | None | Amenity name (e.g. High-Speed Wi-Fi, 3-Time Meals) |
| 3 | `description` | VARCHAR | 255 | None | Yes | NULL | Scope and coverage of the amenity |
| 4 | `icon_name` | VARCHAR | 50 | None | Yes | NULL | UI / Lucide icon identifier |

---

## Table 4.10: `pg_facilities`
- **Description:** Many-to-Many junction table linking PG properties to amenities catalog.
- **Composite Primary Key:** (`pg_id`, `facility_id`)
- **Foreign Keys:** `pg_id` references `pg_properties(pg_id)`, `facility_id` references `facilities(facility_id)`

| Sr. No. | Field Name | Data Type | Size | Constraint | Allow Null | Default | Description / Remarks |
| :---: | :--- | :--- | :---: | :--- | :---: | :--- | :--- |
| 1 | `pg_id` | INT | 11 | COMPOSITE PK, FK (`pg_properties.pg_id`) | No | None | FK to PG property (`ON DELETE CASCADE`) |
| 2 | `facility_id` | INT | 11 | COMPOSITE PK, FK (`facilities.facility_id`) | No | None | FK to master facility (`ON DELETE CASCADE`) |

---

## Relational Integrity & Access Control Matrix

### Foreign Key Cascades & Constraints:
- `pg_properties.manager_id` → `users.user_id` (RESTRICT on user delete if managing active properties)
- `rooms.pg_id` → `pg_properties.pg_id` (CASCADE on property delete)
- `beds.room_id` → `rooms.room_id` (CASCADE on room delete)
- `bookings.tenant_id` → `users.user_id`, `bookings.bed_id` → `beds.bed_id`
- `payments.booking_id` → `bookings.booking_id`, `payments.tenant_id` → `users.user_id`
- `complaints.tenant_id` → `users.user_id`, `complaints.pg_id` → `pg_properties.pg_id`
- `pg_images.pg_id` → `pg_properties.pg_id` (CASCADE)
- `pg_facilities.(pg_id, facility_id)` → Composite PK with `CASCADE` on delete

### Booker Profile Privacy Matrix:
| Field / Data | Public / Guest | Other Tenants | Booked PG Manager | Super Admin |
| :--- | :---: | :---: | :---: | :---: |
| Full Name & Photo | Hidden | Hidden | **VISIBLE** | **VISIBLE** |
| Contact Phone & Email | Hidden | Hidden | **VISIBLE** | **VISIBLE** |
| Govt ID / Aadhaar Record | Hidden | Hidden | **VISIBLE** | **VISIBLE** |
| Emergency Guardian Phone | Hidden | Hidden | **VISIBLE** | **VISIBLE** |
| Complete Stay History | Hidden | Hidden | **VISIBLE** *(Current PG)* | **VISIBLE** *(All)* |
| Payment Transactions & Receipts | Hidden | Hidden | **VISIBLE** *(Current PG)* | **VISIBLE** *(All)* |
