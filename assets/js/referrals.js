document.addEventListener('DOMContentLoaded', function () {

    function copyText(text, btn) {
        navigator.clipboard.writeText(text).then(function () {
            if (btn) {
                const orig = btn.innerHTML;
                const isCodeBtn = btn.classList.contains('btn-copy-code');
                btn.innerHTML = isCodeBtn
                    ? '<i class="bi bi-check"></i>'
                    : '<i class="bi bi-check"></i> Copied!';
                setTimeout(function () { btn.innerHTML = orig; }, 2000);
            }
        }).catch(function () {
            if (btn) {
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-x"></i>';
                setTimeout(function () { btn.innerHTML = orig; }, 2000);
            }
        });
    }

    const copyLinkBtn = document.getElementById('copyRefLink');
    const refLinkInput = document.getElementById('refLink');
    if (copyLinkBtn && refLinkInput) {
        copyLinkBtn.addEventListener('click', function () {
            copyText(refLinkInput.value, copyLinkBtn);
        });
    }

    const copyCodeBtn = document.getElementById('copyRefCode');
    const refCode = document.getElementById('refCode');
    if (copyCodeBtn && refCode) {
        copyCodeBtn.addEventListener('click', function () {
            copyText(refCode.textContent.trim(), copyCodeBtn);
        });
    }
});
