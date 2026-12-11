<?php

namespace App\Core;

/**
 * Global Application Helpers
 */
class Helpers
{
    private static ?array $config = null;

    /**
     * Detect execution environment: 'offline' (XAMPP/localhost) vs 'online' (live server).
     */
    public static function appEnv(): string
    {
        $envVar = strtolower(trim((string) getenv('APP_ENV')));
        if (in_array($envVar, ['online', 'production', 'prod'], true)) {
            return 'online';
        }
        if (in_array($envVar, ['offline', 'local', 'xampp', 'dev'], true)) {
            return 'offline';
        }
        if (PHP_SAPI !== 'cli') {
            $hostHeader = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
            $host = explode(':', $hostHeader)[0];
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return 'online';
            }
        }
        return 'offline';
    }

    public static function isOnline(): bool
    {
        return self::appEnv() === 'online';
    }

    /**
     * Demo helpers/quick-fills are allowed ONLY in offline/local mode.
     */
    public static function isDemoMode(): bool
    {
        if (self::isOnline()) {
            return false;
        }
        return (bool) self::config('app.demo_mode', true);
    }

    public static function resetConfigCache(): void
    {
        self::$config = null;
    }

    public static function config(?string $key = null, mixed $default = null): mixed
    {
        if (self::$config === null) {
            $env = self::appEnv();
            $baseDir = dirname(__DIR__, 2) . '/config';
            $candidates = [
                "{$baseDir}/config.{$env}.php",
                "{$baseDir}/config.php",
                "{$baseDir}/config.{$env}.example.php",
                "{$baseDir}/config.example.php",
            ];
            $cfgPath = end($candidates);
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    $cfgPath = $candidate;
                    break;
                }
            }
            self::$config = require $cfgPath;
        }
        if ($key === null) {
            return self::$config;
        }
        $segments = explode('.', $key);
        $value = self::$config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    /**
     * Escape output for HTML safety (XSS prevention).
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Prevent spreadsheet CSV formula injection on exported cells.
     */
    public static function csvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }
        $trimmed = trim($str);
        if (!is_numeric($trimmed) && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Build an application URL relative to base path.
     */
    public static function url(string $path = '/'): string
    {
        $base = rtrim(self::basePath(), '/');
        $path = '/' . ltrim($path, '/');
        return $base . $path;
    }

    /**
     * Build a full absolute URL (for emails and QR codes), proxy-HTTPS aware.
     */
    public static function fullUrl(string $path = '/'): string
    {
        $appUrl = rtrim((string) self::config('app.url', ''), '/');
        if ($appUrl === '' && PHP_SAPI !== 'cli') {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
            $scheme = $https ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $appUrl = $scheme . '://' . $host . rtrim(self::basePath(), '/');
        }
        if ($appUrl === '') {
            $appUrl = 'http://localhost/RepairTrack/public';
        }
        return $appUrl . '/' . ltrim($path, '/');
    }

    /**
     * Detect web base path automatically (works under /RepairTrack/public or virtual host root).
     */
    public static function basePath(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = str_replace('\\', '/', dirname($scriptName));
        return $dir === '/' ? '' : rtrim($dir, '/');
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function getFlashes(): array
    {
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flashes;
    }

    public static function formatPeso(float|int|string|null $amount): string
    {
        $symbol = self::config('app.currency_symbol', '₱');
        return $symbol . number_format((float) ($amount ?? 0), 2);
    }

    public static function formatDateTime(?string $datetime): string
    {
        if (empty($datetime)) {
            return '—';
        }
        $ts = strtotime($datetime);
        return $ts ? date('M d, Y h:i A', $ts) : '—';
    }

    public static function formatDate(?string $date): string
    {
        if (empty($date)) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date('M d, Y', $ts) : '—';
    }

    /**
     * Elapsed whole days since a given timestamp (minimum 0).
     */
    public static function daysWaiting(?string $datetime): int
    {
        if (empty($datetime)) {
            return 0;
        }
        $ts = strtotime($datetime);
        if (!$ts || $ts >= time()) {
            return 0;
        }
        return (int) floor((time() - $ts) / 86400);
    }

    /**
     * Non-destructive unclaimed-device aging indicator for uncollected pickup/return stages.
     *
     * @return ?array{days: int, level: 'warning'|'danger', label: string, title: string}
     */
    public static function agingBadge(string $status, ?string $datetime): ?array
    {
        $unclaimedStages = [
            'Ready for Pickup',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
        ];
        if (!in_array($status, $unclaimedStages, true)) {
            return null;
        }
        $days = self::daysWaiting($datetime);
        if ($days >= 30) {
            return [
                'days'  => $days,
                'level' => 'danger',
                'label' => $days . 'd+ Policy',
                'title' => "Unclaimed for {$days} days (exceeds 30-day storage policy)",
            ];
        }
        if ($days >= 14) {
            return [
                'days'  => $days,
                'level' => 'warning',
                'label' => $days . 'd Waiting',
                'title' => "Awaiting customer collection for {$days} days",
            ];
        }
        return null;
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    /**
     * All valid ticket statuses in workflow order.
     */
    public static function allStatuses(): array
    {
        return [
            'Received',
            'Diagnosing',
            'Awaiting Admin Validation',
            'Awaiting Customer Approval',
            'In Repair',
            'Waiting for Parts',
            'Repaired - For Validation',
            'Unrepairable - Ready for Return',
            'Denied - Ready for Return',
            'Quote Expired',
            'Ready for Pickup',
            'Out for Delivery',
            'Released',
        ];
    }

    /**
     * Distinct Bootstrap badge colors per status.
     */
    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'Received' => 'bg-secondary',
            'Diagnosing' => 'bg-info text-dark',
            'Awaiting Admin Validation' => 'bg-warning text-dark',
            'Awaiting Customer Approval' => 'bg-primary',
            'In Repair' => 'bg-indigo text-white',
            'Waiting for Parts' => 'bg-orange text-white',
            'Repaired - For Validation' => 'bg-teal text-white',
            'Unrepairable - Ready for Return' => 'bg-danger',
            'Denied - Ready for Return' => 'bg-rose text-white',
            'Quote Expired' => 'bg-dark',
            'Ready for Pickup' => 'bg-success',
            'Out for Delivery' => 'bg-cyan text-dark',
            'Released' => 'bg-emerald text-white',
            default => 'bg-secondary',
        };
    }

    /**
     * Validate and save an uploaded image (max 2MB, JPEG/PNG/WEBP only).
     * Returns relative path under public/ (e.g. "uploads/intake_xxx.jpg") or null.
     */
    public static function handleImageUpload(array $file, string $prefix = 'intake'): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('File upload failed with error code ' . (int) $file['error']);
        }

        $maxBytes = (int) self::config('app.max_upload_bytes', 2 * 1024 * 1024);
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Uploaded image exceeds the 2MB maximum size limit.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            throw new \RuntimeException('Invalid image format. Only JPG, PNG, and WEBP images are allowed.');
        }

        $ext = $allowed[$mime];
        $filename = sprintf('%s_%s.%s', $prefix, bin2hex(random_bytes(8)), $ext);
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $destination = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new \RuntimeException('Failed to save uploaded image.');
        }

        return 'uploads/' . $filename;
    }

    public static function json(array $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
