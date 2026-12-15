<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Helpers;

$intakeDraft = is_array($intakeDraft ?? null) ? $intakeDraft : [];
$intakeErrors = is_array($intakeErrors ?? null) ? $intakeErrors : [];
$value = static fn(string $key, string $fallback = ''): string => is_string($intakeDraft[$key] ?? null) ? $intakeDraft[$key] : $fallback;
$selectedIssues = is_array($intakeDraft['selected_issues'] ?? null) ? array_filter($intakeDraft['selected_issues'], 'is_string') : [];
$fieldIds = [
    'customer_name' => 'inpCustomerName', 'contact_number' => 'inpCustomerPhone', 'email' => 'inpCustomerEmail',
    'existing_customer_id' => 'inpCustomerLookup', 'device_type' => 'selDeviceType', 'device_type_other' => 'inpDeviceTypeOther',
    'brand' => 'selBrand', 'brand_other' => 'inpBrandOther', 'model' => 'selModel', 'model_other' => 'inpModelOther',
    'serial_imei' => 'inpSerial', 'accessories' => 'inpAccessories', 'technician_id' => 'selTechnician',
    'selected_issues' => 'inpIssueOther', 'reported_issue' => 'inpIssueOther', 'reported_issue_other' => 'inpIssueOther',
    'intake_type' => 'intakeTypeSelect', 'courier_name' => 'inpCourier', 'courier_tracking_no' => 'inpTracking',
    'arrival_condition_notes' => 'inpArrivalNotes', 'intake_photo' => 'inpIntakePhoto',
    'customer_acknowledged' => 'chkAck',
];
$errorMarkup = static function (string $field) use ($intakeErrors): string {
    return isset($intakeErrors[$field])
        ? '<p class="rt-intake__field-error" id="error-' . Helpers::e($field) . '">' . Helpers::e($intakeErrors[$field]) . '</p>' : '';
};
$errorAttributes = static function (string $field) use ($intakeErrors): string {
    return isset($intakeErrors[$field]) ? ' aria-invalid="true" aria-describedby="error-' . Helpers::e($field) . '"' : '';
};
$staff = Auth::user();
$issueOptions = $catalog['issues'] ?? [];
$knownIssues = array_column($issueOptions, 'title');
foreach ($selectedIssues as $previousIssue) {
    if (!in_array($previousIssue, $knownIssues, true)) {
        $issueOptions[] = ['title' => $previousIssue, 'category' => 'Previously selected', 'device_type_id' => null];
    }
}
$stepLabels = ['Customer', 'Device & issues', 'Arrival', 'Review & create'];
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<link rel="stylesheet" href="<?= Helpers::e(Helpers::url('/assets/css/intake-workflow.css')) ?>">
<div class="rt-intake" id="intakeWorkspace">
    <header class="rt-intake__header">
        <div>
            <p class="rt-intake__eyebrow">Cash desk · <?= Helpers::e($staff['branch_name'] ?? 'Your branch') ?></p>
            <h1>New device intake</h1>
            <p>Record the customer, check the device, and review the details before creating a ticket.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= Helpers::e(Helpers::url('/cashier')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Cash desk</a>
    </header>

    <?php if ($intakeErrors): ?>
        <section id="intakeErrors" class="rt-intake__errors" aria-labelledby="intakeErrorTitle" tabindex="-1" role="alert">
            <h2 id="intakeErrorTitle">Please check these details</h2>
            <p>Your entered details have been kept. If you attached a photo, select it again.</p>
            <ul>
                <?php foreach ($intakeErrors as $field => $message): ?>
                    <li><?php if (isset($fieldIds[$field])): ?><a href="#<?= Helpers::e($fieldIds[$field]) ?>" data-intake-error-link><?= Helpers::e($message) ?></a><?php else: ?><?= Helpers::e($message) ?><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <nav id="intakeStepNav" class="rt-intake__steps" aria-label="Intake steps" hidden>
        <ol><?php foreach ($stepLabels as $index => $label): ?>
            <li><button type="button" data-intake-go="<?= $index ?>" aria-controls="intake-step-<?= $index ?>"><span aria-hidden="true"><?= $index + 1 ?></span><?= Helpers::e($label) ?></button></li>
        <?php endforeach; ?></ol>
    </nav>
    <p id="intakeStepStatus" class="rt-intake__step-status" role="status" aria-live="polite" hidden></p>
    <noscript><p class="rt-intake__notice">All intake sections are shown below. Select catalog values or choose Other and fill in the matching text field, then create the ticket once.</p></noscript>

    <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/intake')) ?>" enctype="multipart/form-data" id="intakeForm" autocomplete="off">
        <?= Csrf::field() ?>
        <input type="hidden" name="intake_submission_token" value="<?= Helpers::e($intakeSubmissionToken ?? '') ?>">
        <input type="hidden" name="existing_customer_id" id="inpExistingCustomerId" value="<?= Helpers::e($value('existing_customer_id')) ?>">

        <section id="intake-step-0" class="rt-intake__section" data-intake-step="0" aria-labelledby="intakeCustomerHeading">
            <div class="rt-intake__section-heading"><span class="rt-intake__step-number" aria-hidden="true">01</span><div><h2 id="intakeCustomerHeading" tabindex="-1">Customer details</h2><p>Find a returning customer or enter their contact details.</p></div></div>
            <div class="rt-intake__lookup" id="intakeLookupBlock" hidden>
                <label for="inpCustomerLookup" class="form-label">Find a returning customer</label>
                <input type="search" id="inpCustomerLookup" class="form-control" placeholder="Search by name, phone, or email" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="customerLookupMenu" autocomplete="off"<?= $errorAttributes('existing_customer_id') ?>>
                <div id="customerLookupMenu" class="rt-intake__lookup-menu" role="listbox" aria-label="Matching customers" hidden></div>
                <p id="intakeLookupStatus" class="rt-intake__help" role="status" aria-live="polite"></p>
                <?= $errorMarkup('existing_customer_id') ?>
            </div>
            <div id="intakeCustomerMatch" class="rt-intake__notice" hidden><span id="intakeCustomerMatchText"></span><button type="button" id="intakeClearCustomer" class="btn btn-link">Use entered details as a new customer</button></div>
            <div class="rt-intake__fields">
                <div class="rt-intake__field rt-intake__field--full">
                    <label class="form-label" for="inpCustomerName">Customer full name <span aria-hidden="true">*</span></label>
                    <input type="text" name="customer_name" id="inpCustomerName" class="form-control" required maxlength="120" value="<?= Helpers::e($value('customer_name')) ?>" autocomplete="name"<?= $errorAttributes('customer_name') ?>>
                    <?= $errorMarkup('customer_name') ?>
                </div>
                <div class="rt-intake__field">
                    <label class="form-label" for="inpCustomerPhone">Contact number <span aria-hidden="true">*</span></label>
                    <div class="input-group"><input type="tel" name="contact_number" id="inpCustomerPhone" class="form-control" required maxlength="30" value="<?= Helpers::e($value('contact_number')) ?>" placeholder="09171234567 or +639171234567" autocomplete="tel"<?= $errorAttributes('contact_number') ?>><button type="button" class="btn btn-outline-secondary" data-verify-channel="phone" data-verify-input="#inpCustomerPhone">Verify</button></div>
                    <p class="rt-intake__help">The last four digits become the ticket's portal PIN.</p>
                    <?= $errorMarkup('contact_number') ?>
                </div>
                <div class="rt-intake__field">
                    <label class="form-label" for="inpCustomerEmail">Email address <span aria-hidden="true">*</span></label>
                    <div class="input-group"><input type="email" name="email" id="inpCustomerEmail" class="form-control" required maxlength="150" value="<?= Helpers::e($value('email')) ?>" autocomplete="email"<?= $errorAttributes('email') ?>><button type="button" class="btn btn-outline-secondary" data-verify-channel="email" data-verify-input="#inpCustomerEmail">Verify</button></div>
                    <?= $errorMarkup('email') ?>
                </div>
            </div>
        </section>

        <section id="intake-step-1" class="rt-intake__section" data-intake-step="1" aria-labelledby="intakeDeviceHeading">
            <div class="rt-intake__section-heading"><span class="rt-intake__step-number" aria-hidden="true">02</span><div><h2 id="intakeDeviceHeading" tabindex="-1">Device & reported issues</h2><p>Select catalog details or describe an unlisted device.</p></div></div>
            <div class="rt-intake__fields">
                <?php foreach ([['device_type', 'Device type', 'selDeviceType', 'inpDeviceTypeOther', 'types', 60], ['brand', 'Brand', 'selBrand', 'inpBrandOther', 'brands', 80], ['model', 'Model', 'selModel', 'inpModelOther', 'models', 100]] as [$field, $label, $selectId, $otherId, $catalogKey, $maxLength]): ?>
                    <div class="rt-intake__field">
                        <label for="<?= $selectId ?>" class="form-label"><?= $label ?> <span aria-hidden="true">*</span></label>
                        <select name="<?= $field ?>" id="<?= $selectId ?>" class="form-select" required<?= $errorAttributes($field) ?>>
                            <option value="">Select <?= strtolower($label) ?>…</option>
                            <?php $present = false; foreach ($catalog[$catalogKey] as $row): $chosen = $value($field) === $row['name']; $present = $present || $chosen; ?>
                                <option value="<?= Helpers::e($row['name']) ?>" data-type-id="<?= (int) ($row['device_type_id'] ?? ($field === 'device_type' ? $row['id'] : 0)) ?>" data-brand-id="<?= (int) ($row['brand_id'] ?? ($field === 'brand' ? $row['id'] : 0)) ?>" <?= $chosen ? 'selected' : '' ?>><?= Helpers::e($row['name'] . ($field === 'brand' ? ' — ' . $row['type_name'] : ($field === 'model' ? ' — ' . $row['brand_name'] : ''))) ?></option>
                            <?php endforeach; ?>
                            <?php if (!$present && $value($field) !== '' && $value($field) !== '__other__'): ?><option value="<?= Helpers::e($value($field)) ?>" selected><?= Helpers::e($value($field)) ?> (previous entry)</option><?php endif; ?>
                            <option value="__other__" <?= $value($field) === '__other__' ? 'selected' : '' ?>>Other — enter below</option>
                        </select>
                        <?= $errorMarkup($field) ?>
                        <div class="rt-intake__other" data-other-for="<?= $field ?>">
                            <label for="<?= $otherId ?>" class="form-label">If Other, specify <?= strtolower($label) ?></label>
                            <input type="text" name="<?= $field ?>_other" id="<?= $otherId ?>" class="form-control" maxlength="<?= $maxLength ?>" value="<?= Helpers::e($value($field . '_other')) ?>"<?= $errorAttributes($field . '_other') ?>>
                            <?= $errorMarkup($field . '_other') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="rt-intake__field"><label for="inpSerial" class="form-label">Serial / IMEI <span aria-hidden="true">*</span></label><input type="text" name="serial_imei" id="inpSerial" class="form-control font-monospace" required maxlength="100" value="<?= Helpers::e($value('serial_imei')) ?>"<?= $errorAttributes('serial_imei') ?>><?= $errorMarkup('serial_imei') ?></div>
                <div class="rt-intake__field"><label for="inpAccessories" class="form-label">Included accessories</label><input type="text" name="accessories" id="inpAccessories" class="form-control" maxlength="255" value="<?= Helpers::e($value('accessories')) ?>" placeholder="Charger, case, bag…"<?= $errorAttributes('accessories') ?>><?= $errorMarkup('accessories') ?></div>
                <div class="rt-intake__field"><label for="selTechnician" class="form-label">Assign technician</label><select name="technician_id" id="selTechnician" class="form-select"<?= $errorAttributes('technician_id') ?>><option value="">Assign later</option><?php foreach ($technicians as $tech): ?><option value="<?= (int) $tech['id'] ?>" <?= $value('technician_id') === (string) $tech['id'] ? 'selected' : '' ?>><?= Helpers::e($tech['full_name']) ?></option><?php endforeach; ?></select><p class="rt-intake__help">Only active technicians from this branch are listed.</p><?= $errorMarkup('technician_id') ?></div>
                <div class="rt-intake__field--full" id="saveToCatalogWrap"><label class="rt-intake__check"><input type="checkbox" class="form-check-input" name="save_to_catalog" value="1" id="chkSaveCatalog" <?= $value('save_to_catalog', '1') === '1' ? 'checked' : '' ?>><span>Save custom device details to the catalog for future intakes</span></label></div>
            </div>
            <fieldset class="rt-intake__issue-group" id="intakeIssues"><legend>Reported issues <span aria-hidden="true">*</span></legend><p class="rt-intake__help">Select the issues that apply, describe another issue, or do both.</p>
                <div class="rt-intake__issues"><?php foreach ($issueOptions as $index => $issue): ?>
                    <label class="rt-intake__check rt-intake__issue" data-issue-type="<?= (int) ($issue['device_type_id'] ?? 0) ?>"><input type="checkbox" class="form-check-input" name="selected_issues[]" value="<?= Helpers::e($issue['title']) ?>" <?= in_array($issue['title'], $selectedIssues, true) ? 'checked' : '' ?>><span><?= Helpers::e($issue['title']) ?><small><?= Helpers::e($issue['category'] ?? '') ?></small></span></label>
                <?php endforeach; ?></div>
                <label class="form-label mt-3" for="inpIssueOther">Other issue or additional details</label><textarea name="reported_issue_other" id="inpIssueOther" class="form-control" rows="3" maxlength="4000" placeholder="Describe what the customer reported…"<?= $errorAttributes('reported_issue') ?>><?= Helpers::e($value('reported_issue_other', $value('reported_issue'))) ?></textarea>
                <?= $errorMarkup('reported_issue') ?><?= $errorMarkup('reported_issue_other') ?><?= $errorMarkup('selected_issues') ?>
            </fieldset>
            <a class="rt-intake__catalog-link" href="<?= Helpers::e(Helpers::url('/catalog')) ?>" target="_blank" rel="noopener">Open catalog in a new tab <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
        </section>

        <section id="intake-step-2" class="rt-intake__section" data-intake-step="2" aria-labelledby="intakeArrivalHeading">
            <div class="rt-intake__section-heading"><span class="rt-intake__step-number" aria-hidden="true">03</span><div><h2 id="intakeArrivalHeading" tabindex="-1">Arrival details</h2><p>Record how the device reached the branch.</p></div></div>
            <div class="rt-intake__fields"><div class="rt-intake__field"><label class="form-label" for="intakeTypeSelect">Intake type <span aria-hidden="true">*</span></label><select name="intake_type" id="intakeTypeSelect" class="form-select"<?= $errorAttributes('intake_type') ?>><option value="Walk-in" <?= $value('intake_type', 'Walk-in') === 'Walk-in' ? 'selected' : '' ?>>Walk-in</option><option value="Mail-in" <?= $value('intake_type') === 'Mail-in' ? 'selected' : '' ?>>Mail-in</option></select><?= $errorMarkup('intake_type') ?></div></div>
            <div id="mailInFields" class="rt-intake__mail"><h3>Mail-in shipment</h3><p class="rt-intake__help">For mail-in devices, enter the courier and tracking or booking number. Condition notes and a photo are optional.</p><div class="rt-intake__fields">
                <div class="rt-intake__field"><label for="inpCourier" class="form-label">Courier name <span aria-hidden="true">*</span></label><input type="text" name="courier_name" id="inpCourier" class="form-control" maxlength="100" value="<?= Helpers::e($value('courier_name')) ?>" data-mail-required <?= $value('intake_type') === 'Mail-in' ? 'required' : '' ?><?= $errorAttributes('courier_name') ?>><?= $errorMarkup('courier_name') ?></div>
                <div class="rt-intake__field"><label for="inpTracking" class="form-label">Tracking / booking number <span aria-hidden="true">*</span></label><input type="text" name="courier_tracking_no" id="inpTracking" class="form-control font-monospace" maxlength="100" value="<?= Helpers::e($value('courier_tracking_no')) ?>" data-mail-required <?= $value('intake_type') === 'Mail-in' ? 'required' : '' ?><?= $errorAttributes('courier_tracking_no') ?>><?= $errorMarkup('courier_tracking_no') ?></div>
                <div class="rt-intake__field--full"><label for="inpArrivalNotes" class="form-label">Arrival condition notes</label><textarea name="arrival_condition_notes" id="inpArrivalNotes" class="form-control" rows="3" maxlength="4000"<?= $errorAttributes('arrival_condition_notes') ?>><?= Helpers::e($value('arrival_condition_notes')) ?></textarea><?= $errorMarkup('arrival_condition_notes') ?></div>
                <div class="rt-intake__field--full"><label for="inpIntakePhoto" class="form-label">Arrival photo</label><input type="file" name="intake_photo" id="inpIntakePhoto" class="form-control" accept="image/jpeg,image/png,image/webp"<?= $errorAttributes('intake_photo') ?>><p class="rt-intake__help">Optional JPG, PNG, or WebP, up to 2 MB. Photos must be selected again after a server validation error.</p><?= $errorMarkup('intake_photo') ?></div>
            </div></div>
        </section>

        <section id="intake-step-3" class="rt-intake__section" data-intake-step="3" aria-labelledby="intakeReviewHeading">
            <div class="rt-intake__section-heading"><span class="rt-intake__step-number" aria-hidden="true">04</span><div><h2 id="intakeReviewHeading" tabindex="-1">Review & create</h2><p>Confirm the details with the customer. Creating the ticket opens its printable intake slip.</p></div></div>
            <div id="intakeReviewCard" class="rt-intake__review" hidden><dl id="intakeReviewSummary"></dl></div>
            <label class="rt-intake__check rt-intake__ack"><input type="checkbox" class="form-check-input" id="chkAck" name="customer_acknowledged" value="1" required <?= $value('customer_acknowledged') === '1' ? 'checked' : '' ?><?= $errorAttributes('customer_acknowledged') ?>><span>I reviewed the device condition, included accessories, and 30-day unclaimed storage policy with the customer.</span></label>
            <?= $errorMarkup('customer_acknowledged') ?>
            <p class="rt-intake__help">Only the final Create ticket button submits the intake. Going back keeps the details you entered.</p>
        </section>
        <div class="rt-intake__actions">
            <button type="button" class="btn btn-outline-secondary" id="intakeBack" hidden><i class="bi bi-arrow-left" aria-hidden="true"></i> Back</button>
            <span id="intakeActionHint" class="rt-intake__help">Fields marked * are required.</span>
            <button type="button" class="btn btn-primary" id="intakeNext" hidden>Continue <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            <button type="submit" class="btn btn-primary" id="intakeSubmit"><i class="bi bi-check2" aria-hidden="true"></i> Create ticket & print slip</button>
        </div>
        <p id="intakeSubmitStatus" class="rt-intake__submit-status" role="status" aria-live="polite"></p>
    </form>
</div>
<script id="intakeWorkflowConfig" type="application/json"><?= json_encode(['catalog' => $catalog, 'errors' => array_keys($intakeErrors), 'fieldIds' => $fieldIds, 'lookupUrl' => Helpers::url('/api/v1/customers/lookup')], $jsonFlags) ?></script>
<script src="<?= Helpers::e(Helpers::url('/assets/js/intake-workflow.js')) ?>" defer></script>
