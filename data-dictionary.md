# Ahmedabad PG Manager — Database Data Dictionary

> **Database System:** MySQL 8.0+ / MariaDB 10.4+ (XAMPP Environment)  
> **Database Name:** `ahmedabad_pg_db`  
> **Default Charset:** `utf8mb4`  
> **Collation:** `utf8mb4_unicode_ci`  
> **Storage Engine:** `InnoDB` (ACID Compliant with Foreign Key Integrity)  
> **Application Architecture:** 70–80% Server-Side PHP (PDO Prepared Statements)  

---

## 1. Entity-Relationship (ER) Architecture

```mermaid
erDiagram
    users ||--o{ pg_properties : "manages"
    users ||--o{ bookings : "books"
    users ||--o{ payments : "pays"
    users ||--o{ complaints : "files"
    users ||--o{ reviews : "authors"
    users ||--o{ reports : "submits"
    
    pg_properties ||--o{ rooms : "contains"
    pg_properties ||--o{ pg_images : "showcases"
    pg_properties ||--o{ pg_facilities : "offers"
    pg_properties ||--o{ complaints : "receives"
    pg_properties ||--o{ reviews : "has"
    pg_properties ||--o{ reports : "flagged_by"
    
    rooms ||--o{ beds : "holds"
    beds ||--o{ bookings : "reserved_for"
    bookings ||--o{ payments : "settled_by"
    facilities ||--o{ pg_facilities : "assigned_to"
```

---

## 2. Table-by-Table Data Dictionary

### 2.1 Table: `users`
Stores user identities across all three role domains: Super Admins, Property Managers, and Student/Professional Tenants.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `user_id` | `INT(11)` | No | Auto Increment | **PK** | Unique primary identifier for every system user |
| `name` | `VARCHAR(100)` | No | None | — | Full name of the user |
| `email` | `VARCHAR(100)` | No | None | **Unique** | Login email identifier; must be unique |
| `password` | `VARCHAR(255)` | No | None | — | Secure hash generated via `password_hash($pass, PASSWORD_BCRYPT)` |
| `phone` | `VARCHAR(20)` | Yes | `NULL` | — | Contact telephone / mobile number |
| `upi_id` | `VARCHAR(100)` | Yes | `NULL` | — | Default UPI handle for manager rent collections or tenant refunds |
| `qr_code` | `VARCHAR(255)` | Yes | `NULL` | — | Relative path to SVG or PNG dynamic QR payment graphic |
| `role` | `ENUM('admin', 'manager', 'tenant')` | No | None | — | Core RBAC permission level enforcing gate access |
| `profile_photo` | `VARCHAR(255)` | Yes | `NULL` | — | Relative path to uploaded user avatar (`assets/images/...` or `uploads/profiles/...`) |
| `status` | `ENUM('active', 'inactive')` | No | `'active'` | — | Account standing; inactive accounts cannot authenticate |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Exact registration timestamp |
| `updated_at` | `DATETIME` | No | `current_timestamp()` | — | Automatically updated timestamp on row mutation |

---

### 2.2 Table: `pg_properties`
Represents verified paying guest hostel buildings, branches, and coliving units situated across Ahmedabad localities.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `pg_id` | `INT(11)` | No | Auto Increment | **PK** | Unique property identifier |
| `manager_id` | `INT(11)` | No | None | **FK** | References `users(user_id)` where role = 'manager' |
| `pg_name` | `VARCHAR(150)` | No | None | — | Commercial or branding name of the PG establishment |
| `description` | `TEXT` | Yes | `NULL` | — | Rich multi-line description of rooms, meals, distance, and amenities |
| `address` | `VARCHAR(255)` | No | None | — | Full street address, landmark, and building number |
| `city` | `VARCHAR(100)` | No | `'Ahmedabad'` | — | Municipal city (default: Ahmedabad) |
| `area` | `VARCHAR(100)` | No | None | — | Ahmedabad locality (e.g., Navrangpura, Satellite, Vastrapur, Bopal, etc.) |
| `rent_starting` | `DECIMAL(10,2)` | No | None | — | Minimum monthly base rent displayed on cards and searches |
| `contact_number` | `VARCHAR(20)` | No | None | — | Dedicated manager helpline / front desk phone |
| `manager_upi_id` | `VARCHAR(100)` | Yes | `'rajesh.swastik@icici'` | — | Dedicated UPI ID for direct rent collection at this PG |
| `manager_qr_code` | `VARCHAR(255)` | Yes | `'assets/images/qr_manager_rajesh.svg'` | — | Dedicated static/dynamic QR code file for offline rent scanning |
| `status` | `ENUM('active', 'inactive')` | No | `'active'` | — | Public visibility flag; inactive listings are hidden from browse pages |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Date & time when the property was listed |
| `updated_at` | `DATETIME` | No | `current_timestamp()` | — | Auto-updated timestamp when property metadata is edited |

