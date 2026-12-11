<?php

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use PDO;

class TicketModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function findFullById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*,
                    c.full_name AS customer_name, c.contact_number AS customer_contact, c.email AS customer_email,
                    b.name AS branch_name, b.code AS branch_code, b.address AS branch_address, b.contact_number AS branch_contact,
                    uc.full_name AS cashier_name,
                    ut.full_name AS technician_name,
                    ur.full_name AS release_handler_name, ur.role AS release_handler_role
             FROM tickets t
             INNER JOIN customers c ON c.id = t.customer_id
             INNER JOIN branches b ON b.id = t.branch_id
             INNER JOIN users uc ON uc.id = t.cashier_id
             LEFT JOIN users ut ON ut.id = t.technician_id
             LEFT JOIN users ur ON ur.id = t.release_handler_id
             WHERE t.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findFullByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*,
                    c.full_name AS customer_name, c.contact_number AS customer_contact, c.email AS customer_email,
                    b.name AS branch_name, b.code AS branch_code, b.address AS branch_address, b.contact_number AS branch_contact,
                    uc.full_name AS cashier_name,
                    ut.full_name AS technician_name,
                    ur.full_name AS release_handler_name, ur.role AS release_handler_role
             FROM tickets t
             INNER JOIN customers c ON c.id = t.customer_id
             INNER JOIN branches b ON b.id = t.branch_id
             INNER JOIN users uc ON uc.id = t.cashier_id
             LEFT JOIN users ut ON ut.id = t.technician_id
             LEFT JOIN users ur ON ur.id = t.release_handler_id
             WHERE t.ticket_code = :code LIMIT 1'
        );
        $stmt->execute(['code' => strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findFullByQrToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*,
                    c.full_name AS customer_name, c.contact_number AS customer_contact, c.email AS customer_email,
                    b.name AS branch_name, b.code AS branch_code, b.address AS branch_address, b.contact_number AS branch_contact,
                    uc.full_name AS cashier_name,
                    ut.full_name AS technician_name,
                    ur.full_name AS release_handler_name, ur.role AS release_handler_role
             FROM tickets t
             INNER JOIN customers c ON c.id = t.customer_id
             INNER JOIN branches b ON b.id = t.branch_id
             INNER JOIN users uc ON uc.id = t.cashier_id
             LEFT JOIN users ut ON ut.id = t.technician_id
             LEFT JOIN users ur ON ur.id = t.release_handler_id
             WHERE t.qr_token = :tok LIMIT 1'
        );
        $stmt->execute(['tok' => trim($token)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Create or reuse customer + create ticket in a transaction (prevents duplicate customers).
     */
    public function createIntake(array $customerData, array $ticketData, ?int $existingCustomerId = null): int
    {
        $this->pdo->beginTransaction();
        try {
            if ($existingCustomerId !== null && $existingCustomerId > 0) {
                $check = $this->pdo->prepare('SELECT id FROM customers WHERE id = :id LIMIT 1');
                $check->execute(['id' => $existingCustomerId]);
                if ($check->fetchColumn()) {
                    $this->pdo->prepare(
                        'UPDATE customers SET full_name = :full_name, contact_number = :contact_number, email = :email, updated_at = NOW() WHERE id = :id'
                    )->execute([
                        'full_name' => $customerData['full_name'],
                        'contact_number' => $customerData['contact_number'],
                        'email' => $customerData['email'],
                        'id' => $existingCustomerId,
                    ]);
                    $customerId = $existingCustomerId;
                } else {
                    $existingCustomerId = null;
                }
            }

            if (empty($existingCustomerId)) {
                $cStmt = $this->pdo->prepare(
                    'INSERT INTO customers (full_name, contact_number, email, created_at)
                     VALUES (:full_name, :contact_number, :email, NOW())'
                );
                $cStmt->execute([
                    'full_name' => $customerData['full_name'],
                    'contact_number' => $customerData['contact_number'],
                    'email' => $customerData['email'],
                ]);
                $customerId = (int) $this->pdo->lastInsertId();
            }

            $tStmt = $this->pdo->prepare(
                'INSERT INTO tickets (
                    ticket_code, portal_pin, branch_id, customer_id, cashier_id, technician_id,
                    device_type, brand, model, serial_imei, accessories, reported_issue,
                    intake_type, courier_name, courier_tracking_no, arrival_condition_notes, intake_photo_path,
                    status, qr_code_path, qr_token, created_at
                ) VALUES (
                    :ticket_code, :portal_pin, :branch_id, :customer_id, :cashier_id, :technician_id,
                    :device_type, :brand, :model, :serial_imei, :accessories, :reported_issue,
                    :intake_type, :courier_name, :courier_tracking_no, :arrival_condition_notes, :intake_photo_path,
                    :status, :qr_code_path, :qr_token, NOW()
                )'
            );
            $tStmt->execute([
                'ticket_code' => $ticketData['ticket_code'],
                'portal_pin' => $ticketData['portal_pin'],
                'branch_id' => $ticketData['branch_id'],
                'customer_id' => $customerId,
                'cashier_id' => $ticketData['cashier_id'],
                'technician_id' => $ticketData['technician_id'] ?: null,
                'device_type' => $ticketData['device_type'],
                'brand' => $ticketData['brand'],
                'model' => $ticketData['model'],
                'serial_imei' => $ticketData['serial_imei'],
                'accessories' => $ticketData['accessories'],
                'reported_issue' => $ticketData['reported_issue'],
                'intake_type' => $ticketData['intake_type'],
                'courier_name' => $ticketData['courier_name'] ?: null,
                'courier_tracking_no' => $ticketData['courier_tracking_no'] ?: null,
                'arrival_condition_notes' => $ticketData['arrival_condition_notes'] ?: null,
                'intake_photo_path' => $ticketData['intake_photo_path'] ?: null,
                'status' => 'Received',
                'qr_code_path' => $ticketData['qr_code_path'],
                'qr_token' => $ticketData['qr_token'] ?? null,
            ]);
            $ticketId = (int) $this->pdo->lastInsertId();

            // Initial status history entry
            $user = Auth::user();
            $hStmt = $this->pdo->prepare(
                'INSERT INTO ticket_status_history (ticket_id, old_status, new_status, changed_by_user_id, changed_by_role, remarks, created_at)
                 VALUES (:ticket_id, NULL, :new_status, :user_id, :role, :remarks, NOW())'
            );
            $hStmt->execute([
                'ticket_id' => $ticketId,
                'new_status' => 'Received',
                'user_id' => $user['id'] ?? null,
                'role' => $user['role'] ?? 'cashier',
                'remarks' => 'Device checked in (' . $ticketData['intake_type'] . ').',
            ]);

            $this->pdo->commit();

            AuditLogger::log('TICKET_CREATED', 'ticket', $ticketId, $ticketId, 'Created ticket ' . $ticketData['ticket_code']);
            return $ticketId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Mandatory workflow status transition:
     * Updates tickets.status, writes ticket_status_history, writes audit_logs, and sends email + SMS.
     */
    public function changeStatus(
        int $ticketId,
        string $newStatus,
        ?string $remarks = null,
        ?array $actorOverride = null,
        bool $sendNotification = true
    ): void {
        $ticket = $this->findFullById($ticketId);
        if (!$ticket) {
            throw new \RuntimeException('Ticket not found.');
        }

        $oldStatus = $ticket['status'];
        $this->pdo->prepare('UPDATE tickets SET status = :status, updated_at = NOW() WHERE id = :id')
            ->execute(['status' => $newStatus, 'id' => $ticketId]);

        if ($actorOverride !== null) {
            $userId = $actorOverride['id'] ?? null;
            $role = $actorOverride['role'] ?? 'system';
        } elseif ($staff = Auth::user()) {
            $userId = $staff['id'];
            $role = $staff['role'];
        } elseif (Auth::customerTicket()) {
            $userId = null;
            $role = 'customer';
        } else {
            $userId = null;
            $role = 'system';
        }

        $this->pdo->prepare(
            'INSERT INTO ticket_status_history (ticket_id, old_status, new_status, changed_by_user_id, changed_by_role, remarks, created_at)
             VALUES (:ticket_id, :old_status, :new_status, :user_id, :role, :remarks, NOW())'
        )->execute([
            'ticket_id' => $ticketId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'user_id' => $userId,
            'role' => $role,
            'remarks' => $remarks,
        ]);

        AuditLogger::log(
            'STATUS_CHANGED',
            'ticket',
            $ticketId,
            $ticketId,
            sprintf('%s: %s -> %s%s', $ticket['ticket_code'], $oldStatus, $newStatus, $remarks ? ' (' . $remarks . ')' : ''),
            $actorOverride
        );

        if ($sendNotification) {
            $ticket['status'] = $newStatus;
            (new NotificationService())->notifyStatusChange($ticket, $newStatus, $remarks);
        }
    }

    public function getStatusHistory(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.*, u.full_name AS actor_name
             FROM ticket_status_history h
             LEFT JOIN users u ON u.id = h.changed_by_user_id
             WHERE h.ticket_id = :tid
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute(['tid' => $ticketId]);
        return $stmt->fetchAll();
    }

    public function getProgressNotes(int $ticketId, bool $customerOnly = false): array
    {
        $sql = 'SELECT pn.*, u.full_name AS author_name, u.role AS author_role
                FROM progress_notes pn
                INNER JOIN users u ON u.id = pn.user_id
                WHERE pn.ticket_id = :tid';
        if ($customerOnly) {
            $sql .= ' AND pn.is_visible_to_customer = 1';
        }
        $sql .= ' ORDER BY pn.created_at DESC, pn.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['tid' => $ticketId]);
        return $stmt->fetchAll();
    }

    public function addProgressNote(int $ticketId, int $userId, string $note, bool $visibleToCustomer = true): void
    {
        $this->pdo->prepare(
            'INSERT INTO progress_notes (ticket_id, user_id, note, is_visible_to_customer, created_at)
             VALUES (:tid, :uid, :note, :vis, NOW())'
        )->execute([
            'tid' => $ticketId,
            'uid' => $userId,
            'note' => trim($note),
            'vis' => $visibleToCustomer ? 1 : 0,
        ]);

        AuditLogger::log('PROGRESS_NOTE_ADDED', 'ticket', $ticketId, $ticketId, 'Posted repair progress note');
    }

    public function getMessages(int $ticketId, int $afterId = 0): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, ticket_id, sender_type, sender_user_id, sender_name, message, created_at
             FROM messages
             WHERE ticket_id = :tid AND id > :after_id
             ORDER BY id ASC'
        );
        $stmt->execute(['tid' => $ticketId, 'after_id' => $afterId]);
        return $stmt->fetchAll();
    }

    public function addMessage(int $ticketId, string $senderType, ?int $senderUserId, string $senderName, string $message): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO messages (ticket_id, sender_type, sender_user_id, sender_name, message, created_at)
             VALUES (:tid, :stype, :suid, :sname, :msg, NOW())'
        );
        $stmt->execute([
            'tid' => $ticketId,
            'stype' => $senderType,
            'suid' => $senderUserId,
            'sname' => $senderName,
            'msg' => trim($message),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * List tickets with optional branch, technician, statuses, or code search.
     */
    public function listTickets(array $filters = []): array
    {
        $sql = 'SELECT t.*,
                       c.full_name AS customer_name, c.contact_number AS customer_contact,
                       b.name AS branch_name, b.code AS branch_code,
                       ut.full_name AS technician_name,
                       ur.full_name AS release_handler_name,
                       i.id AS invoice_id, i.payment_status, i.total_amount AS invoice_total, i.amount_paid,
                       (SELECT q2.status FROM quotes q2 WHERE q2.ticket_id = t.id ORDER BY q2.version DESC, q2.id DESC LIMIT 1) AS quote_status
                FROM tickets t
                INNER JOIN customers c ON c.id = t.customer_id
                INNER JOIN branches b ON b.id = t.branch_id
                LEFT JOIN users ut ON ut.id = t.technician_id
                LEFT JOIN users ur ON ur.id = t.release_handler_id
                LEFT JOIN invoices i ON i.ticket_id = t.id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['branch_id'])) {
            $sql .= ' AND t.branch_id = :branch_id';
            $params['branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['technician_id'])) {
            $sql .= ' AND t.technician_id = :technician_id';
            $params['technician_id'] = (int) $filters['technician_id'];
        }
        if (!empty($filters['code'])) {
            $sql .= ' AND (t.ticket_code LIKE :code OR c.full_name LIKE :code2 OR t.model LIKE :code3)';
            $like = '%' . trim($filters['code']) . '%';
            $params['code'] = $like;
            $params['code2'] = $like;
            $params['code3'] = $like;
        }
        if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
            $placeholders = [];
            foreach (array_values($filters['statuses']) as $idx => $st) {
                $key = 'st_' . $idx;
                $placeholders[] = ':' . $key;
                $params[$key] = $st;
            }
            $sql .= ' AND t.status IN (' . implode(',', $placeholders) . ')';
        }

        $sql .= ' ORDER BY t.updated_at DESC, t.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function assignTechnician(int $ticketId, int $technicianId): void
    {
        $this->pdo->prepare('UPDATE tickets SET technician_id = :tech_id, updated_at = NOW() WHERE id = :id')
            ->execute(['tech_id' => $technicianId, 'id' => $ticketId]);
        AuditLogger::log('TECHNICIAN_ASSIGNED', 'ticket', $ticketId, $ticketId, 'Assigned technician user #' . $technicianId);

        // Notify assigned technician via Email API & SMS
        $ticket = $this->findFullById($ticketId);
        $tech = (new UserModel())->find($technicianId);
        if ($ticket && $tech) {
            (new NotificationService())->notifyStaff(
                $tech,
                'New Ticket Assigned: ' . $ticket['ticket_code'],
                sprintf('You have been assigned ticket %s (%s %s) for %s.', $ticket['ticket_code'], $ticket['brand'], $ticket['model'], $ticket['customer_name']),
                'staff_ticket_assigned',
                $ticketId,
                '/technician/ticket/' . $ticketId
            );
        }
    }

    public function assignReleaseHandler(int $ticketId, int $handlerUserId): void
    {
        $this->pdo->prepare('UPDATE tickets SET release_handler_id = :hid, updated_at = NOW() WHERE id = :id')
            ->execute(['hid' => $handlerUserId, 'id' => $ticketId]);
        AuditLogger::log('RELEASE_HANDLER_ASSIGNED', 'ticket', $ticketId, $ticketId, 'Assigned release handler user #' . $handlerUserId);
    }

    public function markRepairStarted(int $ticketId): void
    {
        $this->pdo->prepare('UPDATE tickets SET repair_started_at = COALESCE(repair_started_at, NOW()), updated_at = NOW() WHERE id = :id')
            ->execute(['id' => $ticketId]);
    }

    public function markRepairCompleted(int $ticketId): void
    {
        $this->pdo->prepare('UPDATE tickets SET repair_completed_at = NOW(), updated_at = NOW() WHERE id = :id')
            ->execute(['id' => $ticketId]);
    }

    public function markUnrepairable(int $ticketId, string $reason, float $diagnosticFee): void
    {
        $this->pdo->prepare(
            'UPDATE tickets SET unrepairable_reason = :reason, diagnostic_fee = :fee, updated_at = NOW() WHERE id = :id'
        )->execute(['reason' => trim($reason), 'fee' => $diagnosticFee, 'id' => $ticketId]);
    }

    public function setReleaseMethod(int $ticketId, string $method): void
    {
        $this->pdo->prepare('UPDATE tickets SET release_method = :method, updated_at = NOW() WHERE id = :id')
            ->execute(['method' => $method, 'id' => $ticketId]);
    }

    public function setDeliveryTracking(int $ticketId, string $courier, string $trackingNo): void
    {
        $this->pdo->prepare(
            'UPDATE tickets SET delivery_courier = :courier, delivery_tracking_no = :tracking, updated_at = NOW() WHERE id = :id'
        )->execute(['courier' => trim($courier), 'tracking' => trim($trackingNo), 'id' => $ticketId]);
    }

    public function markReleased(int $ticketId, string $verificationNote): void
    {
        $this->pdo->prepare(
            'UPDATE tickets SET release_verification_note = :note, released_at = NOW(), updated_at = NOW() WHERE id = :id'
        )->execute(['note' => trim($verificationNote), 'id' => $ticketId]);
    }
}
