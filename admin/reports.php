<?php
/**
 * Ahmedabad PG Manager — Administrator Master Reports
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/analytics.php';

requireRole('admin', '../login.php');

$analyticsFilters = [
    'timeframe' => $_GET['timeframe'] ?? '6_months',
    'month' => $_GET['month'] ?? 1,
    'year' => $_GET['year'] ?? 2025,
];
$analyticsData = getAnalyticsData($pdo, $analyticsFilters);

$tab = $_GET['tab'] ?? 'area_occupancy';

// 1. Area-wise Occupancy Report
$areaReport = $pdo->query("
    SELECT p.area,
           COUNT(DISTINCT p.pg_id) as pg_count,
           COUNT(DISTINCT b.bed_id) as total_beds,
           SUM(CASE WHEN b.status = 'occupied' THEN 1 ELSE 0 END) as occupied_beds,
           SUM(CASE WHEN b.status = 'available' THEN 1 ELSE 0 END) as available_beds
    FROM pg_properties p
    LEFT JOIN rooms r ON p.pg_id = r.pg_id
    LEFT JOIN beds b ON r.room_id = b.room_id
    GROUP BY p.area
    ORDER BY total_beds DESC
")->fetchAll();

// 2. Revenue Summary by Area
$revByArea = $pdo->query("
    SELECT p.area, COUNT(pm.payment_id) as txn_count, SUM(pm.amount) as total_revenue
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    GROUP BY p.area
    ORDER BY total_revenue DESC
")->fetchAll();

// 3. User Roles Breakdown
$userReport = $pdo->query("
    SELECT role, status, COUNT(*) as user_count
    FROM users
    GROUP BY role, status
    ORDER BY role
")->fetchAll();

$pageTitle = "Master System Reports";
$basePath = '../';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <?php $activeNav = 'reports'; require_once __DIR__ . '/../includes/sidebar-admin.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">
        <div class="dash-header">
            <div>
                <h1>Executive System Reports & Analytics</h1>
                <p style="color: var(--slate-600); font-size: 0.95rem;">Cross-Ahmedabad occupancy trends, financial volumes, and registry analytics.</p>
            </div>
        </div>

        <!-- Dynamic Analytics Toolbar, Stat Cards & Interactive Chart.js Views -->
        <?php 
        renderAnalyticsToolbar('reports.php', $analyticsData);
        renderAnalyticsStatCards($analyticsData);
        renderAnalyticsCharts($analyticsData, 'adminRep');
        ?>

        <div style="display: flex; gap: 8px; margin-bottom: 24px; border-bottom: 1px solid var(--slate-200); padding-bottom: 12px;">
            <a href="reports.php?tab=area_occupancy" class="btn <?= $tab === 'area_occupancy' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">Area-Wise Occupancy</a>
            <a href="reports.php?tab=revenue_area" class="btn <?= $tab === 'revenue_area' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">Area Revenue Volume</a>
            <a href="reports.php?tab=users" class="btn <?= $tab === 'users' ? 'btn-primary-sm' : 'btn-outline-sm' ?>">User Demographics</a>
        </div>

        <?php if ($tab === 'area_occupancy'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ahmedabad Locality</th>
                            <th>Active PGs</th>
                            <th>Total Beds</th>
                            <th>Occupied</th>
                            <th>Available</th>
                            <th>Occupancy %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($areaReport as $row): ?>
                            <?php 
                            $t = (int)$row['total_beds'];
                            $occ = (int)$row['occupied_beds'];
                            $pct = $t > 0 ? round(($occ / $t) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td><strong><?= e($row['area']) ?></strong></td>
                                <td><?= (int)$row['pg_count'] ?> PGs</td>
                                <td><?= $t ?></td>
                                <td><span style="color: #10b981; font-weight: 700;"><?= $occ ?></span></td>
                                <td><span style="color: #0284c7; font-weight: 700;"><?= (int)$row['available_beds'] ?></span></td>
                                <td><strong><?= $pct ?>%</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($tab === 'revenue_area'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ahmedabad Locality</th>
                            <th>Processed Transactions</th>
                            <th>Cumulative Collections</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revByArea as $r): ?>
                            <tr>
                                <td><strong><?= e($r['area']) ?></strong></td>
                                <td><?= (int)$r['txn_count'] ?></td>
                                <td><strong style="color: var(--primary);"><?= formatCurrency($r['total_revenue']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($tab === 'users'): ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Account Status</th>
                            <th>Registered Accounts</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($userReport as $u): ?>
                            <tr>
                                <td><strong style="text-transform: capitalize;"><?= e($u['role']) ?></strong></td>
                                <td><span class="badge badge-<?= $u['status'] === 'active' ? 'approved' : 'rejected' ?>"><?= ucfirst(e($u['status'])) ?></span></td>
                                <td><strong><?= (int)$u['user_count'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
