document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('dataForm');
    if (!form) return;

    const plans = window.VTU_PLANS || [];
    const logos = window.VTU_LOGOS || {};
    const prefixes = window.VTU_PREFIXES || {};

    const networkInputs = form.querySelectorAll('input[name="network"]');
    const categoryTabs = document.getElementById('categoryTabs');
    const plansGrid = document.getElementById('plansGrid');
    const planHidden = document.getElementById('planHidden');
    const phoneInput = document.getElementById('phone');

    const summaryNetwork = document.getElementById('summaryNetwork');
    const summaryNetworkLogo = document.getElementById('summaryNetworkLogo');
    const summaryCategory = document.getElementById('summaryCategory');
    const summaryPlan = document.getElementById('summaryPlan');
    const summaryPhone = document.getElementById('summaryPhone');
    const summaryTotal = document.getElementById('summaryTotal');

    let selectedCategory = '';
    let selectedPlan = null;

    function getSelectedNetwork() {
        const checked = form.querySelector('input[name="network"]:checked');
        return checked ? checked.value : '';
    }

    function getCategories(network) {
        const cats = [];
        plans.forEach(function (plan) {
            if (plan.network === network && !cats.includes(plan.category)) {
                cats.push(plan.category);
            }
        });
        return cats;
    }

    function getCategoryIcon(category) {
        const name = String(category).toLowerCase();
        if (name.includes('sme')) return 'bi-briefcase-fill';
        if (name.includes('gift')) return 'bi-gift-fill';
        if (name.includes('corporate') || name.includes('business')) return 'bi-building-fill';
        if (name.includes('awuf') || name.includes('promo')) return 'bi-stars-fill';
        if (name.includes('daily') || name.includes('weekly')) return 'bi-calendar-check-fill';
        if (name.includes('monthly')) return 'bi-calendar-month-fill';
        if (name.includes('night')) return 'bi-moon-stars-fill';
        return 'bi-layers-fill';
    }

    function getCategoryPlanCount(network, category) {
        return plans.filter(function (plan) {
            return plan.network === network && plan.category === category;
        }).length;
    }

    function renderCategoryEmpty(message) {
        categoryTabs.innerHTML =
            '<div class="category-tabs-empty">' +
                '<i class="bi bi-layers"></i>' +
                '<p>' + message + '</p>' +
            '</div>';
    }

    function renderCategories(network) {
        categoryTabs.innerHTML = '';
        selectedCategory = '';
        selectedPlan = null;
        planHidden.value = '';

        if (!network) {
            renderCategoryEmpty('Select a network first');
            return;
        }

        const categories = getCategories(network);
        if (categories.length === 0) {
            renderCategoryEmpty('No plans available for this network.');
            renderPlans();
            return;
        }

        categories.forEach(function (cat, index) {
            const count = getCategoryPlanCount(network, cat);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'category-tab' + (index === 0 ? ' active' : '');
            btn.dataset.category = cat;
            btn.innerHTML =
                '<span class="category-tab-icon"><i class="bi ' + getCategoryIcon(cat) + '"></i></span>' +
                '<span class="category-tab-text">' +
                    '<span class="category-tab-label">' + cat + '</span>' +
                    '<span class="category-tab-count">' + count + ' plan' + (count === 1 ? '' : 's') + '</span>' +
                '</span>' +
                '<span class="category-tab-check"><i class="bi bi-check-lg"></i></span>';
            btn.addEventListener('click', function () {
                categoryTabs.querySelectorAll('.category-tab').forEach(function (t) {
                    t.classList.remove('active');
                });
                btn.classList.add('active');
                selectedCategory = cat;
                selectedPlan = null;
                planHidden.value = '';
                renderPlans();
                updateSummary();
            });
            categoryTabs.appendChild(btn);
        });

        selectedCategory = categories[0];
        renderPlans();
    }

    function renderPlans() {
        plansGrid.innerHTML = '';
        const network = getSelectedNetwork();

        if (!network || !selectedCategory) {
            plansGrid.innerHTML = '<div class="plans-empty"><i class="bi bi-wifi"></i>Select a network and category first</div>';
            return;
        }

        const filtered = plans.filter(function (p) {
            return p.network === network && p.category === selectedCategory;
        });

        if (filtered.length === 0) {
            plansGrid.innerHTML = '<div class="plans-empty"><i class="bi bi-inbox"></i>No plans in this category</div>';
            return;
        }

        filtered.forEach(function (plan) {
            const label = document.createElement('label');
            label.className = 'plan-option';

            const id = 'plan_' + plan.api_plan_id;
            label.innerHTML =
                '<input type="radio" name="plan_radio" id="' + id + '" value="' + plan.api_plan_id + '">' +
                '<div class="plan-card">' +
                    '<div class="plan-size">' + plan.plan_name + '</div>' +
                    '<div class="plan-validity">' + (plan.validity || '—') + '</div>' +
                    '<div class="plan-price">₦' + parseFloat(plan.amount).toLocaleString() + '</div>' +
                '</div>';

            const input = label.querySelector('input');
            input.addEventListener('change', function () {
                selectedPlan = plan;
                planHidden.value = plan.api_plan_id;
                updateSummary();
            });

            plansGrid.appendChild(label);
        });
    }

    function updateSummary() {
        const network = getSelectedNetwork();
        const phone = phoneInput ? phoneInput.value.trim() : '';

        if (network && summaryNetwork) {
            summaryNetwork.textContent = network;
            if (summaryNetworkLogo && logos[network]) {
                summaryNetworkLogo.src = logos[network];
                summaryNetworkLogo.style.display = 'block';
            }
        } else if (summaryNetwork) {
            summaryNetwork.textContent = '—';
            if (summaryNetworkLogo) summaryNetworkLogo.style.display = 'none';
        }

        if (summaryCategory) summaryCategory.textContent = selectedCategory || '—';
        if (summaryPlan) {
            summaryPlan.textContent = selectedPlan
                ? selectedPlan.plan_name + ' (' + (selectedPlan.validity || '') + ')'
                : '—';
        }
        if (summaryPhone) summaryPhone.textContent = phone || '—';
        if (summaryTotal) {
            summaryTotal.textContent = selectedPlan
                ? '₦' + parseFloat(selectedPlan.amount).toLocaleString()
                : '₦0';
        }
    }

    function detectNetwork(phone) {
        const hint = document.getElementById('networkHint');
        if (!hint || phone.length < 4) {
            if (hint) { hint.textContent = ''; hint.classList.remove('detected'); }
            return;
        }

        const prefix = phone.substring(0, 4);
        for (const [network, list] of Object.entries(prefixes)) {
            if (list.includes(prefix)) {
                hint.textContent = 'Detected: ' + network;
                hint.classList.add('detected');
                const radio = form.querySelector('input[name="network"][value="' + network + '"]');
                if (radio) {
                    radio.checked = true;
                    renderCategories(network);
                }
                updateSummary();
                return;
            }
        }
        hint.textContent = 'Could not detect network from prefix';
        hint.classList.remove('detected');
    }

    networkInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            renderCategories(getSelectedNetwork());
            updateSummary();
        });
    });

    if (phoneInput) {
        phoneInput.addEventListener('input', function () {
            phoneInput.value = phoneInput.value.replace(/\D/g, '').slice(0, 11);
            detectNetwork(phoneInput.value);
            updateSummary();
        });
    }

    if (window.VTUPurchaseFlow) {
        VTUPurchaseFlow.init({
            form: form,
            apiUrl: 'api/buy-data.php',
            validate: function () {
                var network = getSelectedNetwork();
                var phone = phoneInput ? phoneInput.value.trim() : '';
                var pinEl = form.querySelector('#pin');
                var pin = pinEl ? pinEl.value.trim() : '';

                if (!network) return { ok: false, message: 'Please select a network.' };
                if (!planHidden.value || !selectedPlan) return { ok: false, message: 'Please select a data plan.' };
                if (phone.length !== 11) return { ok: false, message: 'Enter a valid 11-digit phone number.' };
                if (pin.length !== 4) return { ok: false, message: 'Enter your 4-digit transaction PIN.' };
                return { ok: true };
            },
            getDetails: function () {
                var network = getSelectedNetwork();
                var phone = phoneInput ? phoneInput.value.trim() : '';
                if (!network || !selectedPlan) return [];

                return [
                    { label: 'Service', value: 'Data Bundle' },
                    { label: 'Network', value: network },
                    { label: 'Category', value: selectedCategory || '—' },
                    { label: 'Plan', value: selectedPlan.plan_name + (selectedPlan.validity ? ' (' + selectedPlan.validity + ')' : '') },
                    { label: 'Phone Number', value: phone },
                    { label: 'Amount', value: '₦' + parseFloat(selectedPlan.amount).toLocaleString() }
                ];
            },
            onSuccess: function () {
                form.reset();
                selectedCategory = '';
                selectedPlan = null;
                planHidden.value = '';
                renderCategoryEmpty('Select a network first');
                plansGrid.innerHTML = '<div class="plans-empty"><i class="bi bi-wifi"></i>Select network &amp; category to view plans</div>';
                updateSummary();
            }
        });
    }

    updateSummary();
});
