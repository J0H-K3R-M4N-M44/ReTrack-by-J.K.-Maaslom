<?php

namespace App\Core;

/**
 * CSRF Protection Helper
 * Every POST form includes a hidden CSRF token verified on submission.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . Helpers::e(self::token()) . '">';
    }

    public static function verify(?string $submittedToken = null): bool
    {
        $token = $submittedToken ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }

    public static function verifyOrFail(): void
    {
        self::requireValid();
    }

    public static function requireValid(): void
    {
        if (!self::verify()) {
            http_response_code(419);
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
                Helpers::json(['error' => 'Invalid or expired CSRF token. Please refresh the page.'], 419);
            }
            Helpers::flash('danger', 'Your session token expired. Please try again.');
            $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            $refHost = parse_url($referer, PHP_URL_HOST);
            $curHost = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
            $safeBack = ($referer !== '' && ($refHost === null || strcasecmp((string) $refHost, $curHost) === 0))
                ? $referer
                : Helpers::url('/');
            header('Location: ' . $safeBack);
            exit;
        }
    }
}
