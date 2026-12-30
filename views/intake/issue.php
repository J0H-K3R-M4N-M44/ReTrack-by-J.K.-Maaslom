<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Issue intake draft | RepairTrack</title>
    <link rel="stylesheet" href="../css/base.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/issuance.css">
    <link rel="stylesheet" href="../css/workspace-design.css">
    <script src="../js/workspace-design.js" defer></script>
    <script src="../js/intake-signature.js" defer></script>
</head>
<body class="dashboard-body rt-layout">
<?php
$workspaceUser = $admin;
$currentSection = 'drafts';
require __DIR__ . '/../workspace/navigation.php';
?>
<main id="rt-main" class="issuance-page rt-content" tabindex="-1">
    <header class="issuance-heading rt-page-head">
        <div><div class="eyebrow">Staff · Intake</div><h1><?= $review
            ? 'Confirm ticket issuance'
            : 'Complete intake checks' ?></h1><p>Draft #<?= $ticketId ?> · <?= h(
     $draft['customer_name'],
 ) ?></p></div>
        <a class="secondary-btn" href="intake_create.php?id=<?= $ticketId ?>">Back to draft</a>
    </header>
    <?php if ($errors): ?><div class="intake-errors" role="alert"><?php foreach (
    $errors
    as $error
): ?><p><?= h($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <div class="issuance-grid">
        <section class="dashboard-card">
            <h2>Saved intake details</h2>
            <dl class="receipt-details">
                <div><dt>Customer</dt><dd><?= h($draft['customer_name']) ?></dd></div>
                <div><dt>Device</dt><dd><?= h(
                    trim($draft['device_type'] . ' · ' . $draft['make'] . ' ' . $draft['model']),
                ) ?></dd></div>
                <div><dt>Serial number</dt><dd><?= h(
                    $draft['serial_number'] ?: 'Not available',
                ) ?></dd></div>
                <div><dt>Reported problem</dt><dd><?= h($draft['reported_symptoms']) ?></dd></div>
                <div><dt>Visible condition</dt><dd><?= h($draft['condition_notes']) ?></dd></div>
            </dl>
            <p>Issuing changes this draft to <strong>Received</strong> and creates its ticket reference. These intake details and evidence cannot be edited through the draft screen afterward.</p>
            <?php if (count($draft['devices']) > 1): ?>
                <p class="form-help" role="note"><strong>Multi-device bundle (<?= count($draft['devices']) ?> devices):</strong> Final billing and counter handover apply to the complete bundle once all devices are ready. Use separate tickets if devices need independent pickup.</p>
            <?php endif; ?>
        </section>
        <section class="dashboard-card">
            <?php if ($review): ?>
                <h2>Check before issuing</h2>
                <dl class="receipt-details">
                    <div><dt>Storage location</dt><dd><?php foreach ($locations as $location) {
                        if ((string) $location['location_id'] === $values['location_id']) {
                            echo h($location['location_name']);
                        }
                    } ?></dd></div>
                    <div><dt>Other device identifiers</dt><dd><?= h(
                        $values['alternative_identifiers'] ?: 'Serial number recorded',
                    ) ?></dd></div>
                    <div><dt>Accessories received</dt><dd><?php
                    $received = [];
                    foreach (
                        [
                            'charger' => 'Charger / adapter',
                            'bag' => 'Bag / case',
                            'cable' => 'Other cable',
                        ]
                        as $key => $label
                    ) {
                        if ($values[$key] === '1') {
                            $received[] = $label;
                        }
                    }
                    if ($values['other_accessories'] !== '') {
                        $received[] = $values['other_accessories'];
                    }
                    echo h($received ? implode(', ', $received) : 'None');
                    ?></dd></div>
                    <div><dt>Signed terms version</dt><dd><?= h(
                        $values['terms_version'],
                    ) ?></dd></div>
                    <div><dt>Customer / authorized signer</dt><dd><?= h($values['signer_name']) ?></dd></div>
                </dl>
                <?php foreach (array_slice($draft['devices'], 1) as $index => $device): ?>
                    <?php $details = $values['extra_devices'][$index]; ?>
                    <h3>Device <?= $index + 2 ?> · <?= h(trim($device['make'] . ' ' . $device['model'])) ?></h3>
                    <p><?= h($device['reported_symptoms']) ?> · <?= h($device['condition_notes']) ?></p>
                    <p>Storage: <?= h(array_column($locations, 'location_name', 'location_id')[$details['location_id']] ?? '') ?></p>
                    <p>Identifiers: <?= h($details['alternative_identifiers'] ?: ($device['serial_number'] ?: 'None')) ?></p>
                    <p>Accessories: <?= h(implode(', ', array_filter([
                        $details['charger'] === '1' ? 'Charger' : '',
                        $details['bag'] === '1' ? 'Bag' : '',
                        $details['cable'] === '1' ? 'Cable' : '',
                        $details['other_accessories'],
                    ])) ?: 'None') ?></p>
                    <figure class="evidence-previews">
                        <img src="intake_evidence.php?form=<?= h($formKey) ?>&amp;kind=photo_<?= $index + 2 ?>" alt="Condition photo for device <?= $index + 2 ?>">
                    </figure>
                <?php endforeach; ?>
                <div class="evidence-previews">
                    <figure><img src="intake_evidence.php?form=<?= h(
                        $formKey,
                    ) ?>&amp;kind=photo" alt="Uploaded overall condition"><figcaption>Overall condition</figcaption></figure>
                    <figure><img src="intake_evidence.php?form=<?= h(
                        $formKey,
                    ) ?>&amp;kind=signed_form" alt="Uploaded customer-signed intake form"><figcaption>Signed intake form</figcaption></figure>
                </div>
                <form method="post" action="intake_issue.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="form_key" value="<?= h($formKey) ?>">
                    <label class="check-row"><input type="checkbox" name="confirm_issue" value="1" required> I reviewed the details and evidence with the customer. Issue this ticket.</label>
                    <div class="issuance-actions"><button class="secondary-btn" name="intent" value="edit" formnovalidate>Edit checks / replace images</button><button class="logout-btn" name="intent" value="issue">Issue ticket</button></div>
                </form>
            <?php else: ?>
                <h2>Remaining checks</h2>
                <?php if (
                    !$locations
                ): ?><p role="alert">No active storage location is available at this branch. Configure a branch bin or workbench before issuing.
