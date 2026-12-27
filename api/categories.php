<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $user = require_auth();
    $orgId = (int) $user['organization_id'];
    $type = $_GET['type'] ?? '';

    if (in_array($type, ['Income', 'Expense'], true)) {
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE organization_id = ? AND type = ? ORDER BY name ASC');
        $stmt->execute([$orgId, $type]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE organization_id = ? ORDER BY type ASC, name ASC');
        $stmt->execute([$orgId]);
    }
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    $user = require_permission('manage_categories');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();

    $name = trim((string) ($input['name'] ?? ''));
    $type = (string) ($input['type'] ?? 'Expense');
    $color = (string) ($input['color'] ?? '#F4C430');

    if ($name === '' || !in_array($type, ['Income', 'Expense'], true)) {
        json_error('Category name and valid type (Income or Expense) are required.');
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO categories (organization_id, name, type, color, created_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$orgId, $name, $type, $color, (int) $user['id']]);
        $id = (int) $pdo->lastInsertId();
        log_activity($orgId, (int) $user['id'], 'Category Created', 'category', $id, "{$type} category '{$name}' added");
        json_success(['id' => $id], 'Category created.', 201);
    } catch (PDOException $e) {
        json_error('A category with this name and type already exists.', 409);
    }
}

if ($method === 'DELETE') {
    $user = require_permission('manage_categories');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);

    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ? AND organization_id = ?');
    $stmt->execute([$id, $orgId]);
    if ($stmt->rowCount() === 0) {
        json_error('Category not found.', 404);
    }
    log_activity($orgId, (int) $user['id'], 'Category Deleted', 'category', $id, 'Category removed');
    json_success([], 'Category deleted.');
}

json_error('Method not allowed.', 405);
