# Ahmedabad PG Manager — System User Roles & Security Matrix

The system specifies **exactly 3 authenticated system roles**.
*Note: Public unauthenticated visitors can freely browse properties and view details, but are anonymous visitors and are NOT system roles or account types.*

---

## 1. Role: Administrator (`role = 'admin'`)
### Scope & Authority
- Full system-wide master control across all Ahmedabad territories, properties, and accounts.
- Governs master catalog tables (facilities, global status).
- Moderates disputes and reviews system-wide financial flow.

### Key Capabilities & Dashboards
- **Dashboard:** System statistics (Total Users, Managers, Tenants, PGs, Rooms, Beds, Occupancy %, Revenue, Open Complaints).
- **User Management:** Create, review, activate/deactivate accounts, toggle roles.
- **PG Management:** Inspect all PG listings across Navrangpura, Satellite, Vastrapur, Bopal, etc., toggle approval status.
- **Financial Audit:** Global view of all online and manual payment transactions.
- **Complaints Board:** Master escalation view of all tenant tickets across all properties.
- **Facilities Catalog:** Add/edit system facilities (Wi-Fi, Food, AC, etc.).
- **Executive Reports:** Occupancy, collection, and grievance metrics.

---

## 2. Role: PG Manager (`role = 'manager'`)
### Scope & Authority
- Independent property owner or caretaker.
- **STRICT MULTI-TENANCY RULE:** A manager can **only** view, edit, and operate records directly belonging to their own PG properties (`WHERE pg_properties.manager_id = :logged_in_user_id`).
- Attempting to inspect or alter another manager's PG ID via manual URL tampering yields an immediate `403 Forbidden` error.

### Key Capabilities & Dashboards
- **Dashboard:** Live operational stats for their assigned properties only (Active PGs, Rooms, Available vs. Occupied Beds, Pending Approvals, Monthly Revenue).
- **PG Property CRUD:** Create new PG branch, update addresses, phone numbers, starting rent, and gallery images.
- **Room & Bed Hierarchy:** Add rooms (Single, Double, Triple), set room rent, generate bed identifiers, manage bed maintenance.
- **Booking Approvals:** Accept or decline tenant booking requests. Approval safely flags bed status as reserved/occupied.
- **Tenant Registry:** View currently staying tenants, emergency contacts, room/bed numbers.
- **Manual Payments:** Record offline cash, UPI direct, or bank transfer payments with custom notes.
- **Grievance Resolution:** Resolve maintenance complaints submitted by their active tenants.
- **Reports:** Property-specific occupancy and payment collection records.

---

## 3. Role: Tenant / Booker (`role = 'tenant'`)
### Scope & Authority
- Individual students, interns, or working professionals seeking or currently renting accommodations.
- **STRICT PRIVACY RULE:** Can only view and edit their own profile, bookings, payments, and complaints.

### Key Capabilities & Dashboards
- **Public & Authenticated Browsing:** Search and filter Ahmedabad PGs by area, rent, and amenities.
- **Bed-Level Booking Flow:** View real-time bed availability within rooms; select an unoccupied bed and propose check-in dates.
- **Booking Tracker:** View status changes (Pending → Approved → Confirmed).
- **Online Payment Simulation:** Settle reservation deposits and monthly rents via simulated Card/UPI/NetBanking with instant receipt generation.
- **Helpdesk / Complaints:** Lodge maintenance or room tickets; track resolution updates in real time.
- **Profile Management:** Update personal contact details, email, and phone number.
