<?php
/**
 * Reusable PageHeader Component
 * Props (via $pageHeader array):
 *   - breadcrumbs: [['label' => 'Overview', 'href' => '/admin'], ['label' => 'Releases']]
 *   - title: string
 *   - subtitle: ?string
 *   - actionsHtml: ?string (optional right-side buttons, stacks cleanly on narrow screens)
 */
use App\Core\Helpers;

$crumbs = $pageHeader['breadcrumbs'] ?? [];
$phTitle = $pageHeader['title'] ?? '';
$phSubtitle = $pageHeader['subtitle'] ?? '';
$phActions = $pageHeader['actionsHtml'] ?? '';
?>
<div class="rt-ph">
    <div class="rt-ph-main">
        <?php if (!empty($crumbs)): ?>
            <nav class="rt-ph-crumb" aria-label="Breadcrumb">
                <?php foreach ($crumbs as $idx => $c): ?>
                    <?php if ($idx > 0): ?><span aria-hidden="true">/</span><?php endif; ?>
                    <?php if (!empty($c['href']) && $idx < count($crumbs) - 1): ?>
                        <a href="<?= Helpers::e(Helpers::url($c['href'])) ?>"><?= Helpers::e($c['label']) ?></a>
                    <?php else: ?>
                        <span aria-current="page" class="fw-medium text-dark"><?= Helpers::e($c['label']) ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <h1 class="rt-ph-title"><?= Helpers::e($phTitle) ?></h1>
        <?php if ($phSubtitle !== ''): ?>
            <div class="rt-ph-subtitle"><?= Helpers::e($phSubtitle) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($phActions !== ''): ?>
        <div class="rt-ph-actions"><?= $phActions ?></div>
    <?php endif; ?>
</div>
