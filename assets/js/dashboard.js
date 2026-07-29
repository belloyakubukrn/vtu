document.addEventListener('DOMContentLoaded', function () {
    const copyBtn = document.getElementById('copyAccountBtn');
    const accountNumber = document.getElementById('accountNumber');

    if (copyBtn && accountNumber) {
        copyBtn.addEventListener('click', function () {
            const text = accountNumber.textContent.trim();
            navigator.clipboard.writeText(text).then(function () {
                copyBtn.classList.add('copied');
                copyBtn.innerHTML = '<i class="bi bi-check"></i>';
                setTimeout(function () {
                    copyBtn.classList.remove('copied');
                    copyBtn.innerHTML = '<i class="bi bi-copy"></i>';
                }, 2000);
            });
        });
    }

    const generateForm = document.getElementById('generateAccountForm');
    if (!generateForm) return;

    generateForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const btn = generateForm.querySelector('.btn-generate');
        const originalHtml = btn ? btn.innerHTML : '';

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Generating...';
        }

        fetch('api/generate-account.php', {
            method: 'POST',
            credentials: 'same-origin'
        })
            .then(function (res) {
                return res.json().catch(function () {
                    return { ok: false, message: 'Unexpected server response.' };
                });
            })
            .then(function (data) {
                if (data.ok) {
                    window.location.href = 'dashboard.php?generated=1';
                    return;
                }

                alert(data.message || 'Unable to create virtual account. Please try again.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            })
            .catch(function () {
                alert('Network error. Please check your connection and try again.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            });
    });
});
