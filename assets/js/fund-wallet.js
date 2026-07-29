document.addEventListener('DOMContentLoaded', function () {
    const copyBtn = document.getElementById('copyAccountBtn');
    const accountNumber = document.getElementById('accountNumber');
    if (copyBtn && accountNumber) {
        copyBtn.addEventListener('click', function () {
            navigator.clipboard.writeText(accountNumber.textContent.trim()).then(function () {
                copyBtn.innerHTML = '<i class="bi bi-check"></i> Copied!';
                setTimeout(function () { copyBtn.innerHTML = '<i class="bi bi-copy"></i> Copy Number'; }, 2000);
            });
        });
    }
});
