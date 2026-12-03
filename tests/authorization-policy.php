<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../app/authorization/policy.php';

function policyAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// Canonical roles and compatibility aliases.
$aliases = [
    'ADMIN' => 'SUPER_ADMIN',
    'MANAGER' => 'BRANCH_MANAGER',
    'INTAKE_AGENT' => 'FRONT_DESK',
    'CASHIER' => 'FRONT_DESK',
    'SUPER_ADMIN' => 'SUPER_ADMIN',
    'BRANCH_MANAGER' => 'BRANCH_MANAGER',
    'FRONT_DESK' => 'FRONT_DESK',
    'TECHNICIAN' => 'TECHNICIAN',
    'COURIER' => 'COURIER',
    'VIEWER' => 'VIEWER',
];
foreach ($aliases as $legacy => $expected) {
    policyAssert(rtCanonicalRole($legacy) === $expected, 'Role normalization failed: ' . $legacy);
}
policyAssert(rtCanonicalRole('UNKNOWN') === null, 'Unknown role must fail closed');

// Governance and operational separation.
policyAssert(rtRoleHasCapability('SUPER_ADMIN', 'platform.branches.manage'), 'Super Admin branch governance');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'billing.payment.record'), 'Super Admin is not implicitly cashier');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'repair.progress.update'), 'Super Admin is not implicitly technician');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'finance.exception.approve'), 'Super Admin is not branch approver');
policyAssert(rtRoleHasCapability('BRANCH_MANAGER', 'branch.staff.manage'), 'Branch Manager staff capability');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'platform.branches.manage'), 'Branch Manager cannot manage global branches');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'billing.payment.record'), 'Branch Manager is not default cashier');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'intake.issue'), 'Front Desk intake');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'billing.payment.record'), 'Front Desk payment');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'repair.progress.update'), 'Front Desk cannot repair');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'inventory.manage'), 'Front Desk cannot manage inventory');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'finance.exception.approve'), 'Front Desk cannot approve own exception');
policyAssert(rtRoleHasCapability('TECHNICIAN', 'repair.progress.update'), 'Technician repair progress');
policyAssert(!rtRoleHasCapability('TECHNICIAN', 'billing.payment.record'), 'Technician cannot cashier');
policyAssert(rtRoleHasCapability('COURIER', 'delivery.run.execute'), 'Courier delivery execution');
policyAssert(!rtRoleHasCapability('COURIER', 'delivery.manage'), 'Courier cannot manage runs');
policyAssert(rtRoleHasCapability('VIEWER', 'branch.readonly.view'), 'Viewer read-only');
policyAssert(!rtRoleHasCapability('VIEWER', 'branch.staff.manage'), 'Viewer cannot manage staff');

// Explicit branch membership is required for all operational capabilities.
policyAssert(rtCanAccessBranchCapability(
    'BRANCH_MANAGER', 'inventory.manage', [4, 8], 8, true, true
), 'Assigned active branch manager should be allowed');
policyAssert(!rtCanAccessBranchCapability(
    'BRANCH_MANAGER', 'inventory.manage', [4], 8, true, true
), 'Unassigned branch manager must be denied');
policyAssert(!rtCanAccessBranchCapability(
    'BRANCH_MANAGER', 'inventory.manage', [8], 8, false, true
), 'Inactive account must be denied');
policyAssert(!rtCanAccessBranchCapability(
    'BRANCH_MANAGER', 'inventory.manage', [8], 8, true, false
), 'Inactive branch must be denied');
policyAssert(!rtCanAccessBranchCapability(
    'SUPER_ADMIN', 'platform.branches.manage', [], 8, true, true
), 'Global governance must not be treated as branch-operational access');
policyAssert(!rtCanAccessBranchCapability(
    'BRANCH_MANAGER', 'not.a.capability', [8], 8, true, true
), 'Unknown capability must fail closed');

// Additional fail-closed edge cases.
policyAssert(rtCanonicalRole('admin') === null, 'Role matching must remain exact');
policyAssert(rtCanonicalRole('SUPER_ADMIN ') === null, 'Whitespace-altered role must fail closed');
policyAssert(!rtRoleHasCapability('UNKNOWN', 'branch.operations.view'), 'Unknown role cannot receive capabilities');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', '*'), 'Wildcard capability must never be granted');
policyAssert(rtHasExplicitBranchAssignment(['8'], 8, true, true), 'Numeric-string assignment should be accepted');
policyAssert(!rtHasExplicitBranchAssignment([8.0], 8, true, true), 'Unexpected numeric types must fail closed');
policyAssert(!rtHasExplicitBranchAssignment([8], 0, true, true), 'Invalid resource branch must fail closed');
policyAssert(!rtHasExplicitBranchAssignment([8], -8, true, true), 'Negative resource branch must fail closed');
policyAssert(!rtCanAccessBranchCapability('SUPER_ADMIN', 'branch.operations.view', [8], 8, true, true), 'Super Admin must not inherit branch operations');
policyAssert(!rtCanAccessBranchCapability('FRONT_DESK', 'finance.exception.approve', [8], 8, true, true), 'Front Desk must never approve financial exceptions');

echo "PASS: canonical role policy, capability separation and explicit branch scope.\n";
