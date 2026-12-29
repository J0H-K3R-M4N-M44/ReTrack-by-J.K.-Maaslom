<?php
declare(strict_types=1);

/**
 * Shared leaf-level money-centavo and Philippine timezone formatting primitives.
 *
 * Pure helpers only: this module must never depend on domain repositories or
 * database connections. All money arithmetic stays in integer centavos to avoid
 * IEEE-754 floating-point drift.
 */

function rtParseMoneyCents(
    string $value,
    int $maxIntegerDigits = 10,
    string $errorMessage = 'Enter a monetary amount using up to two decimal places.',
    bool $disallowLeadingZeros = false,
): int {
    $trimmed = trim($value);
    $digits = max(1, $maxIntegerDigits);
    $pattern = $disallowLeadingZeros
        ? '/^(0|[1-9][0-9]{0,' . ($digits - 1) . '})(?:\.([0-9]{1,2}))?$/D'
        : '/^([0-9]{1,' . $digits . '})(?:\.([0-9]{1,2}))?$/D';
    if (!preg_match($pattern, $trimmed, $parts)) {
        throw new DomainException($errorMessage);
    }
    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}

function rtFormatCents(int $cents): string
{
    $sign = $cents < 0 ? '-' : '';
    $abs = abs($cents);
    return $sign . intdiv($abs, 100) . '.' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
}

function rtFormatManilaDateTime(
    ?string $utc,
    string $format = 'M j, Y · g:i a',
    ?string $emptyFallback = 'Not recorded',
): ?string {
    if ($utc === null || $utc === '') {
        return $emptyFallback;
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Manila'))
        ->format($format);
}
