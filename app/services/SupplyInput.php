<?php
declare(strict_types=1);

namespace App\Services;

/** Validation shared by the catalog, procurement forms, and stock write paths. */
final class SupplyInput
{
    public const MAX_QUANTITY = 2147483647; // A stock movement uses a signed INT.
    public const MAX_STOCK = 4294967295;
    public const MAX_TOTAL_CENTS = 999999999999; // DECIMAL(12,2)

    public static function integer(mixed $value, string $label, int $minimum = 0, int $maximum = self::MAX_QUANTITY): int
    {
        if (is_string($value)) {
            $value = trim($value);
            if (strlen($value) > 11 || !preg_match('/^-?\d+$/D', $value)) {
                throw new \InvalidArgumentException($label . ' must be a whole number.');
            }
            $value = (int) $value;
        }
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw new \InvalidArgumentException($label . ' must be a whole number between ' . $minimum . ' and ' . $maximum . '.');
        }
        return $value;
    }

    public static function optionalId(mixed $value, string $label): ?int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }
        return self::integer($value, $label, 1, self::MAX_STOCK);
    }

    public static function text(mixed $value, string $label, int $limit, bool $required = false): string
    {
        if (!is_string($value) && !is_int($value)) {
            throw new \InvalidArgumentException($label . ' could not be read.');
        }
        $text = trim((string) $value);
        if (($required && $text === '') || mb_strlen($text) > $limit) {
            throw new \InvalidArgumentException($label . ($required && $text === '' ? ' is required.' : " must be at most {$limit} characters."));
        }
        return $text;
    }

    public static function date(mixed $value): string
    {
        $date = self::text($value, 'Invoice date', 10, true);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || (int) substr($date, 0, 4) < 1000) {
            throw new \InvalidArgumentException('Invoice date must be a valid calendar date.');
        }
        return $date;
    }

    /** Parse each parallel form row without coercing malformed arrays or dropping quantities. */
    public static function invoiceLines(array $post): array
    {
        $fields = [
            'line_supply_id', 'line_request_id', 'line_part_name', 'line_sku', 'line_category',
            'line_compat', 'line_qty', 'line_unit_cost', 'line_selling_price',
        ];
        $keys = null;
        foreach ($fields as $field) {
            $values = $post[$field] ?? [];
            if (!is_array($values) || !array_is_list($values) || count($values) > 100) {
                throw new \InvalidArgumentException('The invoice lines could not be read. Reload the form and try again.');
            }
            if ($keys === null) {
                $keys = count($values);
            } elseif (count($values) !== $keys) {
                throw new \InvalidArgumentException('Every invoice row must include all of its fields.');
            }
        }
        $lines = [];
        for ($index = 0; $index < ($keys ?? 0); $index++) {
            $lines[] = [
                'supply_id' => $post['line_supply_id'][$index],
                'supply_request_id' => $post['line_request_id'][$index],
                'part_name' => $post['line_part_name'][$index],
                'sku' => $post['line_sku'][$index],
                'category' => $post['line_category'][$index],
                'compatible_device' => $post['line_compat'][$index],
                'qty' => $post['line_qty'][$index],
                'unit_cost' => $post['line_unit_cost'][$index],
                'selling_price' => $post['line_selling_price'][$index],
            ];
        }
        return $lines;
    }
}