---

### 2.3 Table: `rooms`
Physical room units partitioned within a specific PG property.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `room_id` | `INT(11)` | No | Auto Increment | **PK** | Unique room record ID |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` ON DELETE CASCADE |
| `room_number` | `VARCHAR(50)` | No | None | — | Human-readable room tag (e.g., '101', '204-B', 'F-3') |
| `room_type` | `ENUM('single','double','triple','four_sharing')` | No | None | — | Occupancy classification |
| `capacity` | `INT(11)` | No | None | — | Maximum bed slots allowed in this room |
| `rent` | `DECIMAL(10,2)` | No | None | — | Monthly rent charge per bed slot in this room |
| `status` | `ENUM('active', 'maintenance')` | No | `'active'` | — | Operational status; maintenance rooms block new bookings |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Creation record timestamp |

---

### 2.4 Table: `beds`
Individual bed slots allocated inside each room.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `bed_id` | `INT(11)` | No | Auto Increment | **PK** | Unique bed identifier |
| `room_id` | `INT(11)` | No | None | **FK** | References `rooms(room_id)` ON DELETE CASCADE |
| `bed_number` | `VARCHAR(50)` | No | None | — | Bed slot identifier (e.g., 'Bed A', 'Bed B', '101-1') |
| `status` | `ENUM('available', 'occupied', 'reserved')` | No | `'available'` | — | Slot allocation state. 'occupied' indicates an active tenant |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Creation timestamp |

---

### 2.5 Table: `bookings`
Reservation agreements linking a tenant to a specific bed slot for a tenure period.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `booking_id` | `INT(11)` | No | Auto Increment | **PK** | Unique booking transaction ID |
| `tenant_id` | `INT(11)` | No | None | **FK** | References `users(user_id)` where role = 'tenant' |
| `bed_id` | `INT(11)` | No | None | **FK** | References `beds(bed_id)` |
| `booking_date` | `DATETIME` | No | `current_timestamp()` | — | Timestamp when booking was proposed |
| `check_in_date` | `DATE` | No | None | — | Date tenant occupancy officially begins |
| `check_out_date`| `DATE` | Yes | `NULL` | — | Expected departure date or end of stay agreement |
| `rent_amount` | `DECIMAL(10,2)` | No | None | — | Fixed monthly rent agreed upon at time of reservation |
| `status` | `ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled')` | No | `'pending'` | — | Booking lifecycle status. 'approved' gives tenant active access |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Timestamp of booking creation |

---

### 2.6 Table: `payments`
Recorded financial transactions and verified rent collections.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `payment_id` | `INT(11)` | No | Auto Increment | **PK** | Unique payment voucher/ledger index |
| `booking_id` | `INT(11)` | No | None | **FK** | References `bookings(booking_id)` |
| `tenant_id` | `INT(11)` | No | None | **FK** | References `users(user_id)` |
| `amount` | `DECIMAL(10,2)` | No | None | — | Amount paid in Indian Rupees (₹) |
| `payment_method`| `ENUM('online', 'cash', 'upi', 'card', 'netbanking')` | No | `'online'` | — | Payment channel / gateway used |
| `transaction_id`| `VARCHAR(100)` | Yes | `NULL` | — | Bank UTR, UPI reference, or internal receipt reference |
| `payment_date` | `DATETIME` | No | `current_timestamp()` | — | Exact date and time when payment was recorded |
| `status` | `ENUM('paid', 'pending', 'failed')` | No | `'paid'` | — | Transaction confirmation status |
| `notes` | `VARCHAR(255)` | Yes | `NULL` | — | Description (e.g. 'Rent for month of October 2026') |

