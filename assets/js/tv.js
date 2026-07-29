document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('tvForm');
    if (!form) return;

    const plans = window.VTU_TV_PLANS || {};
    const providerInputs = form.querySelectorAll('input[name="provider"]');
    const plansGrid = document.getElementById('plansGrid');
    const planHidden = document.getElementById('planHidden');
    const smartcard = document.getElementById('smartcard');
    let selectedPlan = null;

    function renderPlans(provider) {
        plansGrid.innerHTML = '';
        planHidden.value = '';
        selectedPlan = null;

        if (!provider || !plans[provider]) {
            plansGrid.innerHTML = '<div class="plans-empty"><i class="bi bi-tv"></i>Select a provider first</div>';
            updateSummary();
            return;
        }

        plans[provider].forEach(function (plan) {
            const label = document.createElement('label');
            label.className = 'plan-option';
            label.innerHTML =
                '<input type="radio" name="plan_radio" value="' + plan.id + '">' +
                '<div class="plan-card">' +
                '<div class="plan-size">' + plan.name + '</div>' +
                '<div class="plan-validity">' + plan.validity + '</div>' +
                '<div class="plan-price">₦' + parseFloat(plan.amount).toLocaleString() + '</div>' +
                '</div>';
            label.querySelector('input').addEventListener('change', function () {
                selectedPlan = plan;
                planHidden.value = plan.id + '|' + plan.name + '|' + plan.amount;
                updateSummary();
            });
            plansGrid.appendChild(label);
        });
        updateSummary();
    }

    function updateSummary() {
        const provider = form.querySelector('input[name="provider"]:checked');
        document.getElementById('summaryService').textContent = provider ? provider.value : '—';
        document.getElementById('summaryDetails').textContent = selectedPlan ? selectedPlan.name + ' (₦' + parseFloat(selectedPlan.amount).toLocaleString() + ')' : '—';
        document.getElementById('summaryRecipient').textContent = smartcard.value || '—';
        document.getElementById('summaryTotal').textContent = selectedPlan ? '₦' + parseFloat(selectedPlan.amount).toLocaleString() : '₦0';
    }

    providerInputs.forEach(function (input) {
        input.addEventListener('change', function () { renderPlans(input.value); });
    });

    smartcard.addEventListener('input', updateSummary);

    form.addEventListener('submit', function (e) {
        if (!planHidden.value) {
            e.preventDefault();
            alert('Please select a subscription plan.');
        }
    });
});
