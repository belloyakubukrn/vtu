document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('elecForm');
    if (!form) return;

    const amountInput = document.getElementById('amount');
    const meterInput = document.getElementById('meter');
    const providerInputs = form.querySelectorAll('input[name="provider"]');
    const meterTabs = document.querySelectorAll('.meter-type-tab');
    const meterHidden = document.getElementById('meterType');

    meterTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            meterTabs.forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');
            meterHidden.value = tab.dataset.type;
            updateSummary();
        });
    });

    document.querySelectorAll('.amount-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('.amount-chip').forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            amountInput.value = chip.dataset.amount;
            updateSummary();
        });
    });

    function updateSummary() {
        const provider = form.querySelector('input[name="provider"]:checked');
        const amount = parseFloat(amountInput.value) || 0;
        document.getElementById('summaryService').textContent = provider ? provider.value : '—';
        document.getElementById('summaryDetails').textContent = (meterHidden.value || 'Prepaid') + ' · ₦' + (amount ? amount.toLocaleString() : '0');
        document.getElementById('summaryRecipient').textContent = meterInput.value || '—';
        document.getElementById('summaryTotal').textContent = amount ? '₦' + amount.toLocaleString() : '₦0';
    }

    providerInputs.forEach(function (i) { i.addEventListener('change', updateSummary); });
    amountInput.addEventListener('input', updateSummary);
    meterInput.addEventListener('input', updateSummary);
    updateSummary();
});
