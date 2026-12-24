<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '25287') {
    fwrite(STDERR, "SMTP stub is CLI-only and requires the fixed isolated test port.\n");
    exit(2);
}
$server = stream_socket_server('tcp://127.0.0.1:25287', $errno, $error);
if (!$server) {
    fwrite(STDERR, "SMTP stub bind failed: {$error} ({$errno})\n");
    exit(1);
}
stream_set_timeout($server, 20);
$scenarios = ['accept', 'reject', 'timeout'];
foreach ($scenarios as $scenario) {
    $client = @stream_socket_accept($server, 20);
    if (!$client) {
        fwrite(STDERR, "SMTP stub timed out waiting for {$scenario} client.\n");
        fclose($server);
        exit(1);
    }
    stream_set_timeout($client, 15);
    if ($scenario === 'timeout') {
        // PHPMailer uses a six-second SMTP timeout. Delay the greeting beyond it.
        sleep(8);
        @fwrite($client, "220 local-stub ESMTP ready\r\n");
        @fclose($client);
        continue;
    }
    fwrite($client, "220 local-stub ESMTP ready\r\n");
    $inData = false;
    while (($line = fgets($client, 8192)) !== false) {
        $command = rtrim($line, "\r\n");
        if ($inData) {
            if ($command === '.') {
                fwrite($client, "250 2.0.0 queued as local-test\r\n");
                $inData = false;
            }
            continue;
        }
        $upper = strtoupper($command);
        if (str_starts_with($upper, 'EHLO ') || str_starts_with($upper, 'HELO ')) {
            fwrite($client, "250-local-stub\r\n250-SIZE 10485760\r\n250 8BITMIME\r\n");
        } elseif (str_starts_with($upper, 'MAIL FROM:')) {
            fwrite($client, "250 2.1.0 sender accepted\r\n");
        } elseif (str_starts_with($upper, 'RCPT TO:')) {
            fwrite($client, $scenario === 'reject'
                ? "550 5.1.1 recipient rejected by test stub\r\n"
                : "250 2.1.5 recipient accepted\r\n");
        } elseif ($upper === 'DATA') {
            fwrite($client, "354 end with <CRLF>.<CRLF>\r\n");
            $inData = true;
        } elseif ($upper === 'RSET') {
            fwrite($client, "250 2.0.0 reset\r\n");
        } elseif ($upper === 'NOOP') {
            fwrite($client, "250 2.0.0 ok\r\n");
        } elseif ($upper === 'QUIT') {
            fwrite($client, "221 2.0.0 bye\r\n");
            break;
        } else {
            fwrite($client, "250 2.0.0 ok\r\n");
        }
    }
    fclose($client);
}
fclose($server);
