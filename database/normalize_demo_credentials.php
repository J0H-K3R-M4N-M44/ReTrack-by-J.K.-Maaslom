<?php
declare(strict_types=1);

/**
 * One-time conversion of the imported RT0000001 / six-digit PIN demo dataset.
 * Does not reset/reseed the database. Run only on a backed-up offline demo.
 * Dry run: php database/normalize_demo_credentials.php --dry-run
 * Commit:  php database/normalize_demo_credentials.php --apply --offline-copy
 */
use App\Core\Database;
use App\Core\Helpers;
use App\Services\AuditLogger;
use App\Services\CodeGenerator;

require_once dirname(__DIR__) . '/vendor/autoload.php';

/** Build a complete collision-free plan before executing any updates. */
function planDemoCredentialChanges(array $rows, array $attemptCodes, ?callable $nextCode = null): array
{
    $reserved = [];
    foreach ($rows as $row) {
        $reserved[strtoupper((string) $row['ticket_code'])] = true;
    }
    foreach ($attemptCodes as $code) {
        $reserved[strtoupper((string) $code)] = true;
    }
    $nextCode ??= static fn(): string => sprintf('%05X', random_int(0, 0xFFFFF));
    $plan = [];
    foreach ($rows as $row) {
        $oldCode = (string) $row['ticket_code'];
        $id = (int) $row['id'];
        if (!preg_match('/^RT[0-9]{7}$/D', $oldCode)) {
            if (!preg_match('/^[A-F0-9]{5}$/D', $oldCode) || !preg_match('/^[0-9]{4}$/D', (string) $row['portal_pin'])) {
                throw new RuntimeException("Unexpected credential format on ticket ID {$id}; no changes applied.");
            }
            continue; // Never change the original-format credentials.
        }
        $phone = (string) ($row['contact_number'] ?? '');
        if (strlen((string) preg_replace('/[^0-9]/', '', $phone)) < 4) {
            throw new RuntimeException("Missing or invalid customer phone on ticket ID {$id}; no changes applied.");
        }
        $newPin = CodeGenerator::extractPortalPin($phone);
        $newCode = '';
        for ($tries = 0; $tries < 1000; ++$tries) {
            $candidate = $nextCode();
            if (!is_string($candidate) || !preg_match('/^[A-F0-9]{5}$/D', $candidate)) {
                throw new RuntimeException('Code generator returned a malformed candidate.');
            }
            if (!isset($reserved[$candidate])) {
                $newCode = $candidate;
                $reserved[$candidate] = true;
                break;
            }
        }
        if ($newCode === '') {
            throw new RuntimeException('Unable to allocate a unique ticket code; no changes applied.');
        }
        $plan[] = [
            'id' => $id,
            'old_code' => $oldCode,
            'old_pin' => (string) $row['portal_pin'],
            'new_code' => $newCode,
            'new_pin' => $newPin,
        ];
    }
    return $plan;
}

