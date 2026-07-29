<?php
function vtu_trx_icon_class($type, $description) {
    $t = strtolower($type . ' ' . $description);
    if (strpos($t, 'airtime') !== false) return 'airtime';
    if (strpos($t, 'data') !== false) return 'data';
    if (strpos($t, 'fund') !== false || strpos($t, 'wallet') !== false || strpos($t, 'deposit') !== false) return 'fund';
    return 'other';
}

function vtu_trx_icon_bi($type, $description) {
    $cls = vtu_trx_icon_class($type, $description);
    $map = [
        'airtime' => 'bi-phone',
        'data'    => 'bi-wifi',
        'fund'    => 'bi-wallet2',
        'other'   => 'bi-receipt',
    ];
    return $map[$cls] ?? 'bi-receipt';
}

function vtu_status_badge($status) {
    $s = strtolower(trim($status));
    if (in_array($s, ['success', 'successful'])) return 'success';
    if (in_array($s, ['failed', 'fail'])) return 'failed';
    return 'pending';
}

function vtu_is_payment($trx) {
    $type = strtolower($trx['type'] ?? '');
    $desc = strtolower($trx['description'] ?? '');
    $keywords = ['fund', 'wallet', 'deposit', 'credit', 'funding', 'topup', 'top-up', 'payment'];
    foreach ($keywords as $kw) {
        if (strpos($type, $kw) !== false || strpos($desc, $kw) !== false) {
            return true;
        }
    }
    return in_array($type, ['fund', 'wallet', 'deposit', 'credit']);
}

/** SQL fragment: exclude wallet funding / deposit rows (for purchase-only lists). */
function vtu_trx_sql_exclude_payments($alias = '') {
    $p = $alias !== '' ? $alias . '.' : '';
    $type = "LOWER({$p}type)";
    $desc = "LOWER(COALESCE({$p}description, ''))";
    $keywords = ['fund', 'wallet', 'deposit', 'credit', 'funding', 'topup', 'top-up', 'payment'];
    $parts = [];
    foreach ($keywords as $kw) {
        $k = addslashes($kw);
        $parts[] = "($type LIKE '%$k%' OR $desc LIKE '%$k%')";
    }
    $parts[] = "$type IN ('fund','wallet','deposit','credit')";
    return 'NOT (' . implode(' OR ', $parts) . ')';
}

function vtu_trx_service_title($trx) {
    if (!empty($trx['type'])) {
        return $trx['type'];
    }
    if (!empty($trx['network'])) {
        return $trx['network'];
    }
    return 'Transaction';
}

function vtu_trx_service_subtitle($trx) {
    if (!empty($trx['description'])) {
        return $trx['description'];
    }
    if (!empty($trx['network']) && strtolower($trx['network']) !== strtolower($trx['type'] ?? '')) {
        return $trx['network'];
    }
    return '';
}

function vtu_trx_recipient($trx) {
    if (!empty($trx['phone'])) {
        return $trx['phone'];
    }
    if (!empty($trx['description'])) {
        return $trx['description'];
    }
    return '—';
}

function vtu_trx_date_fmt($datetime) {
    if (empty($datetime)) {
        return '—';
    }
    return date('M d, Y h:i A', strtotime($datetime));
}
