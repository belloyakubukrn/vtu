<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/funding-helper.php';
admin_require_login();
admin_ensure_funding_tables($conn);

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_provider'])) {
        $result = admin_save_funding_provider($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_provider'])) {
        $result = admin_delete_funding_provider($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['set_default'])) {
        $pid = (int) ($_POST['id'] ?? 0);
        mysqli_query($conn, "UPDATE funding_providers SET is_default=0");
        mysqli_query($conn, "UPDATE funding_providers SET is_default=1, status='Active' WHERE id='$pid'");
        $message = 'Default funding provider updated.';
        $message_type = 'success';
    }
}

$search = trim($_GET['q'] ?? '');
$providers = admin_fetch_funding_providers($conn, $search);
$default = admin_get_default_funding_provider($conn);

require_once __DIR__ . '/../includes/user-api-helper.php';
require_once __DIR__ . '/../includes/paymentpoint-webhook-helper.php';
$paymentpoint_webhook_url = vtu_paymentpoint_webhook_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Funding Provider — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .admin-filters-bar { display:grid; grid-template-columns:1fr auto; gap:12px; margin-bottom:20px; }
        .admin-filters-bar input { padding:12px 14px; border:1px solid var(--admin-border); border-radius:10px; font-size:14px; width:100%; background:var(--admin-bg); font-family:inherit; }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-bank"></i> Funding Provider</h1>
        <p>Configure virtual account and wallet funding API providers</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-bank"></i></div>
            <div><p>Providers</p><h3><?php echo count($providers); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div><p>Default</p><h3 style="font-size:16px;"><?php echo htmlspecialchars($default['provider_name'] ?? 'None'); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon purple"><i class="bi bi-cash"></i></div>
            <div><p>Min Funding</p><h3><?php echo admin_money($default['min_amount'] ?? 100); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon orange"><i class="bi bi-cash-stack"></i></div>
            <div><p>Max Funding</p><h3><?php echo admin_money($default['max_amount'] ?? 500000); ?></h3></div>
        </div>
    </div>

    <div class="admin-card" style="margin-bottom:20px;padding:20px 24px;">
        <h3 style="font-size:16px;margin-bottom:10px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-link-45deg"></i> PaymentPoint Webhook
        </h3>
        <p style="color:var(--admin-muted);font-size:13px;margin-bottom:14px;">
            Paste this URL in your PaymentPoint dashboard. Save your webhook secret key below to verify incoming payments.
        </p>
        <div style="display:grid;grid-template-columns:140px 1fr;gap:10px 16px;font-size:14px;margin-bottom:8px;">
            <strong>Webhook URL</strong>
            <code style="word-break:break-all;"><?php echo htmlspecialchars($paymentpoint_webhook_url); ?></code>
            <strong>Header</strong>
            <span>Paymentpoint-Signature (HMAC SHA256)</span>
            <strong>Secret saved</strong>
            <span><?php echo !empty($default['webhook_secret']) ? admin_mask_secret($default['webhook_secret']) : 'Not set — add below when editing provider'; ?></span>
        </div>
    </div>

    <div class="admin-toolbar">
        <form class="admin-filters-bar" method="GET" style="flex:1;margin:0;">
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search provider...">
            <button type="submit" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-search"></i> Search</button>
        </form>
        <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="providerModal">
            <i class="bi bi-plus-lg"></i> Add Provider
        </button>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($providers)): ?>
                <div class="admin-empty"><i class="bi bi-bank"></i>No funding providers configured</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>API URL</th>
                        <th>Webhook Secret</th>
                        <th>Limits</th>
                        <th>Default</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($providers as $p): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($p['provider_name']); ?></strong><br>
                            <small style="color:var(--admin-muted)"><?php echo htmlspecialchars($p['provider_key']); ?></small>
                        </td>
                        <td><small><?php echo htmlspecialchars($p['api_url'] ?: '—'); ?></small></td>
                        <td><small><?php echo admin_mask_secret($p['webhook_secret'] ?? ''); ?></small></td>
                        <td><?php echo admin_money($p['min_amount']); ?> – <?php echo admin_money($p['max_amount']); ?></td>
                        <td>
                            <?php if ((int) $p['is_default'] === 1): ?>
                                <span class="admin-badge success">Default</span>
                            <?php else: ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                    <button type="submit" name="set_default" value="1" class="admin-btn-sm">Set Default</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="admin-badge <?php echo ($p['status'] ?? '') === 'Active' ? 'success' : 'pending'; ?>">
                                <?php echo htmlspecialchars($p['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="admin-table-actions">
                                <button type="button" class="admin-btn-icon" title="Edit"
                                    data-fill-form="providerForm"
                                    data-id="<?php echo (int) $p['id']; ?>"
                                    data-provider_name="<?php echo htmlspecialchars($p['provider_name']); ?>"
                                    data-provider_key="<?php echo htmlspecialchars($p['provider_key']); ?>"
                                    data-api_url="<?php echo htmlspecialchars($p['api_url'] ?? ''); ?>"
                                    data-business_id="<?php echo htmlspecialchars($p['business_id'] ?? ''); ?>"
                                    data-bank_codes="<?php echo htmlspecialchars(implode(', ', json_decode($p['bank_codes'] ?? '[]', true) ?: [])); ?>"
                                    data-min_amount="<?php echo htmlspecialchars($p['min_amount']); ?>"
                                    data-max_amount="<?php echo htmlspecialchars($p['max_amount']); ?>"
                                    data-webhook_url="<?php echo htmlspecialchars($p['webhook_url'] ?? ''); ?>"
                                    data-status="<?php echo htmlspecialchars($p['status']); ?>"
                                    data-is_default="<?php echo (int) $p['is_default']; ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" data-confirm="Delete this provider?" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                    <button type="submit" name="delete_provider" value="1" class="admin-btn-icon danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="admin-modal-overlay" id="providerModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-bank"></i> <span id="providerModalTitle">Add Funding Provider</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="providerForm">
            <input type="hidden" name="id" id="providerId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Provider Name *</label>
                        <input type="text" name="provider_name" id="providerName" required>
                    </div>
                    <div class="admin-form-group">
                        <label>Provider Key *</label>
                        <input type="text" name="provider_key" id="providerKey" placeholder="paymentpoint" required>
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>API URL</label>
                    <input type="url" name="api_url" id="providerUrl" placeholder="https://api.paymentpoint.co/api/v1/createVirtualAccount">
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Bearer Token</label>
                        <input type="password" name="bearer_token" id="providerBearer" placeholder="Leave blank to keep existing">
                    </div>
                    <div class="admin-form-group">
                        <label>API Key</label>
                        <input type="password" name="api_key" id="providerApiKey" placeholder="Leave blank to keep existing">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Business ID</label>
                        <input type="text" name="business_id" id="providerBusiness">
                    </div>
                    <div class="admin-form-group">
                        <label>Bank Codes</label>
                        <input type="text" name="bank_codes" id="providerBankCodes" placeholder="20946">
                    </div>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Min Amount (₦)</label>
                        <input type="number" name="min_amount" id="providerMin" min="0" step="0.01" value="100">
                    </div>
                    <div class="admin-form-group">
                        <label>Max Amount (₦)</label>
                        <input type="number" name="max_amount" id="providerMax" min="0" step="0.01" value="500000">
                    </div>
                </div>
                <div class="admin-form-group">
                    <label>Webhook URL (for PaymentPoint dashboard)</label>
                    <input type="url" name="webhook_url" id="providerWebhook" value="<?php echo htmlspecialchars($paymentpoint_webhook_url); ?>" placeholder="<?php echo htmlspecialchars($paymentpoint_webhook_url); ?>">
                    <small style="color:var(--admin-muted);display:block;margin-top:6px;">Use this exact URL in PaymentPoint webhook settings.</small>
                </div>
                <div class="admin-form-group">
                    <label>Webhook Secret Key</label>
                    <input type="password" name="webhook_secret" id="providerWebhookSecret" placeholder="Paste PaymentPoint secret key (leave blank to keep existing)">
                    <small style="color:var(--admin-muted);display:block;margin-top:6px;">Used to verify the Paymentpoint-Signature header on incoming webhooks.</small>
                </div>
                <div class="admin-form-row">
                    <div class="admin-form-group">
                        <label>Status</label>
                        <select name="status" id="providerStatus">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label style="display:flex;align-items:center;gap:8px;margin-top:28px;">
                            <input type="checkbox" name="is_default" id="providerDefault" value="1"> Set as default provider
                        </label>
                    </div>
                </div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_provider" value="1" class="admin-btn" style="width:auto;padding:12px 20px;">
                    <i class="bi bi-check-lg"></i> Save Provider
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
document.querySelectorAll('[data-fill-form="providerForm"]').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('providerModalTitle').textContent = 'Edit Funding Provider';
        document.getElementById('providerId').value = btn.dataset.id || '0';
        document.getElementById('providerName').value = btn.dataset.provider_name || '';
        document.getElementById('providerKey').value = btn.dataset.provider_key || '';
        document.getElementById('providerUrl').value = btn.dataset.api_url || '';
        document.getElementById('providerBusiness').value = btn.dataset.business_id || '';
        document.getElementById('providerBankCodes').value = btn.dataset.bank_codes || '';
        document.getElementById('providerMin').value = btn.dataset.min_amount || '100';
        document.getElementById('providerMax').value = btn.dataset.max_amount || '500000';
        document.getElementById('providerWebhook').value = btn.dataset.webhook_url || <?php echo json_encode($paymentpoint_webhook_url); ?>;
        document.getElementById('providerWebhookSecret').value = '';
        document.getElementById('providerStatus').value = btn.dataset.status || 'Active';
        document.getElementById('providerDefault').checked = btn.dataset.is_default === '1';
        document.getElementById('providerBearer').value = '';
        document.getElementById('providerApiKey').value = '';
    });
});
document.querySelector('[data-modal-open="providerModal"]').addEventListener('click', function() {
    document.getElementById('providerModalTitle').textContent = 'Add Funding Provider';
    document.getElementById('providerForm').reset();
    document.getElementById('providerId').value = '0';
    document.getElementById('providerWebhook').value = <?php echo json_encode($paymentpoint_webhook_url); ?>;
    document.getElementById('providerWebhookSecret').value = '';
});
</script>
</body>
</html>
