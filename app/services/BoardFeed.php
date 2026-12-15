<?php
namespace App\Services;

final class BoardFeed
{
    private const ROWS_PER_BLOCK = 20;
    private const HASH_LENGTH = 24;
    private const MAX_BLOCKS = 128;

    // Hash only authorized rows. A missing or outdated digest resends that block.
    public static function encode(array $payload, string $known = ''): array
    {
        $blocks = array_chunk($payload['tickets'], self::ROWS_PER_BLOCK);
        // Bound header size on subsequent requests for very large branches.
        if (count($blocks) > self::MAX_BLOCKS) return $payload;
        // A truncated or malformed header cannot claim a partly cached block.
        if (strlen($known) > self::MAX_BLOCKS * self::HASH_LENGTH
            || strlen($known) % self::HASH_LENGTH !== 0
            || ($known !== '' && !ctype_xdigit($known))
            || strtolower($known) !== $known) {
            $known = '';
        }
        unset($payload['tickets']);
        $payload['blocks'] = [];
        $payload['digest'] = '';
        foreach ($blocks as $index => $rows) {
            $hash = substr(hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR)), self::HASH_LENGTH, self::HASH_LENGTH);
            $payload['digest'] .= $hash;
            if (substr($known, $index * self::HASH_LENGTH, self::HASH_LENGTH) !== $hash) {
                $payload['blocks'][] = [$index, $rows];
            }
        }
        return $payload;
    }
}
