<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Audit history | RepairTrack</title>
  <link rel="stylesheet" href="../css/base.css">
  <link rel="stylesheet" href="../css/workspace-design.css">
  <link rel="stylesheet" href="../css/reports.css">
  <script src="../js/workspace-design.js" defer></script>
</head>
<body class="rt-layout">
<?php
$workspaceUser = $user;
$currentSection = 'audit-history';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="rt-content report-page" tabindex="-1">
  <header class="report-header">
    <h1>Audit history</h1>
    <p>Read-only record of supported repair, estimate, billing, customer and technician request, inventory, staff and branch actions in your assigned active branches.</p>
  </header>
  <form class="report-filters" method="get">
    <label><span id="audit-category-label">Event area</span>
      <select name="category" aria-labelledby="audit-category-label">
        <option value="" <?= $category === '' ? 'selected' : '' ?>>All supported events</option>
        <option value="repairs" <?= $category === 'repairs' ? 'selected' : '' ?>>Repairs and devices</option>
        <option value="estimates" <?= $category === 'estimates' ? 'selected' : '' ?>>Estimates</option>
        <option value="billing" <?= $category === 'billing' ? 'selected' : '' ?>>Billing</option>
        <option value="requests" <?= $category === 'requests' ? 'selected' : '' ?>>Customer and parts requests</option>
        <option value="inventory" <?= $category === 'inventory' ? 'selected' : '' ?>>Inventory</option>
        <option value="staff" <?= $category === 'staff' ? 'selected' : '' ?>>Staff accounts</option>
        <option value="branches" <?= $category === 'branches' ? 'selected' : '' ?>>Branches</option>
      </select>
    </label>
    <label>Search<input type="search" name="q" maxlength="100" value="<?= h($search) ?>" placeholder="Ticket, reference, action or staff"></label>
    <button>Apply filters</button>
  </form>
  <section class="report-panel">
    <h2>Recorded events</h2>
    <p>Event details and stored before/after data are not exposed on this list. Inventory transfers are shown only when at least one active endpoint branch is assigned to you. Staff-account events use the target staff member's current active branch assignments. Event types without a reliable branch link are intentionally excluded.</p>
    <?php if (!$events['total']): ?>
      <p><?= $search !== '' || $category !== '' ? 'No matching audit entries.' : 'No supported audit entries are available for your assigned branches.' ?></p>
      <?php if ($search !== '' || $category !== ''): ?><a href="audit-history.php">Clear filters</a><?php endif; ?>
    <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($events['rows'] as $row): ?>
          <li>
            <div>
              <strong><?= h($row['entity_label']) ?> · <?= h((string) ($row['reference'] ?? 'Unreferenced')) ?></strong>
              <p><?= h(ucfirst(strtolower(str_replace('_', ' ', $row['action'])))) ?> · <?= h($row['actor_name']) ?></p>
              <p><?= h($row['branch_name']) ?></p>
              <time><?= h(workspaceDate($row['event_at'])) ?> PHT</time>
            </div>
            <span><?= h(ucfirst($row['category'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <nav class="report-pager" aria-label="Audit history pages">
        <?php if ($events['page'] > 1): ?><a href="<?= h($link($events['page'] - 1)) ?>">Previous</a><?php endif; ?>
        <span><?= $events['from'] ?>–<?= $events['to'] ?> of <?= $events['total'] ?></span>
        <?php if ($events['page'] < $events['pages']): ?><a href="<?= h($link($events['page'] + 1)) ?>">Next</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
