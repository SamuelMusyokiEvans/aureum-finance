<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper((string) $_POST['_method']);
}

$pdo = db();

if ($method === 'GET') {
    $user = require_permission('view_transactions');
    $orgId = (int) $user['organization_id'];

    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare(
            "SELECT t.*, c.name AS category_name, a.name AS account_name, ta.name AS transfer_to_account_name, u.full_name AS created_by_name
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id
             LEFT JOIN accounts a ON a.id = t.account_id
             LEFT JOIN accounts ta ON ta.id = t.transfer_to_account_id
             LEFT JOIN users u ON u.id = t.created_by
             WHERE t.id = ? AND t.organization_id = ?
             LIMIT 1"
        );
        $stmt->execute([(int) $_GET['id'], $orgId]);
        $txn = $stmt->fetch();
        if (!$txn) {
            json_error('Transaction not found.', 404);
        }
        json_success($txn);
    }

    $where = ['t.organization_id = ?'];
    $params = [$orgId];

    if (!empty($_GET['type']) && in_array($_GET['type'], ['Income', 'Expense', 'Transfer'], true)) {
        $where[] = 't.transaction_type = ?';
        $params[] = $_GET['type'];
    }
    if (!empty($_GET['category_id']) && is_numeric($_GET['category_id'])) {
        $where[] = 't.category_id = ?';
        $params[] = (int) $_GET['category_id'];
    }
    if (!empty($_GET['payment_method'])) {
        $where[] = 't.payment_method = ?';
        $params[] = $_GET['payment_method'];
    }
    if (!empty($_GET['start_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['start_date'])) {
        $where[] = 't.transaction_date >= ?';
        $params[] = $_GET['start_date'];
    }
    if (!empty($_GET['end_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['end_date'])) {
        $where[] = 't.transaction_date <= ?';
        $params[] = $_GET['end_date'];
    }
    if (!empty($_GET['recurring_only'])) {
        $where[] = 't.is_recurring = 1';
    }
    if (!empty($_GET['search'])) {
        $q = '%' . trim((string) $_GET['search']) . '%';
        $where[] = '(t.description LIKE ? OR t.transaction_code LIKE ? OR t.source_or_payee LIKE ? OR t.reference_number LIKE ?)';
        array_push($params, $q, $q, $q, $q);
    }

    $limit = min(500, max(10, (int) ($_GET['limit'] ?? 200)));
    $sql = "SELECT t.*, COALESCE(c.name, 'Transfer') AS category_name, a.name AS account_name,
                   ta.name AS transfer_to_account_name, u.full_name AS created_by_name
            FROM transactions t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN accounts a ON a.id = t.account_id
            LEFT JOIN accounts ta ON ta.id = t.transfer_to_account_id
            LEFT JOIN users u ON u.id = t.created_by
            WHERE " . implode(' AND ', $where) . "
            ORDER BY t.transaction_date DESC, t.id DESC
            LIMIT {$limit}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_success($stmt->fetchAll());
}

/**
 * Helper to apply or reverse an account balance delta when status != 'Failed'.
 */
function adjust_account_balances(PDO $pdo, int $orgId, array $txn, int $multiplier): void
{
    if (($txn['status'] ?? 'Completed') === 'Failed') {
        return;
    }
    $amount = (float) $txn['amount'] * $multiplier;
    $type = $txn['transaction_type'];
    $accId = (int) $txn['account_id'];

    if ($type === 'Income') {
        $pdo->prepare('UPDATE accounts SET balance = balance + ? WHERE id = ? AND organization_id = ?')
            ->execute([$amount, $accId, $orgId]);
    } elseif ($type === 'Expense') {
        $pdo->prepare('UPDATE accounts SET balance = balance - ? WHERE id = ? AND organization_id = ?')
            ->execute([$amount, $accId, $orgId]);
    } elseif ($type === 'Transfer' && !empty($txn['transfer_to_account_id'])) {
        $toId = (int) $txn['transfer_to_account_id'];
        $pdo->prepare('UPDATE accounts SET balance = balance - ? WHERE id = ? AND organization_id = ?')
            ->execute([$amount, $accId, $orgId]);
        $pdo->prepare('UPDATE accounts SET balance = balance + ? WHERE id = ? AND organization_id = ?')
            ->execute([$amount, $toId, $orgId]);
    }
}

if ($method === 'POST') {
    $user = require_permission('create_transaction');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = !empty($_POST) ? $_POST : get_json_input();

    $type = (string) ($input['transaction_type'] ?? 'Expense');
    $description = trim((string) ($input['description'] ?? ''));
    $sourcePayee = trim((string) ($input['source_or_payee'] ?? ''));
    $amount = (float) ($input['amount'] ?? 0);
    $date = (string) ($input['transaction_date'] ?? date('Y-m-d'));
    $accountId = (int) ($input['account_id'] ?? 0);
    $toAccountId = !empty($input['transfer_to_account_id']) ? (int) $input['transfer_to_account_id'] : null;
    $categoryId = !empty($input['category_id']) ? (int) $input['category_id'] : null;
    $paymentMethod = (string) ($input['payment_method'] ?? 'M-Pesa');
    $reference = trim((string) ($input['reference_number'] ?? ''));
    $status = (string) ($input['status'] ?? 'Completed');
    $isRecurring = !empty($input['is_recurring']) ? 1 : 0;
    $frequency = $isRecurring ? (string) ($input['recurring_frequency'] ?? 'Monthly') : 'None';
    $notes = trim((string) ($input['notes'] ?? ''));

    if (!in_array($type, ['Income', 'Expense', 'Transfer'], true)) {
        json_error('Invalid transaction type.');
    }
    if ($description === '' || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_error('Description, valid date, and positive amount are required.');
    }
    if ($type === 'Transfer' && (!$toAccountId || $toAccountId === $accountId)) {
        json_error('Please select two different accounts for a transfer.');
    }

    // Verify account belongs to org
    $chkAcc = $pdo->prepare('SELECT id FROM accounts WHERE id = ? AND organization_id = ?');
    $chkAcc->execute([$accountId, $orgId]);
    if (!$chkAcc->fetch()) {
        json_error('Invalid source account.');
    }

    $receiptPath = null;
    if (!empty($_FILES['receipt'])) {
        try {
            $receiptPath = handle_receipt_upload($_FILES['receipt']);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 422);
        }
    }

    $code = 'TXN-' . random_int(10000, 99999);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO transactions
             (organization_id, transaction_code, account_id, transfer_to_account_id, category_id, transaction_type,
              description, source_or_payee, amount, transaction_date, payment_method, reference_number, status,
              is_recurring, recurring_frequency, receipt_path, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orgId, $code, $accountId, $toAccountId, $categoryId, $type,
            $description, $sourcePayee, $amount, $date, $paymentMethod, $reference, $status,
            $isRecurring, $frequency, $receiptPath, $notes, (int) $user['id'],
        ]);
        $txnId = (int) $pdo->lastInsertId();

        adjust_account_balances($pdo, $orgId, [
            'transaction_type'       => $type,
            'account_id'             => $accountId,
            'transfer_to_account_id' => $toAccountId,
            'amount'                 => $amount,
            'status'                 => $status,
        ], 1);

        log_activity($orgId, (int) $user['id'], "{$type} Recorded", 'transaction', $txnId, "{$code}: {$description} (" . format_kes($amount) . ')');
        $pdo->commit();
        json_success(['id' => $txnId, 'transaction_code' => $code], 'Transaction recorded successfully.', 201);
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Failed to record transaction: ' . $e->getMessage(), 500);
    }
}

