<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';

putenv('REPAIRTRACK_FORCE_SECURE_COOKIES=1');
$_SERVER['HTTPS'] = 'off';
startAppSession();

$params = session_get_cookie_params();
if (($params['secure'] ?? false) !== true) {
    throw new RuntimeException('The trusted TLS override did not mark the session cookie Secure.');
}
if (($params['httponly'] ?? false) !== true || ($params['samesite'] ?? '') !== 'Lax') {
    throw new RuntimeException('The session cookie lost HttpOnly or SameSite=Lax protections.');
}

logoutAdmin();
putenv('REPAIRTRACK_FORCE_SECURE_COOKIES');
echo "PASS: trusted TLS override enforces Secure while preserving HttpOnly and SameSite=Lax.\n";
