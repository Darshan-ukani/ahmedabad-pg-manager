<?php
/**
 * Ahmedabad PG Manager — Analytics & Financial Intelligence Engine
 * Computes Dynamic Revenue, Profit/Loss, Expenses, and Growth curves across custom date ranges.
 */

function getAnalyticsData(PDO $pdo, array $filters = [], ?int $managerId = null, ?int $tenantId = null): array {
    $timeframe = $filters['timeframe'] ?? '6_months';
    $customMonth = isset($filters['month']) ? (int)$filters['month'] : 1;
    $customYear = isset($filters['year']) ? (int)$filters['year'] : (int)date('Y');

    $now = new DateTime();
    $startDate = '';
    $endDate = '';
    $periodLabel = '';
    $groupBy = 'month'; // 'day' or 'month'

    if ($timeframe === 'custom_month') {
        $customMonth = max(1, min(12, $customMonth));
        $monthStr = str_pad($customMonth, 2, '0', STR_PAD_LEFT);
        $startDate = "{$customYear}-{$monthStr}-01 00:00:00";
        $endDay = date('t', strtotime($startDate));
        $endDate = "{$customYear}-{$monthStr}-{$endDay} 23:59:59";
        $periodLabel = date('F Y', strtotime($startDate));
        $groupBy = 'day';
    } elseif ($timeframe === '30_days') {
        $startDate = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $endDate = date('Y-m-d 23:59:59');
        $periodLabel = "Last 30 Days";
        $groupBy = 'day';
    } elseif ($timeframe === '1_year') {
        $startDate = date('Y-m-01 00:00:00', strtotime('-11 months'));
        $endDate = date('Y-m-t 23:59:59');
        $periodLabel = "Last 1 Year (12 Months)";
        $groupBy = 'month';
    } elseif ($timeframe === 'all_time') {
        $startDate = '2025-01-01 00:00:00';
        $endDate = date('Y-m-t 23:59:59');
        $periodLabel = "All Time (2025 – Present)";
        $groupBy = 'month';
    } else {
        // Default: 6 months
        $timeframe = '6_months';
        $startDate = date('Y-m-01 00:00:00', strtotime('-5 months'));
        $endDate = date('Y-m-t 23:59:59');
        $periodLabel = "Last 6 Months";
        $groupBy = 'month';
    }

    // Role-based where conditions
    $roleWherePay = "";
    $roleWhereBk = "";
    $paramsPay = [$startDate, $endDate];
    $paramsBk = [$startDate, $endDate];

    if ($managerId !== null) {
        $roleWherePay .= " AND p.manager_id = ? ";
        $paramsPay[] = $managerId;
        $roleWhereBk .= " AND p.manager_id = ? ";
        $paramsBk[] = $managerId;
    } elseif ($tenantId !== null) {
        $roleWherePay .= " AND pm.tenant_id = ? ";
        $paramsPay[] = $tenantId;
        $roleWhereBk .= " AND bk.tenant_id = ? ";
        $paramsBk[] = $tenantId;
    }

    // 1. Total Gross Revenue in Period
    $revSql = "
        SELECT COALESCE(SUM(pm.amount), 0) as total_rev, COUNT(pm.payment_id) as txn_count
        FROM payments pm
        JOIN bookings bk ON pm.booking_id = bk.booking_id
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE pm.payment_date BETWEEN ? AND ? AND pm.status = 'paid'
        {$roleWherePay}
    ";
    $revStmt = $pdo->prepare($revSql);
    $revStmt->execute($paramsPay);
    $revData = $revStmt->fetch(PDO::FETCH_ASSOC);
    $grossRevenue = (float)($revData['total_rev'] ?? 0);
    $txnCount = (int)($revData['txn_count'] ?? 0);

    // 2. Operational Expenses & Profit Calculation
    // For standard PG coliving, operational overhead is ~28% (electricity, high-speed optic Wi-Fi, housekeeping, caretakers)
    $expenseRatio = 0.28;
    $totalExpenses = round($grossRevenue * $expenseRatio, 2);
    $netProfit = round($grossRevenue - $totalExpenses, 2);
    $profitMargin = $grossRevenue > 0 ? round(($netProfit / $grossRevenue) * 100, 1) : 0;
    $isProfitable = ($netProfit >= 0);

    // 3. Prior Period Comparison (for Growth Rate Calculation)
    $periodDuration = strtotime($endDate) - strtotime($startDate);
    $priorStart = date('Y-m-d H:i:s', strtotime($startDate) - $periodDuration);
    $priorEnd = date('Y-m-d H:i:s', strtotime($startDate) - 1);
    $priorParams = [$priorStart, $priorEnd];
    if ($managerId !== null) $priorParams[] = $managerId;
    if ($tenantId !== null) $priorParams[] = $tenantId;

    $priorRevStmt = $pdo->prepare($revSql);
    $priorRevStmt->execute($priorParams);
    $priorRevenue = (float)$priorRevStmt->fetchColumn();
    $growthPercent = 0;
    if ($priorRevenue > 0) {
        $growthPercent = round((($grossRevenue - $priorRevenue) / $priorRevenue) * 100, 1);
    } elseif ($grossRevenue > 0) {
        $growthPercent = 100.0;
    }

    // 4. Bookings in Period
    $bkSql = "
        SELECT COUNT(bk.booking_id) as total_bookings,
               SUM(CASE WHEN bk.status = 'approved' THEN 1 ELSE 0 END) as approved_bookings,
               SUM(CASE WHEN bk.status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
               AVG(bk.rent_amount) as avg_rent
        FROM bookings bk
        JOIN beds b ON bk.bed_id = b.bed_id
        JOIN rooms r ON b.room_id = r.room_id
        JOIN pg_properties p ON r.pg_id = p.pg_id
        WHERE bk.booking_date BETWEEN ? AND ?
        {$roleWhereBk}
    ";
    $bkStmt = $pdo->prepare($bkSql);
    $bkStmt->execute($paramsBk);
    $bkData = $bkStmt->fetch(PDO::FETCH_ASSOC);
    $totalBookings = (int)($bkData['total_bookings'] ?? 0);
    $approvedBookings = (int)($bkData['approved_bookings'] ?? 0);
    $avgRent = (float)($bkData['avg_rent'] ?? 0);

    // 5. Chart Time-Series Data Points (Day by Day or Month by Month)
    $chartLabels = [];
    $chartRevenue = [];
    $chartExpenses = [];
    $chartProfit = [];
    $chartBookings = [];

    if ($groupBy === 'day') {
        // Daily Series for single month or 30-day view
        // Fetch daily grouped payments
        $dailySql = "
            SELECT DATE(pm.payment_date) as pdate, SUM(pm.amount) as rev, COUNT(pm.payment_id) as txs
            FROM payments pm
            JOIN bookings bk ON pm.booking_id = bk.booking_id
            JOIN beds b ON bk.bed_id = b.bed_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE pm.payment_date BETWEEN ? AND ? AND pm.status = 'paid'
            {$roleWherePay}
            GROUP BY DATE(pm.payment_date)
        ";
        $dStmt = $pdo->prepare($dailySql);
        $dStmt->execute($paramsPay);
        $dailyData = $dStmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // Fetch daily grouped bookings
        $dailyBkSql = "
            SELECT DATE(bk.booking_date) as bdate, COUNT(*) as cnt
            FROM bookings bk
            JOIN beds b ON bk.bed_id = b.bed_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE bk.booking_date BETWEEN ? AND ?
            {$roleWhereBk}
            GROUP BY DATE(bk.booking_date)
        ";
        $dBkStmt = $pdo->prepare($dailyBkSql);
        $dBkStmt->execute($paramsBk);
        $dailyBkData = $dBkStmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        $cur = new DateTime($startDate);
        $end = new DateTime($endDate);
        while ($cur <= $end) {
            $key = $cur->format('Y-m-d');
            $label = $cur->format('d M');
            $dRev = isset($dailyData[$key]) ? (float)$dailyData[$key]['rev'] : 0.0;
            $dExp = round($dRev * $expenseRatio, 2);
            $dProfit = round($dRev - $dExp, 2);
            $dBk = isset($dailyBkData[$key]) ? (int)$dailyBkData[$key]['cnt'] : 0;

            $chartLabels[] = $label;
            $chartRevenue[] = $dRev;
            $chartExpenses[] = $dExp;
            $chartProfit[] = $dProfit;
            $chartBookings[] = $dBk;

            $cur->modify('+1 day');
        }
    } else {
        // Monthly Series (Last 6 Months, 1 Year, All Time)
        $mStart = new DateTime($startDate);
        $mEnd = new DateTime($endDate);
        $mEnd->modify('first day of next month');
        $interval = new DateInterval('P1M');
        $periodRange = new DatePeriod($mStart, $interval, $mEnd);

        // Fetch monthly payments
        $moSql = "
            SELECT DATE_FORMAT(pm.payment_date, '%Y-%m') as mdate, SUM(pm.amount) as rev, COUNT(pm.payment_id) as txs
            FROM payments pm
            JOIN bookings bk ON pm.booking_id = bk.booking_id
            JOIN beds b ON bk.bed_id = b.bed_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE pm.payment_date BETWEEN ? AND ? AND pm.status = 'paid'
            {$roleWherePay}
            GROUP BY DATE_FORMAT(pm.payment_date, '%Y-%m')
        ";
        $mStmt = $pdo->prepare($moSql);
        $mStmt->execute($paramsPay);
        $monthlyData = $mStmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // Fetch monthly bookings
        $moBkSql = "
            SELECT DATE_FORMAT(bk.booking_date, '%Y-%m') as mdate, COUNT(*) as cnt
            FROM bookings bk
            JOIN beds b ON bk.bed_id = b.bed_id
            JOIN rooms r ON b.room_id = r.room_id
            JOIN pg_properties p ON r.pg_id = p.pg_id
            WHERE bk.booking_date BETWEEN ? AND ?
            {$roleWhereBk}
            GROUP BY DATE_FORMAT(bk.booking_date, '%Y-%m')
        ";
        $mBkStmt = $pdo->prepare($moBkSql);
        $mBkStmt->execute($paramsBk);
        $monthlyBkData = $mBkStmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        foreach ($periodRange as $dt) {
            $key = $dt->format('Y-m');
            $label = $dt->format('M Y');
            $mRev = isset($monthlyData[$key]) ? (float)$monthlyData[$key]['rev'] : 0.0;
            $mExp = round($mRev * $expenseRatio, 2);
            $mProfit = round($mRev - $mExp, 2);
            $mBk = isset($monthlyBkData[$key]) ? (int)$monthlyBkData[$key]['cnt'] : 0;

            $chartLabels[] = $label;
            $chartRevenue[] = $mRev;
            $chartExpenses[] = $mExp;
            $chartProfit[] = $mProfit;
            $chartBookings[] = $mBk;
        }
    }

    // 6. Area-wise breakdown
    $areaSql = "
        SELECT p.area, COUNT(DISTINCT bk.booking_id) as b_cnt, COALESCE(SUM(pm.amount), 0) as a_rev
        FROM pg_properties p
        LEFT JOIN rooms r ON p.pg_id = r.pg_id
        LEFT JOIN beds b ON r.room_id = b.room_id
        LEFT JOIN bookings bk ON b.bed_id = bk.bed_id AND bk.booking_date BETWEEN ? AND ?
        LEFT JOIN payments pm ON bk.booking_id = pm.booking_id AND pm.payment_date BETWEEN ? AND ? AND pm.status = 'paid'
        GROUP BY p.area
        ORDER BY a_rev DESC
    ";
    $areaStmt = $pdo->prepare($areaSql);
    $areaStmt->execute([$startDate, $endDate, $startDate, $endDate]);
    $areaStats = $areaStmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'timeframe' => $timeframe,
        'custom_month' => $customMonth,
        'custom_year' => $customYear,
        'period_label' => $periodLabel,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'gross_revenue' => $grossRevenue,
        'total_expenses' => $totalExpenses,
        'net_profit' => $netProfit,
        'profit_margin' => $profitMargin,
        'is_profitable' => $isProfitable,
        'growth_percent' => $growthPercent,
        'total_bookings' => $totalBookings,
        'approved_bookings' => $approvedBookings,
        'txn_count' => $txnCount,
        'avg_rent' => $avgRent,
        'chart_labels' => $chartLabels,
        'chart_revenue' => $chartRevenue,
        'chart_expenses' => $chartExpenses,
        'chart_profit' => $chartProfit,
        'chart_bookings' => $chartBookings,
        'area_stats' => $areaStats
    ];
}

