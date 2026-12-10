<?php

namespace App\Services;

use App\Core\Helpers;

/**
 * Validates and normalizes Email Addresses and Phone Contact Numbers
 * for both Customers and Staff.
 */
class ContactValidator
{
    private const BLOCKED_DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'tempmail.com',
        '10minutemail.com',
        'guerrillamail.com',
        'throwawaymail.com',
    ];

    /**
     * Validate and normalize an email address.
     *
     * @return array{valid: bool, normalized: string, error: ?string}
     */
    public static function validateEmail(string $email): array
    {
        $normalized = strtolower(trim($email));
        if ($normalized === '') {
            return ['valid' => false, 'normalized' => '', 'error' => 'Email address is required.'];
        }
        if (strlen($normalized) > 150 || !filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'normalized' => $normalized, 'error' => 'Please enter a valid email address (e.g. name@domain.com).'];
        }

        $domain = substr(strrchr($normalized, '@') ?: '', 1);
        if (in_array($domain, self::BLOCKED_DISPOSABLE_DOMAINS, true)) {
            return ['valid' => false, 'normalized' => $normalized, 'error' => 'Disposable email addresses are not allowed.'];
        }

        if (Helpers::config('email.check_dns', false) && function_exists('checkdnsrr')) {
            if (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
                return ['valid' => false, 'normalized' => $normalized, 'error' => "Email domain '{$domain}' cannot receive mail."];
            }
        }

        return ['valid' => true, 'normalized' => $normalized, 'error' => null];
    }

    /**
     * Validate and normalize a phone contact number.
     * Accepts PH mobile (09XXXXXXXXX, +639XXXXXXXXX, 639XXXXXXXXX), PH landline, or international E.164.
     *
     * @return array{valid: bool, normalized: string, e164: string, error: ?string}
     */
    public static function validatePhone(string $phone): array
    {
        $raw = trim($phone);
        if ($raw === '') {
            return ['valid' => false, 'normalized' => '', 'e164' => '', 'error' => 'Contact number is required.'];
        }

        // Allow only digits, spaces, dashes, parentheses, and optional leading +
        if (!preg_match('/^\+?[0-9\s\-()]{7,20}$/', $raw)) {
            return ['valid' => false, 'normalized' => $raw, 'e164' => '', 'error' => 'Contact number contains invalid characters.'];
        }

        $digits = preg_replace('/\D+/', '', $raw);

        // Philippine mobile: 09XXXXXXXXX (11 digits)
        if (preg_match('/^09\d{9}$/', $digits)) {
            return [
                'valid' => true,
                'normalized' => $digits,
                'e164' => '+63' . substr($digits, 1),
                'error' => null,
            ];
        }

        // Philippine mobile with country code: 639XXXXXXXXX (12 digits)
        if (preg_match('/^639\d{9}$/', $digits)) {
            return [
                'valid' => true,
                'normalized' => '0' . substr($digits, 2),
                'e164' => '+' . $digits,
                'error' => null,
            ];
        }

        // International E.164 or PH landline (10-15 digits)
        if (strlen($digits) >= 10 && strlen($digits) <= 15) {
            return [
                'valid' => true,
                'normalized' => str_starts_with($raw, '+') ? ('+' . $digits) : $digits,
                'e164' => '+' . $digits,
                'error' => null,
            ];
        }

        return [
            'valid' => false,
            'normalized' => $raw,
            'e164' => '',
            'error' => 'Enter a valid PH mobile number (e.g. 09171234567 or +639171234567) or 10–15 digit international number.',
        ];
    }
}
