document.addEventListener('DOMContentLoaded', function () {
    const menuBtn = document.getElementById('adminMenuBtn');
    const closeBtn = document.getElementById('adminCloseBtn');
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('adminOverlay');
    const profileBtn = document.getElementById('adminProfileBtn');
    const dropdown = document.getElementById('adminDropdown');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('active');
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('active');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    function setGroupOpen(group, open) {
        if (!group) return;
        const toggle = group.querySelector('.admin-nav-toggle');
        if (open) {
            group.classList.add('open');
            if (toggle) toggle.setAttribute('aria-expanded', 'true');
        } else {
            group.classList.remove('open');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (menuBtn) menuBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    if (profileBtn && dropdown) {
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('active');
        });
        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && e.target !== profileBtn) {
                dropdown.classList.remove('active');
            }
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) closeSidebar();
    });

    document.querySelectorAll('.admin-nav-toggle').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const group = btn.closest('[data-nav-group]');
            if (!group) return;

            const isOpen = group.classList.contains('open');
            setGroupOpen(group, !isOpen);
        });
    });

    document.querySelectorAll('[data-nav-group]').forEach(function (group) {
        if (group.querySelector('.admin-nav-submenu a.active')) {
            setGroupOpen(group, true);
        }
    });
});
