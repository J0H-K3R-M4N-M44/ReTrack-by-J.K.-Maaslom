<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Models\TicketModel;

/**
 * AJAX Chat API (Customer <-> Technician / Staff)
 * Polled every 5 seconds by public/assets/js/chat.js.
 */
class ChatController
{
    private TicketModel $tickets;

    public function __construct()
    {
        $this->tickets = new TicketModel();
    }

    private function authorizeChat(int $ticketId): array
    {
        header('Cache-Control: private, no-store');
        $staff = ($_GET['context'] ?? '') === 'customer' ? null : Auth::user();
        if (!$staff && Auth::customerTicketId() !== $ticketId) {
            Helpers::json(['error' => 'This conversation is unavailable.'], 401);
        }

        $ticket = $this->tickets->findFullById($ticketId);
        if (!$ticket) {
            Helpers::json(['error' => 'Ticket not found'], 404);
        }

        // Staff access (admin = all branches, cashier/technician = own branch only)
        if ($staff) {
            if ($staff['role'] !== 'admin' && (int) $staff['branch_id'] !== (int) $ticket['branch_id']) {
                Helpers::json(['error' => 'Forbidden'], 403);
            }
            return [
                'sender_type' => $staff['role'],
                'sender_user_id' => (int) $staff['id'],
                'sender_name' => $staff['full_name'],
            ];
        }

        return [
            'sender_type' => 'customer',
            'sender_user_id' => null,
            'sender_name' => $ticket['customer_name'],
        ];
    }

    public function poll(array $params): void
    {
        $ticketId = (int) ($params['id'] ?? 0);
        $this->authorizeChat($ticketId);
        $afterId = (int) ($_GET['after_id'] ?? 0);

        $messages = $this->tickets->getMessages($ticketId, $afterId);
        Helpers::json(['messages' => $messages]);
    }

    public function send(array $params): void
    {
        $ticketId = (int) ($params['id'] ?? 0);
        $actor = $this->authorizeChat($ticketId);
        $message = $_POST['message'] ?? '';
        $text = is_string($message) ? trim($message) : '';

        if ($text === '') {
            Helpers::json(['error' => 'Message cannot be empty.'], 422);
        }
        if (mb_strlen($text) > 1000) {
            Helpers::json(['error' => 'Message is too long (max 1000 characters).'], 422);
        }

        $msgId = $this->tickets->addMessage(
            $ticketId,
            $actor['sender_type'],
            $actor['sender_user_id'],
            $actor['sender_name'],
            $text
        );

        Helpers::json([
            'message' => [
                'id' => $msgId,
                'ticket_id' => $ticketId,
                'sender_type' => $actor['sender_type'],
                'sender_name' => $actor['sender_name'],
                'message' => $text,
                'created_at' => date('Y-m-d H:i:s'),
            ],
        ]);
    }
}