function runDemoCredentialNormalization(array $args): int
{
    $apply = in_array('--apply', $args, true);
    $dry = in_array('--dry-run', $args, true);
    if (array_diff($args, ['--dry-run', '--apply', '--offline-copy']) || ($apply && $dry) || ($apply && !in_array('--offline-copy', $args, true))) {
        fwrite(STDERR, "Use --dry-run or --apply --offline-copy.\n");
        return 1;
    }
    $host = strtolower((string) Helpers::config('db.host', ''));
    if (Helpers::appEnv() !== 'offline' || Helpers::config('app.demo_mode', false) !== true
        || Helpers::config('email.driver') !== 'log' || Helpers::config('smtp.enabled') !== false
        || Helpers::config('sms.provider') !== 'mock' || !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
        fwrite(STDERR, "Refusing: use a local offline demo with log email, disabled SMTP and mock SMS.\n");
        return 1;
    }
    $db = Database::getConnection();
    try {
        $name = $db->query('SELECT DATABASE()')->fetchColumn();
        echo "Database: {$name}\n";
        $engines = $db->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('tickets','customers','login_attempts','audit_logs')")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach (['tickets','customers','login_attempts','audit_logs'] as $table) {
            if (strtolower((string) ($engines[$table] ?? '')) !== 'innodb') {
                throw new RuntimeException("Expected transactional InnoDB table: {$table}.");
            }
        }
        // Known schema references ticket IDs, not the external ticket code.
        $codeRefs = (int) $db->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
            WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME='tickets'
            AND REFERENCED_COLUMN_NAME='ticket_code'")->fetchColumn();
        if ($codeRefs !== 0) {
            throw new RuntimeException('Unexpected foreign key to ticket_code; inspect schema first.');
        }
        $db->beginTransaction();
        $lock = $apply ? ' FOR UPDATE' : '';
        $rows = $db->query('SELECT t.id, t.ticket_code, t.portal_pin, c.contact_number
            FROM tickets t LEFT JOIN customers c ON c.id=t.customer_id ORDER BY t.id' . $lock)->fetchAll(PDO::FETCH_ASSOC);
        $attemptCodes = $db->query('SELECT ticket_code FROM login_attempts' . $lock)->fetchAll(PDO::FETCH_COLUMN);
        $plan = planDemoCredentialChanges($rows, $attemptCodes);
        echo 'Tickets: ' . count($rows) . '; RT-format tickets to convert: ' . count($plan) . PHP_EOL;
        if (!$apply || !$plan) {
            $db->rollBack();
            echo !$apply ? "Dry run only. No data changed.\n" : "Nothing to convert. No data changed.\n";
            return 0;
        }
        $update = $db->prepare('UPDATE tickets SET ticket_code=?, portal_pin=?, qr_code_path=NULL, updated_at=updated_at
            WHERE id=? AND BINARY ticket_code=? AND BINARY portal_pin=?');
        $attempts = $db->prepare('UPDATE login_attempts SET ticket_code=? WHERE ticket_code=?');
        foreach ($plan as $row) {
            $update->execute([$row['new_code'], $row['new_pin'], $row['id'], $row['old_code'], $row['old_pin']]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Ticket changed unexpectedly during conversion.');
            }
            $attempts->execute([$row['new_code'], $row['old_code']]);
            AuditLogger::log('DEMO_CREDENTIAL_NORMALIZED', 'ticket', $row['id'], $row['id'],
                'Offline demo ticket code changed from ' . $row['old_code'] . ' to ' . $row['new_code'] . '; PIN derived from stored contact number.',
                ['role' => 'system', 'name' => 'Offline demo normalization']);
        }
        // Reconcile the live rows before committing, without logging any PIN.
        $after = $db->query('SELECT t.id, t.ticket_code, t.portal_pin, c.contact_number
            FROM tickets t LEFT JOIN customers c ON c.id=t.customer_id ORDER BY t.id')->fetchAll(PDO::FETCH_ASSOC);
        if (count($after) !== count($rows)) {
            throw new RuntimeException('Unexpected ticket count change.');
        }
        $expected = array_column($plan, null, 'id');
        $seen = [];
        foreach ($after as $row) {
            $code = (string) $row['ticket_code'];
            $pin = (string) $row['portal_pin'];
            if (!preg_match('/^[A-F0-9]{5}$/D', $code) || !preg_match('/^[0-9]{4}$/D', $pin) || isset($seen[$code])) {
                throw new RuntimeException('Final credential validation failed.');
            }
            $seen[$code] = true;
            if (isset($expected[$row['id']])) {
                $want = $expected[$row['id']];
                if ($code !== $want['new_code'] || $pin !== $want['new_pin'] || $pin !== CodeGenerator::extractPortalPin((string) $row['contact_number'])) {
                    throw new RuntimeException('Final mobile-PIN reconciliation failed.');
                }
                unset($expected[$row['id']]);
            }
        }
        if ($expected) {
            throw new RuntimeException('Converted ticket IDs could not be reconciled.');
        }
        $db->commit();
        echo count($plan) . " ticket credentials converted. IDs, statuses, business records, and QR tokens retained.\n";
        echo "Reprint old intake slips; code-based QR links and old credentials are no longer valid.\n";
        return 0;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        // Do not dump SQL parameters, phone numbers, or credentials to logs.
        fwrite(STDERR, $error instanceof PDOException ? "Database operation failed; no conversion committed. Inspect the local database configuration.\n" : $error->getMessage() . PHP_EOL);
        return 1;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit;
    }
    exit(runDemoCredentialNormalization(array_slice($argv, 1)));
}
