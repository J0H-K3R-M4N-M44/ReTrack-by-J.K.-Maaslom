(() => {
    const form = document.getElementById('customerQuoteForm');
    if (!form) return;

    const options = [...form.querySelectorAll('[name="optional_items[]"]')];
    const output = document.getElementById('quoteDynamicTotal');
    const formatter = new Intl.NumberFormat('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    form.addEventListener('change', () => {
        let cents = Number(form.dataset.requiredCents);
        for (const option of options) {
            if (option.checked) cents += Number(option.dataset.cents);
        }
        output.value = form.dataset.currencySymbol + formatter.format(cents / 100);
    });
})();