---

### 2.7 Table: `pg_images`
Image media assets associated with each PG, including gallery photos and 360 panoramas.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `image_id` | `INT(11)` | No | Auto Increment | **PK** | Image asset ID |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` ON DELETE CASCADE |
| `image_path` | `VARCHAR(255)` | No | None | — | Relative path on disk (e.g., `uploads/pg/pg_1_179362.jpg` or `assets/images/pg-swastik-cover.jpg`) |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Upload timestamp |

---

### 2.8 Table: `facilities`
Master directory of amenities and service offerings available in Ahmedabad PGs.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `facility_id` | `INT(11)` | No | Auto Increment | **PK** | Master facility ID |
| `facility_name` | `VARCHAR(100)` | No | None | — | Amenity title (e.g., 'High-Speed Wi-Fi', 'AC & Geyser', 'Pure Veg Food') |
| `description` | `VARCHAR(255)` | Yes | `NULL` | — | Short description of the facility tier |

---

### 2.9 Table: `pg_facilities`
Many-to-Many junction table mapping properties to their enabled facilities.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` ON DELETE CASCADE |
| `facility_id` | `INT(11)` | No | None | **FK** | References `facilities(facility_id)` ON DELETE CASCADE |

---

### 2.10 Table: `complaints`
Maintenance, discipline, or service grievance tickets raised by tenants.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `complaint_id` | `INT(11)` | No | Auto Increment | **PK** | Unique complaint ID |
| `tenant_id` | `INT(11)` | No | None | **FK** | References `users(user_id)` |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` |
| `subject` | `VARCHAR(150)` | No | None | — | Issue summary (e.g., 'Air Conditioner Cooling Fault') |
| `description` | `TEXT` | No | None | — | Detailed tenant issue description |
| `status` | `ENUM('Open', 'In Progress', 'Resolved', 'Closed')` | No | `'Open'` | — | Resolution lifecycle stage |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Ticket submission timestamp |
| `resolved_at` | `DATETIME` | Yes | `NULL` | — | Timestamp when manager or admin marked ticket as resolved |

---

### 2.11 Table: `reviews`
Resident satisfaction ratings, reviews, and verified stay experiences.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `review_id` | `INT(11)` | No | Auto Increment | **PK** | Unique review index |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` ON DELETE CASCADE |
| `tenant_id` | `INT(11)` | No | None | **FK** | References `users(user_id)` |
| `tenant_name` | `VARCHAR(150)` | No | None | — | Snapshot name of reviewer |
| `booking_id` | `INT(11)` | Yes | `NULL` | **FK** | References `bookings(booking_id)` |
| `rating` | `INT(11)` | No | `5` | — | Overall star rating (1–5) |
| `cleanliness_rating`| `INT(11)` | No | `5` | — | Hygiene rating (1–5) |
| `food_rating` | `INT(11)` | No | `5` | — | Meal quality rating (1–5) |
| `facilities_rating`| `INT(11)` | No | `5` | — | Amenity functioning rating (1–5) |
| `security_rating` | `INT(11)` | No | `5` | — | Safety and biometric rating (1–5) |
| `management_rating`| `INT(11)` | No | `5` | — | Manager responsiveness rating (1–5) |
| `title` | `VARCHAR(200)` | No | None | — | Review title |
| `comment` | `TEXT` | No | None | — | In-depth resident experience commentary |
| `stay_duration` | `VARCHAR(100)` | Yes | `'6 Months Stay'` | — | Duration badge for credibility |
| `room_type` | `VARCHAR(100)` | Yes | `'Twin Sharing AC'` | — | Room type experienced |
| `verified_stay` | `TINYINT(1)` | No | `1` | — | 1 = Verified resident via database booking, 0 = Unverified |
| `helpful_count` | `INT(11)` | No | `0` | — | Upvote count by visiting tenants |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Submission timestamp |

