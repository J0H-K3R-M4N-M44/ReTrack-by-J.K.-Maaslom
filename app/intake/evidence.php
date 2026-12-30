<?php
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

// Keep customer evidence outside both the project folder and web document root.
function intakePrivateDirectory(): string
{
    $config = databaseConfig();
    $configured = $config['intake_storage_path'] ?? '';
    if (!is_string($configured) || $configured === '' || !is_dir($configured)) {
        throw new RuntimeException(
            'Create and configure intake_storage_path outside the public web root.',
        );
    }
    $directory = realpath($configured);
    foreach (
        [
            realpath(__DIR__ . '/../..'),
            !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false,
        ]
        as $publicRoot
    ) {
        if (
            $publicRoot &&
            ($directory === $publicRoot ||
                str_starts_with(
                    strtolower($directory . DIRECTORY_SEPARATOR),
                    strtolower($publicRoot . DIRECTORY_SEPARATOR),
                ))
        ) {
            throw new RuntimeException('Intake evidence must be outside public folders.');
        }
    }
    if (!$directory || !is_writable($directory)) {
        throw new RuntimeException('Intake storage is not writable.');
    }
    return $directory;
}

function intakeEvidencePath(string $name): string
{
    if (!preg_match('/^[a-f0-9]{48}\.(jpg|png)$/D', $name)) {
        throw new DomainException('This evidence file is unavailable.');
    }
    return intakePrivateDirectory() . DIRECTORY_SEPARATOR . $name;
}

// Inspect a stored private intake image and optionally verify its persisted DB checksum/size/MIME.
function intakeEvidenceInspectStored(
    ?string $storedName,
    ?string $expectedHash = null,
    ?int $expectedBytes = null,
    ?string $expectedMime = null,
): ?array {
    if (!$storedName) {
        return null;
    }
    try {
        $path = intakeEvidencePath($storedName);
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            return null;
        }
        $actual = intakeInspectImage($path);
        $checksumVerified = false;
        if ($expectedHash !== null && $expectedHash !== '') {
            if (!hash_equals($expectedHash, $actual['hash'])) {
                return null;
            }
            $checksumVerified = true;
        }
        if ($expectedBytes !== null && $expectedBytes > 0 && $actual['bytes'] !== $expectedBytes) {
            return null;
        }
        if ($expectedMime !== null && $expectedMime !== '' && $actual['mime'] !== $expectedMime) {
            return null;
        }
        return $actual + ['path' => $path, 'checksum_verified' => $checksumVerified];
    } catch (DomainException $error) {
        return null;
    } catch (RuntimeException $error) {
        error_log('RepairTrack intake evidence: ' . $error->getMessage());
        return null;
    }
}

// Receipts can include older records with no private file, or with a demo asset path.
function intakeEvidenceAvailable(?string $storedName): bool
{
    return intakeEvidenceInspectStored($storedName) !== null;
}

function intakeFormatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
}

// Validate actual bytes, not the supplied filename or browser content type.
function intakeInspectImage(string $path): array
{
    $size = filesize($path);
    $image = @getimagesize($path);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (
        $size === false ||
        $size < 1 ||
        $size > 5 * 1024 * 1024 ||
        !$image ||
        !in_array($mime, ['image/jpeg', 'image/png'], true) ||
        ($image['mime'] ?? '') !== $mime ||
        $image[0] > 6000 ||
        $image[1] > 6000 ||
        $image[0] * $image[1] > 20000000
    ) {
        throw new DomainException(
            'Use a JPEG or PNG image up to 5 MB and 20 megapixels (maximum 6000 pixels per side).',
        );
    }
    return ['mime' => $mime, 'bytes' => $size, 'hash' => hash_file('sha256', $path)];
}

function intakeStoreUpload(array $file): array
{
    if (
        ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !is_string($file['tmp_name'] ?? null) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        throw new DomainException('Choose a JPEG or PNG image up to 5 MB.');
    }
    $image = intakeInspectImage($file['tmp_name']);
    $name = bin2hex(random_bytes(24)) . ($image['mime'] === 'image/png' ? '.png' : '.jpg');
    if (!move_uploaded_file($file['tmp_name'], intakeEvidencePath($name))) {
        throw new RuntimeException('Evidence could not be stored.');
    }
    @chmod(intakeEvidencePath($name), 0600);
    return ['name' => $name] + $image;
}

function intakeVerifyEvidence(array $evidence, int $expectedDevices = 1): void
{
    $requiredKinds = ['photo', 'signed_form'];
    for ($seq = 2; $seq <= max(1, $expectedDevices); $seq++) {
        $requiredKinds[] = 'photo_' . $seq;
    }
    foreach (array_keys($evidence) as $key) {
        if (is_string($key) && preg_match('/^photo_[2-9][0-9]*$/D', $key) === 1 && !in_array($key, $requiredKinds, true)) {
            $requiredKinds[] = $key;
        }
    }
    foreach ($requiredKinds as $kind) {
        $file = $evidence[$kind] ?? [];
        $path = intakeEvidencePath((string) ($file['name'] ?? ''));
        if (!is_file($path) || is_link($path)) {
            throw new DomainException('An intake image is missing. Upload the images again.');
        }
        $actual = intakeInspectImage($path);
        if ($actual !== array_intersect_key($file, $actual)) {
            throw new DomainException('An intake image changed. Upload the images again.');
        }
    }
}

// Delete only temporary files created by this form, never existing ticket evidence.
function intakeDiscardEvidence(array $evidence): void
{
    foreach ($evidence as $file) {
        if (is_array($file) && is_string($file['name'] ?? null)) {
            $path = intakeEvidencePath($file['name']);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
