<?php
/**
 * Ahmedabad PG Manager — Official Payment Receipt Preview & Download
 * Generates an official, printable HRA Rent Payment Receipt for tax deductions.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../login.php');

$currentUserId = (int)$_SESSION['user_id'];
$currentUserRole = $_SESSION['user_role'] ?? '';
$paymentId = (int)($_GET['payment_id'] ?? 0);

if (!$paymentId) {
    die("Invalid Payment Receipt Request.");
}

// Check if upi_id column exists in users table for backward compatibility
$hasUpiCol = false;
try {
    $chk = $pdo->query("SHOW COLUMNS FROM users LIKE 'upi_id'");
    $hasUpiCol = ($chk && $chk->rowCount() > 0);
} catch (Exception $e) {
    $hasUpiCol = false;
}
$mgrUpiSelect = $hasUpiCol ? "m.upi_id as manager_upi_id" : "'rajesh.swastik@icici' as manager_upi_id";

// Fetch payment details with booking, room, bed, pg, and manager info
$stmt = $pdo->prepare("
    SELECT pm.*, bk.check_in_date, bk.check_out_date, bk.rent_amount,
           p.pg_name, p.address, p.area, p.contact_number, p.manager_id,
           r.room_number, r.room_type, b.bed_number,
           u.name as tenant_name, u.phone as tenant_phone, u.email as tenant_email,
           m.name as manager_name, m.phone as manager_phone, {$mgrUpiSelect}
    FROM payments pm
    JOIN bookings bk ON pm.booking_id = bk.booking_id
    JOIN beds b ON bk.bed_id = b.bed_id
    JOIN rooms r ON b.room_id = r.room_id
    JOIN pg_properties p ON r.pg_id = p.pg_id
    JOIN users u ON pm.tenant_id = u.user_id
    LEFT JOIN users m ON p.manager_id = m.user_id
    WHERE pm.payment_id = ?
");
$stmt->execute([$paymentId]);
$receipt = $stmt->fetch();

if (!$receipt) {
    die("Payment Receipt not found.");
}

// Authorization check:
// 1. Tenant can view their own payment receipt
// 2. Manager can view payment receipt for bookings at their managed PG properties
// 3. Admin can view all receipts
$isAuthorized = false;
if ($currentUserRole === 'admin') {
    $isAuthorized = true;
} elseif ($currentUserRole === 'manager' && (int)$receipt['manager_id'] === $currentUserId) {
    $isAuthorized = true;
} elseif ($currentUserRole === 'tenant' && (int)$receipt['tenant_id'] === $currentUserId) {
    $isAuthorized = true;
}

if (!$isAuthorized) {
    die("<div style='font-family: sans-serif; text-align: center; padding: 50px;'><h2>Access Denied</h2><p>You do not have permission to view this receipt.</p><a href='javascript:history.back()'>Go Back</a></div>");
}

$receiptRef = 'APG-REC-' . date('Y', strtotime($receipt['payment_date'])) . '-' . str_pad((string)$receipt['payment_id'], 5, '0', STR_PAD_LEFT);

// Function to convert amount to Indian words
if (!function_exists('getAmountInWords')) {
function getAmountInWords(float $number): string {
    $decimal = round($number - ($no = floor($number)), 2) * 100;
    $words = [
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen',
        15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen',
        19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty',
        50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety'
    ];
    $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];
    $str = [];
    $no = (int)$no;
    $i = 0;
    while ($no > 0) {
        $divider = ($i == 2) ? 10 : 100;
        $num = $no % $divider;
        $no = floor($no / $divider);
        $i += ($divider == 10) ? 1 : 2;
        if ($num) {
            $plural = (($counter = count($str)) && $num > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str[] = ($num < 21) ? $words[$num] . ' ' . $digits[$counter] . $plural . ' ' . $hundred
                : $words[floor($num / 10) * 10] . ' ' . $words[$num % 10] . ' ' . $digits[$counter] . $plural . ' ' . $hundred;
        } else {
            $str[] = null;
        }
    }
    $str = array_reverse($str);
    $result = implode('', $str);
    return trim($result) . ' Rupees Only';
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent Payment Receipt — <?= htmlspecialchars($receiptRef) ?></title>
    <style>
        @page { size: A4; margin: 15mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background: #f8fafc; color: #1e293b; padding: 30px; font-size: 13px; line-height: 1.5; }
        .container { max-width: 780px; margin: 0 auto; background: #ffffff; padding: 36px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .print-btn-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #2563eb; color: #ffffff; border: none; }
        .btn-outline { background: #ffffff; color: #475569; border: 1px solid #cbd5e1; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #2563eb; padding-bottom: 16px; margin-bottom: 24px; }
        .header h1 { font-size: 20px; font-weight: 900; color: #0f172a; letter-spacing: -0.5px; }
        .header p { font-size: 11px; color: #64748b; margin-top: 2px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .info-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; }
        .info-label { font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
        .info-val { font-size: 13px; font-weight: 700; color: #0f172a; }
        .amount-box { background: #ecfdf5; border: 2px solid #a7f3d0; border-radius: 10px; padding: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .amount-val { font-size: 24px; font-weight: 900; color: #065f46; font-family: monospace; }
        .footer-note { font-size: 11px; color: #64748b; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 24px; line-height: 1.6; }
        .signatures { display: flex; justify-content: space-between; align-items: flex-end; padding-top: 20px; border-top: 1px solid #e2e8f0; }
        @media print {
            body { background: white; padding: 0; }
            .container { box-shadow: none; border: none; padding: 0; max-width: 100%; }
            .print-btn-bar { display: none; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="print-btn-bar">
        <a href="payments.php" class="btn btn-outline">&larr; Back to Payments</a>
        <button onclick="window.print()" class="btn btn-primary">🖨️ Print / Download PDF</button>
    </div>

    <div class="header">
        <div style="display: flex; align-items: center; gap: 14px;">
            <img src="../assets/images/ahmedabad_pg_logo.png" alt="Logo" style="height: 52px; width: auto; object-fit: contain;">
            <div>
                <h1>AHMEDABAD PG MANAGER</h1>
                <p>Official Rent Payment Remittance &amp; HRA Tax Exemption Receipt</p>
                <p style="margin-top: 4px;"><strong>Receipt Ref:</strong> <?= htmlspecialchars($receiptRef) ?> &bull; <strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($receipt['payment_date'])) ?></p>
            </div>
        </div>
        <div style="text-align: right;">
            <span style="background: #dcfce7; color: #15803d; padding: 4px 10px; border-radius: 6px; font-weight: 800; font-size: 11px; border: 1px solid #bbf7d0;">
                ✓ VERIFIED PAID
            </span>
            <div style="margin-top: 6px; font-size: 11px; color: #64748b;">Direct Living Manager Escrow</div>
        </div>
    </div>

    <!-- Tenant & Property Details -->
    <div class="grid-2">
        <div class="info-card">
            <div class="info-label">Tenant (Received From)</div>
            <div class="info-val"><?= htmlspecialchars($receipt['tenant_name']) ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Phone: <?= htmlspecialchars($receipt['tenant_phone'] ?: 'N/A') ?></div>
            <div style="font-size: 11px; color: #64748b;">Email: <?= htmlspecialchars($receipt['tenant_email']) ?></div>
            <div style="font-size: 11px; color: #2563eb; font-weight: 700; margin-top: 4px;">Verified Resident Tenant</div>
        </div>

        <div class="info-card">
            <div class="info-label">Living Accommodation Property</div>
            <div class="info-val"><?= htmlspecialchars($receipt['pg_name']) ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;"><?= htmlspecialchars($receipt['address']) ?>, <?= htmlspecialchars($receipt['area']) ?>, Ahmedabad</div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                <strong>Room <?= htmlspecialchars($receipt['room_number']) ?></strong> &bull; Bed Slot: <strong><?= htmlspecialchars($receipt['bed_number']) ?></strong> (<?= ucfirst(str_replace('_', ' ', htmlspecialchars($receipt['room_type']))) ?>)
            </div>
        </div>
    </div>

    <!-- Payment Transaction Meta -->
    <div class="grid-2">
        <div class="info-card">
            <div class="info-label">Transaction Reference</div>
            <div class="info-val" style="font-family: monospace; color: #2563eb;"><?= htmlspecialchars($receipt['transaction_id'] ?: 'TXN-DIRECT-' . $receipt['payment_id']) ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">Payment Mode: <strong style="text-transform: uppercase;"><?= htmlspecialchars($receipt['payment_method']) ?></strong></div>
        </div>

        <div class="info-card">
            <div class="info-label">PG Caretaker / Beneficiary</div>
            <div class="info-val"><?= htmlspecialchars($receipt['manager_name'] ?: 'PG Caretaker') ?></div>
            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">UPI: <strong style="font-family: monospace; color: #0284c7;"><?= htmlspecialchars($receipt['manager_upi_id'] ?: 'rajesh.swastik@icici') ?></strong></div>
        </div>
    </div>

    <!-- Amount Received Box -->
    <div class="amount-box">
        <div>
            <div style="font-size: 11px; font-weight: 700; color: #065f46; text-transform: uppercase;">Total Rent Settled:</div>
            <div class="amount-val">₹<?= number_format($receipt['amount'], 2) ?></div>
            <div style="font-size: 11px; color: #047857; font-style: italic; margin-top: 2px;">(<?= getAmountInWords((float)$receipt['amount']) ?>)</div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 11px; color: #065f46; font-weight: 700;">Status: Full Remittance Received</div>
            <div style="font-size: 10px; color: #047857;">Zero Brokerage &bull; Direct Living Property</div>
        </div>
    </div>

    <div class="footer-note">
        <strong>Statutory HRA Note:</strong> This electronic receipt is issued under Section 10(13A) of the Income Tax Act, 1961 for claiming House Rent Allowance (HRA) exemption. The premises occupied is purely residential with continuous access to water, Wi-Fi, electricity, and room maintenance.
    </div>

    <div class="signatures">
        <div>
            <div style="width: 90px; height: 46px; border: 1px dashed #cbd5e1; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 9px; color: #94a3b8; font-family: monospace; background: #f8fafc;">
                [SEAL AFFIXED]
            </div>
            <div style="font-size: 10px; color: #64748b; margin-top: 4px;">Ahmedabad Quality Board</div>
        </div>

        <div style="text-align: right;">
            <div style="font-family: Georgia, serif; font-style: italic; font-size: 16px; color: #1e3a8a; margin-bottom: 4px;">
                <?= htmlspecialchars($receipt['manager_name'] ?: 'Rajesh Swastik') ?>
            </div>
            <div style="border-top: 1px solid #94a3b8; padding-top: 2px; font-weight: 700; font-size: 11px; color: #0f172a;">
                Authorized PG Caretaker Signatory
            </div>
            <div style="font-size: 10px; color: #64748b;">Ahmedabad PG Management Network</div>
        </div>
    </div>
</div>

</body>
</html>
