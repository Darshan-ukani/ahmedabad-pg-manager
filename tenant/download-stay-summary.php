<?php
/**
 * Ahmedabad PG Manager — Tenant Stay Summary PDF & Report Generator
 * Generates an official, comprehensive Stay Summary containing all past bookings,
 * rent payments, and stay review ratings.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../login.php');

$currentUserId = (int)$_SESSION['user_id'];
$currentUserRole = $_SESSION['user_role'] ?? '';

// Determine target tenant ID
if ($currentUserRole === 'tenant') {
    $tenantId = $currentUserId;
} else {
    // Manager or Admin viewing a tenant's stay summary
    $tenantId = (int)($_GET['tenant_id'] ?? 0);
    if (!$tenantId) {
        $tenantId = $currentUserId;
    }
}

// Fetch tenant profile
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND role = 'tenant'");
$stmtUser->execute([$tenantId]);
$tenant = $stmtUser->fetch();

if (!$tenant) {
    die("Tenant not found.");
}

// Authorization check:
// 1. Tenant can view their own stay summary
// 2. Manager can view stay summary if the tenant has at least one booking in a PG managed by this manager
// 3. Admin can view any tenant stay summary
$isAuthorized = false;
if ($currentUserRole === 'admin') {
    $isAuthorized = true;
} elseif ($currentUserRole === 'tenant' && $tenantId === $currentUserId) {
    $isAuthorized = true;
} elseif ($currentUserRole === 'manager') {
    $chkMgr = $pdo->prepare("
        SELECT COUNT(*) 
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE bk.tenant_id = ? AND p.manager_id = ?
    ");
    $chkMgr->execute([$tenantId, $currentUserId]);
    if ($chkMgr->fetchColumn() > 0) {
        $isAuthorized = true;
    }
}

if (!$isAuthorized) {
    die("<div style='font-family: sans-serif; text-align: center; padding: 50px;'><h2>Access Denied</h2><p>You do not have permission to preview this tenant's stay summary.</p><a href='javascript:history.back()'>Go Back</a></div>");
}

// Fetch all bookings for tenant
$stmtBookings = $pdo->prepare("
    SELECT bk.*, p.pg_name, p.area, p.address, p.contact_number, 
           r.room_number, r.room_type, b.bed_number
    FROM bookings bk
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE bk.tenant_id = ?
    ORDER BY bk.booking_date DESC
");
$stmtBookings->execute([$tenantId]);
$bookings = $stmtBookings->fetchAll();

// Fetch all payments for tenant
$stmtPayments = $pdo->prepare("
    SELECT pm.*, p.pg_name, r.room_number, b.bed_number
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE pm.tenant_id = ?
    ORDER BY pm.payment_date DESC
");
$stmtPayments->execute([$tenantId]);
$payments = $stmtPayments->fetchAll();

// Fetch all reviews given by tenant
$stmtReviews = $pdo->prepare("
    SELECT rv.*, p.pg_name, p.area
    FROM reviews rv
    JOIN pg_properties p ON rv.pg_id = p.pg_id
    WHERE rv.tenant_id = ?
    ORDER BY rv.created_at DESC
");
$stmtReviews->execute([$tenantId]);
$reviews = $stmtReviews->fetchAll();

// Calculations
$totalPaid = array_sum(array_column($payments, 'amount'));
$completedCount = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
$activeCount = count(array_filter($bookings, fn($b) => $b['status'] === 'approved'));

// Duration helper calculation
function calculateTenureMonthsDays(?string $checkIn, ?string $checkOut): array {
    if (!$checkIn) return ['text' => 'N/A', 'months' => 0, 'days' => 0, 'ongoing' => true];
    $start = new DateTime($checkIn);
    $end = !empty($checkOut) ? new DateTime($checkOut) : new DateTime();
    $diff = $start->diff($end);
    $totalMonths = ($diff->y * 12) + $diff->m;
    $days = $diff->d;

    $parts = [];
    if ($totalMonths > 0) $parts[] = $totalMonths . ' Month' . ($totalMonths > 1 ? 's' : '');
    if ($days > 0 || empty($parts)) $parts[] = $days . ' Day' . ($days > 1 ? 's' : '');
    
    return [
        'text' => implode(', ', $parts),
        'months' => $totalMonths,
        'days' => $days,
        'ongoing' => empty($checkOut)
    ];
}

$documentId = 'APG-SUM-' . date('Y') . '-' . str_pad((string)$tenantId, 4, '0', STR_PAD_LEFT);
$generatedDate = date('d M Y, h:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Stay Summary — <?= htmlspecialchars($tenant['name']) ?></title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        body {
            background: #f8fafc;
            color: #1e293b;
            padding: 30px;
            font-size: 13px;
            line-height: 1.5;
        }
        .container {
            max-width: 850px;
            margin: 0 auto;
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .print-btn-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }
        .btn-primary {
            background: #2563eb;
            color: white;
        }
        .btn-outline {
            background: white;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }
        .header h1 {
            font-size: 24px;
            color: #0f172a;
            font-weight: 800;
        }
        .header p {
            color: #64748b;
            font-size: 12px;
            margin-top: 4px;
        }
        .badge-verified {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }
        .tenant-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .tenant-card-field {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
        }
        .tenant-card-value {
            font-size: 13px;
            color: #0f172a;
            font-weight: 600;
            margin-top: 2px;
        }
        .section-title {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th, td {
            padding: 9px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
        }
        th {
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .status-approved, .status-completed, .status-paid {
            background: #dcfce7;
            color: #15803d;
        }
        .status-pending {
            background: #fef9c3;
            color: #854d0e;
        }
        .footer {
            margin-top: 30px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .container {
                box-shadow: none;
                border: none;
                padding: 0;
                max-width: 100%;
            }
            .print-btn-bar {
                display: none;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="print-btn-bar">
        <a href="dashboard.php" class="btn btn-outline">&larr; Back to Dashboard</a>
        <button onclick="window.print()" class="btn btn-primary">🖨️ Print / Save as PDF</button>
    </div>

    <div class="header">
        <div style="display: flex; align-items: center; gap: 16px;">
            <img src="../assets/images/ahmedabad_pg_logo.png" alt="Ahmedabad PG Manager Logo" style="height: 56px; width: auto; object-fit: contain;">
            <div>
                <h1>AHMEDABAD PG MANAGER</h1>
                <p>Official Resident Tenancy & Stay Verification Certificate</p>
                <p style="margin-top: 4px;"><strong>Certificate No:</strong> <?= htmlspecialchars($documentId) ?> | <strong>Generated:</strong> <?= htmlspecialchars($generatedDate) ?></p>
            </div>
        </div>
        <div style="text-align: right;">
            <span class="badge-verified">✓ VERIFIED TENANT RECORD</span>
            <div style="margin-top: 8px; font-size: 11px; color: #64748b;">Issued for College HRA & Background Check</div>
        </div>
    </div>

    <!-- Tenant Details -->
    <div class="tenant-card">
        <div>
            <div class="tenant-card-field">Tenant Full Name</div>
            <div class="tenant-card-value"><?= htmlspecialchars($tenant['name']) ?></div>
        </div>
        <div>
            <div class="tenant-card-field">Contact Phone</div>
            <div class="tenant-card-value"><?= htmlspecialchars($tenant['phone'] ?: 'Not Provided') ?></div>
        </div>
        <div>
            <div class="tenant-card-field">Registered Email</div>
            <div class="tenant-card-value"><?= htmlspecialchars($tenant['email']) ?></div>
        </div>
        <div>
            <div class="tenant-card-field">Total Bookings</div>
            <div class="tenant-card-value"><?= count($bookings) ?> Stays (<?= $activeCount ?> Active)</div>
        </div>
        <div>
            <div class="tenant-card-field">Total Rent Settled</div>
            <div class="tenant-card-value" style="color: #2563eb; font-weight: 700;">₹<?= number_format($totalPaid, 2) ?></div>
        </div>
        <div>
            <div class="tenant-card-field">Tenure Status</div>
            <div class="tenant-card-value" style="color: #059669; font-weight: 700;">
                <?php 
                $firstBooking = end($bookings);
                $tenure = calculateTenureMonthsDays($firstBooking['check_in_date'] ?? null, null);
                echo htmlspecialchars($tenure['text']) . ' (Verified)';
                ?>
            </div>
        </div>
    </div>

    <!-- Section 1: Bookings History -->
    <div class="section-title">
        <span>1. Complete Stay, Check-in &amp; Tenancy Duration History</span>
        <span style="font-size: 11px; color: #64748b;"><?= count($bookings) ?> Records</span>
    </div>
    <table>
        <thead>
            <tr>
                <th>Booking Ref</th>
                <th>PG Property &amp; Area</th>
                <th>Room / Bed</th>
                <th>Monthly Rent</th>
                <th>Check-in Date</th>
                <th>Check-out Date</th>
                <th>Duration Lived</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="8" style="text-align: center; color: #64748b;">No booking records found.</td></tr>
            <?php else: ?>
                <?php foreach ($bookings as $b): 
                    $bTenure = calculateTenureMonthsDays($b['check_in_date'] ?? null, $b['check_out_date'] ?? null);
                ?>
                    <tr>
                        <td><strong>#<?= (int)$b['booking_id'] ?></strong></td>
                        <td><?= htmlspecialchars($b['pg_name']) ?> (<?= htmlspecialchars($b['area']) ?>)</td>
                        <td>Room <?= htmlspecialchars($b['room_number']) ?> - Bed <?= htmlspecialchars($b['bed_number']) ?></td>
                        <td>₹<?= number_format($b['rent_amount'], 2) ?></td>
                        <td><?= date('d M Y', strtotime($b['check_in_date'])) ?></td>
                        <td>
                            <?php if (!empty($b['check_out_date'])): ?>
                                <?= date('d M Y', strtotime($b['check_out_date'])) ?>
                            <?php else: ?>
                                <span style="color: #059669; font-weight: 700;">Ongoing (Till Date)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong style="color: #1e3a8a;"><?= htmlspecialchars($bTenure['text']) ?></strong>
                            <div style="font-size: 10px; color: #64748b;"><?= $bTenure['ongoing'] ? 'Active Resident' : 'Term Completed' ?></div>
                        </td>
                        <td>
                            <span class="status-badge status-<?= htmlspecialchars($b['status']) ?>">
                                <?= ucfirst(htmlspecialchars($b['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Section 2: Payments History -->
    <div class="section-title">
        <span>2. Rent Payment Records & Invoices</span>
        <span style="font-size: 11px; color: #64748b;">Total Paid: ₹<?= number_format($totalPaid, 2) ?></span>
    </div>
    <table>
        <thead>
            <tr>
                <th>Receipt / Txn ID</th>
                <th>Payment Date</th>
                <th>Property</th>
                <th>Amount</th>
                <th>Mode</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($payments)): ?>
                <tr><td colspan="6" style="text-align: center; color: #64748b;">No payment transactions recorded.</td></tr>
            <?php else: ?>
                <?php foreach ($payments as $pm): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($pm['transaction_id'] ?: 'REC-' . $pm['payment_id']) ?></code></td>
                        <td><?= date('d M Y, h:i A', strtotime($pm['payment_date'])) ?></td>
                        <td><?= htmlspecialchars($pm['pg_name']) ?></td>
                        <td><strong>₹<?= number_format($pm['amount'], 2) ?></strong></td>
                        <td><?= strtoupper(htmlspecialchars($pm['payment_method'])) ?></td>
                        <td>
                            <span class="status-badge status-<?= htmlspecialchars($pm['status']) ?>">
                                <?= ucfirst(htmlspecialchars($pm['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Section 3: Reviews & Ratings -->
    <div class="section-title">
        <span>3. Verified Resident Reviews & Ratings Provided</span>
        <span style="font-size: 11px; color: #64748b;"><?= count($reviews) ?> Reviews</span>
    </div>
    <table>
        <thead>
            <tr>
                <th>PG Property</th>
                <th>Rating</th>
                <th>Review Title & Comment</th>
                <th>Submission Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reviews)): ?>
                <tr><td colspan="4" style="text-align: center; color: #64748b;">No reviews submitted yet.</td></tr>
            <?php else: ?>
                <?php foreach ($reviews as $rv): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($rv['pg_name']) ?></strong> (<?= htmlspecialchars($rv['area']) ?>)</td>
                        <td>
                            <span style="color: #f59e0b; font-weight: 700;">★ <?= (int)$rv['cleanliness_rating'] ?>/5</span>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($rv['title']) ?></strong><br>
                            <span style="color: #64748b;"><?= htmlspecialchars($rv['comment']) ?></span>
                        </td>
                        <td><?= date('d M Y', strtotime($rv['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        This document is an electronically generated record from Ahmedabad PG Accommodation & Tenancy Management System.<br>
        Contains authentic stay history, payment receipts, and resident reviews. Valid for university and employer verification.
    </div>
</div>

</body>
</html>
