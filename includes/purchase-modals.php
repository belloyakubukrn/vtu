<div class="purchase-modal-overlay" id="purchaseConfirmModal" aria-hidden="true">
    <div class="purchase-modal" role="dialog" aria-labelledby="purchaseConfirmTitle">
        <div class="purchase-modal-head">
            <h4 id="purchaseConfirmTitle"><i class="bi bi-cart-check"></i> Confirm Purchase</h4>
            <button type="button" class="purchase-modal-close" id="purchaseConfirmClose" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="purchase-modal-body">
            <p class="purchase-modal-lead">Review your order details before confirming.</p>
            <div class="purchase-detail-list" id="purchaseConfirmDetails"></div>
        </div>
        <div class="purchase-modal-foot">
            <button type="button" class="btn-purchase-cancel" id="purchaseConfirmCancel">Cancel</button>
            <button type="button" class="btn-purchase-confirm" id="purchaseConfirmBtn">
                <i class="bi bi-check2-circle"></i> Confirm &amp; Pay
            </button>
        </div>
    </div>
</div>

<div class="purchase-modal-overlay" id="purchaseProcessModal" aria-hidden="true">
    <div class="purchase-modal purchase-modal-process" role="dialog" aria-labelledby="purchaseProcessTitle">
        <div class="purchase-modal-body purchase-process-body">
            <div class="purchase-process-icon processing" id="purchaseProcessIcon">
                <div class="purchase-spinner"></div>
            </div>
            <h4 id="purchaseProcessTitle">Processing…</h4>
            <p id="purchaseProcessMessage">Please wait while we complete your purchase.</p>
            <div class="purchase-process-meta" id="purchaseProcessMeta" style="display:none"></div>
            <button type="button" class="btn-purchase-done" id="purchaseProcessDone" style="display:none">Done</button>
        </div>
    </div>
</div>
