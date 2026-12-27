<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_permission('view_dashboard');
$orgId = (int) $user['organization_id'];
$pdo = db();

$preset = (string) ($_GET['period'] ?? 'month');
$customStart = $_GET['start_date'] ?? null;
$customEnd = $_GET['end_date'] ?? null;
[$startDate, $endDate, $periodLabel] = resolve_date_range($preset, $customStart, $customEnd);

// 1. Total Balance across active accounts
$stmtBal = $pdo->prepare('SELECT COALESCE(SUM(balance), 0) FROM accounts WHERE organization_id = ? AND is_active = 1');
$stmtBal->execute([$orgId]);
$totalBalance = (float) $stmtBal->fetchColumn();

// 2. Period Income & Expenses
$stmtPeriod = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN transaction_type = 'Income' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS total_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'Expense' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS total_expenses
     FROM transactions
     WHERE organization_id = ? AND transaction_date BETWEEN ? AND ?"
);
$stmtPeriod->execute([$orgId, $startDate, $endDate]);
$periodTotals = $stmtPeriod->fetch();
$totalIncome = (float) $periodTotals['total_income'];
$totalExpenses = (float) $periodTotals['total_expenses'];
$netProfit = $totalIncome - $totalExpenses;
$marginPct = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0.0;

// 3. Current Calendar Month Income & Expenses
$curMonthStart = date('Y-m-01');
$curMonthEnd = date('Y-m-t');
$stmtMonth = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN transaction_type = 'Income' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS monthly_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'Expense' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS monthly_expenses
     FROM transactions
     WHERE organization_id = ? AND transaction_date BETWEEN ? AND ?"
);
$stmtMonth->execute([$orgId, $curMonthStart, $curMonthEnd]);
$monthTotals = $stmtMonth->fetch();

// 4. Outstanding Payments (Pending + Overdue invoices)
$stmtOut = $pdo->prepare(
    "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total
     FROM invoices
     WHERE organization_id = ? AND status IN ('Pending', 'Overdue')"
);
$stmtOut->execute([$orgId]);
$outstanding = $stmtOut->fetch();

