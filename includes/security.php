<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token = null): void
{
    $provided = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($provided) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $provided)) {
        if (is_api_request()) {
            json_error('Invalid or missing CSRF token. Please refresh the page.', 403);
        }
        http_response_code(403);
        exit('Invalid or missing CSRF token.');
    }
}

function is_api_request(): bool
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($uri, '/api/') || str_contains($accept, 'application/json');
}

/**
 * Validate and store an uploaded receipt file securely outside direct execution.
 * Returns relative filename or null if no file uploaded.
 */
function handle_receipt_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Receipt upload failed with error code ' . $file['error']);
    }
    if (($file['size'] ?? 0) > MAX_RECEIPT_SIZE) {
        throw new RuntimeException('Receipt file exceeds maximum size of 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Invalid receipt file type. Only JPG, PNG, and PDF are allowed.');
    }

    if (!is_dir(UPLOAD_RECEIPT_DIR)) {
        mkdir(UPLOAD_RECEIPT_DIR, 0755, true);
    }

    $filename = 'rcpt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = UPLOAD_RECEIPT_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to save uploaded receipt.');
    }

    return $filename;
}

function log_activity(int $orgId, ?int $userId, string $action, string $entityType, ?int $entityId, string $details): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (organization_id, user_id, action, entity_type, entity_id, details)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orgId, $userId, $action, $entityType, $entityId, mb_substr($details, 0, 255)]);
    } catch (Throwable $e) {
        // Non-fatal logging failure
    }
}
