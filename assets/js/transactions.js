document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.btn-copy-sm').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.dataset.copy;
            if (!text) return;
            navigator.clipboard.writeText(text).then(function () {
                btn.classList.add('copied');
                btn.innerHTML = '<i class="bi bi-check"></i>';
                setTimeout(function () {
                    btn.classList.remove('copied');
                    btn.innerHTML = '<i class="bi bi-copy"></i>';
                }, 2000);
            });
        });
    });

    const modal = document.getElementById('trxModal');
    const modalClose = document.getElementById('modalClose');

    document.querySelectorAll('.btn-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const data = btn.dataset;
            document.getElementById('modalDate').textContent = data.date || '—';
            document.getElementById('modalService').textContent = data.service || '—';
            document.getElementById('modalNetwork').textContent = data.network || '—';
            document.getElementById('modalPhone').textContent = data.phone || '—';
            document.getElementById('modalAmount').textContent = data.amount || '—';
            document.getElementById('modalPrevBal').textContent = data.prevbal || '—';
            document.getElementById('modalNewBal').textContent = data.newbal || '—';
            document.getElementById('modalStatus').textContent = data.status || '—';
            document.getElementById('modalRef').textContent = data.ref || '—';
            if (modal) modal.classList.add('active');
        });
    });

    function closeModal() {
        if (modal) modal.classList.remove('active');
    }

    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
});
