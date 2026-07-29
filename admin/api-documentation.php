<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/../includes/user-api-helper.php';
admin_require_login();

$apis = [];
$q = mysqli_query($conn, "SELECT * FROM api_settings ORDER BY api_name");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $apis[] = $r;
    }
}

$base_url = vtu_api_base_url();

$endpoints = [
    [
        'name' => 'Buy Airtime (VTU)',
        'provider' => 'Airtime API',
        'method' => 'POST',
        'auth' => 'Authorization: Token {api_key}',
        'payload' => [
            'network' => 'MTN | Airtel | Glo | 9mobile',
            'amount' => 100,
            'mobile_number' => '08012345678',
            'Ported_number' => true,
            'airtime_type' => 'VTU',
        ],
        'notes' => 'Deducts user wallet before calling provider. Refunds on failure.',
    ],
    [
        'name' => 'Buy Data',
        'provider' => 'Data API',
        'method' => 'POST',
        'auth' => 'Authorization: Token {api_key}',
        'payload' => [
            'network' => '1=MTN, 2=Glo, 3=9mobile, 4=Airtel',
            'mobile_number' => '08012345678',
            'plan' => 'api_plan_id from data_plans',
            'Ported_number' => false,
        ],
        'notes' => 'Plan ID must match api_plan_id in your data_plans table.',
    ],
];

$network_map = [
    ['MTN', 1],
    ['Glo', 2],
    ['9mobile', 3],
    ['Airtel', 4],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .doc-section { margin-bottom: 24px; }
        .doc-block {
            background: var(--admin-bg);
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 16px;
        }
        .doc-block h4 { font-size: 16px; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .doc-meta { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .doc-meta span {
            font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px;
            background: rgba(0,50,145,0.08); color: var(--admin-accent);
        }
        .doc-meta span.method-post { background: rgba(3,140,54,0.12); color: var(--admin-green); }
        pre.doc-code {
            background: #0f172a; color: #e2e8f0; padding: 16px; border-radius: 10px;
            overflow-x: auto; font-size: 13px; line-height: 1.55; margin: 0;
            font-family: Consolas, Monaco, monospace;
        }
        .doc-note { font-size: 13px; color: var(--admin-muted); margin-top: 10px; }
        .doc-provider-card {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 14px 16px; border: 1px solid var(--admin-border); border-radius: 10px;
            margin-bottom: 10px; flex-wrap: wrap;
        }
    </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-journal-code"></i> API Documentation</h1>
        <p>Integration reference for VTU service providers configured on this platform</p>
    </div>

    <div class="admin-stats">
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-plug"></i></div>
            <div><p>Configured Providers</p><h3><?php echo count($apis); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-link-45deg"></i></div>
            <div><p>Platform Base URL</p><h3 style="font-size:13px;word-break:break-all;"><?php echo htmlspecialchars($base_url); ?></h3></div>
        </div>
    </div>

    <div class="admin-card doc-section">
        <div class="admin-card-head">
            <h3><i class="bi bi-shield-lock"></i> Authentication</h3>
            <a href="api-provider.php" class="admin-link">Manage Providers →</a>
        </div>
        <div class="admin-card-body">
            <p style="font-size:14px;color:var(--admin-muted);margin-bottom:16px;">
                All outbound VTU requests use the active provider from <strong>API Provider</strong> settings.
                Include your API key in the request header:
            </p>
            <pre class="doc-code">Authorization: Token YOUR_API_KEY
Content-Type: application/json</pre>
        </div>
    </div>

    <div class="admin-card doc-section">
        <div class="admin-card-head"><h3><i class="bi bi-hdd-network"></i> Active Provider Endpoints</h3></div>
        <div class="admin-card-body">
            <?php if (empty($apis)): ?>
                <div class="admin-empty"><i class="bi bi-plug"></i>No API providers configured. Add them in API Provider.</div>
            <?php else: ?>
                <?php foreach ($apis as $a): ?>
                <div class="doc-provider-card">
                    <div>
                        <strong><?php echo htmlspecialchars($a['api_name']); ?></strong><br>
                        <small style="color:var(--admin-muted);word-break:break-all;"><?php echo htmlspecialchars($a['api_url'] ?? '—'); ?></small>
                    </div>
                    <span class="admin-badge <?php echo strtolower($a['status'] ?? '') === 'active' ? 'success' : 'pending'; ?>">
                        <?php echo htmlspecialchars($a['status'] ?? 'Inactive'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="admin-card doc-section">
        <div class="admin-card-head"><h3><i class="bi bi-code-slash"></i> Service Endpoints</h3></div>
        <div class="admin-card-body">
            <?php foreach ($endpoints as $ep):
                $url = '—';
                foreach ($apis as $a) {
                    if ($a['api_name'] === $ep['provider']) {
                        $url = $a['api_url'] ?? '—';
                        break;
                    }
                }
            ?>
            <div class="doc-block">
                <h4><i class="bi bi-lightning"></i> <?php echo htmlspecialchars($ep['name']); ?></h4>
                <div class="doc-meta">
                    <span class="method-post"><?php echo htmlspecialchars($ep['method']); ?></span>
                    <span><?php echo htmlspecialchars($ep['provider']); ?></span>
                </div>
                <p style="font-size:13px;margin-bottom:8px;"><strong>URL:</strong> <code><?php echo htmlspecialchars($url); ?></code></p>
                <p style="font-size:13px;margin-bottom:8px;"><strong>Header:</strong> <code><?php echo htmlspecialchars($ep['auth']); ?></code></p>
                <p style="font-size:13px;margin-bottom:8px;"><strong>Request Body (JSON):</strong></p>
                <pre class="doc-code"><?php echo htmlspecialchars(json_encode($ep['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                <p class="doc-note"><i class="bi bi-info-circle"></i> <?php echo htmlspecialchars($ep['notes']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-diagram-3"></i> Data Network IDs</h3></div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Network</th><th>API ID</th></tr></thead>
                    <tbody>
                        <?php foreach ($network_map as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row[0]); ?></strong></td>
                            <td><code><?php echo (int) $row[1]; ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-check2-circle"></i> Expected Response</h3></div>
            <div class="admin-card-body">
                <p style="font-size:13px;color:var(--admin-muted);margin-bottom:12px;">Successful purchase response (provider-dependent):</p>
                <pre class="doc-code">{
  "status": "success",
  "Status": "successful",
  "message": "Transaction completed"
}</pre>
                <p class="doc-note">On failure, the platform refunds the user wallet and marks the transaction as Failed.</p>
            </div>
        </div>
    </div>

    <div class="admin-card" style="margin-top:20px;">
        <div class="admin-card-head"><h3><i class="bi bi-lightbulb"></i> Quick Links</h3></div>
        <div class="admin-card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="api-provider.php" class="admin-btn-outline"><i class="bi bi-plug"></i> API Provider</a>
            <a href="bulk-provider-switch.php" class="admin-btn-outline"><i class="bi bi-arrow-left-right"></i> Bulk Provider Switch</a>
            <a href="data-plans.php" class="admin-btn-outline"><i class="bi bi-wifi"></i> Data Plans</a>
        </div>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
