document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('atcForm');
    if (!form) return;

    const rate = parseFloat(window.VTU_ATC_RATE || 0.75);
    const amountInput = document.getElementById('amount');
    const receiveEl = document.getElementById('receiveAmount');
    const networkInputs = form.querySelectorAll('input[name="network"]');
    const phoneInput = document.getElementById('phone');

    function updateSummary() {
        const network = form.querySelector('input[name="network"]:checked');
        const amount = parseFloat(amountInput.value) || 0;
        const receive = amount * rate;
        if (receiveEl) receiveEl.textContent = '₦' + receive.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        document.getElementById('summaryService').textContent = network ? network.value + ' Airtime' : '—';
        document.getElementById('summaryDetails').textContent = amount ? '₦' + amount.toLocaleString() + ' → ₦' + receive.toLocaleString() : '—';
        document.getElementById('summaryRecipient').textContent = phoneInput.value || '—';
        document.getElementById('summaryTotal').textContent = amount ? '₦' + amount.toLocaleString() : '₦0';
    }

    document.querySelectorAll('.amount-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('.amount-chip').forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            amountInput.value = chip.dataset.amount;
            updateSummary();
        });
    });

    networkInputs.forEach(function (i) { i.addEventListener('change', updateSummary); });
    amountInput.addEventListener('input', updateSummary);
    phoneInput.addEventListener('input', function () {
        phoneInput.value = phoneInput.value.replace(/\D/g, '').slice(0, 11);
        updateSummary();
    });
    updateSummary();
});
