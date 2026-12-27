<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/PdfGenerator.php';

$user = require_permission('export_reports');
$orgId = (int) $user['organization_id'];
$pdo = db();

$format = strtolower((string) ($_GET['format'] ?? 'csv'));
$scope = strtolower((string) ($_GET['scope'] ?? 'transactions')); // transactions | income | expenses | pnl
$preset = (string) ($_GET['period'] ?? 'month');
[$startDate, $endDate, $periodLabel] = resolve_date_range($preset, $_GET['start_date'] ?? null, $_GET['end_date'] ?? null);

$where = ['t.organization_id = ?', 't.transaction_date BETWEEN ? AND ?'];
$params = [$orgId, $startDate, $endDate];

if ($scope === 'income') {
    $where[] = "t.transaction_type = 'Income'";
    $title = 'Income Report';
} elseif ($scope === 'expenses') {
    $where[] = "t.transaction_type = 'Expense'";
    $title = 'Expense Report';
} elseif ($scope === 'pnl') {
    $title = 'Profit & Loss Statement';
} else {
    $title = 'Transactions Ledger';
}

if ($scope === 'pnl') {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(c.name, 'Uncategorized') AS category, t.transaction_type,
                COALESCE(SUM(t.amount), 0) AS total
         FROM transactions t
         LEFT JOIN categories c ON c.id = t.category_id
         WHERE t.organization_id = ? AND t.status != 'Failed' AND t.transaction_date BETWEEN ? AND ?
           AND t.transaction_type IN ('Income', 'Expense')
         GROUP BY c.name, t.transaction_type
         ORDER BY t.transaction_type ASC, total DESC"
    );
    $stmt->execute([$orgId, $startDate, $endDate]);
    $pnlRows = $stmt->fetchAll();

    $totInc = 0.0;
    $totExp = 0.0;
    $rows = [];
    foreach ($pnlRows as $r) {
        $amt = (float) $r['total'];
        if ($r['transaction_type'] === 'Income') {
            $totInc += $amt;
        } else {
            $totExp += $amt;
        }
        $rows[] = [$r['category'], $r['transaction_type'], format_kes($amt)];
    }
    $net = $totInc - $totExp;
    $rows[] = ['NET OPERATING PROFIT', 'Summary', format_kes($net)];
    $headers = ['Line Item / Category', 'Type', 'Amount (KES)'];
    $summary = [
        'Gross Income'   => format_kes($totInc),
        'Total Expenses' => format_kes($totExp),
        'Net Profit'     => format_kes($net),
    ];
} else {
    $stmt = $pdo->prepare(
        "SELECT t.transaction_code, t.transaction_date, t.description, COALESCE(c.name, 'Transfer') AS category_name,
                t.transaction_type, t.payment_method, t.amount, t.status
         FROM transactions t
         LEFT JOIN categories c ON c.id = t.category_id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY t.transaction_date DESC, t.id DESC"
    );
    $stmt->execute($params);
    $txns = $stmt->fetchAll();

    $totInc = 0.0;
    $totExp = 0.0;
    $rows = [];
    foreach ($txns as $t) {
        if ($t['status'] !== 'Failed') {
            if ($t['transaction_type'] === 'Income') {
                $totInc += (float) $t['amount'];
            } elseif ($t['transaction_type'] === 'Expense') {
                $totExp += (float) $t['amount'];
            }
        }
        $rows[] = [
            $t['transaction_code'],
            $t['transaction_date'],
            $t['description'],
            $t['category_name'],
            $t['transaction_type'],
            $t['payment_method'],
            number_format((float) $t['amount'], 2, '.', ''),
            $t['status'],
        ];
    }
    $headers = ['Txn ID', 'Date', 'Description', 'Category', 'Type', 'Method', 'Amount (KES)', 'Status'];
    $summary = [
        'Period'         => $periodLabel,
        'Total Income'   => format_kes($totInc),
        'Total Expenses' => format_kes($totExp),
        'Net Flow'       => format_kes($totInc - $totExp),
    ];
}

$slug = 'aureum_' . $scope . '_' . date('Ymd_His');

if ($format === 'pdf') {
    PdfGenerator::outputReport($slug . '.pdf', $title, 'Period: ' . $periodLabel, $summary, $headers, $rows, $user['organization_name']);
}

if ($format === 'excel' || $format === 'xls') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $slug . '.xls"');
    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr><th colspan="' . count($headers) . '">' . e($user['organization_name'] . ' — ' . $title . ' (' . $periodLabel . ')') . '</th></tr><tr>';
    foreach ($headers as $h) {
        echo '<th>' . e((string) $h) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $cell) {
            echo '<td>' . e((string) $cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
    exit;
}

// Default: CSV with UTF-8 BOM
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $slug . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $headers);
foreach ($rows as $r) {
    fputcsv($out, $r);
}
fclose($out);
exit;
