<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../app/format.php';
require_once __DIR__ . '/../app/payments/repository.php';
require_once __DIR__ . '/../app/delivery/repository.php';
require_once __DIR__ . '/../app/inventory/valuation.php';
require_once __DIR__ . '/../app/console/audit_history.php';
require_once __DIR__ . '/../app/console/evidence.php';

function maintAssert(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function maintExpectDomainError(callable $fn, string $label): void
{
    try {
        $fn();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Expected DomainException for: ' . $label);
}

// 1. Money parsing & formatting primitives (positive, zero, negative sub-peso edge cases).
maintAssert(rtParseMoneyCents('0') === 0, 'Zero integer must parse to 0 centavos.');
maintAssert(rtParseMoneyCents('125.5') === 12550, 'Single decimal must pad to centavos.');
maintAssert(rtParseMoneyCents('125.05') === 12505, 'Two decimals must parse cleanly.');
maintAssert(rtParseMoneyCents(' 9999999.99 ', 7) === 999999999, '7-digit max must parse.');
maintExpectDomainError(fn() => rtParseMoneyCents('10000000.00', 7), 'exceeds 7-digit max');
maintExpectDomainError(fn() => rtParseMoneyCents('01.50', 7, 'err', true), 'leading zero disallowed');
maintExpectDomainError(fn() => rtParseMoneyCents('12.345'), 'three decimal places');
maintExpectDomainError(fn() => rtParseMoneyCents('-5.00'), 'negative money parse');
maintExpectDomainError(fn() => rtParseMoneyCents("10.00\n1"), 'embedded newline rejected');
maintExpectDomainError(fn() => rtParseMoneyCents(''), 'empty string rejected');

maintAssert(rtFormatCents(0) === '0.00', 'Zero centavos formats to 0.00.');
maintAssert(rtFormatCents(5) === '0.05', 'Single-digit centavos zero-pads.');
maintAssert(rtFormatCents(12550) === '125.50', 'Standard positive amount.');
maintAssert(rtFormatCents(-100) === '-1.00', 'Negative whole peso variance.');
maintAssert(rtFormatCents(-50) === '-0.50', 'Negative sub-peso variance must format as -0.50, not 0.-50.');
maintAssert(rtFormatCents(-5) === '-0.05', 'Negative single-digit centavo variance.');

// 2. Domain wrapper backward compatibility.
maintAssert(cashAmountCents('125.00') === 12500, 'cashAmountCents delegates properly.');
maintAssert(cashAmountText(-50) === '-0.50', 'cashAmountText fixes sub-peso negative variances.');
maintAssert(quoteCents('375.00') === 37500, 'quoteCents delegates properly.');
maintAssert(quoteDecimal(37500) === '375.00', 'quoteDecimal delegates properly.');
maintAssert(lossValuationUnitCents('0.01') === 1, 'lossValuationUnitCents allows 0.01.');
maintAssert(lossValuationMoney(12345) === '123.45', 'lossValuationMoney delegates properly.');
maintExpectDomainError(fn() => lossValuationUnitCents('0.00'), 'valuation rejects 0.00');
maintExpectDomainError(fn() => lossValuationMoney(-1), 'valuation rejects negative exposure');

// 3. Philippine timezone formatting.
maintAssert(
    rtFormatManilaDateTime('2026-12-29 00:30:15', 'M j, Y · g:i:s a', null) === 'Dec 29, 2026 · 8:30:15 am',
    'UTC midnight converts cleanly to UTC+8 Manila time.',
);
maintAssert(
    rtFormatManilaDateTime('2026-12-29 20:15:00', 'M j, Y · g:i a', 'Not recorded') === 'Dec 30, 2026 · 4:15 am',
    'UTC evening rolls cleanly across midnight in Manila time.',
);
maintAssert(rtFormatManilaDateTime(null, 'M j, Y · g:i a', 'Not recorded') === 'Not recorded', 'Null fallback.');
maintAssert(rtFormatManilaDateTime('', 'M j, Y · g:i:s a', null) === null, 'Empty string returns null fallback.');
maintAssert(workspaceDate(null) === 'Not recorded', 'workspaceDate retains Not recorded fallback.');

// 4. Modular extraction facade contracts (WP-10 Slices 10.2 - 10.4).
foreach ([
    'deliveryReceiveRemittance',
    'deliveryReviewRemittance',
    'deliveryRemittanceQueue',
    'deliveryResolveRemittance',
    'auditHistoryResolveScope',
    'auditHistoryActorSql',
    'auditHistoryJsonBranchSql',
    'auditHistorySourceSql',
    'consoleEvidenceConditionPhotosSql',
    'consoleEvidenceSignedFormsSql',
    'consoleEvidenceStockFilesSql',
    'consoleEvidenceEnrichRow',
] as $fn) {
    maintAssert(function_exists($fn), 'Expected extracted WP-10 helper/facade function: ' . $fn);
}

$auditSql = auditHistorySourceSql();
maintAssert(substr_count($auditSql, 'UNION ALL') === 14, 'Audit history must retain all 15 entity UNION branches.');

echo "PASS: WP-10 shared format primitives, negative-centavo fix, Manila timezone, and modular extraction contracts.\n";
