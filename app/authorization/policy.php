<?php
declare(strict_types=1);

/**
 * Canonical RepairTrack role/capability policy.
 *
 * This module is being adopted incrementally by domain services. Every service
 * must pair capability checks with fresh-account and branch/resource-scope checks.
 * Legacy role aliases exist only to support a controlled compatibility window.
 */

const RT_ROLE_SUPER_ADMIN = 'SUPER_ADMIN';
const RT_ROLE_BRANCH_MANAGER = 'BRANCH_MANAGER';
const RT_ROLE_FRONT_DESK = 'FRONT_DESK';
const RT_ROLE_TECHNICIAN = 'TECHNICIAN';
const RT_ROLE_COURIER = 'COURIER';
const RT_ROLE_VIEWER = 'VIEWER';

/** Normalize a known legacy role without changing the stored user row. */
function rtCanonicalRole(string $role): ?string
{
    return match ($role) {
        'SUPER_ADMIN', 'ADMIN' => RT_ROLE_SUPER_ADMIN,
        'BRANCH_MANAGER', 'MANAGER' => RT_ROLE_BRANCH_MANAGER,
        'FRONT_DESK', 'INTAKE_AGENT', 'CASHIER' => RT_ROLE_FRONT_DESK,
        'TECHNICIAN' => RT_ROLE_TECHNICIAN,
        'COURIER' => RT_ROLE_COURIER,
        'VIEWER' => RT_ROLE_VIEWER,
        default => null,
    };
}

/**
 * Role-only capabilities. Branch/resource scope is a separate mandatory check.
 * No wildcard capability is granted to Super Admin.
 */
function rtRoleCapabilities(): array
{
    return [
        RT_ROLE_SUPER_ADMIN => [
            'platform.settings.manage',
            'platform.branches.manage',
            'platform.branch_managers.manage',
            'platform.audit.view',
            'platform.reports.view',
            'platform.staff.oversee',
        ],
        RT_ROLE_BRANCH_MANAGER => [
            'branch.staff.manage',
            'branch.operations.view',
            'branch.reports.view',
            'branch.audit.view',
            'intake.register',
            'intake.issue',
            'customer.tracking.manage',
            'quote.customer_communicate',
            'quote.review',
            'repair.queue.manage',
            'repair.assign',
            'repair.qa.review',
            'billing.issue',
            'finance.exception.request',
            'finance.exception.approve',
            'inventory.view',
            'inventory.manage',
            'inventory.exception.approve',
            'inventory.transfer.manage',
            'delivery.manage',
            'delivery.remittance.review',
            'locations.manage',
        ],
        RT_ROLE_FRONT_DESK => [
            'branch.operations.view',
            'intake.register',
            'intake.issue',
            'customer.tracking.manage',
            'quote.customer_communicate',
            'billing.payment.record',
            'billing.pickup.complete',
            'finance.exception.request',
            'delivery.remittance.receive',
            'cash.report.view',
        ],
        RT_ROLE_TECHNICIAN => [
            'branch.operations.view',
            'repair.assigned.view',
            'repair.diagnose',
            'repair.progress.update',
            'repair.parts.request',
            'repair.parts.install',
            'repair.test',
            'quote.technical.prepare',
            'repair.own_reports.view',
        ],
        RT_ROLE_COURIER => [
            'delivery.assigned.view',
            'delivery.run.execute',
            'delivery.cod.collect',
            'device.transfer.receive',
        ],
        RT_ROLE_VIEWER => [
            'branch.readonly.view',
        ],
    ];
}

/** Return true only for an explicitly declared role/capability pair. */
function rtRoleHasCapability(string $role, string $capability): bool
{
    $canonical = rtCanonicalRole($role);
    if ($canonical === null || $capability === '') {
        return false;
    }
    return in_array($capability, rtRoleCapabilities()[$canonical] ?? [], true);
}

/**
 * Verify explicit branch membership using caller-supplied, freshly loaded IDs.
 * This helper intentionally does not infer global branch access from role.
 */
function rtHasExplicitBranchAssignment(
    array $assignedBranchIds,
    int $resourceBranchId,
    bool $accountActive,
    bool $branchActive
): bool {
    if (!$accountActive || !$branchActive || $resourceBranchId <= 0) {
        return false;
    }
    foreach ($assignedBranchIds as $assignedBranchId) {
        if (is_int($assignedBranchId) && $assignedBranchId === $resourceBranchId) {
            return true;
        }
        if (is_string($assignedBranchId) && ctype_digit($assignedBranchId) &&
            (int) $assignedBranchId === $resourceBranchId) {
            return true;
        }
    }
    return false;
}

/** Role-only policy is never a substitute for branch/resource authorization. */
function rtCanAccessBranchCapability(
    string $role,
    string $capability,
    array $assignedBranchIds,
    int $resourceBranchId,
    bool $accountActive,
    bool $branchActive
): bool {
    if (!rtRoleHasCapability($role, $capability)) {
        return false;
    }
    // Global governance capabilities are not branch-operational capabilities.
    if (str_starts_with($capability, 'platform.')) {
        return false;
    }
    return rtHasExplicitBranchAssignment(
        $assignedBranchIds,
        $resourceBranchId,
        $accountActive,
        $branchActive
    );
}