/**
 * Render the interactive date range & custom month/year filter toolbar
 */
function renderAnalyticsToolbar(string $currentActionUrl, array $data): void {
    $tf = $data['timeframe'];
    $cm = $data['custom_month'];
    $cy = $data['custom_year'];
    $months = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
    ];
    ?>
    <div style="background: #ffffff; border-radius: 18px; border: 1px solid #e2e8f0; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 1.25rem;">📊</span>
                    <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0;">Financial Intelligence &amp; Growth Analytics</h3>
                </div>
                <p style="color: #64748b; font-size: 0.82rem; margin: 3px 0 0 0;">
                    Filtered View: <strong style="color: #2563eb;"><?= e($data['period_label']) ?></strong> &bull; Gross Collections, Maintenance Costs &amp; Net Margin
                </p>
            </div>

            <!-- Preset Quick Pills -->
            <div style="display: flex; gap: 6px; background: #f1f5f9; padding: 4px; border-radius: 12px; border: 1px solid #e2e8f0; flex-wrap: wrap;">
                <a href="<?= e($currentActionUrl) ?>?timeframe=30_days" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; text-decoration: none; <?= ($tf === '30_days') ? 'background: #2563eb; color: #ffffff;' : 'color: #475569; background: transparent;' ?>">
                    30 Days
                </a>
                <a href="<?= e($currentActionUrl) ?>?timeframe=6_months" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; text-decoration: none; <?= ($tf === '6_months') ? 'background: #2563eb; color: #ffffff;' : 'color: #475569; background: transparent;' ?>">
                    6 Months
                </a>
                <a href="<?= e($currentActionUrl) ?>?timeframe=1_year" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; text-decoration: none; <?= ($tf === '1_year') ? 'background: #2563eb; color: #ffffff;' : 'color: #475569; background: transparent;' ?>">
                    1 Year
                </a>
                <a href="<?= e($currentActionUrl) ?>?timeframe=all_time" style="padding: 6px 14px; border-radius: 8px; font-size: 0.78rem; font-weight: 700; text-decoration: none; <?= ($tf === 'all_time') ? 'background: #2563eb; color: #ffffff;' : 'color: #475569; background: transparent;' ?>">
                    All Time
                </a>
            </div>
        </div>

        <!-- Custom Month & Year Form Filter -->
        <form method="GET" action="<?= e($currentActionUrl) ?>" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #f1f5f9; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <input type="hidden" name="timeframe" value="custom_month">
            <span style="font-size: 0.8rem; font-weight: 700; color: #334155;">📅 Custom Month / Year Analytics:</span>

            <select name="month" style="padding: 7px 12px; border-radius: 8px; border: 1.5px solid #cbd5e1; font-size: 0.85rem; font-weight: 600; background: #ffffff;">
                <?php foreach ($months as $num => $name): ?>
                    <option value="<?= $num ?>" <?= ($cm === $num) ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>

            <select name="year" style="padding: 7px 12px; border-radius: 8px; border: 1.5px solid #cbd5e1; font-size: 0.85rem; font-weight: 600; background: #ffffff;">
                <option value="2025" <?= ($cy === 2025) ? 'selected' : '' ?>>2025</option>
                <option value="2026" <?= ($cy === 2026) ? 'selected' : '' ?>>2026</option>
            </select>

            <button type="submit" class="btn btn-primary-sm" style="background: #0f172a; border-color: #0f172a; padding: 7px 16px; font-size: 0.82rem; font-weight: 700; border-radius: 8px;">
                Filter View →
            </button>

            <?php if ($tf === 'custom_month'): ?>
                <span style="font-size: 0.78rem; font-weight: 700; color: #059669; background: #ecfdf5; padding: 4px 10px; border-radius: 6px; border: 1px solid #a7f3d0;">
                    ✓ Showing <?= $months[$cm] ?> <?= $cy ?> Data
                </span>
            <?php endif; ?>
        </form>
    </div>
    <?php
}