// 5. 6-month trajectory (Income vs Expenses & Cash Flow)
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-{$i} months", strtotime(date('Y-m-01'))));
    $months[$ym] = [
        'label'   => date('M', strtotime($ym . '-01')),
        'income'  => 0.0,
        'expense' => 0.0,
        'net'     => 0.0,
    ];
}
$sixMonthsAgo = array_key_first($months) . '-01';
$stmtSeries = $pdo->prepare(
    "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
            COALESCE(SUM(CASE WHEN transaction_type = 'Income' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS inc,
            COALESCE(SUM(CASE WHEN transaction_type = 'Expense' AND status != 'Failed' THEN amount ELSE 0 END), 0) AS exp
     FROM transactions
     WHERE organization_id = ? AND transaction_date >= ?
     GROUP BY ym
     ORDER BY ym ASC"
);
$stmtSeries->execute([$orgId, $sixMonthsAgo]);
foreach ($stmtSeries->fetchAll() as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['income'] = (float) $row['inc'];
        $months[$row['ym']]['expense'] = (float) $row['exp'];
        $months[$row['ym']]['net'] = (float) $row['inc'] - (float) $row['exp'];
    }
}

// 6. Expense Distribution (selected period)
$stmtExpDist = $pdo->prepare(
    "SELECT COALESCE(c.name, 'Uncategorized') AS name, COALESCE(c.color, '#5D5F5B') AS color,
            COALESCE(SUM(t.amount), 0) AS total
     FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     WHERE t.organization_id = ? AND t.transaction_type = 'Expense' AND t.status != 'Failed'
       AND t.transaction_date BETWEEN ? AND ?
     GROUP BY c.id, c.name, c.color
     ORDER BY total DESC"
);
$stmtExpDist->execute([$orgId, $startDate, $endDate]);
$expDist = $stmtExpDist->fetchAll();

// 7. Income Sources Breakdown (selected period)
$stmtIncSrc = $pdo->prepare(
    "SELECT COALESCE(c.name, 'Other Income') AS name, COALESCE(c.color, '#F4C430') AS color,
            COALESCE(SUM(t.amount), 0) AS total
     FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     WHERE t.organization_id = ? AND t.transaction_type = 'Income' AND t.status != 'Failed'
       AND t.transaction_date BETWEEN ? AND ?
     GROUP BY c.id, c.name, c.color
     ORDER BY total DESC"
);
$stmtIncSrc->execute([$orgId, $startDate, $endDate]);
$incSources = $stmtIncSrc->fetchAll();

// 8. Budget Utilization for current month
$curYm = date('Y-m');
$stmtBudgets = $pdo->prepare(
    "SELECT b.id, b.amount AS budget_amount, b.alert_threshold, c.name AS category_name,
            COALESCE(SUM(t.amount), 0) AS actual_spent
     FROM budgets b
     INNER JOIN categories c ON c.id = b.category_id
     LEFT JOIN transactions t ON t.category_id = b.category_id
          AND t.organization_id = b.organization_id
          AND t.transaction_type = 'Expense'
          AND t.status != 'Failed'
          AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month_year
     WHERE b.organization_id = ? AND b.month_year = ?
     GROUP BY b.id, b.amount, b.alert_threshold, c.name
     ORDER BY (COALESCE(SUM(t.amount), 0) / NULLIF(b.amount, 0)) DESC"
);
$stmtBudgets->execute([$orgId, $curYm]);
$budgets = array_map(static function (array $b): array {
    $limit = (float) $b['budget_amount'];
    $spent = (float) $b['actual_spent'];
    $remaining = $limit - $spent;
    $pct = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
    return [
        'id'              => (int) $b['id'],
        'category_name'   => $b['category_name'],
        'budget_amount'   => $limit,
        'actual_spent'    => $spent,
        'remaining'       => $remaining,
        'utilization_pct' => $pct,
        'alert_threshold' => (int) $b['alert_threshold'],
    ];
}, $stmtBudgets->fetchAll());

// 9. Recent Transactions
$stmtRecent = $pdo->prepare(
    "SELECT t.id, t.transaction_code, t.transaction_type, t.description, t.amount, t.transaction_date,
            t.payment_method, t.status, COALESCE(c.name, 'Transfer') AS category_name, a.name AS account_name
     FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     LEFT JOIN accounts a ON a.id = t.account_id
     WHERE t.organization_id = ?
     ORDER BY t.transaction_date DESC, t.id DESC
     LIMIT 6"
);
$stmtRecent->execute([$orgId]);
$recentTxns = $stmtRecent->fetchAll();

// 10. Recent Financial Activities
$stmtLogs = $pdo->prepare(
    "SELECT l.id, l.action, l.entity_type, l.details, l.created_at, COALESCE(u.full_name, 'System') AS actor
     FROM activity_logs l
     LEFT JOIN users u ON u.id = l.user_id
     WHERE l.organization_id = ?
     ORDER BY l.created_at DESC, l.id DESC
     LIMIT 6"
);
$stmtLogs->execute([$orgId]);
$recentActivities = $stmtLogs->fetchAll();

json_success([
    'period' => [
        'preset'     => $preset,
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'label'      => $periodLabel,
    ],
    'kpis' => [
        'total_balance'        => $totalBalance,
        'total_income'         => $totalIncome,
        'total_expenses'       => $totalExpenses,
        'net_profit'           => $netProfit,
        'margin_pct'           => $marginPct,
        'monthly_income'       => (float) $monthTotals['monthly_income'],
        'monthly_expenses'     => (float) $monthTotals['monthly_expenses'],
        'outstanding_amount'   => (float) $outstanding['total'],
        'outstanding_invoices' => (int) $outstanding['cnt'],
    ],
    'charts' => [
        'trajectory'           => array_values($months),
        'expense_distribution' => $expDist,
        'income_sources'       => $incSources,
    ],
    'budgets'             => $budgets,
    'recent_transactions' => $recentTxns,
    'recent_activities'   => $recentActivities,
]);
