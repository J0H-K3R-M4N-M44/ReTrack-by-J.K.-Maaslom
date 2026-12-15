<?php

namespace App\Core;

/**
 * Standard JSON API Envelope Helper (/api/v1/*)
 * Format: { "ok": bool, "data": mixed|null, "error": { "code": string, "message": string }|null }
 */
class ApiResponse
{
    public static function ok(mixed $data = null, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode([
            'ok' => true,
            'data' => $data,
            'error' => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function error(string $code, string $message, int $statusCode = 400): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode([
            'ok' => false,
            'data' => null,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