---

### 2.12 Table: `reports`
User-submitted grievances, listing inaccuracies, and safety flags reviewed by the Ahmedabad Quality Board.

| Column | Data Type | Nullable | Default | Key | Description & Business Rules |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `report_id` | `INT(11)` | No | Auto Increment | **PK** | Unique report identifier |
| `pg_id` | `INT(11)` | No | None | **FK** | References `pg_properties(pg_id)` |
| `user_id` | `INT(11)` | Yes | `NULL` | **FK** | Optional logged-in user reference |
| `reporter_name` | `VARCHAR(150)` | No | None | — | Name of individual submitting grievance |
| `reporter_email`| `VARCHAR(150)` | Yes | `NULL` | — | Contact email |
| `reporter_phone`| `VARCHAR(50)` | Yes | `NULL` | — | Contact telephone |
| `reason` | `VARCHAR(100)` | No | None | — | Machine code category (e.g., 'inaccurate_pricing', 'safety_concern') |
| `reason_label` | `VARCHAR(255)` | No | None | — | Human-readable badge text |
| `description` | `TEXT` | No | None | — | Evidence and detailed description |
| `priority` | `ENUM('low','medium','high','urgent')` | No | `'medium'` | — | Urgency level for admin investigation |
| `status` | `ENUM('pending_review','investigating','resolved','dismissed')` | No | `'pending_review'` | — | Administrative case workflow status |
| `admin_notes` | `TEXT` | Yes | `NULL` | — | Internal admin audit notes |
| `action_taken` | `ENUM('none','warning_issued','verification_revoked','listing_suspended')` | No | `'none'` | — | Enforcement action executed |
| `created_at` | `DATETIME` | No | `current_timestamp()` | — | Submission timestamp |
| `updated_at` | `DATETIME` | No | `current_timestamp()` | — | Auto-updated on audit status change |

---

## 3. Role-Based Access Control (RBAC) Matrix

| Resource / Action | Admin | Manager | Tenant | Guest |
| :--- | :---: | :---: | :---: | :---: |
| **Browse PGs & 360 Tours** | Read | Read | Read | Read |
| **Submit Bed Booking Request** | — | — | Create | Redirect to Login |
| **Approve / Reject Bookings** | All | Own PGs | — | — |
| **Record Rent Payment** | All | Own Tenants | Own Booking | — |
| **Download / View Payment Receipt** | All | Own Tenants | Own Receipts | — |
| **Add / Edit PG Properties & Upload Gallery** | All | Own PGs | — | — |
| **Manage Rooms & Bed Allocations** | All | Own PGs | — | — |
| **Raise Maintenance Complaints** | All | View Own PGs | Create Own | — |
| **Submit Rating & Review** | Moderate | View | Create Own | — |
| **Flag Inaccurate Listing / Report** | Resolve | View Own | Create | Create |
| **Executive Analytics & Revenue Metrics** | Full Access | Own PG Metrics | **Removed** | — |

---

## 4. Foreign Key Integrity & Safe Deletion Sequences

### Safe Table Deletion Order (To respect Foreign Keys):
```sql
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `beds`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `pg_facilities`;
DROP TABLE IF EXISTS `facilities`;
DROP TABLE IF EXISTS `pg_images`;
DROP TABLE IF EXISTS `pg_properties`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;
```

### Safe Table Creation Order (To satisfy Foreign Key dependencies):
1. `users`
2. `facilities`
3. `pg_properties` (references `users`)
4. `rooms` (references `pg_properties`)
5. `beds` (references `rooms`)
6. `bookings` (references `users`, `beds`)
7. `payments` (references `bookings`, `users`)
8. `complaints` (references `users`, `pg_properties`)
9. `reviews` (references `pg_properties`, `users`, `bookings`)
10. `pg_facilities` (references `pg_properties`, `facilities`)
11. `pg_images` (references `pg_properties`)
12. `reports` (references `pg_properties`, `users`)
