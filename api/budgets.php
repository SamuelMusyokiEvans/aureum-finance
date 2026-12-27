<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $user = require_permission('view_dashboard');
    $orgId = (int) $user['organization_id'];
    $monthYear = (string) ($_GET['month_year'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
        $monthYear = date('Y-m');
    }

    $stmt = $pdo->prepare(
        "SELECT b.id, b.category_id, b.month_year, b.amount AS budget_amount, b.alert_threshold, b.notes,
                c.name AS category_name, c.color,
                COALESCE(SUM(t.amount), 0) AS actual_spent
         FROM budgets b
         INNER JOIN categories c ON c.id = b.category_id
         LEFT JOIN transactions t ON t.category_id = b.category_id
              AND t.organization_id = b.organization_id
              AND t.transaction_type = 'Expense'
              AND t.status != 'Failed'
              AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month_year
         WHERE b.organization_id = ? AND b.month_year = ?
         GROUP BY b.id, b.category_id, b.month_year, b.amount, b.alert_threshold, b.notes, c.name, c.color
         ORDER BY c.name ASC"
    );
    $stmt->execute([$orgId, $monthYear]);
    $rows = array_map(static function (array $b): array {
        $limit = (float) $b['budget_amount'];
        $spent = (float) $b['actual_spent'];
        $remaining = $limit - $spent;
        $pct = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
        return [
            'id'              => (int) $b['id'],
            'category_id'     => (int) $b['category_id'],
            'category_name'   => $b['category_name'],
            'color'           => $b['color'],
            'month_year'      => $b['month_year'],
            'budget_amount'   => $limit,
            'actual_spent'    => $spent,
            'remaining'       => $remaining,
            'utilization_pct' => $pct,
            'alert_threshold' => (int) $b['alert_threshold'],
            'notes'           => $b['notes'],
        ];
    }, $stmt->fetchAll());

    json_success($rows);
}

if ($method === 'POST') {
    $user = require_permission('manage_budgets');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();

    $categoryId = (int) ($input['category_id'] ?? 0);
    $monthYear = (string) ($input['month_year'] ?? date('Y-m'));
    $amount = (float) ($input['amount'] ?? 0);
    $threshold = min(100, max(10, (int) ($input['alert_threshold'] ?? 80)));
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($categoryId <= 0 || $amount <= 0 || !preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
        json_error('Category, month, and positive budget amount are required.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO budgets (organization_id, category_id, month_year, amount, alert_threshold, notes, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE amount = VALUES(amount), alert_threshold = VALUES(alert_threshold), notes = VALUES(notes)'
    );
    $stmt->execute([$orgId, $categoryId, $monthYear, $amount, $threshold, $notes, (int) $user['id']]);
    $id = (int) $pdo->lastInsertId();
    log_activity($orgId, (int) $user['id'], 'Budget Saved', 'budget', $id, "Budget set to " . format_kes($amount) . " for {$monthYear}");
    json_success(['id' => $id], 'Budget saved successfully.', 201);
}

if ($method === 'PUT') {
    $user = require_permission('manage_budgets');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();

    $id = (int) ($input['id'] ?? 0);
    $amount = (float) ($input['amount'] ?? 0);
    $threshold = min(100, max(10, (int) ($input['alert_threshold'] ?? 80)));
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($id <= 0 || $amount <= 0) {
        json_error('Budget ID and positive amount are required.');
    }

    $stmt = $pdo->prepare('UPDATE budgets SET amount = ?, alert_threshold = ?, notes = ? WHERE id = ? AND organization_id = ?');
    $stmt->execute([$amount, $threshold, $notes, $id, $orgId]);
    log_activity($orgId, (int) $user['id'], 'Budget Updated', 'budget', $id, 'Budget updated to ' . format_kes($amount));
    json_success([], 'Budget updated successfully.');
}

if ($method === 'DELETE') {
    $user = require_permission('delete_budget');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);

    $stmt = $pdo->prepare('DELETE FROM budgets WHERE id = ? AND organization_id = ?');
    $stmt->execute([$id, $orgId]);
    if ($stmt->rowCount() === 0) {
        json_error('Budget not found.', 404);
    }
    log_activity($orgId, (int) $user['id'], 'Budget Deleted', 'budget', $id, 'Budget allocation removed');
    json_success([], 'Budget deleted.');
}

json_error('Method not allowed.', 405);
