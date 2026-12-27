<?php
declare(strict_types=1);

define('APP_NAME', 'Aureum Finance');
define('APP_SUBTITLE', 'KES FinTech');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_RECEIPT_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'receipts');
define('MAX_RECEIPT_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Compute base URL path dynamically so app works in XAMPP subdirectory or document root.
 */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', BASE_PATH);

        if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
            $base = substr($appRoot, strlen($docRoot));
        } else {
            // Fallback for PHP built-in server or aliases
            $dir = str_replace('\\', '/', dirname($scriptName));
            $base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
            // Strip /api or /auth if called from subfolder
            $base = preg_replace('#/(api|auth)$#', '', $base);
        }
        $base = rtrim((string) $base, '/');
    }
    if ($path === '') {
        return $base === '' ? '/' : $base;
    }
    return $base . '/' . ltrim($path, '/');
}
