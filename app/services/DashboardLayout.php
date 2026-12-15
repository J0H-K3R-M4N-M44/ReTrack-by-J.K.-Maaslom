<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Defines the dashboard widgets and the account preference saved for their layout.
 * Stored preferences are recovered defensively; new submissions must be complete.
 */
final class DashboardLayout
{
    private const MAX_INPUT_BYTES = 8192;

    public static function catalog(): array
    {
        return [
            'open_tickets' => [
                'label' => 'Open tickets',
                'description' => 'Unreleased repairs and quotes awaiting validation.',
                'icon' => 'bi-ticket-perforated',
                'kind' => 'metric',
                'sizes' => ['compact', 'wide'],
                'default_size' => 'compact',
            ],
            'repaired_month' => [
                'label' => 'Repaired this month',
                'description' => 'Devices completed during the current month.',
                'icon' => 'bi-check-circle',
                'kind' => 'metric',
                'sizes' => ['compact', 'wide'],
                'default_size' => 'compact',
            ],
            'total_revenue' => [
                'label' => 'Total revenue',
                'description' => 'Payments collected for the selected branch scope.',
                'icon' => 'bi-wallet2',
                'kind' => 'metric',
                'sizes' => ['compact', 'wide'],
                'default_size' => 'compact',
            ],
            'avg_repair_hours' => [
                'label' => 'Average repair time',
                'description' => 'Average hours from repair start to completion.',
                'icon' => 'bi-stopwatch',
                'kind' => 'metric',
                'sizes' => ['compact', 'wide'],
                'default_size' => 'compact',
            ],
            'revenue' => [
                'label' => 'Revenue over time',
                'description' => 'Collected payments grouped by day.',
                'icon' => 'bi-graph-up-arrow',
                'kind' => 'chart',
                'sizes' => ['wide', 'full'],
                'default_size' => 'wide',
            ],
            'status' => [
                'label' => 'Pipeline by stage',
                'description' => 'Ticket counts across the repair workflow.',
                'icon' => 'bi-kanban',
                'kind' => 'chart',
                'sizes' => ['wide', 'full'],
                'default_size' => 'wide',
            ],
            'branch' => [
                'label' => 'Tickets per branch',
                'description' => 'Ticket counts for branches in the selected scope.',
                'icon' => 'bi-building',
                'kind' => 'chart',
                'sizes' => ['wide', 'full'],
                'default_size' => 'wide',
            ],
            'technician' => [
                'label' => 'Tickets per technician',
                'description' => 'Assigned ticket counts for each technician.',
                'icon' => 'bi-tools',
                'kind' => 'chart',
                'sizes' => ['wide', 'full'],
                'default_size' => 'wide',
            ],
        ];
    }

    public static function defaults(): array
    {
        $layout = [];
        foreach (self::catalog() as $id => $widget) {
            $layout[] = ['id' => $id, 'size' => $widget['default_size'], 'visible' => true];
        }
        return $layout;
    }

    public static function normalize(mixed $stored): array
    {
        if (!is_array($stored) || !array_is_list($stored)) {
            return self::defaults();
        }

        $catalog = self::catalog();
        $layout = [];
        $seen = [];
        foreach ($stored as $row) {
            if (!is_array($row) || !is_string($row['id'] ?? null)) {
                continue;
            }
            $id = $row['id'];
            if (!isset($catalog[$id]) || isset($seen[$id])) {
                continue;
            }
            $widget = $catalog[$id];
            $size = $row['size'] ?? null;
            $layout[] = [
                'id' => $id,
                'size' => in_array($size, $widget['sizes'], true) ? $size : $widget['default_size'],
                'visible' => is_bool($row['visible'] ?? null) ? $row['visible'] : true,
            ];
            $seen[$id] = true;
        }
        foreach (self::defaults() as $row) {
            if (!isset($seen[$row['id']])) {
                $layout[] = $row;
            }
        }

        // Keep the dashboard usable if an older or manually edited preference hid everything.
        if (!in_array(true, array_column($layout, 'visible'), true)) {
            $layout[0]['visible'] = true;
        }
        return $layout;
    }

    /** @throws \InvalidArgumentException When a submission is incomplete or invalid. */
    public static function fromInput(mixed $raw): array
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > self::MAX_INPUT_BYTES) {
            throw new \InvalidArgumentException('The dashboard layout could not be read. Reload the page and try again.');
        }
        try {
            $rows = json_decode($raw, false, 6, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('The dashboard layout could not be read. Reload the page and try again.', 0, $e);
        }

        $catalog = self::catalog();
        if (!is_array($rows) || !array_is_list($rows) || count($rows) !== count($catalog)) {
            throw new \InvalidArgumentException('Include each dashboard widget once before saving.');
        }

        $layout = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!$row instanceof \stdClass) {
                throw new \InvalidArgumentException('Each dashboard widget needs a valid name, size, and visibility.');
            }
            $row = (array) $row;
            if (count($row) !== 3
                || !is_string($row['id'] ?? null)
                || !is_string($row['size'] ?? null)
                || !is_bool($row['visible'] ?? null)) {
                throw new \InvalidArgumentException('Each dashboard widget needs a valid name, size, and visibility.');
            }
            $id = $row['id'];
            if (!isset($catalog[$id]) || isset($seen[$id])) {
                throw new \InvalidArgumentException('Include each dashboard widget once before saving.');
            }
            if (!in_array($row['size'], $catalog[$id]['sizes'], true)) {
                throw new \InvalidArgumentException('Choose an available size for ' . strtolower($catalog[$id]['label']) . '.');
            }
            $layout[] = ['id' => $id, 'size' => $row['size'], 'visible' => $row['visible']];
            $seen[$id] = true;
        }
        if (!in_array(true, array_column($layout, 'visible'), true)) {
            throw new \InvalidArgumentException('Choose at least one widget to show on your dashboard.');
        }
        return $layout;
    }
}
