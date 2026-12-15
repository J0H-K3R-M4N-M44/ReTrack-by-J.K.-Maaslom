(() => {
    'use strict';
    const root = document.getElementById('intakeWorkspace');
    const form = document.getElementById('intakeForm');
    const configElement = document.getElementById('intakeWorkflowConfig');
    if (!root || !form || !configElement) return;
    let config;
    try { config = JSON.parse(configElement.textContent); } catch { return; }

    const steps = [...root.querySelectorAll('[data-intake-step]')];
    const nav = document.getElementById('intakeStepNav');
    const navigation = [...root.querySelectorAll('[data-intake-go]')];
    const back = document.getElementById('intakeBack');
    const next = document.getElementById('intakeNext');
    const submit = document.getElementById('intakeSubmit');
    const status = document.getElementById('intakeStepStatus');
    const submitStatus = document.getElementById('intakeSubmitStatus');
    const review = document.getElementById('intakeReviewSummary');
    const type = document.getElementById('selDeviceType');
    const brand = document.getElementById('selBrand');
    const model = document.getElementById('selModel');
    const otherIssue = document.getElementById('inpIssueOther');
    const photo = document.getElementById('inpIntakePhoto');
    const intakeType = document.getElementById('intakeTypeSelect');
    const mail = document.getElementById('mailInFields');
    if (steps.length !== 4 || ![nav, back, next, submit, status, review, type, brand, model, otherIssue, photo, intakeType, mail].every(Boolean)) return;

    let current = 0;
    let dirty = false;
    let submitting = false;
    const submitLabel = submit.innerHTML;
    const labels = ['Customer', 'Device & issues', 'Arrival', 'Review & create'];
    const catalog = config.catalog;
    const field = name => form.elements.namedItem(name);
    const read = name => String(field(name)?.value ?? '').trim();
    const selectedIssues = () => [...form.querySelectorAll('[name="selected_issues[]"]:checked')].map(input => input.value);

    function selectedTypeId() { return Number(type.selectedOptions[0]?.dataset.typeId) || 0; }
    function selectedBrandId() { return Number(brand.selectedOptions[0]?.dataset.brandId) || 0; }

    function options(select, rows, key, selected, preserveUnknown = false) {
        select.replaceChildren(new Option(`Select ${key}…`, ''));
        for (const row of rows) {
            const option = new Option(row.name, row.name, false, row.name === selected);
            option.dataset.typeId = String(row.device_type_id || 0);
            option.dataset.brandId = String(key === 'brand' ? row.id : row.brand_id || 0);
            select.add(option);
        }
        if (preserveUnknown && selected && selected !== '__other__' && !rows.some(row => row.name === selected)) {
            select.add(new Option(`${selected} (previous entry)`, selected, true, true));
        }
        select.add(new Option('Other — enter below', '__other__', false, selected === '__other__'));
        if (!selected) select.value = '';
    }

    function otherFields() {
        for (const select of [type, brand, model]) {
            const wrapper = root.querySelector(`[data-other-for="${select.name}"]`);
            const input = wrapper.querySelector('input');
            const active = select.value === '__other__';
            wrapper.hidden = !active;
            input.required = active;
            if (!active) input.setCustomValidity('');
        }
        document.getElementById('saveToCatalogWrap').hidden = ![type, brand, model].some(select => select.value === '__other__');
    }

    function filterIssues() {
        const id = selectedTypeId();
        root.querySelectorAll('[data-issue-type]').forEach(label => {
            const issueType = Number(label.dataset.issueType);
            label.hidden = Boolean(id && issueType && issueType !== id && !label.querySelector('input').checked);
        });
    }

    function syncCatalog(initial = false, changed = 'type') {
        const oldBrand = brand.value;
        const oldModel = model.value;
        const typeId = selectedTypeId();
        if (type.value === '__other__') {
            options(brand, [], 'brand', '__other__');
            options(model, [], 'model', '__other__');
            brand.disabled = false;
            model.disabled = false;
        } else {
            const brands = typeId ? catalog.brands.filter(row => Number(row.device_type_id) === typeId) : [];
            const keepBrand = initial || changed === 'brand' || brands.some(row => row.name === oldBrand) ? oldBrand : '';
            options(brand, brands, 'brand', keepBrand, initial);
            brand.disabled = !type.value;
            if (!brand.value && brands.length === 1) brand.value = brands[0].name;
            if (brand.value === '__other__') {
                options(model, [], 'model', '__other__');
                model.disabled = false;
            } else {
                const brandId = selectedBrandId();
                const models = catalog.models.filter(row => brandId
                    ? Number(row.brand_id) === brandId
                    : typeId && Number(row.device_type_id) === typeId);
                const keepModel = initial || models.some(row => row.name === oldModel) ? oldModel : '';
                options(model, models, 'model', keepModel, initial);
                model.disabled = !type.value || !brand.value;
            }
        }
        otherFields();
        filterIssues();
    }

    type.addEventListener('change', () => syncCatalog(false, 'type'));
    brand.addEventListener('change', () => syncCatalog(false, 'brand'));
    model.addEventListener('change', otherFields);
    function syncMail() {
        const active = intakeType.value === 'Mail-in';
        mail.hidden = !active;
        mail.querySelectorAll('input, textarea').forEach(input => {
            input.disabled = !active;
            if (input.hasAttribute('data-mail-required')) input.required = active;
            if (!active) input.setCustomValidity('');
        });
    }
    intakeType.addEventListener('change', syncMail);

    function checkRules() {
        form.querySelectorAll('input[required], textarea[required]').forEach(input => {
            if (!['checkbox', 'file'].includes(input.type)) {
                input.setCustomValidity(input.value.trim() ? '' : 'Please complete this field.');
            }
        });
        const phone = field('contact_number');
        const raw = phone.value.trim();
        const digits = raw.replace(/\D/g, '');
        phone.setCustomValidity(raw && (!/^\+?[0-9\s\-()]{7,20}$/.test(raw) || digits.length < 10 || digits.length > 15)
            ? 'Enter a valid phone number, such as 09171234567 or +639171234567.' : '');
        otherIssue.setCustomValidity(selectedIssues().length || otherIssue.value.trim()
            ? '' : 'Select at least one reported issue or describe it here.');
        const upload = photo.files?.[0];
        photo.setCustomValidity(!photo.disabled && upload && (upload.size > 2 * 1024 * 1024 || (upload.type && !['image/jpeg', 'image/png', 'image/webp'].includes(upload.type)))
            ? 'Choose a JPG, PNG, or WebP photo no larger than 2 MB.' : '');
    }

    function resolved(name) { return read(name) === '__other__' ? read(`${name}_other`) : read(name); }
    function fillReview() {
        const technician = document.getElementById('selTechnician');
        const issues = [...selectedIssues(), read('reported_issue_other')].filter(Boolean);
        const rows = [
            ['Customer', read('customer_name')], ['Contact', `${read('contact_number')}\n${read('email')}`],
            ['Customer record', read('existing_customer_id') ? 'Use the selected returning customer' : 'Create a customer record with the entered details'],
            ['Device', [resolved('device_type'), resolved('brand'), resolved('model')].join(' · ')],
            ['Serial / IMEI', read('serial_imei')], ['Accessories', read('accessories') || 'None recorded'],
            ['Reported issues', issues.join('\n')],
            ['Technician', technician.value ? technician.selectedOptions[0].textContent : 'Assign later'],
            ['Arrival', intakeType.value],
        ];
        if (intakeType.value === 'Mail-in') {
            rows.push(['Courier', `${read('courier_name')} · ${read('courier_tracking_no')}`]);
            rows.push(['Arrival condition', read('arrival_condition_notes') || 'No notes']);
            rows.push(['Arrival photo', photo.files?.[0]?.name || 'No photo selected']);
        }
        if ([type, brand, model].some(select => select.value === '__other__')) {
            rows.push(['Catalog', document.getElementById('chkSaveCatalog').checked ? 'Save the custom device details' : 'Use for this intake only']);
        }
        review.replaceChildren();
        for (const [label, value] of rows) {
            const term = document.createElement('dt');
            term.textContent = label;
            const detail = document.createElement('dd');
            detail.textContent = value;
            review.append(term, detail);
        }
    }

    function show(index, focus = true) {
        current = index;
        steps.forEach((section, position) => { section.hidden = position !== current; });
        navigation.forEach((button, position) => {
            if (position === current) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
            button.disabled = submitting;
        });
        back.hidden = current === 0;
        next.hidden = current === 3;
        submit.hidden = current !== 3;
        back.disabled = submitting;
        next.disabled = submitting;
        status.textContent = `Step ${current + 1} of 4 · ${labels[current]}`;
        document.getElementById('intakeActionHint').textContent = current === 3
            ? 'Review the details, then create the ticket once.' : 'Your entries stay in this form when you go back.';
        if (current === 3) fillReview();
        if (focus) {
            const heading = steps[current].querySelector('h2');
            heading.focus({ preventScroll: true });
            heading.scrollIntoView({ behavior: 'instant', block: 'start' });
        }
    }

    function validate(index) {
        checkRules();
        const invalid = [...steps[index].querySelectorAll('input, select, textarea')]
            .find(input => input.willValidate && !input.checkValidity());
        if (!invalid) return true;
        show(index, false);
        invalid.setAttribute('aria-invalid', 'true');
        invalid.focus({ preventScroll: true });
        invalid.scrollIntoView({ behavior: 'instant', block: 'center' });
        invalid.reportValidity();
        status.textContent = `Step ${index + 1} of 4 · Check ${labels[index].toLowerCase()} before continuing.`;
        return false;
    }

    function navigate(index) {
        if (submitting || index < 0 || index >= steps.length) return;
        if (index > current) {
            for (let position = 0; position < index; position++) if (!validate(position)) return;
        }
        show(index);
    }
    back.addEventListener('click', () => navigate(current - 1));
    next.addEventListener('click', () => navigate(current + 1));
    navigation.forEach(button => button.addEventListener('click', () => navigate(Number(button.dataset.intakeGo))));
    root.querySelectorAll('[data-intake-error-link]').forEach(link => link.addEventListener('click', event => {
        const target = document.getElementById(link.hash.slice(1));
        const section = target?.closest('[data-intake-step]');
        if (!section) return;
        event.preventDefault();
        show(Number(section.dataset.intakeStep), false);
        target.focus({ preventScroll: true });
        target.scrollIntoView({ behavior: 'instant', block: 'center' });
    }));

    form.addEventListener('input', event => {
        dirty = true;
        if (event.target.matches('input, textarea')) event.target.setCustomValidity('');
        event.target.removeAttribute('aria-invalid');
    });
    form.addEventListener('change', () => { dirty = true; });
    form.addEventListener('submit', event => {
        if (submitting) { event.preventDefault(); return; }
        if (current < 3) { event.preventDefault(); navigate(current + 1); return; }
        for (let index = 0; index < steps.length; index++) {
            if (!validate(index)) { event.preventDefault(); return; }
        }
        submitting = true;
        form.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        submit.textContent = 'Creating ticket…';
        submitStatus.textContent = 'Creating the ticket and preparing its intake slip. Please wait.';
        navigation.forEach(button => { button.disabled = true; });
        back.disabled = true;
        next.disabled = true;
    });
    window.addEventListener('beforeunload', event => {
        if (dirty && !submitting) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        submit.disabled = false;
        submit.innerHTML = submitLabel;
        submitStatus.textContent = '';
        form.removeAttribute('aria-busy');
        show(current, false);
    });

    // Returning-customer search never inserts returned strings as HTML.
    const lookup = document.getElementById('inpCustomerLookup');
    const menu = document.getElementById('customerLookupMenu');
    const lookupStatus = document.getElementById('intakeLookupStatus');
    const selectedId = document.getElementById('inpExistingCustomerId');
    const match = document.getElementById('intakeCustomerMatch');
    const matchText = document.getElementById('intakeCustomerMatchText');
    let lookupTimer;
    let lookupRequest;
    let lookupSequence = 0;
    let activeOption = -1;
    let matches = [];
    function closeLookup(cancel = false) {
        if (cancel) {
            clearTimeout(lookupTimer);
            lookupSequence++;
            lookupRequest?.abort();
        }
        menu.hidden = true;
        lookup.setAttribute('aria-expanded', 'false');
        lookup.removeAttribute('aria-activedescendant');
        activeOption = -1;
    }
    function selectedCustomer() {
        match.hidden = !selectedId.value;
        matchText.textContent = selectedId.value ? `Using the returning customer: ${read('customer_name')}. Editing their identity details will create a new customer record for this intake.` : '';
    }
    function chooseCustomer(customer) {
        field('customer_name').value = customer.full_name;
        field('contact_number').value = customer.contact_number;
        field('email').value = customer.email;
        selectedId.value = String(customer.id);
        dirty = true;
        closeLookup(true);
        lookup.value = '';
        lookupStatus.textContent = `Loaded ${customer.full_name}. Check their contact details before continuing.`;
        selectedCustomer();
        field('customer_name').focus();
    }
    function highlight(index) {
        const buttons = [...menu.querySelectorAll('button')];
        if (!buttons.length) return;
        activeOption = (index + buttons.length) % buttons.length;
        buttons.forEach((button, position) => button.setAttribute('aria-selected', String(position === activeOption)));
        lookup.setAttribute('aria-activedescendant', buttons[activeOption].id);
        buttons[activeOption].scrollIntoView({ behavior: 'instant', block: 'nearest' });
    }
    lookup.addEventListener('input', () => {
        clearTimeout(lookupTimer);
        lookupRequest?.abort();
        const sequence = ++lookupSequence;
        closeLookup();
        const query = lookup.value.trim();
        if (query.length < 2) { lookupStatus.textContent = 'Enter at least two characters to search.'; return; }
        lookupTimer = setTimeout(async () => {
            lookupRequest = new AbortController();
            const controller = lookupRequest;
            const timeout = setTimeout(() => controller.abort(), 8000);
            lookupStatus.textContent = 'Searching customers…';
            try {
                const response = await fetch(`${config.lookupUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Lookup unavailable');
                const result = await response.json();
                if (sequence !== lookupSequence) return;
                matches = (Array.isArray(result.data?.items) ? result.data.items : []).filter(customer =>
                    Number.isInteger(Number(customer.id)) && Number(customer.id) > 0
                    && ['full_name', 'contact_number', 'email'].every(key => typeof customer[key] === 'string'));
                menu.replaceChildren();
                matches.forEach((customer, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.id = `intake-customer-${index}`;
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', 'false');
                    const name = document.createElement('span');
                    name.textContent = customer.full_name;
                    const contact = document.createElement('small');
                    contact.textContent = `${customer.contact_number} · ${customer.email}`;
                    button.append(name, contact);
                    button.addEventListener('click', () => chooseCustomer(customer));
                    menu.append(button);
                });
                menu.hidden = matches.length === 0;
                lookup.setAttribute('aria-expanded', String(matches.length > 0));
                lookupStatus.textContent = matches.length ? `${matches.length} matching customers. Use the arrow keys to select one.` : 'No matching customer. Enter their details below.';
            } catch (error) {
                if (sequence === lookupSequence) {
                    closeLookup();
                    lookupStatus.textContent = error.name === 'AbortError'
                        ? 'Search timed out. Try again or enter the customer details below.'
                        : 'Customer search is unavailable. You can enter the details below.';
                }
            } finally { clearTimeout(timeout); }
        }, 220);
    });
    lookup.addEventListener('keydown', event => {
        if (event.key === 'Escape') { closeLookup(true); return; }
        if (event.key === 'Tab') { closeLookup(true); return; }
        if (menu.hidden) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(activeOption + (event.key === 'ArrowDown' ? 1 : -1));
        } else if (event.key === 'Enter' && activeOption >= 0) {
            event.preventDefault();
            chooseCustomer(matches[activeOption]);
        }
    });
    document.addEventListener('click', event => { if (!menu.contains(event.target) && event.target !== lookup) closeLookup(true); });
    document.getElementById('intakeClearCustomer').addEventListener('click', () => {
        selectedId.value = '';
        selectedCustomer();
        dirty = true;
        lookupStatus.textContent = 'The entered details will be used for a new customer record.';
        field('customer_name').focus();
    });
    for (const name of ['customer_name', 'contact_number', 'email']) {
        field(name).addEventListener('input', () => {
            if (!selectedId.value) return;
            selectedId.value = '';
            selectedCustomer();
            lookupStatus.textContent = 'Customer details changed. This intake will create a new customer record.';
        });
    }

    syncCatalog(true);
    syncMail();
    selectedCustomer();
    form.noValidate = true;
    nav.hidden = false;
    status.hidden = false;
    document.getElementById('intakeLookupBlock').hidden = false;
    document.getElementById('intakeReviewCard').hidden = false;
    const firstError = config.errors.map(key => document.getElementById(config.fieldIds[key]))
        .find(element => element?.closest('[data-intake-step]'));
    show(firstError ? Number(firstError.closest('[data-intake-step]').dataset.intakeStep) : 0, false);
    if (config.errors.length) document.getElementById('intakeErrors')?.focus({ preventScroll: true });
})();