<?php if (rtRoleHasCapability((string) $admin['role'], 'locations.manage')): ?>
<a href="locations.php">Set up a branch location</a>
<?php else: ?>Ask your branch manager to create an active storage location.<?php endif; ?>
</p><?php else: ?>
                <form class="issuance-form" method="post" enctype="multipart/form-data" action="intake_issue.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="form_key" value="<?= h($formKey) ?>">
                    <label>Where is the device stored?<select name="location_id" required><option value="">Choose a branch location</option><?php foreach (
                        $locations
                        as $location
                    ): ?><option value="<?= (int) $location['location_id'] ?>"<?= $values[
    'location_id'
] === (string) $location['location_id']
    ? ' selected'
    : '' ?>><?= h($location['location_name']) ?></option><?php endforeach; ?></select></label>
                    <label>Identifying marks or specifications<?= $draft['serial_number']
                        ? ' (optional)'
                        : ' (required without a serial number)' ?><textarea name="alternative_identifiers" rows="2" maxlength="1000"<?= $draft[
    'serial_number'
]
    ? ''
    : ' required' ?>><?= h($values['alternative_identifiers']) ?></textarea></label>
                    <fieldset><legend>Accessories received</legend>
                        <?php foreach (
                            [
                                'charger' => 'Charger / power adapter',
                                'bag' => 'Bag / case',
                                'cable' => 'Other cable',
                            ]
                            as $key => $label
                        ): ?><label class="check-row"><input type="checkbox" name="<?= h(
    $key,
) ?>" value="1"<?= $values[$key] === '1' ? ' checked' : '' ?>><?= h(
    $label,
) ?></label><?php endforeach; ?>
                        <label>Other accessories and quantities (optional)<input name="other_accessories" maxlength="500" value="<?= h(
                            $values['other_accessories'],
                        ) ?>"></label>
                        <label class="check-row"><input type="checkbox" name="checklist_confirmed" value="1" required<?= $values[
                            'checklist_confirmed'
                        ] === '1'
                            ? ' checked'
                            : '' ?>>I checked the list, including if no accessories were received.</label>
                    </fieldset>
                    <label>Overall-condition photo<input type="file" name="photo" accept="image/jpeg,image/png" required></label>
                    <?php foreach (array_slice($draft['devices'], 1) as $index => $device): ?>
                        <?php $extra = $values['extra_devices'][$index] ?? intakeIssueValues([]); ?>
                        <fieldset>
                            <legend>Device <?= $index + 2 ?> · <?= h(trim($device['make'] . ' ' . $device['model'])) ?></legend>
                            <p><?= h($device['reported_symptoms']) ?> · <?= h($device['condition_notes']) ?></p>
                            <label>Storage location
                                <select name="extra_devices[<?= $index ?>][location_id]" required>
                                    <option value="">Choose location</option>
                                    <?php foreach ($locations as $location): ?>
                                        <option value="<?= (int) $location['location_id'] ?>" <?= $extra['location_id'] === (string) $location['location_id'] ? 'selected' : '' ?>><?= h($location['location_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Other identifying marks
                                <textarea name="extra_devices[<?= $index ?>][alternative_identifiers]" maxlength="1000"><?= h($extra['alternative_identifiers']) ?></textarea>
                            </label>
                            <?php foreach (['charger' => 'Charger / adapter', 'bag' => 'Bag / case', 'cable' => 'Other cable'] as $key => $label): ?>
                                <label class="check-row"><input type="checkbox" name="extra_devices[<?= $index ?>][<?= h($key) ?>]" value="1" <?= $extra[$key] === '1' ? 'checked' : '' ?>><?= h($label) ?></label>
                            <?php endforeach; ?>
                            <label>Other accessories<input name="extra_devices[<?= $index ?>][other_accessories]" maxlength="500" value="<?= h($extra['other_accessories']) ?>"></label>
                            <label class="check-row"><input type="checkbox" name="extra_devices[<?= $index ?>][checklist_confirmed]" value="1" required <?= $extra['checklist_confirmed'] === '1' ? 'checked' : '' ?>>I checked the accessories for this device.</label>
                            <label>Overall-condition photo<input type="file" name="photo_<?= $index + 2 ?>" accept="image/jpeg,image/png" required></label>
                        </fieldset>
                    <?php endforeach; ?>
                    <fieldset class="customer-signature" data-signature-capture>
                        <legend>Customer acknowledgement and signature</legend>
                        <p>Show the customer the approved shop intake-terms document and review the saved customer, device, reported-problem, visible-condition and accessory details above. Record the exact terms version from that document.</p>
                        <?php if (!empty($activeTerms)): ?>
                            <details class="rt-active-terms">
                                <summary>View active shop terms: <?= h($activeTerms['title']) ?> (<?= h($activeTerms['version_code']) ?>)</summary>
                                <p class="form-help">SHA-256: <code><?= h(substr((string) $activeTerms['body_sha256'], 0, 12)) ?></code> · Published <?= h($activeTerms['published_at']) ?> UTC</p>
                                <p style="white-space:pre-wrap; margin-top:8px;"><?= h($activeTerms['body_text']) ?></p>
                            </details>
                        <?php endif; ?>
                        <label>Customer / authorized signer's full name<input name="signer_name" maxlength="160" required autocomplete="name" value="<?= h($values['signer_name'] ?? $draft['customer_name']) ?>"></label>
                        <label>Terms version shown to the customer<input name="terms_version" maxlength="40" value="<?= h($values['terms_version']) ?>" required placeholder="For example: Intake terms v1"></label>
                        <div class="signature-pad-wrap">
                            <div class="signature-pad-heading"><strong>Customer signature</strong><span>Sign using touch, mouse or trackpad.</span></div>
                            <canvas data-signature-canvas width="1200" height="320" role="img" aria-label="Customer signature drawing area"></canvas>
                            <div class="signature-pad-actions">
                                <button type="button" class="secondary-btn" data-signature-clear>Clear signature</button>
                                <span data-signature-status role="status" aria-live="polite">No signature captured.</span>
                            </div>
                        </div>
                        <label>Or upload a photograph/scan of the signed paper form<input type="file" name="signed_form" accept="image/jpeg,image/png" required></label>
                        <p class="form-help">A drawn signature is saved as a private PNG evidence file. Paper-form uploads remain supported as a fallback. JPEG or PNG up to 5 MB; choose photos again after editing or a validation error.</p>
                        <label class="check-row"><input type="checkbox" name="signature_confirmed" value="1" required<?= $values['signature_confirmed'] === '1' ? ' checked' : '' ?>>The customer confirms that staff showed the approved intake-terms document for the version above, reviewed the intake details and recorded condition with them, and that they agree to this acknowledgement.</label>
                    </fieldset>
                    <label class="check-row"><input type="checkbox" name="duplicate_confirmed" value="1" required<?= $values[
                        'duplicate_confirmed'
                    ] === '1'
                        ? ' checked'
                        : '' ?>>I checked the workbench for an existing intake for each device.</label>
                    <button class="logout-btn" name="intent" value="review">Review issuance</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>

