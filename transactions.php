<?php
session_start();
include 'db.php';
include 'includes/transactions-helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id' LIMIT 1");
$user = mysqli_fetch_assoc($user_result);

$search     = trim($_GET['q'] ?? '');
$filter_type   = trim($_GET['type'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$date_from  = trim($_GET['from'] ?? '');
$date_to    = trim($_GET['to'] ?? '');
$page       = max(1, intval($_GET['page'] ?? 1));
$per_page   = 15;

$where = ["user_id='$user_id'"];

if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where[] = "(transaction_id LIKE '%$s%' OR phone LIKE '%$s%' OR description LIKE '%$s%' OR network LIKE '%$s%' OR type LIKE '%$s%')";
}
if ($filter_type !== '') {
    $t = mysqli_real_escape_string($conn, $filter_type);
    $where[] = "type='$t'";
}
if ($filter_status !== '') {
    $st = mysqli_real_escape_string($conn, $filter_status);
    $where[] = "LOWER(status)=LOWER('$st')";
}
if ($date_from !== '') {
    $df = mysqli_real_escape_string($conn, $date_from);
    $where[] = "DATE(created_at) >= '$df'";
}
if ($date_to !== '') {
    $dt = mysqli_real_escape_string($conn, $date_to);
    $where[] = "DATE(created_at) <= '$dt'";
}

$where_sql = implode(' AND ', $where);

$stats_q = mysqli_query($conn,
    "SELECT
        COUNT(*) AS total,
        SUM(LOWER(status) IN ('success','successful')) AS successful,
        SUM(LOWER(status)='pending') AS pending,
        SUM(LOWER(status) IN ('failed','fail')) AS failed,
        COALESCE(SUM(CASE WHEN LOWER(status) IN ('success','successful') THEN amount ELSE 0 END), 0) AS total_spent
     FROM transactions WHERE user_id='$user_id'"
);
$stats_all = mysqli_fetch_assoc($stats_q);

$count_q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM transactions WHERE $where_sql");
$total_filtered = mysqli_fetch_assoc($count_q)['cnt'];
$total_pages = max(1, ceil($total_filtered / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="myvtu-transactions-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', 'Reference', 'Type', 'Network', 'Description', 'Phone', 'Amount', 'Prev Balance', 'New Balance', 'Status']);

    $export_q = mysqli_query($conn,
        "SELECT * FROM transactions WHERE $where_sql ORDER BY id DESC"
    );
    while ($row = mysqli_fetch_assoc($export_q)) {
        fputcsv($out, [
            $row['created_at'],
            $row['transaction_id'],
            $row['type'],
            $row['network'],
            $row['description'],
            $row['phone'],
            $row['amount'],
            $row['balance_before'],
            $row['balance_after'],
            $row['status'],
        ]);
    }
    fclose($out);
    exit();
}

$types_q = mysqli_query($conn,
    "SELECT DISTINCT type FROM transactions WHERE user_id='$user_id' AND type != '' ORDER BY type ASC"
);
$service_types = [];
while ($t = mysqli_fetch_assoc($types_q)) {
    $service_types[] = $t['type'];
}

$trx_q = mysqli_query($conn,
    "SELECT * FROM transactions WHERE $where_sql ORDER BY id DESC LIMIT $per_page OFFSET $offset"
);

$query_params = $_GET;
unset($query_params['export']);

function build_page_url($p, $params) {
    $params['page'] = $p;
    return 'transactions.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History — MYVTU</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/transactions-page.css">
</head>
<body class="transactions-page">

<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <div class="page-header-text">
            <h1>Payment History</h1>
            <p>View wallet deposits, purchases, filters, and export your full transaction record</p>
        </div>
        <div class="page-actions">
            <a href="?<?php echo http_build_query(array_merge($query_params, ['export' => 'csv'])); ?>" class="btn-outline">
                <i class="bi bi-download"></i> Export CSV
            </a>
            <a href="wallet.php" class="btn-primary-sm">
                <i class="bi bi-wallet2"></i> My Wallet
            </a>
        </div>
    </div>

    <div class="trx-balance-strip">
        <div>
            <p class="strip-label"><i class="bi bi-wallet2"></i> Available Balance</p>
            <div class="strip-balance">&#8358;<?php echo number_format($user['balance'], 2); ?></div>
        </div>
        <div class="strip-actions">
            <a href="fund-wallet.php" class="strip-btn-light"><i class="bi bi-plus-circle"></i> Fund Wallet</a>
            <a href="airtime.php" class="strip-btn-ghost"><i class="bi bi-phone"></i> Buy Airtime</a>
        </div>
    </div>

    <div class="trx-stats">
        <div class="trx-stat">
            <div class="trx-stat-icon blue"><i class="bi bi-list-ul"></i></div>
            <div>
                <p>Total</p>
                <h3><?php echo number_format($stats_all['total']); ?></h3>
            </div>
        </div>
        <div class="trx-stat">
            <div class="trx-stat-icon green"><i class="bi bi-check-circle"></i></div>
            <div>
                <p>Successful</p>
                <h3><?php echo number_format($stats_all['successful']); ?></h3>
            </div>
        </div>
        <div class="trx-stat">
            <div class="trx-stat-icon orange"><i class="bi bi-clock"></i></div>
            <div>
                <p>Pending</p>
                <h3><?php echo number_format($stats_all['pending']); ?></h3>
            </div>
        </div>
        <div class="trx-stat">
            <div class="trx-stat-icon red"><i class="bi bi-x-circle"></i></div>
            <div>
                <p>Failed</p>
                <h3><?php echo number_format($stats_all['failed']); ?></h3>
            </div>
        </div>
        <div class="trx-stat">
            <div class="trx-stat-icon purple"><i class="bi bi-cash-stack"></i></div>
            <div>
                <p>Total Spent</p>
                <h3>&#8358;<?php echo number_format($stats_all['total_spent'], 0); ?></h3>
            </div>
        </div>
    </div>

    <div class="trx-filter-card">
        <form method="GET" action="transactions.php">
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Reference, phone, service...">
            </div>
            <div class="filter-group">
                <label>Service</label>
                <select name="type">
                    <option value="">All Services</option>
                    <?php foreach ($service_types as $st): ?>
                    <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $filter_type === $st ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($st); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="Success" <?php echo strtolower($filter_status) === 'success' ? 'selected' : ''; ?>>Success</option>
                    <option value="Pending" <?php echo strtolower($filter_status) === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="Failed" <?php echo strtolower($filter_status) === 'failed' ? 'selected' : ''; ?>>Failed</option>
                </select>
            </div>
            <div class="filter-group">
                <label>From</label>
                <input type="date" name="from" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="filter-group">
                <label>To</label>
                <input type="date" name="to" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="trx-filter-actions">
                <button type="submit"><i class="bi bi-funnel"></i> Filter</button>
                <a href="transactions.php"><i class="bi bi-x-lg"></i> Clear</a>
            </div>
        </form>
    </div>

    <div class="transactions transaction-history">
        <div class="section-header">
            <h3>Recent Transactions</h3>
            <span>
                <?php echo $total_filtered ? ($offset + 1) : 0; ?>–<?php echo min($offset + $per_page, $total_filtered); ?>
                of <?php echo number_format($total_filtered); ?>
                <?php if ($search || $filter_type || $filter_status || $date_from || $date_to): ?>(filtered)<?php endif; ?>
            </span>
        </div>

        <?php if ($total_filtered == 0): ?>
        <div class="trx-empty">
            <i class="bi bi-inbox"></i>
            <h4>No transactions found</h4>
            <p>Try adjusting your filters or make your first purchase.</p>
            <a href="airtime.php" class="btn-primary-sm" style="display:inline-flex;margin-top:16px;">
                <i class="bi bi-phone"></i> Buy Airtime
            </a>
        </div>
        <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Recipient</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($trx = mysqli_fetch_assoc($trx_q)):
                        $icon_cls = vtu_trx_icon_class($trx['type'], $trx['description']);
                        $badge = vtu_status_badge($trx['status']);
                        $date_fmt = vtu_trx_date_fmt($trx['created_at']);
                        $is_credit = vtu_is_payment($trx);
                    ?>
                    <tr>
                        <td>
                            <div class="trx-service">
                                <div class="trx-service-icon <?php echo $icon_cls; ?>">
                                    <i class="bi <?php echo vtu_trx_icon_bi($trx['type'], $trx['description']); ?>"></i>
                                </div>
                                <div class="trx-service-text">
                                    <strong><?php echo htmlspecialchars(vtu_trx_service_title($trx)); ?></strong>
                                    <?php if (vtu_trx_service_subtitle($trx)): ?>
                                    <small><?php echo htmlspecialchars(vtu_trx_service_subtitle($trx)); ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars(vtu_trx_recipient($trx)); ?></td>
                        <td class="trx-amount-cell <?php echo $is_credit ? 'credit' : 'debit'; ?>">
                            <?php echo $is_credit ? '+' : ''; ?>&#8358;<?php echo number_format($trx['amount'], 2); ?>
                        </td>
                        <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($trx['status']); ?></span></td>
                        <td class="trx-date-cell"><?php echo $date_fmt; ?></td>
                        <td>
                            <div class="trx-row-actions">
                                <button type="button" class="btn-copy-sm" data-copy="<?php echo htmlspecialchars($trx['transaction_id']); ?>" title="Copy reference">
                                    <i class="bi bi-copy"></i>
                                </button>
                                <button type="button" class="btn-view" title="View details"
                                    data-date="<?php echo htmlspecialchars($date_fmt); ?>"
                                    data-service="<?php echo htmlspecialchars(vtu_trx_service_title($trx) . ($trx['description'] ? ' — ' . $trx['description'] : '')); ?>"
                                    data-network="<?php echo htmlspecialchars($trx['network']); ?>"
                                    data-phone="<?php echo htmlspecialchars($trx['phone']); ?>"
                                    data-amount="&#8358;<?php echo number_format($trx['amount'], 2); ?>"
                                    data-prevbal="&#8358;<?php echo number_format($trx['balance_before'], 2); ?>"
                                    data-newbal="&#8358;<?php echo number_format($trx['balance_after'], 2); ?>"
                                    data-status="<?php echo htmlspecialchars($trx['status']); ?>"
                                    data-ref="<?php echo htmlspecialchars($trx['transaction_id']); ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="trx-mobile-list">
            <?php
            mysqli_data_seek($trx_q, 0);
            while ($trx = mysqli_fetch_assoc($trx_q)):
                $badge = vtu_status_badge($trx['status']);
                $date_fmt = vtu_trx_date_fmt($trx['created_at']);
                $is_credit = vtu_is_payment($trx);
            ?>
            <div class="trx-mobile-card">
                <div class="trx-mobile-top">
                    <div class="trx-service">
                        <div class="trx-service-icon <?php echo vtu_trx_icon_class($trx['type'], $trx['description']); ?>">
                            <i class="bi <?php echo vtu_trx_icon_bi($trx['type'], $trx['description']); ?>"></i>
                        </div>
                        <div class="trx-service-text">
                            <strong><?php echo htmlspecialchars(vtu_trx_service_title($trx)); ?></strong>
                            <small><?php echo $date_fmt; ?></small>
                        </div>
                    </div>
                    <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($trx['status']); ?></span>
                </div>
                <div class="trx-mobile-meta">
                    <div><span>Amount</span><strong class="<?php echo $is_credit ? 'amount-credit' : ''; ?>"><?php echo $is_credit ? '+' : ''; ?>&#8358;<?php echo number_format($trx['amount'], 2); ?></strong></div>
                    <div><span>Recipient</span><strong><?php echo htmlspecialchars(vtu_trx_recipient($trx)); ?></strong></div>
                    <div><span>Reference</span><strong><?php echo htmlspecialchars(substr($trx['transaction_id'], 0, 14)); ?>...</strong></div>
                    <div><span>Network</span><strong><?php echo htmlspecialchars($trx['network'] ?: '—'); ?></strong></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <div class="trx-pagination">
            <div class="trx-pagination-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></div>
            <div class="trx-pagination-links">
                <?php if ($page > 1): ?>
                    <a href="<?php echo build_page_url($page - 1, $query_params); ?>"><i class="bi bi-chevron-left"></i> Prev</a>
                <?php else: ?>
                    <span class="disabled">Prev</span>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo build_page_url($i, $query_params); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?php echo build_page_url($page + 1, $query_params); ?>">Next <i class="bi bi-chevron-right"></i></a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</main>

<div class="trx-modal-overlay" id="trxModal">
    <div class="trx-modal">
        <div class="trx-modal-head">
            <h4>Transaction Details</h4>
            <button type="button" class="trx-modal-close" id="modalClose"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="trx-modal-body">
            <div class="trx-detail-row"><span>Date</span><span id="modalDate">—</span></div>
            <div class="trx-detail-row"><span>Service</span><span id="modalService">—</span></div>
            <div class="trx-detail-row"><span>Network</span><span id="modalNetwork">—</span></div>
            <div class="trx-detail-row"><span>Phone</span><span id="modalPhone">—</span></div>
            <div class="trx-detail-row"><span>Amount</span><span id="modalAmount">—</span></div>
            <div class="trx-detail-row"><span>Previous Balance</span><span id="modalPrevBal">—</span></div>
            <div class="trx-detail-row"><span>New Balance</span><span id="modalNewBal">—</span></div>
            <div class="trx-detail-row"><span>Status</span><span id="modalStatus">—</span></div>
            <div class="trx-detail-row"><span>Reference</span><span id="modalRef">—</span></div>
        </div>
    </div>
</div>

<script src="assets/js/layout.js"></script>
<script src="assets/js/transactions.js"></script>
</body>
</html>
