<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/../includes/user-helper.php';
admin_require_login();

$has_referral = vtu_user_column_exists($conn, 'referred_by');
$total_referrals = 0;
$top_referrers = [];
$recent_referred = [];

if ($has_referral) {
    $rc = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE referred_by IS NOT NULL AND referred_by != '' AND referred_by != '0'");
    if ($rc) $total_referrals = (int) mysqli_fetch_assoc($rc)['c'];

    $top_referrers_q = mysqli_query($conn,
        "SELECT u.id, u.fullname, u.email, COUNT(r.id) AS ref_count
         FROM users u
         INNER JOIN users r ON r.referred_by = u.id
         GROUP BY u.id ORDER BY ref_count DESC LIMIT 10"
    );
    if ($top_referrers_q) {
        while ($row = mysqli_fetch_assoc($top_referrers_q)) {
            $top_referrers[] = $row;
        }
    }

    $recent_q = mysqli_query($conn,
        "SELECT r.fullname, r.email, r.created_at, u.fullname AS referrer_name
         FROM users r
         LEFT JOIN users u ON u.id = r.referred_by
         WHERE r.referred_by IS NOT NULL AND r.referred_by != '' AND r.referred_by != '0'
         ORDER BY r.id DESC LIMIT 15"
    );
    if ($recent_q) {
        while ($row = mysqli_fetch_assoc($recent_q)) {
            $recent_referred[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals Management — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-people"></i> Referrals Management</h1>
        <p>Monitor referral signups and top referrers</p>
    </div>

    <div class="admin-stats" style="grid-template-columns:repeat(2,1fr);margin-bottom:24px;">
        <div class="admin-stat">
            <div class="admin-stat-icon green"><i class="bi bi-person-plus"></i></div>
            <div><p>Total Referrals</p><h3><?php echo number_format($total_referrals); ?></h3></div>
        </div>
        <div class="admin-stat">
            <div class="admin-stat-icon blue"><i class="bi bi-trophy"></i></div>
            <div><p>Top Referrers</p><h3><?php echo count($top_referrers); ?></h3></div>
        </div>
    </div>

    <?php if (!$has_referral): ?>
        <div class="admin-card">
            <div class="admin-empty">
                <i class="bi bi-info-circle"></i>
                Referral column not enabled on users table yet.
            </div>
        </div>
    <?php else: ?>

    <div class="admin-grid-2">
        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-trophy"></i> Top Referrers</h3></div>
            <div class="admin-table-wrap">
                <?php if (empty($top_referrers)): ?>
                    <div class="admin-empty"><i class="bi bi-people"></i>No referrers yet</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr><th>User</th><th>Email</th><th>Referrals</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_referrers as $r): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['email']); ?></td>
                            <td><span class="admin-badge active"><?php echo (int) $r['ref_count']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head"><h3><i class="bi bi-clock-history"></i> Recent Referrals</h3></div>
            <div class="admin-table-wrap">
                <?php if (empty($recent_referred)): ?>
                    <div class="admin-empty"><i class="bi bi-person"></i>No recent referrals</div>
                <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr><th>New User</th><th>Referred By</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_referred as $r): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($r['fullname']); ?></strong><br>
                                <small><?php echo htmlspecialchars($r['email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($r['referrer_name'] ?? '—'); ?></td>
                            <td><?php echo date('M j, Y', strtotime($r['created_at'] ?? 'now')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php endif; ?>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
