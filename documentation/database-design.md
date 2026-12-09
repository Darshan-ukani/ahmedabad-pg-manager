# Ahmedabad PG Manager — Database Design & ER Architecture

## 1. Relational Database Overview
The Ahmedabad PG Manager database is normalized to 3rd Normal Form (3NF) to eliminate data redundancy and preserve integrity across complex student accommodation transactions.

- **DBMS:** MySQL 8.0 / MariaDB (XAMPP default)
- **Engine:** InnoDB (ACID compliant with row-level locking and Foreign Key enforcement)
- **Collation:** `utf8mb4_unicode_ci`

---

## 2. Entity Relationship Diagram (Textual Representation)

```text
+-------------------+             +-----------------------+
|       USERS       | 1         N |     PG_PROPERTIES     |
| (admin/mgr/tenant)|------------<|   (Ahmedabad Locs)    |
+-------------------+             +-----------------------+
    | 1        | 1                     | 1            | 1
    |          |                       |              |
    | N        | N                     | N            | N
    v          v                       v              v
+---------+ +-------------+       +---------+    +-----------+
|BOOKINGS | | COMPLAINTS  |       |  ROOMS  |    | PG_IMAGES |
+---------+ +-------------+       +---------+    +-----------+
    | 1                                | 1
    |                                  |
    | N                                | N
    v                                  v
+---------+                       +---------+
|PAYMENTS |                       |  BEDS   |
+---------+                       +---------+
                                       ^
                                       | 1
                                       | (assigned bed)
                                       | N
                                  +---------+
                                  |BOOKINGS |
                                  +---------+

Many-to-Many Association:
[PG_PROPERTIES] >----< [PG_FACILITIES] >----< [FACILITIES]
```

---

## 3. Strict Concurrency & Anti-Double-Booking Rule
Although a physical bed accumulates historical booking records over months/years, it **must never have multiple active conflicting allocations**.

### Enforcement Strategy in Application & SQL:
1. **Status State Machine:**
   - Bed statuses: `available` -> `reserved` (upon manager approval) -> `occupied` (upon check-in/payment) -> `available` (upon check-out/cancellation).
2. **Server-Side Validation:**
   Before approving a booking or creating an active allocation:
   ```sql
   SELECT COUNT(*) FROM bookings 
   WHERE bed_id = :bed_id 
     AND status IN ('pending', 'approved') 
     AND booking_id != :current_booking_id;
   ```
3. **Database Transactions:**
   Updates to `bookings.status = 'approved'` and `beds.status = 'reserved'` or `'occupied'` run inside a single PDO transaction (`$pdo->beginTransaction()`, `$pdo->commit()`, `$pdo->rollBack()`).

---

## 4. Key Constraints & Indexes
- `users.email`: Unique constraint for secure non-duplicative login.
- Composite PK `(pg_id, facility_id)` on `pg_facilities` prevents duplicate amenity assignments.
- Cascading deletes: Removing a room cleanly cascades to remove associated beds, protecting orphan records.
- Foreign Key indices on `manager_id`, `pg_id`, `room_id`, `bed_id`, `tenant_id`, `booking_id`.
