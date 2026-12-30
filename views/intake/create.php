<?php
// Presentation only: values and permissions are prepared by the controller.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $draftId
        ? 'Edit intake draft #' . $draftId
        : 'New repair intake' ?> | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/intake-wizard.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="dashboard-body rt-layout page-fade">
    <?php
$workspaceUser = $admin;
$currentSection = 'drafts';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="staff-page rt-content intake-page" tabindex="-1">
    <header class="staff-heading rt-page-head">
        <div>
            <p class="eyebrow">Device intake</p>
            <h1><?= $draftId ? 'Edit intake draft #' . $draftId : 'New repair intake' ?></h1>
            <p>Record the customer, device condition and intake details.</p>
        </div>
    </header>
    <div class="intake-content">
                <?php if (
                    $draftId > 0
                ): ?><p><a class="secondary-btn" href="intake_issue.php?id=<?= $draftId ?>">Complete checks and issue ticket</a> Save any draft edits first.</p><?php endif; ?>
                <section class="dashboard-card intake-card intake-wizard-card">
                    <div class="card-heading intake-wizard-heading">
                        <div>
                            <div class="eyebrow">Fast check-in</div>
                            <h2>Customer &amp; device</h2>
                        </div>
                        <span class="intake-step-count" data-step-count><?= $review
                            ? 'Step 3 of 3'
                            : 'Customer and device details' ?></span>
                    </div>
                    <p class="intake-note">Capture one contact method and the device details. Saving a draft does not issue a ticket.</p>

                    <?php if ($errors !== []): ?>
                        <div class="intake-errors" role="alert" tabindex="-1">
                            <strong>Review these items before saving:</strong>
                            <?php foreach ($errors as $error): ?><p><?php echo h(
    $error,
); ?></p><?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($branches === []): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-store" aria-hidden="true"></i>
                            <strong>No active branch is assigned</strong>
                            <span>Ask an administrator to assign this account to an active branch.</span>
                        </div>
                    <?php else: ?>
                        <?php if ($review): ?>
                            <h2>Review with the customer</h2>
                            <p>Branch: <?php foreach ($branches as $branch) {
                                if ((string) $branch['branch_id'] === $values['intake_branch_id']) {
                                    echo h($branch['branch_name']);
                                }
                            } ?></p>
                            <dl class="intake-review">
                                <?php foreach ($values as $key => $value): ?>
                                    <?php if (
                                        $values['customer_id'] !== '' &&
                                        in_array(
                                            $key,
                                            ['customer_name', 'contact_type', 'contact_value'],
                                            true,
                                        )
                                    ) {
                                        continue;
                                    } ?>

                                    <?php if (
                                        in_array(
                                            $key,
                                            [
                                                'customer_search',
                                                'confirm_different_person',
                                                'customer_id',
                                                'intake_branch_id',
                                                'extra_devices',
                                            ],
                                            true,
                                        )
                                    ) {
                                        continue;
                                    } ?>
                                    <div><dt><?= h(
                                        ucwords(str_replace('_', ' ', $key)),
                                    ) ?></dt><dd><?= h($value ?: 'Not supplied') ?></dd></div>
                                <?php endforeach; ?>
                            </dl>
                            <h3><?= 1 + count($values['extra_devices']) ?> devices on this ticket</h3>
                            <?php if ($values['extra_devices'] !== []): ?>
                                <p class="form-help" role="note"><strong>Bundle policy:</strong> All devices on this ticket share one final bill and are handed over together. Create separate tickets if the customer wants independent billing or pickup.</p>
                            <?php endif; ?>
                            <?php foreach ($values['extra_devices'] as $index => $device): ?>
                                <h4>Device <?= $index + 2 ?></h4>
                                <dl class="intake-review">
                                    <?php foreach ($device as $key => $value): ?>
                                        <div><dt><?= h(ucwords(str_replace('_', ' ', $key))) ?></dt><dd><?= h($value ?: 'Not supplied') ?></dd></div>
                                    <?php endforeach; ?>
                                </dl>
                            <?php endforeach; ?>
                            <?php if ($values['customer_id'] !== ''): ?>
                                <p>Selected customer: <?= h(
                                    intakeSelectedCustomer($pdo, (int) $values['customer_id'])[
                                        'full_name'
                                    ] ?? '',
                                ) ?>. Existing contact details stay unchanged.</p>
                            <?php endif; ?>
                            <form class="intake-form" method="post" action="intake_create.php">
                                <input type="hidden" name="csrf_token" value="<?= h(
                                    csrfToken(),
                                ) ?>">
                                <input type="hidden" name="form_key" value="<?= h($formKey) ?>">
                                <?php foreach ($values['extra_devices'] as $index => $device): ?>
                                    <?php foreach ($device as $key => $value): ?>
                                        <input type="hidden" name="extra_devices[<?= $index ?>][<?= h($key) ?>]" value="<?= h($value) ?>">
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                                <?php foreach ($values as $key => $value): ?>
                                    <?php if (is_array($value)) continue; ?>
                                    <input type="hidden" name="<?= h($key) ?>" value="<?= h(
    $value,
) ?>">
                                <?php endforeach; ?>
                                <label class="form-wide"><input type="checkbox" name="confirm_review" value="1" required> I reviewed these details with the customer.</label>
                                <div class="intake-step-actions form-wide">
                                    <button class="secondary-btn" name="intent" value="edit" formnovalidate>Edit details</button>
                                    <button class="logout-btn" name="intent" value="save">Save intake draft</button>
                                </div>
                            </form>
                        <?php else: ?>
                        <ol class="intake-stepper" aria-label="Intake progress">
                            <li class="intake-step-marker is-current" data-step-marker><span>1</span><strong>Customer</strong></li>
                            <li class="intake-step-connector" aria-hidden="true"></li>
                            <li class="intake-step-marker" data-step-marker><span>2</span><strong>Device &amp; problem</strong></li>
                            <li class="intake-step-connector" aria-hidden="true"></li>
                            <li class="intake-step-marker" data-step-marker><span>3</span><strong>Review</strong></li>
                        </ol>

                        <section class="intake-search-panel" aria-labelledby="customer-search-title">
                            <p id="customer-search-title"><strong>Returning customer?</strong> Search first so you do not create a duplicate.</p>
                            <div class="intake-search">
                                <label for="customer-search">Name, phone, or email
                                    <input id="customer-search" form="intake-entry" name="customer_search" value="<?php echo h(
                                        $values['customer_search'],
                                    ); ?>" autocomplete="off" placeholder="Enter at least 2 characters">
                                </label>
                                <button class="secondary-btn" type="submit" form="intake-entry" name="intent" value="search-customer"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
                            </div>
                            <?php if ($values['customer_search'] !== ''): ?>
                                <p class="form-help" >
                                    <?php echo mb_strlen($values['customer_search']) < 2
                                        ? 'Enter at least two characters to search.'
                                        : ($matchCount
                                        ? $matchCount .
                                            ' matching customer(s) shown (up to 10). Choose one, or narrow your search.'
                                        : 'No matching customers. Try a different name or contact.'); ?>
                                </p>
                            <?php endif; ?>
                        </section>

                        <form id="intake-entry" class="intake-form" method="post" action="intake_create.php" data-intake-wizard data-start-step="<?= $showDeviceStep ? 1 : 0 ?>" novalidate><input type="hidden" name="form_key" value="<?= h(
                            $formKey,
                        ) ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo h(
                                csrfToken(),
                            ); ?>">

                            <fieldset class="intake-step" data-intake-step>
                                <h2 tabindex="-1">Who is bringing in the device?</h2>
                                <p>Select a returning customer or enter a new contact.</p>

                                <?php if (count($branches) === 1 || $draftId > 0): ?>
                                    <?php $branchNames = array_column($branches, 'branch_name', 'branch_id'); ?>
                                    <p class="form-wide">Receiving branch <strong><?= h($branchNames[$values['intake_branch_id']] ?? '') ?></strong></p>
                                    <input type="hidden" name="intake_branch_id" value="<?= h($values['intake_branch_id']) ?>">
                                <?php else: ?>
                                <label class="form-wide" for="intake-branch">Service branch
                                    <select id="intake-branch" name="intake_branch_id" required>
                                        <option value="">Choose a branch</option>
                                        <?php foreach ($branches as $branch): ?>
                                            <option value="<?php echo (int) $branch[
                                                'branch_id'
                                            ]; ?>" <?php echo $values['intake_branch_id'] ===
