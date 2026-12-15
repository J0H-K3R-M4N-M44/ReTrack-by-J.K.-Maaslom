<?php
use App\Core\Helpers;
/** @var array $roleNavItems Filtered, ordered staff navigation from TopBar. */
if ($staff):
    $mobileRoutes = match ($staff['role']) {
        'admin' => ['/admin', '/admin/quotes', '/board'],
        'cashier' => ['/cashier', '/cashier/intake', '/board'],
        'technician' => ['/technician', '/board', '/supplies'],
        default => [],
    };
    $mobileItems = array_filter($roleNavItems, static fn(array $item): bool => in_array($item['href'], $mobileRoutes, true));
?>
<aside class="rt-workspace-sidebar no-print" aria-label="Workspace sidebar">
    <button type="button" id="rtSidebarToggle" class="rt-workspace-toggle"
            aria-controls="rtWorkspaceLinks" aria-expanded="true" aria-label="Collapse sidebar">
        <i class="bi bi-layout-sidebar" aria-hidden="true"></i><span>Collapse</span>
    </button>
    <nav id="rtWorkspaceLinks" aria-label="Workspace">
        <?php foreach ($roleNavItems as $item): ?>
            <a href="<?= Helpers::e(Helpers::url($item['href'])) ?>"
               title="<?= Helpers::e($item['label']) ?>" aria-label="<?= Helpers::e($item['label']) ?>"
               <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                <i class="bi <?= Helpers::e($item['icon']) ?>" aria-hidden="true"></i>
                <span><?= Helpers::e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
<nav class="rt-mobile-nav no-print" aria-label="Staff shortcuts">
    <?php foreach ($mobileItems as $item): ?>
        <a href="<?= Helpers::e(Helpers::url($item['href'])) ?>" <?= $item['active'] ? 'aria-current="page"' : '' ?>>
            <i class="bi <?= Helpers::e($item['icon']) ?>" aria-hidden="true"></i>
            <span><?= Helpers::e($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
    <button type="button" data-mobile-menu aria-expanded="false" aria-controls="rtMobileDrawer">
        <i class="bi bi-list" aria-hidden="true"></i><span>More</span>
    </button>
</nav>
<?php elseif ($customer && $reqPath === '/portal/ticket'): ?>
<nav class="rt-mobile-nav no-print" aria-label="Ticket sections">
    <a href="#rtMain"><i class="bi bi-ticket-perforated" aria-hidden="true"></i><span>Summary</span></a>
    <a href="#rtTicketQuote"><i class="bi bi-receipt" aria-hidden="true"></i><span>Quote</span></a>
    <a href="#rtTicketTimeline"><i class="bi bi-clock-history" aria-hidden="true"></i><span>Progress</span></a>
    <a href="#rt-chat-widget"><i class="bi bi-chat" aria-hidden="true"></i><span>Messages</span></a>
</nav>
<?php endif; ?>
