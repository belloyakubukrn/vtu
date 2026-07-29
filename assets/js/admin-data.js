document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-modal-open');
            var modal = document.getElementById(id);
            if (modal) modal.classList.add('active');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = btn.closest('.admin-modal-overlay');
            if (modal) modal.classList.remove('active');
        });
    });

    document.querySelectorAll('.admin-modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                overlay.classList.remove('active');
            }
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var msg = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    var selectAll = document.getElementById('selectAllPlans');
    var bulkBar = document.getElementById('bulkForm');
    if (selectAll && bulkBar) {
        var planChecks = document.querySelectorAll('.plan-check');

        function updateBulkBar() {
            var checked = document.querySelectorAll('.plan-check:checked').length;
            bulkBar.classList.toggle('active', checked > 0);
            var countEl = bulkBar.querySelector('[data-selected-count]');
            if (countEl) countEl.textContent = checked;
        }

        selectAll.addEventListener('change', function () {
            planChecks.forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
            updateBulkBar();
        });

        planChecks.forEach(function (cb) {
            cb.addEventListener('change', updateBulkBar);
        });
    }

    document.querySelectorAll('[data-fill-form]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var formId = btn.getAttribute('data-fill-form');
            var form = document.getElementById(formId);
            if (!form) return;

            Object.keys(btn.dataset).forEach(function (key) {
                if (key === 'fillForm') return;
                var field = form.querySelector('[name="' + key + '"]');
                if (field) field.value = btn.dataset[key];
            });

            var modal = form.closest('.admin-modal-overlay');
            if (modal) modal.classList.add('active');
        });
    });
});
