document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('airtimeForm');
    if (!form) return;

    const networkInputs = form.querySelectorAll('input[name="network"]');
    const amountInput = document.getElementById('amount');
    const phoneInput = document.getElementById('phone');
    const chips = document.querySelectorAll('.amount-chip');

    const summaryNetwork = document.getElementById('summaryNetwork');
    const summaryNetworkLogo = document.getElementById('summaryNetworkLogo');
    const summaryAmount = document.getElementById('summaryAmount');
    const summaryPhone = document.getElementById('summaryPhone');
    const summaryTotal = document.getElementById('summaryTotal');

    const prefixes = window.VTU_PREFIXES || {};

    function getSelectedNetwork() {
        const checked = form.querySelector('input[name="network"]:checked');
        return checked ? checked.value : '';
    }

    function updateSummary() {
        const network = getSelectedNetwork();
        const amount = parseFloat(amountInput.value) || 0;
        const phone = phoneInput.value.trim();

        if (network && summaryNetwork) {
            summaryNetwork.textContent = network;
            if (summaryNetworkLogo && window.VTU_LOGOS && window.VTU_LOGOS[network]) {
                summaryNetworkLogo.src = window.VTU_LOGOS[network];
                summaryNetworkLogo.style.display = 'block';
            }
        } else if (summaryNetwork) {
            summaryNetwork.textContent = '—';
            if (summaryNetworkLogo) summaryNetworkLogo.style.display = 'none';
        }

        if (summaryAmount) summaryAmount.textContent = amount ? '₦' + amount.toLocaleString() : '—';
        if (summaryPhone) summaryPhone.textContent = phone || '—';
        if (summaryTotal) summaryTotal.textContent = amount ? '₦' + amount.toLocaleString() : '₦0';
    }

    function detectNetwork(phone) {
        const hint = document.getElementById('networkHint');
        if (!hint || phone.length < 4) {
            if (hint) hint.textContent = '';
            return;
        }

        const prefix = phone.substring(0, 4);
        for (const [network, list] of Object.entries(prefixes)) {
            if (list.includes(prefix)) {
                hint.textContent = 'Detected: ' + network;
                hint.classList.add('detected');
                const radio = form.querySelector('input[name="network"][value="' + network + '"]');
                if (radio) radio.checked = true;
                updateSummary();
                return;
            }
        }
        hint.textContent = 'Could not detect network from prefix';
        hint.classList.remove('detected');
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            amountInput.value = chip.dataset.amount;
            updateSummary();
        });
    });

    networkInputs.forEach(function (input) {
        input.addEventListener('change', updateSummary);
    });

    amountInput.addEventListener('input', function () {
        chips.forEach(function (c) { c.classList.remove('active'); });
        updateSummary();
    });

    phoneInput.addEventListener('input', function () {
        phoneInput.value = phoneInput.value.replace(/\D/g, '').slice(0, 11);
        detectNetwork(phoneInput.value);
        updateSummary();
    });

    if (window.VTUPurchaseFlow) {
        VTUPurchaseFlow.init({
            form: form,
            apiUrl: 'api/buy-airtime.php',
            validate: function () {
                var network = getSelectedNetwork();
                var amount = parseFloat(amountInput.value) || 0;
                var phone = phoneInput.value.trim();
                var pinEl = form.querySelector('#pin');
                var pin = pinEl ? pinEl.value.trim() : '';

                if (!network) return { ok: false, message: 'Please select a network.' };
                if (amount < 50) return { ok: false, message: 'Minimum airtime amount is ₦50.' };
                if (phone.length !== 11) return { ok: false, message: 'Enter a valid 11-digit phone number.' };
                if (pin.length !== 4) return { ok: false, message: 'Enter your 4-digit transaction PIN.' };
                return { ok: true };
            },
            getDetails: function () {
                var network = getSelectedNetwork();
                var amount = parseFloat(amountInput.value) || 0;
                var phone = phoneInput.value.trim();
                if (!network || amount < 50) return [];

                return [
                    { label: 'Service', value: 'Airtime VTU' },
                    { label: 'Network', value: network },
                    { label: 'Phone Number', value: phone },
                    { label: 'Amount', value: '₦' + amount.toLocaleString() }
                ];
            },
            onSuccess: function () {
                form.reset();
                chips.forEach(function (c) { c.classList.remove('active'); });
                updateSummary();
            }
        });
    }

    updateSummary();
});
