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

// Issue #65 decision: A2 merged Front Desk with split platform/branch governance.
policyAssert(rtRoleHasCapability('FRONT_DESK', 'intake.issue'), 'Recorded Front Desk role includes intake');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'billing.payment.record'), 'Recorded Front Desk role includes counter payment');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'repair.progress.update'), 'Front Desk remains excluded from technician work');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'finance.exception.approve'), 'Front Desk cannot approve its own financial exception');
policyAssert(rtRoleHasCapability('SUPER_ADMIN', 'platform.staff.oversee'), 'Super Admin has platform-wide staff oversight');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'branch.staff.manage'), 'Super Admin governance does not imply branch staff operations');
policyAssert(rtRoleHasCapability('BRANCH_MANAGER', 'branch.staff.manage'), 'Branch Manager manages assigned-branch staff');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'platform.staff.oversee'), 'Branch Manager cannot perform platform-wide staff oversight');

// Governance and operational separation.
policyAssert(rtRoleHasCapability('SUPER_ADMIN', 'platform.branches.manage'), 'Super Admin branch governance');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'billing.payment.record'), 'Super Admin is not implicitly cashier');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'repair.progress.update'), 'Super Admin is not implicitly technician');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'finance.exception.approve'), 'Super Admin is not branch approver');
policyAssert(rtRoleHasCapability('BRANCH_MANAGER', 'branch.staff.manage'), 'Branch Manager staff capability');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'platform.branches.manage'), 'Branch Manager cannot manage global branches');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'platform.audit.view'), 'Branch Manager cannot view the global audit/email outbox');
policyAssert(!rtRoleHasCapability('BRANCH_MANAGER', 'billing.payment.record'), 'Branch Manager is not default cashier');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'intake.issue'), 'Front Desk intake');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'customer.tracking.manage'), 'Front Desk tracking access');
policyAssert(rtRoleHasCapability('BRANCH_MANAGER', 'customer.tracking.manage'), 'Branch Manager tracking access');
policyAssert(!rtRoleHasCapability('SUPER_ADMIN', 'customer.tracking.manage'), 'Super Admin has no operational tracking access');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'billing.payment.record'), 'Front Desk payment');
policyAssert(rtRoleHasCapability('FRONT_DESK', 'cash.report.view'), 'Front Desk scoped cash report');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'repair.progress.update'), 'Front Desk cannot repair');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'inventory.manage'), 'Front Desk cannot manage inventory');
policyAssert(!rtRoleHasCapability('FRONT_DESK', 'finance.exception.approve'), 'Front Desk cannot approve own exception');
policyAssert(rtRoleHasCapability('TECHNICIAN', 'repair.progress.update'), 'Technician repair progress');
policyAssert(rtRoleHasCapability('TECHNICIAN', 'repair.own_reports.view'), 'Technician assigned-work report');
policyAssert(!rtRoleHasCapability('TECHNICIAN', 'billing.payment.record'), 'Technician cannot cashier');
policyAssert(rtRoleHasCapability('COURIER', 'delivery.run.execute'), 'Courier delivery execution');
policyAssert(!rtRoleHasCapability('COURIER', 'delivery.manage'), 'Courier cannot manage runs');
policyAssert(!rtRoleHasCapability('COURIER', 'inventory.transfer.manage'), 'Courier cannot initiate branch-to-branch repair transfers');
policyAssert(!rtRoleHasCapability('COURIER', 'inventory.transfer.receive'), 'Courier cannot post destination inventory; receiving Branch Manager verifies the shipment');
policyAssert(rtRoleHasCapability('COURIER', 'device.transfer.receive'), 'Assigned Courier may confirm physical device custody at the destination');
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


 // Freeze the complete role-to-capability contract until the approved matrix is
 // deliberately revised. This is a policy-unit baseline, not proof that services
 // have adopted these capabilities.
 $expectedCapabilities = [
     'SUPER_ADMIN' => ['platform.settings.manage','platform.branches.manage','platform.branch_managers.manage','platform.audit.view','platform.reports.view','platform.staff.oversee'],
     'BRANCH_MANAGER' => ['branch.staff.manage','branch.operations.view','branch.reports.view','branch.audit.view','intake.register','intake.issue','customer.tracking.manage','quote.customer_communicate','quote.review','repair.queue.manage','repair.assign','repair.qa.review','billing.issue','finance.exception.request','finance.exception.approve','inventory.view','inventory.manage','inventory.exception.approve','inventory.transfer.manage','delivery.manage','delivery.remittance.review','locations.manage'],
     'FRONT_DESK' => ['branch.operations.view','intake.register','intake.issue','customer.tracking.manage','quote.customer_communicate','billing.payment.record','billing.pickup.complete','finance.exception.request','delivery.remittance.receive','cash.report.view'],
     'TECHNICIAN' => ['branch.operations.view','repair.assigned.view','repair.diagnose','repair.progress.update','repair.parts.request','repair.parts.install','repair.test','quote.technical.prepare','repair.own_reports.view'],
     'COURIER' => ['delivery.assigned.view','delivery.run.execute','delivery.cod.collect','device.transfer.receive'],
     'VIEWER' => ['branch.readonly.view'],
 ];
 $actualCapabilities = rtRoleCapabilities();
 foreach ($expectedCapabilities as $role => $expected) {
     $actual = $actualCapabilities[$role] ?? [];
     sort($expected);
     sort($actual);
     policyAssert($actual === $expected, 'Capability contract drift for ' . $role);
 }

 // Legacy identities normalize to equivalent permissions without account merging.
 foreach ([['ADMIN','SUPER_ADMIN'],['MANAGER','BRANCH_MANAGER'],['INTAKE_AGENT','FRONT_DESK'],['CASHIER','FRONT_DESK']] as [$legacy,$canonical]) {
     foreach ($expectedCapabilities[$canonical] as $capability) {
         policyAssert(rtRoleHasCapability($legacy,$capability) === rtRoleHasCapability($canonical,$capability),
             'Legacy alias capability mismatch: ' . $legacy . ' / ' . $capability);
     }
 }

 // Every operational role and compatibility alias remains explicitly branch-bound.
 foreach (['BRANCH_MANAGER','FRONT_DESK','TECHNICIAN','COURIER','VIEWER','MANAGER','INTAKE_AGENT','CASHIER'] as $role) {
     $capability = match (rtCanonicalRole($role)) {
         'BRANCH_MANAGER' => 'branch.operations.view',
         'FRONT_DESK' => 'intake.issue',
         'TECHNICIAN' => 'repair.progress.update',
         'COURIER' => 'delivery.run.execute',
         'VIEWER' => 'branch.readonly.view',
         default => '',
     };
     policyAssert($capability !== '', 'Operational role fixture missing capability: ' . $role);
     policyAssert(rtCanAccessBranchCapability($role,$capability,[12],12,true,true),
         'Assigned active role should pass policy: ' . $role);
     policyAssert(!rtCanAccessBranchCapability($role,$capability,[12],13,true,true),
         'Cross-branch access must fail: ' . $role);
     policyAssert(!rtCanAccessBranchCapability($role,$capability,[12],12,false,true),
         'Inactive account must fail: ' . $role);
 }
 


