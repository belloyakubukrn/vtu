document.addEventListener('DOMContentLoaded', function () {
    const tabsWrap = document.querySelector('.profile-tabs-wrap');
    const tabsEl = document.getElementById('profileTabs');

    function switchTab(tab) {
        const target = tab.dataset.tab;
        document.querySelectorAll('.profile-tab').forEach(function (t) { t.classList.remove('active'); });
        document.querySelectorAll('.profile-tab-panel').forEach(function (p) { p.classList.remove('active'); });
        tab.classList.add('active');
        const panel = document.getElementById(target);
        if (panel) panel.classList.add('active');

        if (tabsEl && tab) {
            tab.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        }
    }

    document.querySelectorAll('.profile-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            switchTab(tab);
        });
    });

    document.querySelectorAll('[data-switch-tab]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const id = link.getAttribute('data-switch-tab');
            const tab = document.querySelector('.profile-tab[data-tab="' + id + '"]');
            if (tab) switchTab(tab);
        });
    });

    function updateTabsScrollHint() {
        if (!tabsWrap || !tabsEl) return;
        const canScroll = tabsEl.scrollWidth > tabsEl.clientWidth + 4;
        tabsWrap.classList.toggle('can-scroll', canScroll && tabsEl.scrollLeft < tabsEl.scrollWidth - tabsEl.clientWidth - 4);
    }

    if (tabsEl) {
        tabsEl.addEventListener('scroll', updateTabsScrollHint, { passive: true });
        window.addEventListener('resize', updateTabsScrollHint);
        updateTabsScrollHint();
    }

    if (window.location.hash === '#password') {
        const t = document.querySelector('[data-tab="tab-password"]');
        if (t) switchTab(t);
    } else if (window.location.hash === '#pin') {
        const t = document.querySelector('[data-tab="tab-pin"]');
        if (t) switchTab(t);
    } else if (window.location.hash === '#api') {
        const t = document.querySelector('[data-tab="tab-api"]');
        if (t) switchTab(t);
    }

    const copyApiBtn = document.getElementById('copyApiKeyBtn');
    const apiKeyEl = document.getElementById('userApiKey');
    if (copyApiBtn && apiKeyEl) {
        copyApiBtn.addEventListener('click', function () {
            navigator.clipboard.writeText(apiKeyEl.textContent.trim()).then(function () {
                copyApiBtn.innerHTML = '<i class="bi bi-check"></i> Copied';
                setTimeout(function () {
                    copyApiBtn.innerHTML = '<i class="bi bi-copy"></i> Copy';
                }, 2000);
            });
        });
    }
});