(string) $branch['branch_id']
    ? 'selected'
    : ''; ?>>
                                                <?php echo h(
                                                    $branch['branch_code'] .
                                                        ' — ' .
                                                        $branch['branch_name'],
                                                ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <?php endif; ?>
                                <label class="form-wide" for="customer-id">Customer record
                                    <select id="customer-id" name="customer_id">
                                        <option value="">Create a new customer</option>
                                        <?php foreach ($customerResults as $customer): ?>
                                            <option value="<?php echo (int) $customer[
                                                'customer_id'
                                            ]; ?>" <?php echo $values['customer_id'] ===
(string) $customer['customer_id']
    ? 'selected'
    : ''; ?>>
                                                <?php echo h(
                                                    $customer['full_name'] .
                                                        ($customer['primary_contact']
                                                            ? ' — ' . $customer['primary_contact']
                                                            : ''),
                                                ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="form-help">Select a customer, then check whether they already have an ongoing repair.</span>
                                </label>
                                <div class="form-wide intake-customer-check">
                                    <button class="secondary-btn" type="submit" name="intent" value="select-customer">Check selected customer</button>
                                </div>
                                <?php if ($values['customer_id'] !== '' && $activeCustomerDevices !== []): ?>
                                    <section class="intake-active-repairs form-wide" aria-labelledby="active-repairs-title">
                                        <h3 id="active-repairs-title">This customer already has an ongoing repair</h3>
                                        <p>Check these devices before creating another intake. If this is the same device, continue the existing repair instead of opening a duplicate ticket. If it is a different device, you can continue with a new intake.</p>
                                        <ul>
                                            <?php foreach ($activeCustomerDevices as $activeDevice): ?>
                                                <li>
                                                    <strong><?= h(trim(($activeDevice['device_type_snapshot'] ?? '') . ' ' . ($activeDevice['make_snapshot'] ?? '') . ' ' . ($activeDevice['model_snapshot'] ?? ''))) ?></strong>
                                                    <span><?= h(($activeDevice['item_code'] ?: $activeDevice['ticket_code']) . ' · ' . $activeDevice['repair_status'] . ' · ' . $activeDevice['branch_name']) ?></span>
                                                    <?php if (rtRoleHasCapability((string) $admin['role'], 'repair.queue.manage') || rtRoleHasCapability((string) $admin['role'], 'repair.assigned.view') || rtRoleHasCapability((string) $admin['role'], 'branch.readonly.view')): ?>
                                                        <a href="device.php?id=<?= (int) $activeDevice['ticket_device_id'] ?>">Open existing repair</a>
                                                    <?php else: ?>
                                                        <span>Already in progress — ask an authorized repair staff member to open the existing repair.</span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </section>
                                <?php elseif ($values['customer_id'] !== ''): ?>
                                    <p class="form-help form-wide">No ongoing repair was found for this customer in your assigned active branches. This can be treated as a returning-customer intake.</p>
                                <?php endif; ?>

                                <div class="customer-create-fields form-wide" data-new-customer-fields>
                                    <div class="customer-fields-grid">
                                        <label for="customer-name">Customer name
                                            <input id="customer-name" name="customer_name" maxlength="160" autocomplete="name" value="<?php echo h(
                                                $values['customer_name'],
                                            ); ?>" data-new-customer-required>
                                        </label>
                                        <label for="contact-type">Best contact method
                                            <select id="contact-type" name="contact_type">
                                                <option value="PHONE" <?php echo $values[
                                                    'contact_type'
                                                ] === 'PHONE'
                                                    ? 'selected'
                                                    : ''; ?>>Phone</option>
                                                <option value="EMAIL" <?php echo $values[
                                                    'contact_type'
                                                ] === 'EMAIL'
                                                    ? 'selected'
                                                    : ''; ?>>Email</option>
                                            </select>
                                        </label>
                                        <label class="form-wide" for="contact-value">Phone number or email
                                            <input id="contact-value" name="contact_value" maxlength="190" value="<?php echo h(
                                                $values['contact_value'],
                                            ); ?>" placeholder="09xx xxx xxxx" data-new-customer-required>
                                        </label>
                                    </div>
                                    <?php if (
                                        $duplicateFound ||
                                        $values['confirm_different_person'] === '1'
                                    ): ?>
                                    <label class="form-wide" for="different-person">
                                        <span><input type="checkbox" id="different-person" name="confirm_different_person" value="1" <?php echo $values[
                                            'confirm_different_person'
                                        ] === '1'
                                            ? 'checked'
                                            : ''; ?>> I checked the matches; this is a different person with the same name.</span>
                                    </label>
                                    <?php endif; ?>
                                </div>

                                <div class="form-wide">
                                    <div class="intake-subheading">Arrival</div>
                                    <label for="arrival-method">Arrival method
                                        <select id="arrival-method" name="arrival_method" required>
                                            <option value="WALK_IN" <?php echo $values[
                                                'arrival_method'
                                            ] === 'WALK_IN'
                                                ? 'selected'
                                                : ''; ?>>Brought to the branch</option>
                                            <option value="MAIL" <?php echo $values[
                                                'arrival_method'
                                            ] === 'MAIL'
                                                ? 'selected'
                                                : ''; ?>>Mailed to the branch</option>
                                        </select>
                                    </label>
                                </div>
                                <div class="intake-step-actions form-wide">
                                    <a class="secondary-btn" href="<?= h(
                                        workbenchHome(),
                                    ) ?>" data-rt-modal-close>Cancel</a>
                                    <button class="logout-btn" type="button" data-step-next hidden>Continue to device <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                                </div>
                            </fieldset>

                            <fieldset class="intake-step" data-intake-step>
                                <h2 tabindex="-1">What device needs service?</h2>
                                <p>Enter what you can identify. The serial number is optional; never guess or make one up.</p>
                                <?php if ($values['customer_id'] !== '' && $knownCustomerDevices !== []): ?>
                                    <section class="intake-known-devices form-wide" aria-labelledby="known-devices-title">
                                        <h3 id="known-devices-title">Previously serviced devices for this customer</h3>
                                        <p class="form-help">Pick a known device to pre-fill Device 1, or enter a different device below.</p>
                                        <ul class="intake-known-device-list">
                                            <?php foreach ($knownCustomerDevices as $known): ?>
                                                <li>
                                                    <div>
                                                        <strong><?= h(trim(($known['device_type'] ?? '') . ' ' . ($known['make'] ?? '') . ' ' . ($known['model'] ?? ''))) ?></strong>
                                                        <span class="form-help">
                                                            <?= h(($known['serial_number'] ?: 'No serial on file') . ' · ' . (int) $known['repair_count'] . ' prior repair(s)') ?>
                                                        </span>
                                                    </div>
                                                    <button class="secondary-btn" type="submit" name="intent"
                                                        value="prefill-device-<?= (int) $known['customer_device_id'] ?>"
                                                        data-prefill-device
                                                        data-prefill-type="<?= h((string) ($known['device_type'] ?? '')) ?>"
                                                        data-prefill-make="<?= h((string) ($known['make'] ?? '')) ?>"
                                                        data-prefill-model="<?= h((string) ($known['model'] ?? '')) ?>"
                                                        data-prefill-serial="<?= h((string) ($known['serial_number'] ?? '')) ?>">
                                                        Use for Device 1
                                                    </button>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <p class="form-help" data-prefill-status role="status" aria-live="polite" hidden></p>
                                    </section>
                                <?php endif; ?>
                                <?php $devices = [intakeDeviceFields($values), ...$values['extra_devices']]; ?>
                                <?php foreach ($devices as $index => $device): ?>
                                    <?php require __DIR__ . '/device-fields.php'; ?>
                                <?php endforeach; ?>
                                <div class="intake-step-actions form-wide">
                                    <button class="secondary-btn" type="submit" name="intent" value="add-device"
                                        <?= count($devices) >= max(INTAKE_DEVICE_LIMIT, $savedDeviceCount) ? 'disabled' : '' ?>>
                                        Add another device
                                    </button>
                                </div>
                                <p class="form-help form-wide">Bundle policy: devices placed on the same ticket are billed and handed over together. Open a separate ticket for any device that needs independent billing or pickup.</p>
                                <div class="intake-step-actions form-wide">
                                    <button class="secondary-btn" type="button" data-step-back hidden><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back</button>
                                    <button class="logout-btn" type="submit" name="intent" value="review">Review details <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                                </div>
                            </fieldset>

                        </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
            </div>
</main>
    <script src="../js/intake-wizard.js"></script>
    <script src="../js/trans.js"></script>
</body>
</html>


