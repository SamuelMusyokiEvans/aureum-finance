<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_permission('view_transactions');
$orgId = (int) $user['organization_id'];
$txnId = (int) ($_GET['txn_id'] ?? 0);

$stmt = db()->prepare('SELECT receipt_path FROM transactions WHERE id = ? AND organization_id = ? LIMIT 1');
$stmt->execute([$txnId, $orgId]);
$receipt = $stmt->fetchColumn();

if (!$receipt) {
    http_response_code(404);
    exit('Receipt not found.');
}

$filename = basename((string) $receipt);
$path = UPLOAD_RECEIPT_DIR . DIRECTORY_SEPARATOR . $filename;
if (!is_file($path)) {
    http_response_code(404);
    exit('Receipt file missing.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
