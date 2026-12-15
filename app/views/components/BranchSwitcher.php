<?php
/**
 * BranchSwitcher Component
 * Interactive dropdown if user can access multiple branches; static badge otherwise.
 */
use App\Core\Helpers;

$activeBranchId = isset($_GET['branch_id']) && $_GET['branch_id'] !== '' ? (int) $_GET['branch_id'] : null;
$activeBranchLabel = $staff['branch_code'] ?? 'HQ';
if ($canSwitchBranch && $activeBranchId !== null) {
    foreach ($availableBranches as $br) {
        if ((int) $br['id'] === $activeBranchId) {
            $activeBranchLabel = $br['code'];
            break;
        }
    }
}
$branchFilterablePaths = ['/board', '/admin', '/admin/quotes', '/admin/releases', '/admin/invoices', '/supplies'];
$switchBasePath = in_array($reqPath, $branchFilterablePaths, true) ? $reqPath : '/board';
?>
<div class="rt-tb-branch-wrap">
    <?php if ($canSwitchBranch): ?>
        <div class="rt-tb-dropdown" data-tb-dropdown>
            <button type="button"
                    class="rt-tb-branch-btn"
                    data-tb-trigger
                    aria-haspopup="menu"
                    aria-expanded="false"
                    aria-label="Switch branch (currently <?= Helpers::e($activeBranchLabel) ?>)">
                <i class="bi bi-building" style="color:var(--tb-accent-text);" aria-hidden="true"></i>
                <span><?= Helpers::e($activeBranchLabel) ?></span>
                <i class="bi bi-chevron-down" style="font-size:0.68rem;color:var(--tb-ink-subtle);" aria-hidden="true"></i>
            </button>
            <div class="rt-tb-menu" data-tb-menu role="menu">
                <div class="rt-tb-menu-head small fw-semibold text-muted">Switch Branch</div>
                <a class="rt-tb-menu-item" role="menuitem" href="<?= Helpers::e(Helpers::url($switchBasePath)) ?>" data-branch-switch="All Branches (HQ)" <?= $activeBranchId === null ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-globe2" aria-hidden="true"></i>
                    <span>All Branches (HQ)</span>
                </a>
                <?php foreach ($availableBranches as $br): ?>
                    <a class="rt-tb-menu-item"
                       role="menuitem"
                       href="<?= Helpers::e(Helpers::url($switchBasePath . '?branch_id=' . (int) $br['id'])) ?>"
                       data-branch-switch="<?= Helpers::e($br['name']) ?>"
                       <?= $activeBranchId === (int) $br['id'] ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-building" aria-hidden="true"></i>
                        <span><?= Helpers::e($br['name']) ?> <small class="text-muted">(<?= Helpers::e($br['code']) ?>)</small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <span class="rt-tb-branch-btn rt-tb-branch-static" title="Assigned branch: <?= Helpers::e($staff['branch_name'] ?? $activeBranchLabel) ?>">
            <i class="bi bi-building" aria-hidden="true"></i>
            <span><?= Helpers::e($activeBranchLabel) ?></span>
        </span>
    <?php endif; ?>
</div>
