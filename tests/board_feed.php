<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Services\BoardFeed;

$checks = 0;
function checkFeed(bool $ok, string $message): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($message);
    $checks++;
    echo "PASS: {$message}\n";
}

/** Reconstruct a server response as a consumer retaining unchanged blocks would. */
function feedRows(array $response, array $cached = []): array
{
    if (array_key_exists('tickets', $response)) return $response['tickets'];
    $cached = array_slice($cached, 0, intdiv(strlen($response['digest']), 24));
    foreach ($response['blocks'] as [$index, $rows]) $cached[$index] = $rows;
    ksort($cached);
    return $cached ? array_merge(...$cached) : [];
}

try {
    $rows = array_map(static fn(int $id): array => [
        'id' => $id,
        'status' => 'Received',
        'customer_name' => 'Customer ' . $id,
        'allowed_next_statuses' => ['Diagnosing'],
    ], range(1, 41));
    $metadata = [
        'server_time' => '2026-12-17T10:00:00+08:00',
        'role' => 'technician',
        'user_id' => 4,
        'selected_branch' => 1,
        'can_view_multi_branch' => false,
        'stages' => ['Received', 'Diagnosing', 'Released'],
        'device_types' => ['Laptop'],
    ];
    $read = static fn(array $tickets, string $digest = '', array $extra = []): array => BoardFeed::encode(array_replace($metadata, $extra, ['tickets' => $tickets]), $digest);

    $first = $read($rows);
    checkFeed(array_column($first['blocks'], 0) === [0, 1, 2] && strlen($first['digest']) === 72 && !isset($first['tickets']), 'Initial response sends every block and a bounded digest');
    checkFeed(feedRows($first) === $rows, 'Initial blocks reconstruct every row in order');
    $cache = array_chunk($rows, 20);
    $unchanged = $read($rows, $first['digest']);
    checkFeed($unchanged['blocks'] === [] && $unchanged['digest'] === $first['digest'], 'Unchanged refresh sends no ticket rows');
    checkFeed(feedRows($unchanged, $cache) === $rows, 'Unchanged blocks retain the complete queue');

    $nextMetadata = $read($rows, $first['digest'], ['device_types' => ['Laptop', 'Tablet'], 'server_time' => '2026-12-17T10:00:30+08:00']);
    checkFeed($nextMetadata['blocks'] === [] && $nextMetadata['device_types'] === ['Laptop', 'Tablet'] && $nextMetadata['server_time'] !== $first['server_time'], 'Fresh metadata is included even when every ticket block is unchanged');
    checkFeed($nextMetadata['role'] === 'technician' && $nextMetadata['selected_branch'] === 1 && $nextMetadata['user_id'] === 4, 'Account and branch scope remain in incremental responses');

    $edited = $rows;
    $edited[21]['status'] = 'Released';
    $edit = $read($edited, $first['digest']);
    checkFeed(array_column($edit['blocks'], 0) === [1] && feedRows($edit, $cache) === $edited, 'A changed ticket resends only its block and reconstructs correctly');
    $permissions = $rows;
    $permissions[0]['allowed_next_statuses'] = [];
    $permissionUpdate = $read($permissions, $first['digest']);
    checkFeed(array_column($permissionUpdate['blocks'], 0) === [0] && feedRows($permissionUpdate, $cache) === $permissions, 'Changed role-aware allowed actions invalidate the ticket block');

    $variants = [
        'Deleting the first row' => array_slice($rows, 1),
        'Deleting a middle row' => array_merge(array_slice($rows, 0, 21), array_slice($rows, 22)),
        'Deleting the trailing partial block' => array_slice($rows, 0, 40),
        'Deleting a trailing full block and partial block' => array_slice($rows, 0, 20),
        'Emptying the queue' => [],
        'Reversing row order' => array_reverse($rows),
        'Reordering whole blocks' => array_merge(array_slice($rows, 20, 20), array_slice($rows, 0, 20), array_slice($rows, 40)),
        'Inserting at the beginning' => array_merge([array_replace($rows[0], ['id' => 99])], $rows),
    ];
    foreach ($variants as $label => $tickets) {
        checkFeed(feedRows($read($tickets, $first['digest']), $cache) === $tickets, $label . ' reconstructs without missing or retaining old tickets');
    }
    $trailing = $read(array_slice($rows, 0, 40), $first['digest']);
    checkFeed($trailing['blocks'] === [] && strlen($trailing['digest']) === 48, 'Digest shortening alone removes an unchanged trailing block');
    $empty = $read([], $first['digest']);
    checkFeed($empty['blocks'] === [] && $empty['digest'] === '', 'An empty queue has an empty digest and no phantom block');
    checkFeed(feedRows($read([$rows[0]], $empty['digest'])) === [$rows[0]], 'New arrivals after an empty queue are sent in full');

    foreach (['initial', substr($first['digest'], 0, 25), $first['digest'] . 'x', strtoupper($first['digest']), str_repeat('a', 3096)] as $invalid) {
        checkFeed(count($read($rows, $invalid)['blocks']) === 3, 'A malformed, partial, uppercase, or oversized digest requests all blocks (' . strlen($invalid) . ' bytes)');
    }
    $partial = $read($rows, substr($first['digest'], 0, 24));
    checkFeed(array_column($partial['blocks'], 0) === [1, 2], 'A valid complete-block prefix resends the remaining blocks');

    $otherScope = array_map(static fn(array $row): array => array_replace($row, ['id' => $row['id'] + 100]), $rows);
    $scoped = $read($otherScope, $first['digest'], ['selected_branch' => 2]);
    checkFeed(feedRows($scoped, $cache) === $otherScope && $scoped['selected_branch'] === 2, 'A digest from another scope cannot retain rows outside the new authorized payload');

    $large = array_map(static fn(int $id): array => ['id' => $id], range(1, 2561));
    $boundary = $read(array_slice($large, 0, 2560));
    checkFeed(count($boundary['blocks']) === 128 && strlen($boundary['digest']) === 3072, 'The 2,560-row boundary keeps its digest within 3,072 bytes');
    $fallback = $read($large, $boundary['digest']);
    checkFeed($fallback['tickets'] === $large && !isset($fallback['blocks'], $fallback['digest']) && $fallback['role'] === 'technician', 'Larger queues fall back to full rows while preserving authoritative metadata');
    checkFeed(feedRows($read($rows, 'initial')) === $rows, 'Returning from a large full response rebuilds the incremental cache');
    echo "\n{$checks} board feed checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n");
    exit(1);
}
