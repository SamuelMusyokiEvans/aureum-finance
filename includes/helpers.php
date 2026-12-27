<?php
declare(strict_types=1);

function json_success(mixed $data = [], string $message = 'OK', int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400, array $errors = []): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => $message,
        'errors'  => $errors,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function format_kes(float|int|string $amount, bool $withPrefix = true): string
{
    $num = (float) $amount;
    $formatted = number_format(abs($num), 2, '.', ',');
    $sign = $num < 0 ? '-' : '';
    return $withPrefix ? ($sign . 'KES ' . $formatted) : ($sign . $formatted);
}

/**
 * Resolve dashboard/report date filter presets into [startDate, endDate, label].
 */
function resolve_date_range(string $preset = 'month', ?string $customStart = null, ?string $customEnd = null): array
{
    $today = date('Y-m-d');
    switch ($preset) {
        case 'today':
            return [$today, $today, 'Today (' . date('d M Y') . ')'];
        case 'week':
            $start = date('Y-m-d', strtotime('monday this week'));
            $end = date('Y-m-d', strtotime('sunday this week'));
            return [$start, $end, 'This Week'];
        case 'year':
            $start = date('Y-01-01');
            $end = date('Y-12-31');
            return [$start, $end, 'FY ' . date('Y')];
        case 'custom':
            $s = ($customStart && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customStart)) ? $customStart : date('Y-m-01');
            $e = ($customEnd && preg_match('/^\d{4}-\d{2}-\d{2}$/', $customEnd)) ? $customEnd : date('Y-m-t');
            if ($s > $e) {
                [$s, $e] = [$e, $s];
            }
            return [$s, $e, date('d M Y', strtotime($s)) . ' – ' . date('d M Y', strtotime($e))];
        case 'month':
        default:
            $start = date('Y-m-01');
            $end = date('Y-m-t');
            return [$start, $end, date('M Y')];
    }
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}