if ($method === 'PUT') {
    $user = require_permission('edit_transaction');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = !empty($_POST) ? $_POST : get_json_input();
    $id = (int) ($input['id'] ?? 0);

    $stmtOld = $pdo->prepare('SELECT * FROM transactions WHERE id = ? AND organization_id = ? LIMIT 1');
    $stmtOld->execute([$id, $orgId]);
    $old = $stmtOld->fetch();
    if (!$old) {
        json_error('Transaction not found.', 404);
    }

    $type = (string) ($input['transaction_type'] ?? $old['transaction_type']);
    $description = trim((string) ($input['description'] ?? $old['description']));
    $sourcePayee = trim((string) ($input['source_or_payee'] ?? (string) $old['source_or_payee']));
    $amount = (float) ($input['amount'] ?? $old['amount']);
    $date = (string) ($input['transaction_date'] ?? $old['transaction_date']);
    $accountId = (int) ($input['account_id'] ?? $old['account_id']);
    $toAccountId = !empty($input['transfer_to_account_id']) ? (int) $input['transfer_to_account_id'] : null;
    $categoryId = !empty($input['category_id']) ? (int) $input['category_id'] : null;
    $paymentMethod = (string) ($input['payment_method'] ?? $old['payment_method']);
    $reference = trim((string) ($input['reference_number'] ?? (string) $old['reference_number']));
    $status = (string) ($input['status'] ?? $old['status']);
    $isRecurring = isset($input['is_recurring']) ? (!empty($input['is_recurring']) ? 1 : 0) : (int) $old['is_recurring'];
    $frequency = $isRecurring ? (string) ($input['recurring_frequency'] ?? $old['recurring_frequency']) : 'None';
    $notes = trim((string) ($input['notes'] ?? (string) $old['notes']));

    if ($description === '' || $amount <= 0) {
        json_error('Description and positive amount are required.');
    }

    $receiptPath = $old['receipt_path'];
    if (!empty($_FILES['receipt']) && ($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $receiptPath = handle_receipt_upload($_FILES['receipt']);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 422);
        }
    }

    $pdo->beginTransaction();
    try {
        // Reverse old impact
        adjust_account_balances($pdo, $orgId, $old, -1);

        $pdo->prepare(
            'UPDATE transactions
             SET account_id = ?, transfer_to_account_id = ?, category_id = ?, transaction_type = ?,
                 description = ?, source_or_payee = ?, amount = ?, transaction_date = ?, payment_method = ?,
                 reference_number = ?, status = ?, is_recurring = ?, recurring_frequency = ?, receipt_path = ?, notes = ?
             WHERE id = ? AND organization_id = ?'
        )->execute([
            $accountId, $toAccountId, $categoryId, $type,
            $description, $sourcePayee, $amount, $date, $paymentMethod,
            $reference, $status, $isRecurring, $frequency, $receiptPath, $notes,
            $id, $orgId,
        ]);

        // Apply new impact
        adjust_account_balances($pdo, $orgId, [
            'transaction_type'       => $type,
            'account_id'             => $accountId,
            'transfer_to_account_id' => $toAccountId,
            'amount'                 => $amount,
            'status'                 => $status,
        ], 1);

        log_activity($orgId, (int) $user['id'], 'Transaction Updated', 'transaction', $id, $old['transaction_code'] . ' updated (' . format_kes($amount) . ')');
        $pdo->commit();
        json_success(['id' => $id], 'Transaction updated successfully.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Failed to update transaction.', 500);
    }
}

if ($method === 'DELETE') {
    $user = require_permission('delete_transaction');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);

    $stmtOld = $pdo->prepare('SELECT * FROM transactions WHERE id = ? AND organization_id = ? LIMIT 1');
    $stmtOld->execute([$id, $orgId]);
    $old = $stmtOld->fetch();
    if (!$old) {
        json_error('Transaction not found.', 404);
    }

    $pdo->beginTransaction();
    try {
        adjust_account_balances($pdo, $orgId, $old, -1);
        $pdo->prepare('DELETE FROM transactions WHERE id = ? AND organization_id = ?')->execute([$id, $orgId]);
        if (!empty($old['receipt_path'])) {
            $file = UPLOAD_RECEIPT_DIR . DIRECTORY_SEPARATOR . basename($old['receipt_path']);
            if (is_file($file)) {
                @unlink($file);
            }
        }
        log_activity($orgId, (int) $user['id'], 'Transaction Deleted', 'transaction', $id, $old['transaction_code'] . ' deleted (' . format_kes($old['amount']) . ')');
        $pdo->commit();
        json_success([], 'Transaction deleted.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_error('Failed to delete transaction.', 500);
    }
}

json_error('Method not allowed.', 405);
