<?php
/**
 * Ahmedabad PG Manager — Manager Reports & Analytics
 * Strict ownership isolation: Only summarizes manager's own data
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/analytics.php';

requireRole('manager', '../login.php');

$managerId = (int)$_SESSION['user_id'];
$tab = $_GET['tab'] ?? 'occupancy';

$analyticsFilters = [
    'timeframe' => $_GET['timeframe'] ?? '6_months',
    'month' => $_GET['month'] ?? 1,
    'year' => $_GET['year'] ?? 2025,
];
$analyticsData = getAnalyticsData($pdo, $analyticsFilters, $managerId);

// Occupancy Breakdown Query
$occStmt = $pdo->prepare("
    SELECT p.pg_id, p.pg_name, p.area,
           COUNT(b.bed_id) as total_beds,
           SUM(CASE WHEN b.status = 'occupied' THEN 1 ELSE 0 END) as occupied_beds,
           SUM(CASE WHEN b.status = 'reserved' THEN 1 ELSE 0 END) as reserved_beds,
           SUM(CASE WHEN b.status = 'available' THEN 1 ELSE 0 END) as available_beds
    FROM pg_properties p
    LEFT JOIN rooms r ON p.pg_id = r.pg_id
    LEFT JOIN beds b ON r.room_id = b.room_id
    WHERE p.manager_id = ?
    GROUP BY p.pg_id
");
$occStmt->execute([$managerId]);
$occupancyData = $occStmt->fetchAll();

// Available Beds List
$availStmt = $pdo->prepare("
    SELECT b.bed_number, r.room_number, r.room_type, r.rent, p.pg_name, p.area
    FROM beds b
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ? AND b.status = 'available'
    ORDER BY p.pg_name, r.room_number
");
$availStmt->execute([$managerId]);
$availableBeds = $availStmt->fetchAll();

// Payment Revenue Summary
$revStmt = $pdo->prepare("
    SELECT pm.payment_method, COUNT(*) as count, SUM(pm.amount) as total_amount
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    WHERE p.manager_id = ?
    GROUP BY pm.payment_method
");
$revStmt->execute([$managerId]);
$revenueBreakdown = $revStmt->fetchAll();

$pageTitle = "Reports & Analytics";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'reports'; require_once __DIR__ . '/../includes/sidebar-manager.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Operational Reports & Analytics</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Auditable occupancy rates, available bed lists, and collections breakdown.</p>
            </div>
        </div>

        <!-- Dynamic Analytics Toolbar, Stat Cards & Interactive Chart.js Views -->
        <?php 
        renderAnalyticsToolbar('reports.php', $analyticsData);
        renderAnalyticsStatCards($analyticsData);
        renderAnalyticsCharts($analyticsData, 'mgrRep');
        ?>

        <!-- Navigation Tabs -->
        <div style="display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 1px solid var(--slate-200); padding-bottom: 12px;">
            <a href="reports.php?tab=occupancy" class="btn <?= $tab === 'occupancy' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">Occupancy Breakdown</a>
            <a href="reports.php?tab=available_beds" class="btn <?= $tab === 'available_beds' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">Available Beds Directory</a>
            <a href="reports.php?tab=revenue" class="btn <?= $tab === 'revenue' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">Payment Collections</a>
        </div>

        <?php if ($tab === 'occupancy'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>PG Property</th>
                            <th>Area</th>
                            <th>Total Beds</th>
                            <th>Occupied Beds</th>
                            <th>Reserved Beds</th>
                            <th>Available Beds</th>
                            <th>Occupancy Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($occupancyData as $row): ?>
                            <?php 
                            $total = (int)$row['total_beds'];
                            $occ = (int)$row['occupied_beds'];
                            $rate = $total > 0 ? round(($occ / $total) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><strong><?= e($row['pg_name']) ?></strong></td>
                                <td><?= e($row['area']) ?></td>
                                <td><?= $total ?></td>
                                <td><span style="color: #10b981; font-weight: 700;"><?= $occ ?></span></td>
                                <td><span style="color: #f59e0b; font-weight: 700;"><?= (int)$row['reserved_beds'] ?></span></td>
                                <td><span style="color: #0284c7; font-weight: 700;"><?= (int)$row['available_beds'] ?></span></td>
                                <td>
                                    <strong><?= $rate ?>%</strong>
                                    <div style="width: 100px; height: 6px; background: #e2e8f0; border-radius: 3px; margin-top: 4px; overflow: hidden;">
                                        <div style="width: <?= min(100, $rate) ?>%; height: 100%; background: var(--primary);"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($tab === 'available_beds'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Bed Label</th>
                            <th>Room Number</th>
                            <th>Sharing Type</th>
                            <th>Monthly Rent</th>
                            <th>PG Property</th>
                            <th>Locality</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($availableBeds as $ab): ?>
                            <tr>
                                <td><strong style="color: #0284c7;">🛏️ <?= e($ab['bed_number']) ?></strong></td>
                                <td>Room <?= e($ab['room_number']) ?></td>
                                <td><span style="text-transform: capitalize;"><?= e($ab['room_type']) ?></span></td>
                                <td><strong><?= formatCurrency($ab['rent']) ?></strong></td>
                                <td><?= e($ab['pg_name']) ?></td>
                                <td><?= e($ab['area']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($tab === 'revenue'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment Channel</th>
                            <th>Number of Transactions</th>
                            <th>Total Collected Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grandTotal = 0;
                        foreach ($revenueBreakdown as $r): 
                            $grandTotal += (float)$r['total_amount'];
                        ?>
                            <tr>
                                <td><strong style="text-transform: capitalize;"><?= str_replace('_', ' ', e($r['payment_method'])) ?></strong></td>
                                <td><?= (int)$r['count'] ?></td>
                                <td><strong><?= formatCurrency($r['total_amount']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: var(--slate-100); font-size: 1rem;">
                            <td><strong>Grand Total</strong></td>
                            <td>—</td>
                            <td><strong style="color: var(--primary);"><?= formatCurrency($grandTotal) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
