<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/auth.php';

$authSource = (string) file_get_contents(__DIR__ . '/../app/auth.php');
foreach ([
    "header('X-Content-Type-Options: nosniff')",
    "header('X-Frame-Options: ' . (\$allowSameOriginFrame ? 'SAMEORIGIN' : 'DENY'))",
    "header('Referrer-Policy: strict-origin-when-cross-origin')",
    "header('Cache-Control: no-store, private')",
    "header(\"Content-Security-Policy: frame-ancestors 'self'\")",
] as $requiredHeader) {
    if (!str_contains($authSource, $requiredHeader)) {
        throw new RuntimeException('Missing session security header contract: ' . $requiredHeader);
    }
}

$_SERVER['HTTPS'] = 'off';
putenv('REPAIRTRACK_FORCE_SECURE_COOKIES=1');
startAppSession();
$params = session_get_cookie_params();
if (($params['secure'] ?? false) !== true) {
    throw new RuntimeException('Trusted TLS override did not enforce Secure cookies.');
}
if (($params['httponly'] ?? false) !== true || ($params['samesite'] ?? '') !== 'Lax') {
    throw new RuntimeException('Secure-cookie override changed HttpOnly or SameSite protections.');
}
if (ini_get('session.use_strict_mode') !== '1' || ini_get('session.use_only_cookies') !== '1') {
    throw new RuntimeException('Strict session mode or cookie-only session transport is disabled.');
}
logoutAdmin();
putenv('REPAIRTRACK_FORCE_SECURE_COOKIES');

startAppSession();
$params = session_get_cookie_params();
if (($params['secure'] ?? true) !== false) {
    throw new RuntimeException('Plain HTTP development unexpectedly forced Secure cookies without the explicit override.');
}
if (($params['httponly'] ?? false) !== true || ($params['samesite'] ?? '') !== 'Lax') {
    throw new RuntimeException('Development session cookie lost HttpOnly or SameSite protections.');
}
logoutAdmin();

echo "PASS: session security headers, strict cookie settings and trusted TLS override.\n";
