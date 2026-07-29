<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/manage-helper.php';
require_once __DIR__ . '/includes/settings-helper.php';
admin_require_login();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_template'])) {
        $result = admin_save_push_template($conn, $_POST, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    } elseif (isset($_POST['delete_template'])) {
        $result = admin_delete_push_template($conn, (int) ($_POST['id'] ?? 0));
        $message = $result['message'];
        $message_type = $result['ok'] ? 'success' : 'error';
    }
}

$templates = admin_fetch_push_templates($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Push Templates — MYVTU Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-page-head">
        <h1><i class="bi bi-file-earmark-text"></i> Push Templates</h1>
        <p>Reusable push notification message templates</p>
    </div>

    <?php if ($message): ?>
        <div class="admin-alert <?php echo $message_type; ?>" style="margin-bottom:20px;">
            <i class="bi bi-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-toolbar" style="margin-bottom:20px;">
        <p style="font-size:13px;color:var(--admin-muted);margin:0;">Use placeholders: <code>{amount}</code> <code>{balance}</code> <code>{service}</code> <code>{ref}</code></p>
        <button type="button" class="admin-btn" style="width:auto;padding:12px 18px;" data-modal-open="templateModal">
            <i class="bi bi-plus-lg"></i> Add Template
        </button>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <?php if (empty($templates)): ?>
                <div class="admin-empty"><i class="bi bi-file-earmark-text"></i>No templates yet</div>
            <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr><th>Template</th><th>Key</th><th>Title</th><th>Body</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $t): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($t['template_name']); ?></strong></td>
                        <td><code><?php echo htmlspecialchars($t['template_key']); ?></code></td>
                        <td><?php echo htmlspecialchars($t['title']); ?></td>
                        <td><small><?php echo htmlspecialchars(mb_strimwidth($t['body'], 0, 60, '…')); ?></small></td>
                        <td><span class="admin-badge <?php echo ($t['status'] ?? '') === 'Active' ? 'success' : 'pending'; ?>"><?php echo htmlspecialchars($t['status']); ?></span></td>
                        <td>
                            <div class="admin-table-actions">
                                <button type="button" class="admin-btn-icon" onclick="fillTemplateForm(this)"
                                    data-id="<?php echo (int) $t['id']; ?>"
                                    data-template_name="<?php echo htmlspecialchars($t['template_name']); ?>"
                                    data-template_key="<?php echo htmlspecialchars($t['template_key']); ?>"
                                    data-title="<?php echo htmlspecialchars($t['title']); ?>"
                                    data-body="<?php echo htmlspecialchars($t['body']); ?>"
                                    data-status="<?php echo htmlspecialchars($t['status']); ?>"><i class="bi bi-pencil"></i></button>
                                <form method="POST" data-confirm="Delete this template?" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo (int) $t['id']; ?>">
                                    <button type="submit" name="delete_template" value="1" class="admin-btn-icon danger"><i class="bi bi-trash"></i></button>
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

<div class="admin-modal-overlay" id="templateModal">
    <div class="admin-modal">
        <div class="admin-modal-head">
            <h3><i class="bi bi-file-earmark-text"></i> <span id="templateModalTitle">Add Template</span></h3>
            <button type="button" class="admin-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" id="templateForm">
            <input type="hidden" name="id" id="templateId" value="0">
            <div class="admin-modal-body">
                <div class="admin-form-row">
                    <div class="admin-form-group"><label>Template Name *</label><input type="text" name="template_name" id="templateName" required></div>
                    <div class="admin-form-group"><label>Template Key *</label><input type="text" name="template_key" id="templateKey" required></div>
                </div>
                <div class="admin-form-group"><label>Notification Title *</label><input type="text" name="title" id="templateTitle" required></div>
                <div class="admin-form-group"><label>Message Body *</label><textarea name="body" id="templateBody" rows="4" required></textarea></div>
                <div class="admin-form-group"><label>Status</label><select name="status" id="templateStatus"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
            </div>
            <div class="admin-modal-foot">
                <button type="button" class="admin-btn-outline" data-modal-close>Cancel</button>
                <button type="submit" name="save_template" value="1" class="admin-btn" style="width:auto;padding:12px 20px;"><i class="bi bi-check-lg"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-data.js"></script>
<script>
function fillTemplateForm(btn) {
    document.getElementById('templateModalTitle').textContent = 'Edit Template';
    document.getElementById('templateId').value = btn.dataset.id || '0';
    document.getElementById('templateName').value = btn.dataset.template_name || '';
    document.getElementById('templateKey').value = btn.dataset.template_key || '';
    document.getElementById('templateTitle').value = btn.dataset.title || '';
    document.getElementById('templateBody').value = btn.dataset.body || '';
    document.getElementById('templateStatus').value = btn.dataset.status || 'Active';
    document.getElementById('templateModal').classList.add('active');
}
document.querySelector('[data-modal-open="templateModal"]').addEventListener('click', function() {
    document.getElementById('templateModalTitle').textContent = 'Add Template';
    document.getElementById('templateForm').reset();
    document.getElementById('templateId').value = '0';
});
</script>
</body>
</html>
