document.addEventListener('DOMContentLoaded', function () {

    const copyBtn = document.getElementById('copyAccountBtn');
    const accountNumber = document.getElementById('accountNumber');

    if (copyBtn && accountNumber) {
        copyBtn.addEventListener('click', function () {
            navigator.clipboard.writeText(accountNumber.textContent.trim()).then(function () {
                copyBtn.classList.add('copied');
                copyBtn.innerHTML = '<i class="bi bi-check"></i>';
                setTimeout(function () {
                    copyBtn.classList.remove('copied');
                    copyBtn.innerHTML = '<i class="bi bi-copy"></i>';
                }, 2000);
            });
        });
    }

    document.querySelectorAll('.wallet-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            const target = tab.dataset.tab;

            document.querySelectorAll('.wallet-tab').forEach(function (t) {
                t.classList.remove('active');
            });
            document.querySelectorAll('.wallet-tab-panel').forEach(function (p) {
                p.classList.remove('active');
            });

            tab.classList.add('active');
            const panel = document.getElementById(target);
            if (panel) panel.classList.add('active');
        });
    });

    if (window.location.hash === '#fund') {
        const fundTab = document.querySelector('[data-tab="tab-payments"]');
        if (fundTab) fundTab.click();
        setTimeout(function () {
            const el = document.getElementById('fund');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
    }
});
