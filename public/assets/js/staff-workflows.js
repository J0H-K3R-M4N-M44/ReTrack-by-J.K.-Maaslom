/* Progressive enhancements only: forms and server workflow contracts stay intact. */
(function () {
    'use strict';
    const workspace = document.querySelector('.rt-staff');
    if (!workspace) return;

    function openSection(hash, focus) {
        if (!hash || hash === '#') return false;
        let id;
        try { id = decodeURIComponent(hash.slice(1)); } catch (_) { return false; }
        const target = document.getElementById(id);
        if (!target || !workspace.contains(target)) return false;
        let parent = target;
        while (parent && parent !== workspace) {
            if (parent.tagName === 'DETAILS') parent.open = true;
            parent = parent.parentElement;
        }
        if (focus) {
            if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        }
        target.scrollIntoView({ block: 'start', behavior: 'instant' });
        return true;
    }

    workspace.addEventListener('click', function (event) {
        const jump = event.target.closest('[data-workflow-jump]');
        if (!jump || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (openSection(jump.hash, true)) {
            event.preventDefault();
            if (window.location.hash !== jump.hash) window.history.pushState(null, '', jump.hash);
        }
    });
    window.addEventListener('hashchange', function () { openSection(window.location.hash, true); });
    if (window.location.hash) requestAnimationFrame(function () { openSection(window.location.hash, false); });

    const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', minimumFractionDigits: 2 });
    const receiptForm = document.getElementById('receiptBuilderForm');
    function updateReceiptTotal() {
        if (!receiptForm) return;
        const totalEl = document.getElementById('receiptBuilderTotal');
        const differenceEl = document.getElementById('receiptBuilderDifference');
        let cents = 0;
        let valid = true;
        receiptForm.querySelectorAll('.receipt-row').forEach(function (row) {
            const qty = Number(row.querySelector('[name="qty[]"]').value);
            const price = Number(row.querySelector('[name="unit_price[]"]').value);
            if (!Number.isFinite(qty) || !Number.isFinite(price) || qty < 1 || price < 0) { valid = false; return; }
            cents += qty * Math.round((price + Number.EPSILON) * 100);
        });
        if (!totalEl || !differenceEl) return;
        if (!valid) {
            totalEl.textContent = 'Check line values';
            differenceEl.textContent = 'Each actual item needs a positive quantity and a non-negative price.';
            return;
        }
        const approvedCents = Math.round(Number(receiptForm.dataset.approvedTotal || 0) * 100);
        const diff = cents - approvedCents;
        totalEl.textContent = money.format(cents / 100);
        differenceEl.textContent = diff === 0 ? 'Matches the accepted quote total. The cashier still reviews the actual items.' : (diff > 0 ? money.format(diff / 100) + ' above' : money.format(Math.abs(diff) / 100) + ' below') + ' the accepted quote. Explain changes in the repair notes for cashier review.';
    }

    function labelRows(container, rowClass, prefix, removeClass) {
        if (!container) return;
        const rows = Array.from(container.querySelectorAll(rowClass));
        rows.forEach(function (row, index) {
            row.setAttribute('role', 'group');
            row.setAttribute('aria-label', (prefix === 'q' ? 'Quote' : 'Receipt') + ' line ' + (index + 1));
            row.querySelectorAll('input,select').forEach(function (field, fieldIndex) {
                const label = field.previousElementSibling;
                const id = prefix + 'Field' + index + '_' + fieldIndex;
                field.id = id;
                if (label && label.tagName === 'LABEL') {
                    label.htmlFor = id;
                    label.hidden = field.style.display === 'none';
                }
            });
            const remove = row.querySelector(removeClass);
            if (remove) {
                remove.setAttribute('aria-label', 'Remove ' + (prefix === 'q' ? 'quote' : 'receipt') + ' line ' + (index + 1));
                remove.disabled = rows.length < 2;
                remove.title = rows.length < 2 ? 'Keep at least one line item' : 'Remove this line item';
            }
        });
    }
    [
        ['quoteRows', '.quote-row', 'q', '.remove-row', 'addQuoteRow'],
        ['receiptRows', '.receipt-row', 'r', '.remove-rrow', 'addReceiptRow'],
    ].forEach(function (config) {
        const container = document.getElementById(config[0]);
        if (!container) return;
        const sync = function () { labelRows(container, config[1], config[2], config[3]); updateReceiptTotal(); };
        sync();
        new MutationObserver(sync).observe(container, { childList: true });
        container.addEventListener('input', updateReceiptTotal);
        container.addEventListener('change', sync);
        document.getElementById(config[4])?.addEventListener('click', function () {
            sync();
            container.lastElementChild?.querySelector('[name="description[]"]')?.focus();
        });
    });
    updateReceiptTotal();

    // Print includes collapsed records; restore the user's disclosure choices afterwards.
    let closedForPrint = [];
    window.addEventListener('beforeprint', function () {
        closedForPrint = Array.from(workspace.querySelectorAll('details:not([open])'));
        closedForPrint.forEach(function (details) { details.open = true; });
    });
    window.addEventListener('afterprint', function () {
        closedForPrint.forEach(function (details) { details.open = false; });
        closedForPrint = [];
    });
})();
