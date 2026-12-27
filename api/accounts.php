<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $user = require_auth();
    $orgId = (int) $user['organization_id'];
    $stmt = $pdo->prepare('SELECT * FROM accounts WHERE organization_id = ? AND is_active = 1 ORDER BY id ASC');
    $stmt->execute([$orgId]);
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    $user = require_permission('manage_accounts');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();

    $name = trim((string) ($input['name'] ?? ''));
    $type = (string) ($input['account_type'] ?? 'Bank');
    $number = trim((string) ($input['account_number'] ?? ''));
    $balance = (float) ($input['balance'] ?? 0);

    if ($name === '' || !in_array($type, ['M-Pesa', 'Bank', 'Cash', 'Card'], true)) {
        json_error('Account name and valid type are required.');
    }

    $stmt = $pdo->prepare('INSERT INTO accounts (organization_id, name, account_type, account_number, balance) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$orgId, $name, $type, $number, $balance]);
    $id = (int) $pdo->lastInsertId();
    log_activity($orgId, (int) $user['id'], 'Account Added', 'account', $id, "{$name} ({$type}) opened with " . format_kes($balance));
    json_success(['id' => $id], 'Account created.', 201);
}

json_error('Method not allowed.', 405);
