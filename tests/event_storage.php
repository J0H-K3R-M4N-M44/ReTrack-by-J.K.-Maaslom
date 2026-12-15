<?php
declare(strict_types=1);
use App\Core\Database;
use App\Core\Helpers;
use App\Models\TicketModel;
use App\Services\NotificationService;
use App\Services\QrService;

require dirname(__DIR__) . '/vendor/autoload.php';
if (PHP_SAPI !== 'cli' || !Helpers::isDemoMode() || Helpers::config('email.driver') !== 'log'
    || Helpers::config('sms.provider') !== 'mock' || Helpers::config('smtp.enabled')) {
    throw new RuntimeException('Requires seeded offline demo with log email and mock SMS.');
}
function checkEvent(bool $passed, string $description): void {
    if (!$passed) {
        throw new RuntimeException($description);
    }
    echo "PASS $description\n";
}
$db = Database::getConnection();
$db->beginTransaction();
try {
    $tickets = new TicketModel();
    $marker = 'Storage test ' . bin2hex(random_bytes(5)) . ' ₱ "quoted"';
    $history = $tickets->getStatusHistory(4);
    $cursor = $tickets->addMessage(4, 'customer', null, 'Demo', 'First');
    $tickets->addProgressNote(4, 4, $marker, false);
    $tickets->addProgressNote(4, 4, 'Visible', true);
    $next = $tickets->addMessage(4, 'technician', 4, 'Staff', $marker);
    $messages = $tickets->getMessages(4, $cursor);
    checkEvent(count($messages) === 1 && (int)$messages[0]['id'] === $next && $messages[0]['message'] === $marker, 'Chat cursor skips interleaved notes');
    checkEvent(in_array($marker, array_column($tickets->getProgressNotes(4), 'note'), true), 'Staff can read internal note');
    checkEvent(!in_array($marker, array_column($tickets->getProgressNotes(4, true), 'note'), true), 'Customer cannot read internal note');
    checkEvent($history === $tickets->getStatusHistory(4), 'Status history excludes notes and messages');
    $notify = new NotificationService();
    $notify->sendEmail('demo@example.com', 'Demo', $marker, 'Test', 'demo', 4);
    $notify->sendSms('09171234567', $marker, 'demo', 4);
    QrService::logEvent(4, 4, 'staff', 'resolve', 'ok');
    checkEvent($db->query('SELECT subject FROM rt_notifications_log ORDER BY id DESC LIMIT 1')->fetchColumn() === $marker, 'Email JSON round trip');
    checkEvent($db->query('SELECT message FROM rt_sms_logs ORDER BY id DESC LIMIT 1')->fetchColumn() === $marker, 'SMS JSON round trip');
    checkEvent($db->query('SELECT action FROM rt_qr_scan_logs WHERE ticket_id=4 ORDER BY id DESC LIMIT 1')->fetchColumn() === 'resolve', 'QR event projection');
} finally {
    $db->rollBack();
}