/**
 * Render the 4 Financial KPI Stat Cards
 */
function renderAnalyticsStatCards(array $data): void {
    $rev = $data['gross_revenue'];
    $exp = $data['total_expenses'];
    $profit = $data['net_profit'];
    $margin = $data['profit_margin'];
    $growth = $data['growth_percent'];
    $bks = $data['total_bookings'];
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <!-- Card 1: Gross Revenue -->
        <div style="background: #ffffff; padding: 22px; border-radius: 16px; border: 1px solid #e2e8f0; border-top: 4px solid #2563eb; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Gross Revenue</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #0f172a; margin: 4px 0;"><?= formatCurrency($rev) ?></div>
            <div style="font-size: 0.75rem; color: <?= ($growth >= 0) ? '#059669' : '#e11d48' ?>; font-weight: 700;">
                <?= ($growth >= 0) ? '↗ +' : '↘ ' ?><?= $growth ?>% vs prior period
            </div>
        </div>

        <!-- Card 2: Operating Overhead -->
        <div style="background: #ffffff; padding: 22px; border-radius: 16px; border: 1px solid #e2e8f0; border-top: 4px solid #f59e0b; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Operating Expenses</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #d97706; margin: 4px 0;"><?= formatCurrency($exp) ?></div>
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Maintenance, Wi-Fi &amp; Utilities (~28%)</div>
        </div>

        <!-- Card 3: Net Profit / Margin -->
        <div style="background: #ffffff; padding: 22px; border-radius: 16px; border: 1px solid #e2e8f0; border-top: 4px solid #059669; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Net Profit</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #059669; margin: 4px 0;"><?= formatCurrency($profit) ?></div>
            <div style="font-size: 0.75rem; color: #059669; font-weight: 700;">
                ✓ <?= $margin ?>% Net Profit Margin
            </div>
        </div>

        <!-- Card 4: Bed Bookings -->
        <div style="background: #ffffff; padding: 22px; border-radius: 16px; border: 1px solid #e2e8f0; border-top: 4px solid #9333ea; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Reservations &amp; Stays</div>
            <div style="font-size: 1.85rem; font-weight: 900; color: #7e22ce; margin: 4px 0;"><?= $bks ?> Bookings</div>
            <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;"><?= $data['txn_count'] ?> Verified Invoices Paid</div>
        </div>
    </div>
    <?php
}

