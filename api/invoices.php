<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $user = require_auth();
    $orgId = (int) $user['organization_id'];
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE organization_id = ? ORDER BY issue_date DESC, id DESC');
    $stmt->execute([$orgId]);
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    $user = require_permission('manage_invoices');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();

    $customer = trim((string) ($input['customer_name'] ?? ''));
    $email = trim((string) ($input['customer_email'] ?? ''));
    $issueDate = (string) ($input['issue_date'] ?? date('Y-m-d'));
    $dueDate = (string) ($input['due_date'] ?? date('Y-m-d', strtotime('+14 days')));
    $subtotal = (float) ($input['subtotal'] ?? 0);
    $vatRate = (float) ($input['vat_rate'] ?? 16.0);
    $status = (string) ($input['status'] ?? 'Pending');
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($customer === '' || $subtotal <= 0) {
        json_error('Customer name and positive subtotal are required.');
    }

    $vatAmount = round($subtotal * ($vatRate / 100), 2);
    $total = round($subtotal + $vatAmount, 2);
    $invNum = 'INV-' . date('Y') . '-' . random_int(110, 999);

    $stmt = $pdo->prepare(
        'INSERT INTO invoices (organization_id, invoice_number, customer_name, customer_email, issue_date, due_date, subtotal, vat_rate, vat_amount, total_amount, status, notes, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$orgId, $invNum, $customer, $email, $issueDate, $dueDate, $subtotal, $vatRate, $vatAmount, $total, $status, $notes, (int) $user['id']]);
    $id = (int) $pdo->lastInsertId();
    log_activity($orgId, (int) $user['id'], 'Invoice Created', 'invoice', $id, "{$invNum} for {$customer} (" . format_kes($total) . ')');
    json_success(['id' => $id, 'invoice_number' => $invNum], 'Invoice created.', 201);
}

if ($method === 'PUT') {
    $user = require_permission('manage_invoices');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $id = (int) ($input['id'] ?? 0);
    $status = (string) ($input['status'] ?? 'Paid');

    if (!in_array($status, ['Paid', 'Pending', 'Overdue'], true)) {
        json_error('Invalid invoice status.');
    }

    $stmt = $pdo->prepare('UPDATE invoices SET status = ? WHERE id = ? AND organization_id = ?');
    $stmt->execute([$status, $id, $orgId]);
    log_activity($orgId, (int) $user['id'], 'Invoice Updated', 'invoice', $id, "Invoice status changed to {$status}");
    json_success([], 'Invoice status updated.');
}

if ($method === 'DELETE') {
    $user = require_permission('manage_invoices');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);

    $stmt = $pdo->prepare('DELETE FROM invoices WHERE id = ? AND organization_id = ?');
    $stmt->execute([$id, $orgId]);
    json_success([], 'Invoice deleted.');
}

json_error('Method not allowed.', 405);
