<?php
declare(strict_types=1);
// Preview orphans and missing DB-referenced intake files (read-only dry run):
//   php tools/cleanup_intake_evidence.php
// Remove ONLY unreferenced private intake images older than 24 hours:
//   php tools/cleanup_intake_evidence.php --apply
// Never remove evidence referenced by repair_tickets, evidence_files, or
// ticket_device_acknowledgments, even on closed or cancelled tickets.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/intake/evidence.php';

try {
    $directory = intakePrivateDirectory();
    $pdo = getPDO();
    $apply = in_array('--apply', $argv, true);

    $checkTicket = $pdo->prepare('SELECT 1 FROM repair_tickets WHERE terms_signature_path = ? LIMIT 1');
    $checkPhoto = $pdo->prepare('SELECT 1 FROM evidence_files WHERE ticket_device_id IS NOT NULL AND stored_name = ? LIMIT 1');
    $checkAck = $pdo->prepare('SELECT 1 FROM ticket_device_acknowledgments WHERE signature_path = ? LIMIT 1');

    $isReferenced = static function (string $name) use ($checkTicket, $checkPhoto, $checkAck): bool {
        foreach ([$checkTicket, $checkPhoto, $checkAck] as $stmt) {
            $stmt->execute([$name]);
            if ($stmt->fetchColumn()) {
                return true;
            }
        }
        return false;
    };

    $orphans = 0;
    $cutoff = time() - 86400;
    foreach (new DirectoryIterator($directory) as $file) {
        $name = $file->getFilename();
        if (
            !$file->isFile() ||
            $file->isLink() ||
            !preg_match('/^[a-f0-9]{48}\.(jpg|png)$/D', $name) ||
            $file->getMTime() >= $cutoff
        ) {
            continue;
        }
        if ($isReferenced($name)) {
            continue;
        }
        if ($apply && !unlink($file->getPathname())) {
            throw new RuntimeException('Unable to remove an orphaned intake evidence file.');
        }
        echo ($apply ? 'Removed orphan: ' : 'Would remove orphan: ') . $name . PHP_EOL;
        $orphans++;
    }

    // Read-only integrity audit: detect DB-referenced issued intake files missing on disk.
    $missing = 0;
    $refs = $pdo->query("
        SELECT terms_signature_path AS stored_name FROM repair_tickets
        WHERE record_stage = 'ISSUED' AND terms_signature_path IS NOT NULL AND terms_signature_path <> ''
        UNION
        SELECT p.stored_name AS stored_name FROM evidence_files p
        JOIN ticket_devices d ON d.ticket_device_id = p.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        WHERE t.record_stage = 'ISSUED' AND p.stored_name IS NOT NULL AND p.stored_name <> ''
        UNION
        SELECT a.signature_path AS stored_name FROM ticket_device_acknowledgments a
        JOIN ticket_devices d ON d.ticket_device_id = a.ticket_device_id
        JOIN repair_tickets t ON t.ticket_id = d.ticket_id
        WHERE t.record_stage = 'ISSUED' AND a.signature_path IS NOT NULL AND a.signature_path <> ''
    ")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($refs as $storedName) {
        $storedName = (string) $storedName;
        if (!preg_match('/^[a-f0-9]{48}\.(jpg|png)$/D', $storedName)) {
            continue;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            echo 'Missing referenced intake file: ' . $storedName . PHP_EOL;
            $missing++;
        }
    }

    echo $orphans . ' older unreferenced intake file(s). ' .
        ($apply ? 'Cleanup complete.' : 'Dry run; no files deleted.') . PHP_EOL;
    echo $missing . ' missing DB-referenced issued intake file(s).' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Private intake evidence cleanup stopped: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
