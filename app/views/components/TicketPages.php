<?php
use App\Core\Helpers;
if ($pagination['pages'] <= 1) {
    return;
}
$page = $pagination['page'];
$link = static fn(int $number): string => Helpers::e('?' . http_build_query(array_merge($_GET, ['page'=>$number])));
?>
<nav class="d-flex align-items-center justify-content-center gap-3 my-3" aria-label="Ticket pages">
    <?php if ($page > 1): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= $link($page-1) ?>">Previous</a>
    <?php endif; ?>
    <span>Page <?= $page ?> of <?= $pagination['pages'] ?></span>
    <?php if ($page < $pagination['pages']): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= $link($page+1) ?>">Next</a>
    <?php endif; ?>
</nav>