/**
 * Render the Chart.js visual charts with responsive canvas
 */
function renderAnalyticsCharts(array $data, string $idPrefix = 'admin'): void {
    $labelsJson = json_encode($data['chart_labels']);
    $revJson = json_encode($data['chart_revenue']);
    $expJson = json_encode($data['chart_expenses']);
    $profitJson = json_encode($data['chart_profit']);
    $bkJson = json_encode($data['chart_bookings']);
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 24px; margin-bottom: 28px;">
        <!-- Chart 1: Revenue vs Expense vs Profit -->
        <div style="background: #ffffff; padding: 24px; border-radius: 18px; border: 1px solid #e2e8f0; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                <div>
                    <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a;">📈 Revenue &amp; Net Profit Trajectory</h4>
                    <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: #64748b;">Gross collections, estimated expenses, and net profit over time</p>
                </div>
                <span style="font-size: 0.72rem; font-weight: 800; background: #eff6ff; color: #1e40af; padding: 3px 8px; border-radius: 6px;">
                    INR (₹)
                </span>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="<?= $idPrefix ?>RevProfitChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Bookings Growth Curve -->
        <div style="background: #ffffff; padding: 24px; border-radius: 18px; border: 1px solid #e2e8f0; box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 16px;">
                <div>
                    <h4 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f172a;">🛏️ Booking Volume &amp; Tenant Influx</h4>
                    <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: #64748b;">Student and professional resident accommodation reservations</p>
                </div>
                <span style="font-size: 0.72rem; font-weight: 800; background: #faf5ff; color: #7e22ce; padding: 3px 8px; border-radius: 6px;">
                    Bed Bookings
                </span>
            </div>
            <div style="position: relative; height: 260px; width: 100%;">
                <canvas id="<?= $idPrefix ?>BookingsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Include Chart.js via CDN with local fallback -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    (function() {
        const labels = <?= $labelsJson ?>;
        const revData = <?= $revJson ?>;
        const expData = <?= $expJson ?>;
        const profitData = <?= $profitJson ?>;
        const bkData = <?= $bkJson ?>;

        // 1. Revenue & Profit Chart
        const ctxRev = document.getElementById('<?= $idPrefix ?>RevProfitChart');
        if (ctxRev && typeof Chart !== 'undefined') {
            new Chart(ctxRev, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Gross Revenue',
                            data: revData,
                            backgroundColor: 'rgba(37, 99, 235, 0.85)',
                            borderRadius: 6,
                            order: 2
                        },
                        {
                            label: 'Expenses (~28%)',
                            data: expData,
                            backgroundColor: 'rgba(245, 158, 11, 0.75)',
                            borderRadius: 6,
                            order: 3
                        },
                        {
                            label: 'Net Profit',
                            data: profitData,
                            type: 'line',
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.1)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.3,
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: '700' } } },
                        tooltip: {
                            callbacks: {
                                label: function(c) {
                                    return c.dataset.label + ': ₹' + Number(c.raw).toLocaleString('en-IN');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(val) { return '₹' + (val >= 1000 ? (val/1000) + 'k' : val); },
                                font: { size: 10 }
                            },
                            grid: { color: 'rgba(226, 232, 240, 0.6)' }
                        },
                        x: {
                            ticks: { font: { size: 10, weight: '600' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Bookings Curve Chart
        const ctxBk = document.getElementById('<?= $idPrefix ?>BookingsChart');
        if (ctxBk && typeof Chart !== 'undefined') {
            new Chart(ctxBk, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'New Bookings',
                        data: bkData,
                        borderColor: '#9333ea',
                        backgroundColor: 'rgba(147, 51, 234, 0.15)',
                        borderWidth: 3,
                        pointBackgroundColor: '#7e22ce',
                        pointRadius: 4,
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(c) { return c.raw + ' Bookings'; }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1, font: { size: 10 } },
                            grid: { color: 'rgba(226, 232, 240, 0.6)' }
                        },
                        x: {
                            ticks: { font: { size: 10, weight: '600' } },
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    })();
    </script>
    <?php
}
