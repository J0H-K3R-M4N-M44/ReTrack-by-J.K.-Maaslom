<?php
declare(strict_types=1);

// CLI-only, non-destructive cleanup for legacy outbox records that may contain
// password-reset URLs and customer conversation notifications created before sensitive-message redaction was added.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$args = array_slice($argv, 1);
if (array_diff($args, ['--apply']) || count($args) > 1) {
    fwrite(STDERR, "Usage: php tools/redact_mail_outbox.php [--apply]\n");
    exit(2);
}
$apply = in_array('--apply', $args, true);
$directory = __DIR__ . '/../storage/mail_outbox';
if (!is_dir($directory)) {
    echo "No mail outbox directory exists. Nothing to inspect.\n";
    exit(0);
}

$files = glob($directory . '/*.json') ?: [];
$changed = 0;
foreach ($files as $path) {
    if (is_link($path) || !is_file($path)) {
        continue;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw)) {
        fwrite(STDERR, "Cannot read an outbox record; stopping without changing it.\n");
        exit(1);
    }
    $record = json_decode($raw, true);
    if (!is_array($record)) {
        continue;
    }
    $subject = (string) ($record['subject'] ?? '');
    $content = (string) ($record['text_body'] ?? '') . "\n" . (string) ($record['html_body'] ?? '');
    $sensitive = preg_match('/password\\s+reset|new repairtrack reply|new customer message/i', $subject) === 1 ||
        preg_match('/reset_password\\.php[^\\s"\'<>]*token=|token=[a-f0-9]{64}/i', $content) === 1;
    if (!$sensitive || !empty($record['content_redacted'])) {
        continue;
    }

    $changed++;
    if (!$apply) {
        continue;
    }
    $record['content_redacted'] = true;
    $record['html_body'] = null;
    $record['text_body'] = '[Sensitive notification content withheld]';
    $record['redacted_at_utc'] = gmdate('Y-m-d H:i:s');
    $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $temporary = $path . '.redact-' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temporary, $json, LOCK_EX) !== strlen($json)) {
        @unlink($temporary);
        fwrite(STDERR, "Could not write a redacted temporary record; stopping.\n");
        exit(1);
    }
    if (DIRECTORY_SEPARATOR !== '\\') {
        @chmod($temporary, 0600);
    }
    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        fwrite(STDERR, "Could not replace an outbox record; stopping.\n");
        exit(1);
    }
}

if (!$apply) {
    echo $changed . " sensitive legacy outbox record(s) need redaction. No files changed.\n";
    echo "Review the count, then run php tools/redact_mail_outbox.php --apply\n";
} else {
    echo "Redacted $changed sensitive legacy outbox record(s). Files were preserved; message bodies were replaced.\n";
}
