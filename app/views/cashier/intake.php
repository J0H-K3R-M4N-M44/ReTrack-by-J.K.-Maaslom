<?php
use App\Core\Csrf;
use App\Core\Helpers;
?>
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-plus-circle me-2 text-primary"></i>New Device Intake</span>
        <div class="d-flex gap-2">
            <a href="<?= Helpers::e(Helpers::url('/catalog')) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-collection"></i>Manage Catalog
            </a>
            <a href="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>Cash Desk
            </a>
        </div>
    </div>
    <div class="card-body p-3 p-lg-4">
        <form method="POST" action="<?= Helpers::e(Helpers::url('/cashier/intake')) ?>" enctype="multipart/form-data" id="intakeForm">
            <?= Csrf::field() ?>

            <!-- 1. Customer Information (with Returning Customer Lookup to prevent duplicates) -->
            <div class="mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h6 class="text-uppercase text-muted small fw-bold mb-0" style="letter-spacing:0.05em;">1. Customer Information</h6>
                    <div class="position-relative" style="min-width:250px;max-width:340px;flex:1;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-person-search"></i></span>
                            <input type="text" id="inpCustomerLookup" class="form-control" placeholder="Search returning customer (name/phone/email)…" autocomplete="off">
                        </div>
                        <div id="customerLookupMenu" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index:1020;top:100%;max-height:200px;overflow-y:auto;"></div>
                    </div>
                </div>
                <input type="hidden" name="existing_customer_id" id="inpExistingCustomerId" value="">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label" for="inpCustomerName">Customer Full Name *</label>
                        <input type="text" name="customer_name" id="inpCustomerName" class="form-control form-control-sm" required placeholder="e.g. Juan Dela Cruz">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="inpCustomerPhone">Contact Number * <span class="text-muted fw-normal">(Last 4 digits = PIN)</span></label>
                        <div class="input-group input-group-sm">
                            <input type="tel" name="contact_number" id="inpCustomerPhone" class="form-control" required placeholder="09171234567">
                            <button type="button" class="btn btn-outline-primary text-nowrap" data-verify-channel="phone" data-verify-input="#inpCustomerPhone">Verify</button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="inpCustomerEmail">Email Address *</label>
                        <div class="input-group input-group-sm">
                            <input type="email" name="email" id="inpCustomerEmail" class="form-control" required placeholder="customer@example.com">
                            <button type="button" class="btn btn-outline-primary text-nowrap" data-verify-channel="email" data-verify-input="#inpCustomerEmail">Verify</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Cascading Device Comboboxes (Type -> Brand -> Model, Type only on "Other") -->
            <div class="border-top pt-3 mb-3">
                <h6 class="text-uppercase text-muted small fw-bold mb-2" style="letter-spacing:0.05em;">2. Device Details <span class="text-muted fw-normal text-lowercase">(pick from catalog; type only when choosing "Other")</span></h6>
                <div class="row g-2">
                    <!-- Device Type -->
                    <div class="col-md-3">
                        <label class="form-label" for="selDeviceType">Device Type *</label>
                        <select name="device_type" id="selDeviceType" class="form-select form-select-sm" required>
                            <option value="">Select type…</option>
                            <?php foreach ($catalog['types'] as $t): ?>
                                <option value="<?= Helpers::e($t['name']) ?>" data-type-id="<?= (int) $t['id'] ?>"><?= Helpers::e($t['name']) ?></option>
                            <?php endforeach; ?>
                            <option value="__other__">Other (specify…)</option>
                        </select>
                        <input type="text" name="device_type_other" id="inpDeviceTypeOther" class="form-control form-control-sm mt-2 d-none" placeholder="Enter custom device type">
                    </div>

                    <!-- Device Brand -->
                    <div class="col-md-3">
                        <label class="form-label" for="selBrand">Brand *</label>
                        <select name="brand" id="selBrand" class="form-select form-select-sm" required>
                            <option value="">Select brand…</option>
                        </select>
                        <input type="text" name="brand_other" id="inpBrandOther" class="form-control form-control-sm mt-2 d-none" placeholder="Enter custom brand">
                    </div>

                    <!-- Device Model -->
                    <div class="col-md-3">
                        <label class="form-label" for="selModel">Model *</label>
                        <select name="model" id="selModel" class="form-select form-select-sm" required>
                            <option value="">Select model…</option>
                        </select>
                        <input type="text" name="model_other" id="inpModelOther" class="form-control form-control-sm mt-2 d-none" placeholder="Enter custom model">
                    </div>

                    <!-- Serial / IMEI -->
                    <div class="col-md-3">
                        <label class="form-label">Serial / IMEI *</label>
                        <input type="text" name="serial_imei" class="form-control form-control-sm font-monospace" required placeholder="Serial or IMEI">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Included Accessories</label>
                        <input type="text" name="accessories" class="form-control form-control-sm" placeholder="Charger, protective case, bag...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Assign Technician (Same Branch)</label>
                        <select name="technician_id" class="form-select form-select-sm">
                            <option value="">Assign later</option>
                            <?php foreach ($technicians as $tech): ?>
                                <option value="<?= (int) $tech['id'] ?>"><?= Helpers::e($tech['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 d-none" id="saveToCatalogWrap">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="chkSaveCatalog" name="save_to_catalog" value="1" checked>
                            <label class="form-check-label small text-muted" for="chkSaveCatalog">
                                Save custom Type / Brand / Model into the Shop Catalog for future intakes
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Damages / Issues Picker (Combobox + Multi-Select Chips + "Other" Textarea) -->
            <div class="border-top pt-3 mb-3">
                <h6 class="text-uppercase text-muted small fw-bold mb-2" style="letter-spacing:0.05em;">3. Reported Damages / Issues *</h6>
                <div class="row g-2 align-items-start">
                    <div class="col-md-6">
                        <select id="selIssuePicker" class="form-select form-select-sm" aria-label="Pick a common damage or issue">
                            <option value="">Pick a common damage / issue…</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <div id="selectedIssuesChips" class="d-flex flex-wrap gap-1 align-items-center" style="min-height:31px;">
                            <span class="small text-muted" id="noIssuesHint">No issues selected yet.</span>
                        </div>
                        <div id="selectedIssuesInputs"></div>
                    </div>
                    <div class="col-12 d-none" id="issueOtherWrap">
                        <label class="form-label" for="inpIssueOther">Specify Other Damage / Issue *</label>
                        <textarea name="reported_issue_other" id="inpIssueOther" class="form-control form-control-sm" rows="2" placeholder="Describe the custom damage or issue in detail…"></textarea>
                    </div>
                </div>
            </div>

            <!-- 4. Intake Method & Customer Acknowledgment -->
            <div class="border-top pt-3 mb-3">
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="chkAck" required>
                    <label class="form-check-label small" for="chkAck">
                        <strong>Customer Acknowledgment:</strong> Device condition, included accessories, and 30-day unclaimed storage policy were reviewed with the customer.
                    </label>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Intake Type *</label>
                        <select name="intake_type" id="intakeTypeSelect" class="form-select form-select-sm">
                            <option value="Walk-in">Walk-in</option>
                            <option value="Mail-in">Mail-in</option>
                        </select>
                    </div>
                    <div class="col-md-8 text-md-end">
                        <a href="<?= Helpers::e(Helpers::url('/cashier')) ?>" class="btn btn-outline-secondary btn-sm me-1">Cancel</a>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                            <i class="bi bi-check-lg"></i>Create Ticket & Print Slip
                        </button>
                    </div>
                </div>

                <div id="mailInFields" class="rounded-3 border bg-light p-3 mt-3 d-none">
                    <div class="fw-semibold small mb-2"><i class="bi bi-truck me-1 text-primary"></i>Mail-in Courier Information</div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label">Courier Name</label>
                            <input type="text" name="courier_name" class="form-control form-control-sm" placeholder="LBC, J&T, Lalamove...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Courier Tracking No.</label>
                            <input type="text" name="courier_tracking_no" class="form-control form-control-sm font-monospace" placeholder="Tracking number">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Arrival Photo (Optional, Max 2MB)</label>
                            <input type="file" name="intake_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Arrival Condition Notes</label>
                            <textarea name="arrival_condition_notes" class="form-control form-control-sm" rows="2" placeholder="Package condition, visible scratches or dents upon arrival..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const CATALOG = <?= json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const selType = document.getElementById('selDeviceType');
    const inpTypeOther = document.getElementById('inpDeviceTypeOther');
    const selBrand = document.getElementById('selBrand');
    const inpBrandOther = document.getElementById('inpBrandOther');
    const selModel = document.getElementById('selModel');
    const inpModelOther = document.getElementById('inpModelOther');

    const selIssue = document.getElementById('selIssuePicker');
    const chipsHost = document.getElementById('selectedIssuesChips');
    const inputsHost = document.getElementById('selectedIssuesInputs');
    const issueOtherWrap = document.getElementById('issueOtherWrap');
    const inpIssueOther = document.getElementById('inpIssueOther');

    const pickedIssues = new Set();
    let otherIssueEnabled = false;

    function toggleOtherInput(inputEl, show) {
        inputEl.classList.toggle('d-none', !show);
        inputEl.required = show;
        if (show) inputEl.focus();
        else inputEl.value = '';
    }

    function populateIssues(typeId) {
        const list = CATALOG.issues.filter(i => !i.device_type_id || Number(i.device_type_id) === Number(typeId));
        selIssue.innerHTML = '<option value="">Pick a common damage / issue…</option>';
        list.forEach(i => {
            const opt = document.createElement('option');
            opt.value = i.title;
            opt.textContent = `[${i.category}] ${i.title}`;
            selIssue.appendChild(opt);
        });
        const otherOpt = document.createElement('option');
        otherOpt.value = '__other__';
        otherOpt.textContent = 'Other (specify custom damage…)';
        selIssue.appendChild(otherOpt);
    }

    function renderIssueChips() {
        chipsHost.innerHTML = '';
        inputsHost.innerHTML = '';

        if (pickedIssues.size === 0 && !otherIssueEnabled) {
            chipsHost.innerHTML = '<span class="small text-muted">No issues selected yet.</span>';
            return;
        }

        pickedIssues.forEach(title => {
            const chip = document.createElement('span');
            chip.className = 'badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1 px-2 py-1';
            chip.innerHTML = `<span>${title.replace(/</g, '&lt;')}</span><button type="button" class="btn-close" style="font-size:0.55rem;" aria-label="Remove"></button>`;
            chip.querySelector('button').addEventListener('click', () => {
                pickedIssues.delete(title);
                renderIssueChips();
            });
            chipsHost.appendChild(chip);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'selected_issues[]';
            hidden.value = title;
            inputsHost.appendChild(hidden);
        });

        if (otherIssueEnabled) {
            const chip = document.createElement('span');
            chip.className = 'badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle d-inline-flex align-items-center gap-1 px-2 py-1';
            chip.innerHTML = '<span>Other (custom)</span><button type="button" class="btn-close" style="font-size:0.55rem;" aria-label="Remove other"></button>';
            chip.querySelector('button').addEventListener('click', () => {
                otherIssueEnabled = false;
                issueOtherWrap.classList.add('d-none');
                inpIssueOther.required = false;
                inpIssueOther.value = '';
                renderIssueChips();
            });
            chipsHost.appendChild(chip);
        }
    }

    const saveCatWrap = document.getElementById('saveToCatalogWrap');
    function syncSaveCatVisibility() {
        const anyOther = selType.value === '__other__' || selBrand.value === '__other__' || selModel.value === '__other__';
        if (saveCatWrap) saveCatWrap.classList.toggle('d-none', !anyOther);
    }

    function populateBrands(typeId, selectedBrandId = null) {
        const brands = typeId
            ? CATALOG.brands.filter(b => Number(b.device_type_id) === Number(typeId))
            : CATALOG.brands;

        selBrand.innerHTML = '<option value="">Select brand…</option>';
        brands.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.name;
            opt.dataset.brandId = b.id;
            opt.dataset.typeId = b.device_type_id;
            opt.textContent = typeId ? b.name : `${b.name} (${b.type_name})`;
            if (selectedBrandId && Number(b.id) === Number(selectedBrandId)) {
                opt.selected = true;
            }
            selBrand.appendChild(opt);
        });
        selBrand.insertAdjacentHTML('beforeend', '<option value="__other__">Other (specify…)</option>');
        selBrand.disabled = false;
        return brands;
    }

    function populateModels(brandId, typeId = null, selectedModelName = null) {
        let models = CATALOG.models;
        if (brandId) {
            models = CATALOG.models.filter(m => Number(m.brand_id) === Number(brandId));
        } else if (typeId) {
            models = CATALOG.models.filter(m => Number(m.device_type_id) === Number(typeId));
        }

        selModel.innerHTML = '<option value="">Select model…</option>';
        models.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.name;
            opt.dataset.brandId = m.brand_id;
            opt.dataset.typeId = m.device_type_id;
            opt.textContent = brandId ? m.name : `${m.name} (${m.brand_name})`;
            if (selectedModelName && m.name === selectedModelName) {
                opt.selected = true;
            }
            selModel.appendChild(opt);
        });
        selModel.insertAdjacentHTML('beforeend', '<option value="__other__">Other (specify…)</option>');
        selModel.disabled = false;
    }

    function selectTypeById(typeId) {
        for (const opt of selType.options) {
            if (Number(opt.dataset.typeId) === Number(typeId)) {
                selType.value = opt.value;
                return;
            }
        }
    }

    // Type -> Brand -> Model cascade (auto-selects single brand like Apple for iOS/MacBook)
    selType.addEventListener('change', () => {
        const val = selType.value;
        const typeId = selType.options[selType.selectedIndex]?.dataset.typeId || null;

        populateIssues(typeId);

        if (val === '__other__') {
            toggleOtherInput(inpTypeOther, true);
            selBrand.innerHTML = '<option value="__other__" selected>Other (specify…)</option>';
            toggleOtherInput(inpBrandOther, true);
            selModel.innerHTML = '<option value="__other__" selected>Other (specify…)</option>';
            toggleOtherInput(inpModelOther, true);
            syncSaveCatVisibility();
            return;
        }

        toggleOtherInput(inpTypeOther, false);
        toggleOtherInput(inpBrandOther, false);
        toggleOtherInput(inpModelOther, false);

        const brands = populateBrands(typeId);
        if (typeId && brands.length === 1) {
            // Auto-select sole brand (e.g. Apple under iOS or MacBook) so Models unlock in 1 click
            populateBrands(typeId, brands[0].id);
            populateModels(brands[0].id, typeId);
        } else {
            populateModels(null, typeId);
        }
        syncSaveCatVisibility();
    });

    // Brand -> Model cascade (also auto-selects Type if user picked Brand first)
    selBrand.addEventListener('change', () => {
        const val = selBrand.value;
        const selOpt = selBrand.options[selBrand.selectedIndex];
        const brandId = selOpt?.dataset.brandId || null;
        const brandTypeId = selOpt?.dataset.typeId || null;

        if (val === '__other__') {
            toggleOtherInput(inpBrandOther, true);
            selModel.innerHTML = '<option value="__other__" selected>Other (specify…)</option>';
            toggleOtherInput(inpModelOther, true);
            syncSaveCatVisibility();
            return;
        }

        toggleOtherInput(inpBrandOther, false);
        toggleOtherInput(inpModelOther, false);

        if (brandTypeId && !selType.value) {
            selectTypeById(brandTypeId);
            populateIssues(brandTypeId);
            populateBrands(brandTypeId, brandId);
        }
        populateModels(brandId, brandTypeId);
        syncSaveCatVisibility();
    });

    // Model change (also auto-selects Type & Brand if user picked Model directly!)
    selModel.addEventListener('change', () => {
        const val = selModel.value;
        const selOpt = selModel.options[selModel.selectedIndex];
        const modelBrandId = selOpt?.dataset.brandId || null;
        const modelTypeId = selOpt?.dataset.typeId || null;

        if (val === '__other__') {
            toggleOtherInput(inpModelOther, true);
            syncSaveCatVisibility();
            return;
        }

        toggleOtherInput(inpModelOther, false);
        if (modelTypeId && modelBrandId && (!selType.value || !selBrand.value)) {
            selectTypeById(modelTypeId);
            populateIssues(modelTypeId);
            populateBrands(modelTypeId, modelBrandId);
            populateModels(modelBrandId, modelTypeId, val);
        }
        syncSaveCatVisibility();
    });

    // Initialize all dropdowns immediately so Brand & Model are ALWAYS responsive on load
    populateBrands(null);
    populateModels(null, null);

    // Returning Customer Lookup Autocomplete
    const lookupInp = document.getElementById('inpCustomerLookup');
    const lookupMenu = document.getElementById('customerLookupMenu');
    const existingIdInp = document.getElementById('inpExistingCustomerId');
    const nameInp = document.getElementById('inpCustomerName');
    const phoneInp = document.getElementById('inpCustomerPhone');
    const emailInp = document.getElementById('inpCustomerEmail');
    let lookupTimer = null;

    if (lookupInp && lookupMenu) {
        lookupInp.addEventListener('input', () => {
            clearTimeout(lookupTimer);
            const q = lookupInp.value.trim();
            if (q.length < 2) {
                lookupMenu.classList.add('d-none');
                lookupMenu.innerHTML = '';
                return;
            }
            lookupTimer = setTimeout(async () => {
                try {
                    const res = await fetch(<?= json_encode(Helpers::url('/api/v1/customers/lookup')) ?> + '?q=' + encodeURIComponent(q), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const json = await res.json();
                    const items = json.data?.items || [];
                    if (!items.length) {
                        lookupMenu.innerHTML = '<div class="list-group-item small text-muted">No returning customer found</div>';
                        lookupMenu.classList.remove('d-none');
                        return;
                    }
                    lookupMenu.innerHTML = '';
                    items.forEach(c => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'list-group-item list-group-item-action py-1 px-2 small';
                        btn.innerHTML = `<div class="fw-semibold">${c.full_name}</div><div class="text-muted" style="font-size:0.75rem;">${c.contact_number} · ${c.email}</div>`;
                        btn.addEventListener('click', () => {
                            existingIdInp.value = c.id;
                            nameInp.value = c.full_name;
                            phoneInp.value = c.contact_number;
                            emailInp.value = c.email;
                            lookupMenu.classList.add('d-none');
                            lookupInp.value = '';
                            if (window.RTAlerts) RTAlerts.toastInfo('Loaded returning customer: ' + c.full_name);
                        });
                        lookupMenu.appendChild(btn);
                    });
                    lookupMenu.classList.remove('d-none');
                } catch {}
            }, 220);
        });
        document.addEventListener('click', e => {
            if (!lookupMenu.contains(e.target) && e.target !== lookupInp) lookupMenu.classList.add('d-none');
        });
    }

    // Issue picker
    selIssue.addEventListener('change', () => {
        const val = selIssue.value;
        if (!val) return;
        if (val === '__other__') {
            otherIssueEnabled = true;
            issueOtherWrap.classList.remove('d-none');
            inpIssueOther.required = true;
            inpIssueOther.focus();
        } else {
            pickedIssues.add(val);
        }
        selIssue.value = '';
        renderIssueChips();
    });

    // Require at least one damage/issue before submit
    document.getElementById('intakeForm').addEventListener('submit', e => {
        if (pickedIssues.size === 0 && !otherIssueEnabled) {
            e.preventDefault();
            if (window.RTAlerts) {
                RTAlerts.error('Missing reported issue', 'Please select at least one damage/issue from the dropdown or choose "Other".');
            }
            selIssue.focus();
        }
    });

    // Mail-in fields toggle
    const intakeTypeSel = document.getElementById('intakeTypeSelect');
    const mailBox = document.getElementById('mailInFields');
    intakeTypeSel.addEventListener('change', () => {
        mailBox.classList.toggle('d-none', intakeTypeSel.value !== 'Mail-in');
    });

    // Initialize universal issues immediately
    populateIssues(null);
})();
</script>
