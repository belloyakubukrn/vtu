<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/manage-helper.php';
require_once __DIR__ . '/settings-helper.php';

function admin_render_settings_page(array $config) {
    global $conn;
    admin_require_login();

    $message = '';
    $message_type = '';
    $defaults = $config['defaults'] ?? [];
    $fields = $config['fields'] ?? [];
    $save_key = $config['save_key'] ?? 'save_settings';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$save_key])) {
        $to_save = [];
        $password_fields = $config['password_fields'] ?? [];
        foreach ($defaults as $key => $default) {
            if (!isset($_POST[$key])) continue;
            $val = trim($_POST[$key]);
            if (in_array($key, $password_fields, true) && $val === '') continue;
            $to_save[$key] = $val;
        }
        admin_save_settings($conn, $to_save);
        $message = $config['success_message'] ?? 'Settings saved successfully.';
        $message_type = 'success';
    }

    $values = admin_load_settings($conn, $defaults);

    $title = $config['title'] ?? 'Settings';
    $icon = $config['icon'] ?? 'bi-gear';
    $subtitle = $config['subtitle'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/header.php'; ?>
<?php include __DIR__ . '/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi <?php echo htmlspecialchars($icon); ?>"></i> <?php echo htmlspecialchars($title); ?></h1>
        <?php if ($subtitle): ?><p><?php echo htmlspecialchars($subtitle); ?></p><?php endif; ?>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-settings-split">
        <div class="admin-card admin-settings-main">
            <div class="admin-card-head"><h3><i class="bi bi-sliders"></i> Configuration</h3></div>
            <div class="admin-card-body">
                <form method="POST">
                    <?php admin_render_settings_fields($fields, $values); ?>
                    <button type="submit" name="<?php echo htmlspecialchars($save_key); ?>" value="1" class="admin-btn" style="width:auto;padding:12px 24px;margin-top:8px;">
                        <i class="bi bi-check-circle"></i> Save Settings
                    </button>
                </form>
            </div>
        </div>

        <?php if (!empty($config['tips'])): ?>
        <div class="admin-card admin-settings-tips">
            <div class="admin-card-head"><h3><i class="bi bi-lightbulb"></i> Tips</h3></div>
            <div class="admin-card-body">
                <ul class="admin-tip-list">
                    <?php foreach ($config['tips'] as $tip): ?>
                        <li><i class="bi bi-check2"></i> <?php echo htmlspecialchars($tip); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<script src="../assets/js/admin.js"></script>
</body>
</html>
    <?php
}

function admin_render_settings_fields(array $fields, array $values) {
    foreach ($fields as $field) {
        if (($field['type'] ?? '') === 'row') {
            echo '<div class="admin-form-row">';
            admin_render_settings_fields($field['fields'] ?? [], $values);
            echo '</div>';
            continue;
        }

        $name = $field['name'] ?? '';
        if ($name === '') continue;

        $label = $field['label'] ?? ucwords(str_replace('_', ' ', $name));
        $type = $field['type'] ?? 'text';
        $val = htmlspecialchars($values[$name] ?? '');
        $placeholder = htmlspecialchars($field['placeholder'] ?? '');

        echo '<div class="admin-form-group">';
        echo '<label>' . htmlspecialchars($label) . '</label>';

        if ($type === 'select') {
            echo '<select name="' . htmlspecialchars($name) . '">';
            foreach ($field['options'] ?? [] as $opt_val => $opt_label) {
                $sel = ((string) ($values[$name] ?? '') === (string) $opt_val) ? ' selected' : '';
                echo '<option value="' . htmlspecialchars($opt_val) . '"' . $sel . '>' . htmlspecialchars($opt_label) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'textarea') {
            echo '<textarea name="' . htmlspecialchars($name) . '" rows="' . (int) ($field['rows'] ?? 4) . '" placeholder="' . $placeholder . '">' . $val . '</textarea>';
        } else {
            echo '<input type="' . htmlspecialchars($type) . '" name="' . htmlspecialchars($name) . '" value="' . $val . '" placeholder="' . $placeholder . '">';
        }

        if (!empty($field['hint'])) {
            echo '<small style="display:block;margin-top:6px;color:var(--admin-muted);font-size:12px;">' . htmlspecialchars($field['hint']) . '</small>';
        }

        echo '</div>';
    }
}
