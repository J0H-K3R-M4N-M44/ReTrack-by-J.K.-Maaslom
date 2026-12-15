<?php
namespace App\Services;

final class AfterResponse
{
    private static array $tasks = [];
    private static bool $draining = false;

    public static function defer(callable $task): bool
    {
        if (self::$draining || !function_exists('fastcgi_finish_request')) return false;
        if (!self::$tasks) {
            register_shutdown_function(static function (): void {
                self::$draining = true;
                session_write_close();
                fastcgi_finish_request();
                foreach (self::$tasks as $job) {
                    try {
                        $job();
                    } catch (\Throwable $error) {
                        error_log('RepairTrack notification failed: ' . get_class($error));
                    }
                }
                self::$tasks = [];
            });
        }
        self::$tasks[] = $task;
        return true;
    }

    // Retry only before a connection is made. Replaying a timeout can double-send.
    public static function execute(\CurlHandle $handle): string|bool
    {
        $result = curl_exec($handle);
        if ($result === false && in_array(curl_errno($handle), [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT], true)) {
            usleep(250000);
            $result = curl_exec($handle);
        }
        return $result;
    }
}
