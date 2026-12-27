<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$pdo = db();

if ($method === 'GET') {
    $user = require_permission('manage_users');
    $orgId = (int) $user['organization_id'];
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, avatar_initials, is_active, last_login_at, created_at
         FROM users WHERE organization_id = ? ORDER BY id ASC'
    );
    $stmt->execute([$orgId]);
    json_success($stmt->fetchAll());
}

if ($method === 'POST') {
    $user = require_auth();
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $action = (string) ($input['action'] ?? '');

    if ($action === 'update_profile') {
        $fullName = trim((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            json_error('Full name is required.');
        }
        $initials = make_initials($fullName);
        $pdo->prepare('UPDATE users SET full_name = ?, avatar_initials = ? WHERE id = ? AND organization_id = ?')
            ->execute([$fullName, $initials, (int) $user['id'], $orgId]);

        if (has_permission('manage_organization') && !empty($input['organization_name'])) {
            $orgName = trim((string) $input['organization_name']);
            $kraPin = trim((string) ($input['kra_pin'] ?? ''));
            $pdo->prepare('UPDATE organizations SET name = ?, kra_pin = ? WHERE id = ?')
                ->execute([$orgName, $kraPin, $orgId]);
        }
        log_activity($orgId, (int) $user['id'], 'Profile Updated', 'user', (int) $user['id'], 'Updated profile preferences');
        json_success([], 'Profile updated successfully.');
    }

    if ($action === 'change_password') {
        $current = (string) ($input['current_password'] ?? '');
        $newPass = (string) ($input['new_password'] ?? '');
        $confirm = (string) ($input['confirm_password'] ?? '');

        if (strlen($newPass) < 8 || $newPass !== $confirm) {
            json_error('New password must be at least 8 characters and match confirmation.');
        }
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $hash = (string) $stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            json_error('Current password is incorrect.', 422);
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPass, PASSWORD_BCRYPT), (int) $user['id']]);
        log_activity($orgId, (int) $user['id'], 'Password Changed', 'user', (int) $user['id'], 'Changed account password');
        json_success([], 'Password changed successfully.');
    }

    if ($action === 'create_user') {
        require_permission('manage_users');
        $fullName = trim((string) ($input['full_name'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $role = (string) ($input['role'] ?? 'Regular User');
        $password = (string) ($input['password'] ?? '');

        $validRoles = ['Super Admin', 'Administrator', 'Finance Manager', 'Accountant', 'Regular User'];
        if (!in_array($role, $validRoles, true)) {
            json_error('Invalid role.');
        }
        if ($role === 'Super Admin' && $user['role'] !== 'Super Admin') {
            json_error('Only a Super Admin can assign the Super Admin role.', 403);
        }
        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            json_error('Valid name, email, and password (min 8 chars) are required.');
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (organization_id, full_name, email, password_hash, role, avatar_initials, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([$orgId, $fullName, $email, password_hash($password, PASSWORD_BCRYPT), $role, make_initials($fullName)]);
            $newId = (int) $pdo->lastInsertId();
            log_activity($orgId, (int) $user['id'], 'User Created', 'user', $newId, "Added {$fullName} as {$role}");
            json_success(['id' => $newId], 'User created successfully.', 201);
        } catch (PDOException $e) {
            json_error('A user with that email already exists.', 409);
        }
    }

    json_error('Unknown action.');
}

if ($method === 'PUT') {
    $user = require_permission('manage_users');
    verify_csrf();
    $orgId = (int) $user['organization_id'];
    $input = get_json_input();
    $targetId = (int) ($input['id'] ?? 0);
    $role = (string) ($input['role'] ?? '');
    $isActive = isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1;

    if ($targetId === (int) $user['id'] && $isActive === 0) {
        json_error('You cannot deactivate your own account.');
    }
    if ($role === 'Super Admin' && $user['role'] !== 'Super Admin') {
        json_error('Only a Super Admin can assign the Super Admin role.', 403);
    }

    $pdo->prepare('UPDATE users SET role = ?, is_active = ? WHERE id = ? AND organization_id = ?')
        ->execute([$role, $isActive, $targetId, $orgId]);
    log_activity($orgId, (int) $user['id'], 'User Updated', 'user', $targetId, "Updated role to {$role}");
    json_success([], 'User updated.');
}

json_error('Method not allowed.', 405);