// Explicit deny baseline for sensitive capabilities. These checks intentionally
// cover role/capability pairs that would create privilege escalation if added
// casually during service migration.
$forbiddenPairs = [
    ['SUPER_ADMIN', 'intake.issue'],
    ['SUPER_ADMIN', 'billing.issue'],
    ['SUPER_ADMIN', 'billing.payment.record'],
    ['SUPER_ADMIN', 'inventory.manage'],
    ['SUPER_ADMIN', 'delivery.manage'],
    ['SUPER_ADMIN', 'delivery.run.execute'],
    ['BRANCH_MANAGER', 'platform.settings.manage'],
    ['BRANCH_MANAGER', 'platform.branches.manage'],
    ['BRANCH_MANAGER', 'platform.branch_managers.manage'],
    ['BRANCH_MANAGER', 'billing.payment.record'],
    ['FRONT_DESK', 'billing.issue'],
    ['FRONT_DESK', 'finance.exception.approve'],
    ['FRONT_DESK', 'inventory.manage'],
    ['FRONT_DESK', 'repair.assign'],
    ['FRONT_DESK', 'repair.progress.update'],
    ['TECHNICIAN', 'billing.payment.record'],
    ['TECHNICIAN', 'finance.exception.approve'],
    ['TECHNICIAN', 'branch.staff.manage'],
    ['TECHNICIAN', 'inventory.manage'],
    ['COURIER', 'delivery.manage'],
    ['COURIER', 'delivery.remittance.receive'],
    ['COURIER', 'billing.payment.record'],
    ['VIEWER', 'branch.staff.manage'],
    ['VIEWER', 'intake.issue'],
    ['VIEWER', 'inventory.manage'],
];
foreach ($forbiddenPairs as [$role, $capability]) {
    policyAssert(!rtRoleHasCapability($role, $capability),
        'Forbidden privilege pair became allowed: ' . $role . ' / ' . $capability);
}

// Governance capability cannot be smuggled through the branch-scope helper,
// even when the caller supplies an assignment and active-state flags.
foreach (['platform.settings.manage', 'platform.branches.manage',
    'platform.branch_managers.manage', 'platform.audit.view', 'platform.reports.view'] as $capability) {
    policyAssert(!rtCanAccessBranchCapability(
        'SUPER_ADMIN', $capability, [12], 12, true, true
    ), 'Global capability must not pass branch-operation authorization: ' . $capability);
}

// Legacy Front Desk identities remain permission-equivalent, not identity-merged.
foreach (['INTAKE_AGENT', 'CASHIER'] as $legacyFrontDeskRole) {
    policyAssert(rtCanonicalRole($legacyFrontDeskRole) === 'FRONT_DESK',
        'Legacy Front Desk account must retain its own role alias mapping');
    policyAssert(!rtRoleHasCapability($legacyFrontDeskRole, 'finance.exception.approve'),
        'Legacy Front Desk alias must not gain exception approval');
    policyAssert(!rtRoleHasCapability($legacyFrontDeskRole, 'inventory.manage'),
        'Legacy Front Desk alias must not gain inventory management');
}

echo "PASS: canonical role policy, exact capability contract, legacy compatibility and explicit deny baseline and branch scope.\n";
