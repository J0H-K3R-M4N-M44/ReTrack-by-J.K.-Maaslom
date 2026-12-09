<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

function roleMigrationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$schema = file_get_contents($root . '/database/schema.sql');
$migration = file_get_contents($root . '/database/migrations/role_model_compatibility.sql');
$support = file_get_contents($root . '/tools/migration_support.php');
$migrationTest = file_get_contents($root . '/tests/migrations.php');
$workspaceMigration = file_get_contents($root . '/database/migrations/staff_workspace.sql');

foreach ([
    'ADMIN', 'MANAGER', 'INTAKE_AGENT', 'CASHIER', 'TECHNICIAN', 'COURIER', 'VIEWER',
    'SUPER_ADMIN', 'BRANCH_MANAGER', 'FRONT_DESK',
] as $role) {
    roleMigrationAssert(
        str_contains((string) $schema, "'" . $role . "'"),
        'Fresh schema is missing role value: ' . $role,
    );
    roleMigrationAssert(
        str_contains((string) $migration, "'" . $role . "'"),
        'Compatibility migration is missing role value: ' . $role,
    );
}

foreach (['SUPER_ADMIN', 'BRANCH_MANAGER', 'FRONT_DESK'] as $canonicalRole) {
    roleMigrationAssert(
        str_contains((string) $workspaceMigration, "'" . $canonicalRole . "'"),
        'Staff workspace migration must preserve canonical role value: ' . $canonicalRole,
    );
}

roleMigrationAssert(
    preg_match('/ALTER\\s+TABLE\\s+users\\s+MODIFY\\s+COLUMN\\s+role\\s+ENUM/is', (string) $migration) === 1,
    'Migration must only expand the users.role ENUM definition',
);
roleMigrationAssert(
    preg_match('/\\b(UPDATE|INSERT|DELETE|REPLACE)\\b/i', (string) $migration) !== 1,
    'Role compatibility migration must not rewrite account or audit data',
);
roleMigrationAssert(
    !str_contains((string) $migration, 'user_branch_assignments'),
    'Role compatibility migration must not alter branch assignments',
);
roleMigrationAssert(
    str_contains((string) $support, "'role_model_compatibility.sql'") &&
    str_contains((string) $support, "'SUPER_ADMIN'") &&
    str_contains((string) $support, "'BRANCH_MANAGER'") &&
    str_contains((string) $support, "'FRONT_DESK'"),
    'Migration runner must detect missing canonical role values',
);
roleMigrationAssert(
    str_contains((string) $migrationTest, '$roleRowsBefore') &&
    str_contains((string) $migrationTest, '$assignmentsBefore') &&
    str_contains((string) $migrationTest, 'Canonical role enum value missing'),
    'Database migration regression suite must verify role and assignment preservation',
);

echo "PASS: role schema compatibility migration is additive and preserves account/branch data by contract.\n";
