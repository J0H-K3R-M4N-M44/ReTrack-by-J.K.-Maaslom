<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/auth.php';

function authRoleAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$homeCases = [
    'ADMIN' => 'dashboard.php',
    'SUPER_ADMIN' => 'dashboard.php',
    'MANAGER' => 'staff_home.php',
    'BRANCH_MANAGER' => 'staff_home.php',
    'INTAKE_AGENT' => 'staff_home.php',
    'CASHIER' => 'staff_home.php',
    'FRONT_DESK' => 'staff_home.php',
    'TECHNICIAN' => 'staff_home.php',
    'COURIER' => 'staff_home.php',
    'VIEWER' => 'staff_home.php',
    'UNKNOWN' => 'staff_home.php',
    '' => 'staff_home.php',
];

foreach ($homeCases as $role => $expected) {
    $_SESSION = ['account_role' => $role];
    authRoleAssert(accountHome() === $expected, 'Wrong landing page for role: ' . $role);
    $expectedWorkbench = $expected === 'dashboard.php' ? 'dashboard.php?tab=workbench' : 'staff_home.php';
    authRoleAssert(workbenchHome() === $expectedWorkbench, 'Wrong workbench landing page for role: ' . $role);
}

echo "PASS: canonical and legacy sign-in landing-page compatibility; unknown roles fail closed.\\n";
