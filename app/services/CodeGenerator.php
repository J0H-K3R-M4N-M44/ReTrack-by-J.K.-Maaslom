<?php

namespace App\Services;

use App\Core\Database;

/**
 * Generates unique 5-character uppercase HEX Ticket Codes (using random_int)
 * and extracts the 4-digit Portal PIN from the customer's contact number.
 */
class CodeGenerator
{
    private const HEX_CHARS = '0123456789ABCDEF';

    /**
     * Generate a unique 5-character uppercase HEX code (e.g., A3F9C).
     */
    public static function generateTicketCode(): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT 1 FROM tickets WHERE ticket_code = :code LIMIT 1');

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= self::HEX_CHARS[random_int(0, 15)];
            }
            $stmt->execute(['code' => $code]);
            if (!$stmt->fetchColumn()) {
                return $code;
            }
        }

        throw new \RuntimeException('Unable to generate a unique ticket code after multiple attempts.');
    }

    /**
     * Extract the last 4 digits of the customer's contact number as Portal PIN.
     */
    public static function extractPortalPin(string $contactNumber): string
    {
        $digits = preg_replace('/\D+/', '', $contactNumber);
        if (strlen($digits) < 4) {
            return str_pad($digits, 4, '0', STR_PAD_LEFT);
        }
        return substr($digits, -4);
    }

    /**
     * Generate a sequential-looking unique invoice number (e.g., INV-2026-8492).
     */
    public static function generateInvoiceNumber(): string
    {
        $pdo = Database::getConnection();
        $year = date('Y');
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE YEAR(created_at) = :yr');
        $stmt->execute(['yr' => $year]);
        $next = ((int) $stmt->fetchColumn()) + 1;

        return sprintf('INV-%s-%04d', $year, $next);
    }
}
