<?php
session_start();
include 'db.php';
include 'includes/user-helper.php';
include 'includes/user-api-helper.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($result);
$api_key = vtu_ensure_user_api_key($conn, $user_id);
$base_url = vtu_api_base_url();
$data_endpoint = $base_url . '/api/data/';
$airtime_endpoint = $base_url . '/api/airtime/';
$plans = vtu_fetch_public_data_plans($conn);

$data_curl_example = 'curl -X POST "' . $data_endpoint . '" \\' . "\n"
    . '  -H "Authorization: Token ' . $api_key . '" \\' . "\n"
    . '  -H "Content-Type: application/json" \\' . "\n"
    . '  -d \'' . json_encode([
        'network' => 1,
        'mobile_number' => '08012345678',
        'plan' => 1,
        'Ported_number' => false,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '\'';

$airtime_curl_example = 'curl -X POST "' . $airtime_endpoint . '" \\' . "\n"
    . '  -H "Authorization: Token ' . $api_key . '" \\' . "\n"
    . '  -H "Content-Type: application/json" \\' . "\n"
    . '  -d \'' . json_encode([
        'network' => 1,
        'amount' => 100,
        'mobile_number' => '08012345678',
        'Ported_number' => true,
        'airtime_type' => 'VTU',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '\'';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/user-pages.css">
</head>
<body>

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <div class="page-header-text">
            <h1>API Documentation</h1>
            <p>Connect your app and buy data or airtime using your MYVTU wallet balance</p>
        </div>
        <a href="profile.php#api" class="page-header-action">
            <i class="bi bi-key"></i> Manage API Key
        </a>
    </div>

    <div class="api-docs-card">
        <h3><i class="bi bi-key"></i> Your API Key</h3>
        <p>Each registered user has a unique API key. Purchases are charged from your wallet balance.</p>
        <div class="api-key-box">
            <code id="userApiKey"><?php echo htmlspecialchars($api_key); ?></code>
            <button type="button" class="btn-copy-api" id="copyApiKeyBtn">
                <i class="bi bi-copy"></i> Copy
            </button>
        </div>
        <p class="field-hint" style="margin-top:12px">
            <i class="bi bi-shield-exclamation"></i> Keep your API key secure! Do not share it publicly.
        </p>
    </div>

    <div class="api-docs-card">
        <h3><i class="bi bi-info-circle"></i> Base Information</h3>
        <div class="api-docs-meta">
            <strong>Base URL</strong><span><?php echo htmlspecialchars($base_url); ?></span>
            <strong>Authentication</strong><span>Authorization: Token {your_api_key}</span>
            <strong>Content Type</strong><span>Content-Type: application/json</span>
        </div>
        <p>Include the Authorization header in all API requests.</p>
    </div>

    <div class="api-docs-card">
        <h3><i class="bi bi-wifi"></i> Data Purchase API</h3>
        <p><span class="method-badge">POST</span> <?php echo htmlspecialchars($data_endpoint); ?></p>
        <p>Purchase data bundles for any network using your wallet balance.</p>

        <h4 style="margin:18px 0 8px;font-size:15px;">Request Body</h4>
        <div class="api-docs-table-wrap">
            <table class="api-docs-table">
                <thead>
                    <tr>
                        <th>Parameter</th>
                        <th>Type</th>
                        <th>Required</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>network</td>
                        <td>integer</td>
                        <td>Yes</td>
                        <td>Network ID: 1=MTN, 2=Glo, 3=9mobile, 4=Airtel</td>
                    </tr>
                    <tr>
                        <td>mobile_number</td>
                        <td>string</td>
                        <td>Yes</td>
                        <td>11-digit phone number (e.g., 08012345678)</td>
                    </tr>
                    <tr>
                        <td>plan</td>
                        <td>integer</td>
                        <td>Yes</td>
                        <td>Plan ID from the Data Plans table below</td>
                    </tr>
                    <tr>
                        <td>Ported_number</td>
                        <td>boolean</td>
                        <td>No</td>
                        <td>Whether the number is ported (default: false)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example cURL Request</h4>
        <pre class="doc-code"><?php echo htmlspecialchars($data_curl_example); ?></pre>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example Response (Success)</h4>
        <pre class="doc-code">{
  "Status": "successful",
  "status": "success",
  "api_response": {
    "status": "success",
    "message": "Data purchase successful"
  },
  "message": "Data purchase successful",
  "balance_before": "10000.00",
  "balance_after": "9500.00"
}</pre>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example Response (Error)</h4>
        <pre class="doc-code">{
  "Status": "fail",
  "status": "fail",
  "message": "Insufficient wallet balance",
  "api_response": null,
  "balance_before": "100.00",
  "balance_after": "100.00"
}</pre>
    </div>

    <div class="api-docs-card">
        <h3><i class="bi bi-phone"></i> Airtime Purchase API</h3>
        <p><span class="method-badge">POST</span> <?php echo htmlspecialchars($airtime_endpoint); ?></p>
        <p>Purchase VTU airtime for any network using your wallet balance.</p>

        <h4 style="margin:18px 0 8px;font-size:15px;">Request Body</h4>
        <div class="api-docs-table-wrap">
            <table class="api-docs-table">
                <thead>
                    <tr>
                        <th>Parameter</th>
                        <th>Type</th>
                        <th>Required</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>network</td>
                        <td>integer</td>
                        <td>Yes</td>
                        <td>Network ID: 1=MTN, 2=Glo, 3=9mobile, 4=Airtel</td>
                    </tr>
                    <tr>
                        <td>amount</td>
                        <td>number</td>
                        <td>Yes</td>
                        <td>Airtime amount in Naira (minimum ₦50)</td>
                    </tr>
                    <tr>
                        <td>mobile_number</td>
                        <td>string</td>
                        <td>Yes</td>
                        <td>11-digit phone number (e.g., 08012345678)</td>
                    </tr>
                    <tr>
                        <td>Ported_number</td>
                        <td>boolean</td>
                        <td>No</td>
                        <td>Whether the number is ported (default: true)</td>
                    </tr>
                    <tr>
                        <td>airtime_type</td>
                        <td>string</td>
                        <td>No</td>
                        <td>Airtime type (default: VTU)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example cURL Request</h4>
        <pre class="doc-code"><?php echo htmlspecialchars($airtime_curl_example); ?></pre>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example Response (Success)</h4>
        <pre class="doc-code">{
  "Status": "successful",
  "status": "success",
  "api_response": {
    "status": "success",
    "message": "Airtime purchase successful"
  },
  "message": "Airtime purchase successful",
  "balance_before": "10000.00",
  "balance_after": "9900.00"
}</pre>

        <h4 style="margin:18px 0 8px;font-size:15px;">Example Response (Error)</h4>
        <pre class="doc-code">{
  "Status": "fail",
  "status": "fail",
  "message": "Insufficient wallet balance",
  "api_response": null,
  "balance_before": "100.00",
  "balance_after": "100.00"
}</pre>
    </div>

    <div class="api-docs-card">
        <h3><i class="bi bi-table"></i> Data Plans</h3>
        <p>Use the <strong>plan</strong> value below as the <code>plan</code> parameter in your API request.</p>
        <div class="api-docs-table-wrap">
            <table class="api-docs-table">
                <thead>
                    <tr>
                        <th>Plan ID</th>
                        <th>Network</th>
                        <th>Category</th>
                        <th>Plan Name</th>
                        <th>Amount</th>
                        <th>Validity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($plans)): ?>
                    <tr><td colspan="6">No active data plans available.</td></tr>
                    <?php else: ?>
                    <?php foreach ($plans as $plan): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($plan['api_plan_id']); ?></strong></td>
                        <td><?php echo htmlspecialchars($plan['network']); ?></td>
                        <td><?php echo htmlspecialchars($plan['category']); ?></td>
                        <td><?php echo htmlspecialchars($plan['plan_name']); ?></td>
                        <td>&#8358;<?php echo number_format((float) $plan['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($plan['validity'] ?? '—'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script src="assets/js/layout.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('copyApiKeyBtn');
    var key = document.getElementById('userApiKey');
    if (btn && key) {
        btn.addEventListener('click', function () {
            navigator.clipboard.writeText(key.textContent.trim()).then(function () {
                btn.innerHTML = '<i class="bi bi-check"></i> Copied';
                setTimeout(function () {
                    btn.innerHTML = '<i class="bi bi-copy"></i> Copy';
                }, 2000);
            });
        });
    }
});
</script>
</body>
</html>
