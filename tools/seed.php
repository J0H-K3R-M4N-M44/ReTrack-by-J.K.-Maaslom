<?php
declare(strict_types=1);

/**
 * The former CLI seeder wrote a small fixture directly into the configured
 * application database. That is unsafe for a shared or operational database
 * and no longer represents the complete current schema.
 *
 * Use the isolated SQL demo fixture instead:
 *   tests/fixtures/demo/create_demo_database.sql
 *   tests/fixtures/demo/seed_demo.sql
 *   tests/fixtures/demo/check_demo_integrity.sql
 *   tests/fixtures/demo/check_demo_extended.sql
 *   tests/fixtures/demo/test_demo_constraints.sql
 *
 * This guard is intentionally CLI-only and never opens a database connection.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

fwrite(
    STDERR,
    "Legacy seeder disabled: it targeted the configured application database and is not the complete demo fixture.\n" .
    "Use the isolated repairtrack_demo SQL fixture documented in docs/02_DATABASE_AND_MIGRATIONS.md.\n"
);
exit(2);
