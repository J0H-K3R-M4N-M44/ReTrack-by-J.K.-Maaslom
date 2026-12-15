/* Progressive enhancements for Supplies. All writes use the existing server forms. */
(function () {
    'use strict';
    const workspace = document.querySelector('[data-supplies-workspace]');
    const dataNode = document.getElementById('rtSupplyWorkspaceData');
    if (!workspace || !dataNode) return;
    let config;
    try { config = JSON.parse(dataNode.textContent); } catch (_) { return; }

    const isAdmin = config.role === 'admin';
    const catalog = Array.isArray(config.catalog) ? config.catalog : [];
    const supplies = isAdmin && Array.isArray(config.supplies) ? config.supplies : [];
    const requests = isAdmin && Array.isArray(config.requests) ? config.requests : [];
    const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', minimumFractionDigits: 2 });
    const maxQuantity = 2147483647;
    const maxInvoiceCents = 999999999999;
    const byId = function (id) { return document.getElementById(id); };
    const numericId = function (value) {
        const number = Number(value);
        return Number.isSafeInteger(number) && number > 0 && number <= 4294967295 ? String(number) : '';
    };
    const findRecord = function (rows, id) {
        const key = numericId(id);
        return key ? rows.find(function (row) { return numericId(row.id) === key; }) || null : null;
    };
    function resetForm(form) {
        if (!form) return;
        form.reset();
        form.removeAttribute('data-submitting');
        form.removeAttribute('aria-busy');
        form.querySelectorAll('input,select,textarea').forEach(function (field) {
            field.setCustomValidity('');
            field.classList.remove('is-invalid');
        });
    }
    function setValue(id, value) {
        const field = byId(id);
        if (field) field.value = value == null ? '' : String(value);
    }
    function setCategory(select, value) {
        if (!select) return;
        select.value = Array.from(select.options).some(function (option) { return option.value === value; }) ? value : 'Other';
    }
    function showIssue(message) {
        let notice = byId('supplyWorkspaceIssue');
        if (!notice) {
            notice = document.createElement('p');
            notice.id = 'supplyWorkspaceIssue';
            notice.className = 'rt-staff-notice';
            notice.setAttribute('role', 'alert');
            workspace.querySelector('.rt-supply-tools').insertAdjacentElement('afterend', notice);
        }
        notice.textContent = message;
        notice.hidden = false;
    }
    function showModal(id, opener, focusId) {
        const modal = byId(id);
        if (!modal || !window.bootstrap?.Modal) {
            showIssue('The dialog could not be loaded. Reload the page and try again.');
            return;
        }
        modal._supplyOpener = opener;
        modal._supplyFocusId = focusId;
        window.bootstrap.Modal.getOrCreateInstance(modal).show(opener);
    }
    workspace.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('shown.bs.modal', function () {
            const target = byId(modal._supplyFocusId) || modal.querySelector('input:not([type="hidden"]):not([disabled]),select:not([disabled]),textarea');
            target?.focus();
        });
        modal.addEventListener('hidden.bs.modal', function () {
            if (modal._supplyOpener?.isConnected) modal._supplyOpener.focus({ preventScroll: true });
        });
    });
    async function confirmDiscard(title, text, confirmText) {
        // Native confirmation stays above an open Bootstrap focus trap.
        if (workspace.querySelector('.modal.show')) return window.confirm(title + '\n\n' + text);
        if (window.RTAlerts?.confirm) return window.RTAlerts.confirm({ title: title, text: text, confirmText: confirmText });
        return window.confirm(title + '\n\n' + text);
    }

    function openPart(item, opener) {
        const form = byId('supplyForm');
        if (!form || !isAdmin) return;
        resetForm(form);
        const branch = byId('supBranch');
        branch.querySelectorAll('[data-existing-only]').forEach(function (option) { option.remove(); });
        const branchId = numericId(item ? item.branch_id : config.defaultBranchId);
        if (item && !Array.from(branch.options).some(function (option) { return option.value === branchId; })) {
            const option = new Option((item.branch_code || 'Branch #' + branchId) + (item.branch_name ? ' — ' + item.branch_name : ''), branchId);
            option.dataset.existingOnly = '1';
            branch.add(option);
        }
        setValue('supId', item ? numericId(item.id) : '0');
        setValue('supBranch', branchId);
        branch.disabled = Boolean(item);
        setValue('supBranchMirror', item ? branchId : '');
        byId('supBranchMirror').disabled = !item;
        byId('supBranchLocked').hidden = !item;
        byId('supModalTitle').textContent = item ? 'Edit part' : 'Add part';
        byId('supModalHelp').textContent = item ? 'Update this branch’s catalog details. Use Adjust stock for a quantity correction, or Receive stock for a supplier delivery.' : 'Create the part record for one branch. Record supplier deliveries with Receive stock to retain their invoice.';
        setValue('supSku', item?.sku || '');
        setValue('supName', item?.name || '');
        setCategory(byId('supCategory'), item?.category || 'Other');
        setValue('supCompat', item?.compatible_device || '');
        setValue('supCost', item ? Number(item.cost_price).toFixed(2) : '0.00');
        setValue('supSell', item ? Number(item.selling_price).toFixed(2) : '0.00');
        setValue('supReorder', item ? item.reorder_level : 3);
        setValue('supSupplier', item?.supplier_name || '');
        setValue('supInitQty', 0);
        byId('supInitQtyWrap').hidden = Boolean(item);
        byId('supActive').checked = item ? Number(item.is_active) === 1 : true;
        showModal('supplyFormModal', opener, item ? 'supName' : 'supSku');
    }

    function openRequest(item, opener) {
        const form = byId('partRequestForm');
        if (!form) return;
        resetForm(form);
        setValue('reqSupplyId', item ? numericId(item.id) : '');
        setValue('reqBranch', item ? numericId(item.branch_id) : numericId(config.defaultBranchId));
        if (byId('reqBranch')) {
            byId('reqBranch').disabled = Boolean(item);
            setValue('reqBranchMirror', item ? numericId(item.branch_id) : '');
            byId('reqBranchMirror').disabled = !item;
        }
        setValue('reqPartName', item?.name || '');
        setCategory(byId('reqCategory'), item?.category || 'Other');
        setValue('reqCompat', item?.compatible_device || '');
        const linked = byId('reqLinkedSupply');
        linked.hidden = !item;
        linked.textContent = item ? 'Restock for ' + item.sku + ' · ' + (item.branch_code || 'your branch') + '. This request remains linked to the existing catalog part.' : '';
        byId('partRequestTitle').textContent = item ? 'Request a restock' : 'Request a part';
        showModal('partRequestModal', opener, item ? 'reqQty' : 'reqPartName');
    }

    function validateNumber(field) {
        const value = field.value.trim();
        let message = '';
        if (value !== '') {
            if (field.step === '1') {
                if (!/^-?\d+$/.test(value) || !Number.isSafeInteger(Number(value))) message = 'Enter a whole number using digits only.';
            } else if (!/^(?:\d{1,8}(?:\.\d{1,2})?|\.\d{1,2})$/.test(value)) {
                message = 'Enter a non-negative amount with no more than two decimal places.';
            }
        }
        field.setCustomValidity(message);
        return message === '';
    }
    function validateText(field) {
        let message = '';
        if (field.required && field.value.trim() === '') message = 'Enter a value for this field.';
        else if (field.maxLength > 0 && Array.from(field.value).length > field.maxLength) message = 'Use no more than ' + field.maxLength + ' characters.';
        field.setCustomValidity(message);
    }
    workspace.querySelectorAll('input[type="number"][step="1"]').forEach(function (field) { field.max = String(maxQuantity); });
    function updateAdjustment() {
        const form = byId('adjustStockForm');
        const field = byId('adjustDelta');
        if (!form || !field) return;
        const stock = Number(form.dataset.stock || 0);
        const reserved = Number(form.dataset.reserved || 0);
        const value = field.value.trim();
        validateNumber(field);
        let valid = value !== '' && field.validity.valid;
        const delta = Number(value);
        if (value !== '' && field.validationMessage === '' && delta === 0) {
            field.setCustomValidity('Enter a non-zero quantity change.');
            valid = false;
        }
        const after = stock + delta;
        if (valid && (after < reserved || after < 0 || after > 4294967295)) {
            field.setCustomValidity('The adjusted on-hand quantity must cover all reserved units and stay within the supported stock range.');
            valid = false;
        }
        byId('adjustAfter').textContent = valid ? String(after) : '—';
        byId('adjustQuantityHelp').textContent = valid ? 'After this correction: ' + (after - reserved) + ' available, ' + reserved + ' reserved. The reason is recorded in the stock ledger.' : 'Enter a non-zero whole number. On-hand stock must cover the ' + reserved + ' reserved units.';
    }
    function openAdjustment(item, opener) {
        const form = byId('adjustStockForm');
        const id = numericId(item?.id);
        if (!form || !isAdmin || !id) return;
        resetForm(form);
        form.action = config.baseUrl + '/' + id + '/adjust';
        form.dataset.stock = String(Number(item.stock_qty));
        form.dataset.reserved = String(Number(item.reserved_qty));
        byId('adjustPartLabel').textContent = item.sku + ' — ' + item.name + (item.branch_code ? ' · ' + item.branch_code : '');
        byId('adjustOnHand').textContent = String(Number(item.stock_qty));
        byId('adjustReserved').textContent = String(Number(item.reserved_qty));
        byId('adjustDelta').min = String(Math.max(-maxQuantity, Number(item.reserved_qty) - Number(item.stock_qty)));
        byId('adjustDelta').max = String(Math.min(maxQuantity, 4294967295 - Number(item.stock_qty)));
        updateAdjustment();
        showModal('adjustStockModal', opener, 'adjustDelta');
    }
    function openTransition(idValue, partName, rejection, opener) {
        const form = byId('requestTransitionForm');
        const id = numericId(idValue);
        if (!form || !id || !isAdmin) return;
        resetForm(form);
        form.action = config.baseUrl + '/requests/' + id + '/transition';
        setValue('requestTransitionStatus', rejection ? 'Rejected' : 'Ordered');
        byId('requestTransitionTitle').textContent = rejection ? 'Reject part request' : 'Mark request ordered';
        byId('requestTransitionPart').textContent = 'Request #' + id + ' · ' + partName;
        byId('requestRejectionFields').hidden = !rejection;
        byId('requestRejectionReason').disabled = !rejection;
        byId('requestRejectionReason').required = rejection;
        byId('requestOrderFields').hidden = rejection;
        byId('requestOrderReference').disabled = rejection;
        byId('requestTransitionSubmit').textContent = rejection ? 'Reject request' : 'Mark ordered';
        byId('requestTransitionSubmit').className = rejection ? 'btn btn-danger' : 'btn btn-primary';
        showModal('requestTransitionModal', opener, rejection ? 'requestRejectionReason' : 'requestOrderReference');
    }

    const invoiceForm = byId('receiveInvoiceForm');
    const host = byId('invLinesHost');
    const branchSelect = byId('invBranchId');
    let lineSerial = 0;
    let invoiceDirty = false;
    let branchChanging = false;
    let previousBranch = branchSelect?.value || '';
    function branchSupplies() {
        const branchId = numericId(branchSelect?.value);
        return supplies.filter(function (item) { return numericId(item.branch_id) === branchId && Number(item.is_active) === 1; });
    }
    function branchRequests() {
        const branchId = numericId(branchSelect?.value);
        return requests.filter(function (item) { return numericId(item.branch_id) === branchId && ['Approved', 'Ordered'].includes(item.status); });
    }
    function rowField(row, name) { return row.querySelector('[name="' + name + '"]'); }
    function invoiceRows() { return host ? Array.from(host.querySelectorAll('.inv-line-row')) : []; }
    function requestForRow(row) { return findRecord(branchRequests(), rowField(row, 'line_request_id[]').value); }
    function supplyForRow(row) { return findRecord(branchSupplies(), rowField(row, 'line_supply_id[]').value); }
    function populateSupplies(row, selectedId, linkedRequest) {
        const select = rowField(row, 'line_supply_id[]');
        select.replaceChildren();
        const linkedId = numericId(linkedRequest?.supply_id);
        if (linkedId) {
            const linked = findRecord(branchSupplies(), linkedId);
            select.add(new Option(linked ? linked.sku + ' — ' + linked.name : 'Linked stock unavailable — reactivate the part first', linkedId));
            select.value = linkedId;
        } else {
            select.add(new Option('New part — create in this branch', ''));
            branchSupplies().forEach(function (supply) {
                const id = numericId(supply.id);
                if (!id) return;
                select.add(new Option(supply.sku + ' — ' + supply.name + ' · ' + Number(supply.available_qty) + ' available', id));
            });
            select.value = findRecord(branchSupplies(), selectedId) ? numericId(selectedId) : '';
        }
    }
    function populateRequests(row) {
        const select = rowField(row, 'line_request_id[]');
        select.replaceChildren(new Option('None — regular stock receipt', ''));
        branchRequests().forEach(function (request) {
            const id = numericId(request.id);
            if (!id) return;
            select.add(new Option('#' + id + ' · ' + request.part_name + ' · ' + Number(request.qty) + ' units · ' + request.status, id));
        });
    }
    function moneyCents(value) {
        const string = String(value).trim();
        if (!/^(?:\d{1,8}(?:\.\d{1,2})?|\.\d{1,2})$/.test(string)) return null;
        const amount = Number(string);
        return Number.isFinite(amount) && amount >= 0 && amount <= 99999999.99 ? Math.round((amount + Number.EPSILON) * 100) : null;
    }
    function syncRow(row) {
        const stockSelect = rowField(row, 'line_supply_id[]');
        const requestSelect = rowField(row, 'line_request_id[]');
        const request = requestForRow(row);
        const supply = supplyForRow(row);
        const partName = rowField(row, 'line_part_name[]');
        const quantity = rowField(row, 'line_qty[]');
        const selling = rowField(row, 'line_selling_price[]');
        const requestHelp = row.querySelector('.inv-request-help');
        const newPart = stockSelect.value === '';
        row.querySelector('.inv-new-fields').hidden = !newPart;
        // Keep all nine line arrays enabled, including hidden new-part fields.
        partName.required = newPart;
        validateText(partName);
        quantity.min = String(request ? Math.max(1, Number(request.qty)) : 1);
        quantity.max = String(maxQuantity);
        requestSelect.setCustomValidity('');
        stockSelect.setCustomValidity('');
        requestHelp.hidden = !request;
        requestHelp.classList.remove('is-error');
        if (request) {
            const linkedId = numericId(request.supply_id);
            requestHelp.textContent = 'Completes request #' + request.id + ' for ' + Number(request.qty) + ' units. Receive at least that quantity in this line.' + (linkedId ? ' The stock reference is fixed to the requested part.' : ' Choose matching branch stock, or create this requested part.');
            if (linkedId && (!supply || numericId(supply.id) !== linkedId)) {
                const message = 'The part linked to request #' + request.id + ' is not active in this branch. Reactivate or review that catalog part before receiving the request.';
                requestSelect.setCustomValidity(message);
                requestHelp.textContent = message;
                requestHelp.classList.add('is-error');
            }
        }
        if (stockSelect.value && !supply && !request) stockSelect.setCustomValidity('Choose an active part in the receiving branch.');
        const unitCents = moneyCents(rowField(row, 'line_unit_cost[]').value);
        const defaultSellingCents = unitCents === null ? null : Math.round(unitCents * 1.45);
        const sellingHelp = row.querySelector('.inv-selling-help');
        if (newPart) {
            sellingHelp.textContent = 'Leave selling price blank to set it 45% above unit cost' + (defaultSellingCents !== null ? ' (' + money.format(defaultSellingCents / 100) + ')' : '') + '. Enter 0 for a zero selling price.';
            if (selling.value === '' && defaultSellingCents !== null && defaultSellingCents > 9999999999) selling.setCustomValidity('Enter a selling price within the supported amount; the calculated default is too high.');
        } else {
            sellingHelp.textContent = supply ? 'Leave selling price blank to keep ' + money.format(Number(supply.selling_price)) + '. Enter 0 for a zero selling price.' : 'The linked catalog part must be available before this invoice can be received.';
        }
    }
    function syncRequestChoices() {
        const rows = invoiceRows();
        const selected = rows.map(function (row) { return numericId(rowField(row, 'line_request_id[]').value); });
        rows.forEach(function (row, index) {
            const select = rowField(row, 'line_request_id[]');
            Array.from(select.options).forEach(function (option) {
                option.disabled = Boolean(option.value && selected.some(function (id, other) { return other !== index && id === option.value; }));
            });
            if (selected[index] && selected.filter(function (id) { return id === selected[index]; }).length > 1) {
                select.setCustomValidity('A request can be completed only once in an invoice.');
                const help = row.querySelector('.inv-request-help');
                help.hidden = false;
                help.textContent = 'This request is already selected in another invoice line.';
                help.classList.add('is-error');
            }
        });
    }
    function updateBranchHelp() {
        if (!branchSelect) return;
        const branch = branchSelect.selectedOptions[0]?.textContent || 'the selected branch';
        byId('invBranchHelp').textContent = 'Receiving into ' + branch + '. Every stock reference and linked request below belongs to this branch.';
    }
    function updateInvoice() {
        if (!invoiceForm || !host) return;
        const rows = invoiceRows();
        let totalCents = 0;
        let totalUnits = 0;
        let valid = rows.length > 0;
        rows.forEach(function (row, index) {
            row.querySelector('legend').textContent = 'Received part, line ' + (index + 1);
            row.querySelector('.inv-line-number').textContent = 'Line ' + (index + 1);
            const remove = row.querySelector('.inv-rm-btn');
            remove.disabled = rows.length === 1;
            remove.setAttribute('aria-label', 'Remove invoice line ' + (index + 1));
            remove.title = rows.length === 1 ? 'Keep at least one received line' : 'Remove this invoice line';
            row.querySelectorAll('input[type="number"]').forEach(validateNumber);
            syncRow(row);
            const qtyField = rowField(row, 'line_qty[]');
            const costField = rowField(row, 'line_unit_cost[]');
            const qty = Number(qtyField.value);
            const cents = moneyCents(costField.value);
            const lineCents = qty * cents;
            if (cents !== null && Number.isInteger(qty) && qty > 0 && (!Number.isSafeInteger(lineCents) || lineCents > maxInvoiceCents)) {
                costField.setCustomValidity('This line cost exceeds the supported invoice amount.');
            }
            const lineValid = qtyField.value !== '' && qtyField.validity.valid && Number.isInteger(qty) && qty >= 1 && cents !== null && costField.validity.valid && Number.isSafeInteger(lineCents) && lineCents <= maxInvoiceCents;
            row.querySelector('.inv-line-total').textContent = lineValid ? money.format(lineCents / 100) : 'Check values';
            if (!lineValid) valid = false;
            else { totalCents += lineCents; totalUnits += qty; }
        });
        syncRequestChoices();
        if (totalCents > maxInvoiceCents) {
            valid = false;
            rows[0]?.querySelector('.inv-cost').setCustomValidity('The invoice total exceeds the supported amount.');
        }
        byId('invTotalDisplay').textContent = valid ? money.format(totalCents / 100) : 'Check line values';
        byId('invSummaryDisplay').textContent = rows.length + (rows.length === 1 ? ' line' : ' lines') + (valid ? ' · ' + totalUnits + (totalUnits === 1 ? ' unit to receive' : ' units to receive') : ' · Check the quantities and unit costs');
        byId('addInvLineBtn').disabled = rows.length >= 100;
        byId('addInvLineBtn').title = rows.length >= 100 ? 'An invoice supports up to 100 lines' : 'Add another received part';
        updateBranchHelp();
    }
    function applyRequest(row, request) {
        const stockSelect = rowField(row, 'line_supply_id[]');
        const previousStock = stockSelect.value;
        populateSupplies(row, request ? request.supply_id : previousStock, request);
        if (request) {
            rowField(row, 'line_qty[]').value = String(Math.max(1, Number(request.qty)));
            rowField(row, 'line_part_name[]').value = request.part_name || '';
            rowField(row, 'line_compat[]').value = request.compatible_device || '';
            setCategory(rowField(row, 'line_category[]'), request.category || 'Other');
            const linked = supplyForRow(row);
            const estimated = Number(request.estimated_unit_cost || 0);
            rowField(row, 'line_unit_cost[]').value = (estimated > 0 ? estimated : Number(linked?.cost_price || 0)).toFixed(2);
            rowField(row, 'line_selling_price[]').value = '';
        }
        updateInvoice();
    }
    function addInvoiceLine(preset, focus) {
        if (!host || !isAdmin || invoiceRows().length >= 100) return null;
        const fragment = byId('invoiceLineTemplate').content.cloneNode(true);
        const row = fragment.querySelector('.inv-line-row');
        lineSerial += 1;
        row.dataset.branchId = numericId(branchSelect.value);
        row.querySelectorAll('input,select').forEach(function (field, index) {
            field.id = 'invLine' + lineSerial + 'Field' + index;
            const label = Array.from(row.querySelectorAll('[data-invoice-label]')).find(function (candidate) { return candidate.dataset.invoiceLabel === field.name; });
            if (label) label.htmlFor = field.id;
        });
        const requestHelp = row.querySelector('.inv-request-help');
        requestHelp.id = 'invLine' + lineSerial + 'RequestHelp';
        rowField(row, 'line_request_id[]').setAttribute('aria-describedby', requestHelp.id);
        rowField(row, 'line_qty[]').setAttribute('aria-describedby', requestHelp.id);
        const sellingHelp = row.querySelector('.inv-selling-help');
        sellingHelp.id = 'invLine' + lineSerial + 'SellingHelp';
        rowField(row, 'line_selling_price[]').setAttribute('aria-describedby', sellingHelp.id);
        populateSupplies(row, preset?.supply_id, preset);
        populateRequests(row);
        if (preset) rowField(row, 'line_request_id[]').value = numericId(preset.id);
        rowField(row, 'line_request_id[]').addEventListener('change', function () { applyRequest(row, requestForRow(row)); });
        rowField(row, 'line_supply_id[]').addEventListener('change', function () {
            const stock = supplyForRow(row);
            const request = requestForRow(row);
            rowField(row, 'line_unit_cost[]').value = stock ? Number(stock.cost_price).toFixed(2) : Number(request?.estimated_unit_cost || 0).toFixed(2);
            rowField(row, 'line_selling_price[]').value = '';
            updateInvoice();
        });
        row.querySelector('.inv-rm-btn').addEventListener('click', function () {
            const rows = invoiceRows();
            if (rows.length < 2) return;
            const index = rows.indexOf(row);
            const next = rows[index + 1] || rows[index - 1];
            row.remove();
            invoiceDirty = true;
            updateInvoice();
            next?.querySelector('.inv-sup-sel').focus();
            byId('invLineAnnouncement').textContent = 'Invoice line removed. ' + invoiceRows().length + ' lines remain.';
        });
        host.appendChild(row);
        if (preset) applyRequest(row, preset);
        else updateInvoice();
        if (focus) row.querySelector('.inv-sup-sel').focus();
        return row;
    }
    function initializeInvoice() {
        if (!invoiceForm || invoiceRows().length) return;
        setValue('invBranchId', numericId(config.defaultBranchId));
        previousBranch = branchSelect.value;
        addInvoiceLine(null, false);
        invoiceDirty = false;
    }
    async function openReceive(request, opener) {
        if (!invoiceForm || !isAdmin) return;
        if (request) {
            if (!numericId(request.branch_id)) return;
            if (invoiceDirty && !(await confirmDiscard('Replace this invoice draft?', 'The current supplier details and received lines will be replaced with this request. No draft stock has been saved.', 'Use this request'))) return;
            resetForm(invoiceForm);
            setValue('invBranchId', numericId(request.branch_id));
            if (!branchSelect.value) {
                showIssue('This request’s branch is not available for receiving. Review the branch before recording the delivery.');
                return;
            }
            previousBranch = branchSelect.value;
            setValue('invSupplier', request.supplier_hint || '');
            setValue('invRef', request.po_reference || '');
            host.replaceChildren();
            addInvoiceLine(request, false);
            invoiceDirty = true;
        } else initializeInvoice();
        updateInvoice();
        showModal('receiveInvoiceModal', opener, 'invSupplier');
    }
    byId('addInvLineBtn')?.addEventListener('click', function () {
        if (addInvoiceLine(null, true)) {
            invoiceDirty = true;
            byId('invLineAnnouncement').textContent = 'Invoice line ' + invoiceRows().length + ' added.';
        }
    });
    branchSelect?.addEventListener('change', async function () {
        if (branchChanging) return;
        const nextBranch = branchSelect.value;
        if (nextBranch === previousBranch) return;
        branchChanging = true;
        if (invoiceDirty) {
            branchSelect.value = previousBranch;
            const confirmed = await confirmDiscard('Change receiving branch?', 'The received lines will be cleared so stock and requests can be chosen for the new branch. Supplier details will stay in this draft.', 'Change branch');
            if (!confirmed) { branchChanging = false; return; }
            branchSelect.value = nextBranch;
        }
        previousBranch = branchSelect.value;
        host.replaceChildren();
        addInvoiceLine(null, false);
        invoiceDirty = ['invSupplier', 'invRef', 'invNotes'].some(function (id) { return byId(id).value.trim() !== ''; }) || byId('invDate').value !== byId('invDate').defaultValue;
        branchChanging = false;
        byId('invLineAnnouncement').textContent = 'Receiving branch changed. Choose the received parts for this branch.';
        branchSelect.focus();
    });
    invoiceForm?.addEventListener('input', function () { invoiceDirty = true; updateInvoice(); });
    invoiceForm?.addEventListener('change', function (event) {
        if (event.target !== branchSelect) { invoiceDirty = true; updateInvoice(); }
    });

    workspace.addEventListener('input', function (event) {
        if (event.target.matches('input[type="number"]')) {
            if (event.target.id === 'adjustDelta') updateAdjustment();
            else if (!event.target.closest('.inv-line-row')) validateNumber(event.target);
        }
        if (event.target.matches('textarea,input[type="text"]')) validateText(event.target);
    });
    workspace.querySelectorAll('form[method="POST"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            form.querySelectorAll('input[type="number"]').forEach(validateNumber);
            form.querySelectorAll('textarea,input[type="text"]').forEach(validateText);
            if (form.id === 'adjustStockForm') updateAdjustment();
            if (form.id === 'receiveInvoiceForm') {
                updateInvoice();
                if (branchChanging || !invoiceRows().length) {
                    event.preventDefault();
                    return;
                }
            }
            if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); }
        });
    });
    workspace.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-supply-action]');
        if (!button || !workspace.contains(button)) return;
        const action = button.dataset.supplyAction;
        const item = findRecord(catalog, button.dataset.supplyId);
        if (action === 'new-part' && isAdmin) openPart(null, button);
        else if (action === 'edit' && isAdmin && item) openPart(item, button);
        else if (action === 'adjust' && isAdmin && item) openAdjustment(item, button);
        else if (action === 'new-request') openRequest(null, button);
        else if (action === 'restock-request' && item) openRequest(item, button);
        else if (action === 'receive' && isAdmin) await openReceive(null, button);
        else if (action === 'receive-request' && isAdmin) {
            const request = findRecord(requests, button.dataset.requestId);
            if (request) await openReceive(request, button);
            else showIssue('This request is no longer available for receiving. Refresh the page to check its latest status.');
        } else if (action === 'reject' && isAdmin) openTransition(button.dataset.requestId, button.dataset.partName || '', true, button);
        else if (action === 'mark-ordered' && isAdmin) openTransition(button.dataset.requestId, button.dataset.partName || '', false, button);
    });

    // The shared paginator owns row visibility. Add labels and preserve keyboard focus locally.
    function labelPagination() {
        workspace.querySelectorAll('.rt-pagination-bar').forEach(function (bar) {
            bar.setAttribute('role', 'navigation');
            bar.setAttribute('aria-label', 'Supplies record pages');
            bar.querySelector('.rt-page-size')?.setAttribute('aria-label', 'Records per page');
            bar.querySelectorAll('.rt-page-btn').forEach(function (button) {
                if (button.classList.contains('active')) button.setAttribute('aria-current', 'page');
                else button.removeAttribute('aria-current');
                if (/^\d+$/.test(button.textContent.trim())) button.setAttribute('aria-label', 'Page ' + button.textContent.trim());
            });
        });
    }
    workspace.querySelectorAll('.rt-supply-records').forEach(function (records) {
        new MutationObserver(labelPagination).observe(records, { childList: true, subtree: true });
        records.addEventListener('click', function (event) {
            if (!event.target.closest('.rt-page-btn')) return;
            requestAnimationFrame(function () { records.querySelector('.rt-page-btn.active')?.focus({ preventScroll: true }); });
        }, true);
    });
    labelPagination();
})();
