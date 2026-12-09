# Ahmedabad PG Manager — System Workflow & Business Logic

## 1. End-to-End Booking Lifecycle

The system enforces a strict 8-step lifecycle that guarantees bed availability, eliminates double-booking, and maintains an auditable audit trail.

```text
[1. Anonymous / Public User]
       │  Browses Ahmedabad PGs (Filter by Area, Rent, Amenities)
       ▼
[2. View PG Details]
       │  Inspects photos, amenities, room plans, available bed counts
       ▼
[3. Click "Book Now"]
       │  If unauthenticated ➔ Redirects to Login / Register
       │  (Redirect back to PG detail upon authentication)
       ▼
[4. Bed Selection (Tenant)]
       │  Selects an unoccupied bed (`status = 'available'`)
       │  Inputs intended Check-in Date & duration
       ▼
[5. Submit Booking Request]
       │  Creates `bookings` record with `status = 'pending'`
       │  Bed status is temporarily guarded
       ▼
[6. PG Manager Review & Action]
       │  Manager examines tenant profile & requested dates
       │  ➔ Action: "Approve" (Status: `approved`, Bed: `reserved`)
       │     OR "Reject" (Status: `rejected`, Bed released: `available`)
       ▼
[7. Payment Processing]
       │  Tenant executes Online Payment (simulated instant receipt)
       │  OR Manager records offline Cash/Bank Transfer settlement
       │  Creates `payments` record (`status = 'paid'`)
       ▼
[8. Confirmation & Check-In]
       │  Booking moves to `approved` / active
       │  Bed marked as `occupied`
       ▼
[9. Post-Allocation Operations]
       ├─ Grievance/Complaint Tickets (Logged by Tenant ➔ Handled by Manager)
       └─ Check-Out / Cancellation (Bed returned to `available`)
```

---

## 2. Prevention of Conflicting Double-Bookings
- Multiple users cannot reserve the exact same physical bed simultaneously.
- When an application selects a bed, the backend re-validates:
  1. Is the bed marked `available` in `beds` table?
  2. Are there any active approved or pending bookings occupying that bed during the target date window?
- On manager approval, the database transaction locks the bed record and transitions `beds.status` to `reserved` or `occupied`.
- Cancellation gracefully releases the bed back to `available`.

---

## 3. Financial & Complaint Workflows
- **Payments:** Every booking maintains an 1:N payment ledger. Tenants can pay the initial security deposit/first month's rent online. Subsequent months can be logged by the Manager as Cash or Bank Transfer.
- **Complaints:** Tenants submit tickets linked to their PG and tenant ID. Status flows: `Open` ➔ `In Progress` ➔ `Resolved` ➔ `Closed`. Resolved timestamps are recorded automatically.
