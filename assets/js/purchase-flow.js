(function () {
    function formatMoney(value) {
        var n = parseFloat(value) || 0;
        return '₦' + n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function setWalletBalance(balance) {
        if (balance == null) return;
        document.querySelectorAll('.sidebar-wallet h2').forEach(function (el) {
            el.textContent = formatMoney(balance);
        });
    }

    function showOverlay(el) {
        el.classList.add('active');
        el.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function hideOverlay(el) {
        el.classList.remove('active');
        el.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    window.VTUPurchaseFlow = {
        init: function (options) {
            var form = options.form;
            var apiUrl = options.apiUrl;
            var getDetails = options.getDetails;
            var validate = options.validate;

            if (!form || !apiUrl || !getDetails) return;

            var confirmModal = document.getElementById('purchaseConfirmModal');
            var processModal = document.getElementById('purchaseProcessModal');
            var confirmDetails = document.getElementById('purchaseConfirmDetails');
            var confirmBtn = document.getElementById('purchaseConfirmBtn');
            var confirmCancel = document.getElementById('purchaseConfirmCancel');
            var confirmClose = document.getElementById('purchaseConfirmClose');
            var processIcon = document.getElementById('purchaseProcessIcon');
            var processTitle = document.getElementById('purchaseProcessTitle');
            var processMessage = document.getElementById('purchaseProcessMessage');
            var processMeta = document.getElementById('purchaseProcessMeta');
            var processDone = document.getElementById('purchaseProcessDone');

            if (!confirmModal || !processModal) return;

            var pendingSubmit = false;

            function renderDetails(rows) {
                confirmDetails.innerHTML = rows.map(function (row) {
                    return (
                        '<div class="purchase-detail-row">' +
                            '<span>' + escapeHtml(row.label) + '</span>' +
                            '<strong>' + escapeHtml(row.value) + '</strong>' +
                        '</div>'
                    );
                }).join('');
            }

            function closeConfirm() {
                hideOverlay(confirmModal);
                pendingSubmit = false;
            }

            function showProcessing() {
                hideOverlay(confirmModal);
                processIcon.className = 'purchase-process-icon processing';
                processIcon.innerHTML = '<div class="purchase-spinner"></div>';
                processTitle.textContent = 'Processing…';
                processMessage.textContent = 'Please wait while we complete your purchase.';
                processMeta.style.display = 'none';
                processMeta.innerHTML = '';
                processDone.style.display = 'none';
                showOverlay(processModal);
            }

            function showResult(status, message, trxid) {
                var config = {
                    success: { icon: 'bi-check-circle-fill', title: 'Successful', className: 'success' },
                    pending: { icon: 'bi-hourglass-split', title: 'Pending', className: 'pending' },
                    failed:  { icon: 'bi-x-circle-fill', title: 'Failed', className: 'failed' }
                };
                var cfg = config[status] || config.failed;

                processIcon.className = 'purchase-process-icon ' + cfg.className;
                processIcon.innerHTML = '<i class="bi ' + cfg.icon + '"></i>';
                processTitle.textContent = cfg.title;
                processMessage.textContent = message || '';

                if (trxid) {
                    processMeta.style.display = 'block';
                    processMeta.innerHTML = '<span>Reference</span><strong>' + escapeHtml(trxid) + '</strong>';
                } else {
                    processMeta.style.display = 'none';
                    processMeta.innerHTML = '';
                }

                processDone.style.display = 'inline-flex';
            }

            function submitPurchase() {
                showProcessing();

                var formData = new FormData(form);
                fetch(apiUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                    .then(function (res) {
                        return res.json().catch(function () {
                            return { ok: false, status: 'failed', message: 'Unexpected server response.' };
                        });
                    })
                    .then(function (data) {
                        if (data.balance != null) {
                            setWalletBalance(data.balance);
                        }

                        var status = data.status || (data.ok ? 'success' : 'failed');
                        if (status !== 'success' && status !== 'pending' && status !== 'failed') {
                            status = data.ok ? 'success' : 'failed';
                        }

                        showResult(status, data.message || 'Purchase completed.', data.trxid || '');

                        if (status === 'success' && typeof options.onSuccess === 'function') {
                            options.onSuccess(data);
                        }
                    })
                    .catch(function () {
                        showResult('failed', 'Network error. Please check your connection and try again.', '');
                    })
                    .finally(function () {
                        pendingSubmit = false;
                    });
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                if (pendingSubmit) return;

                if (typeof validate === 'function') {
                    var validation = validate();
                    if (!validation.ok) {
                        alert(validation.message || 'Please complete all required fields.');
                        return;
                    }
                }

                var details = getDetails();
                if (!details || !details.length) {
                    alert('Please complete your order details.');
                    return;
                }

                renderDetails(details);
                showOverlay(confirmModal);
            });

            confirmBtn.addEventListener('click', function () {
                if (pendingSubmit) return;
                pendingSubmit = true;
                submitPurchase();
            });

            confirmCancel.addEventListener('click', closeConfirm);
            confirmClose.addEventListener('click', closeConfirm);

            confirmModal.addEventListener('click', function (e) {
                if (e.target === confirmModal) closeConfirm();
            });

            processDone.addEventListener('click', function () {
                hideOverlay(processModal);
            });

            processModal.addEventListener('click', function (e) {
                if (e.target === processModal && processDone.style.display !== 'none') {
                    hideOverlay(processModal);
                }
            });
        }
    };
})();
