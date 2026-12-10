<?php

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Helpers;

/**
 * Central Audit Logger for all key system actions and status transitions.
 */
class AuditLogger
{
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?int $ticketId = null,
        ?string $details = null,
        ?array $actorOverride = null
    ): void {
        $pdo = Database::getConnection();

        if ($actorOverride !== null) {
            $userId = $actorOverride['id'] ?? null;
            $actorRole = $actorOverride['role'] ?? 'system';
            $actorName = $actorOverride['name'] ?? 'System';
        } elseif ($staff = Auth::user()) {
            $userId = $staff['id'];
            $actorRole = $staff['role'];
            $actorName = $staff['full_name'];
        } elseif ($customer = Auth::customerTicket()) {
            $userId = null;
            $actorRole = 'customer';
            $actorName = $customer['customer_name'] ?? 'Customer';
        } else {
            $userId = null;
            $actorRole = 'system';
            $actorName = 'System';
        }

        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, actor_role, actor_name, action, entity_type, entity_id, ticket_id, details, ip_address, created_at)
             VALUES (:user_id, :actor_role, :actor_name, :action, :entity_type, :entity_id, :ticket_id, :details, :ip, NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'actor_role' => $actorRole,
            'actor_name' => $actorName,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ticket_id' => $ticketId,
            'details' => $details,
            'ip' => Helpers::clientIp(),
        ]);
    }
}
