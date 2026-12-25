<?php
require_once 'config.php';
require_login();

if (isset($_GET['restore'])) {
    $id = (int)$_GET['restore'];
    $pdo->prepare("UPDATE clients SET is_deleted = 0 WHERE id = ?")->execute([$id]);
    log_activity($pdo, "Restored order #$id");
    header('Location: trash.php');
    exit;
}
if (isset($_GET['delete']) && is_admin()) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
    log_activity($pdo, "Permanently deleted order #$id");
    header('Location: trash.php');
    exit;
}
$trashed = $pdo->query("SELECT * FROM clients WHERE is_deleted = 1 ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Trash — Mini CRM</title>
    <style>
        body { background:#0b0f19; color:#e2e8f0; font-family:system-ui,sans-serif; padding:24px 16px; }
        .wrap { max-width:900px; margin:0 auto; background:#131b2e; border:1px solid #1f2b47; border-radius:12px; padding:20px; }
        table { width:100%; border-collapse:collapse; margin-top:12px; }
        th, td { padding:10px; border-bottom:1px solid #1f2b47; text-align:left; font-size:0.85rem; }
        .btn { background:#38bdf8; color:#08101c; padding:6px 10px; border-radius:6px; text-decoration:none; font-size:0.78rem; font-weight:600; }
        .btn-danger { background:rgba(239,68,68,.2); color:#f87171; }
    </style>
</head>
<body>
<div class="wrap">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h2>🗑️ Trash Bin</h2>
        <a href="index.php" class="btn">← Back to Dashboard</a>
    </div>
    <table>
        <tr><th>Client</th><th>Service</th><th>Amount</th><th>Actions</th></tr>
        <?php if (!$trashed): ?><tr><td colspan="4" style="color:#94a3b8;">Trash is empty.</td></tr>
        <?php else: foreach ($trashed as $t): ?>
            <tr>
                <td><?= htmlspecialchars($t['name']) ?></td>
                <td><?= htmlspecialchars($t['service_title']) ?></td>
                <td><?= htmlspecialchars($settings['currency']) . number_format($t['amount'], 2) ?></td>
                <td>
                    <a href="trash.php?restore=<?= (int)$t['id'] ?>" class="btn">Restore</a>
                    <?php if (is_admin()): ?><a href="trash.php?delete=<?= (int)$t['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete permanently?')">Delete Forever</a><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
    </table>
</div>
</body>
</html>
