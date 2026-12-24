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

$csrf = csrfToken();
if (strlen($csrf) !== 64 || !csrfIsValid($csrf)) {
    throw new RuntimeException('A newly issued CSRF token must validate against the active session.');
}
foreach (['', 'invalid-token', str_repeat('0', 64)] as $invalidToken) {
    if (csrfIsValid($invalidToken)) {
        throw new RuntimeException('An empty or forged CSRF token was accepted.');
    }
}
$_SESSION['csrf_token'] = str_repeat('b', 64);
if (csrfIsValid($csrf) || !csrfIsValid(str_repeat('b', 64))) {
    throw new RuntimeException('A replaced session CSRF token did not revoke the prior token.');
}

logoutAdmin();
putenv('REPAIRTRACK_FORCE_SECURE_COOKIES');
echo "PASS: trusted TLS override enforces Secure while preserving HttpOnly and SameSite=Lax.\n";
