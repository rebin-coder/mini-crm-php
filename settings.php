<?php
require_once 'config.php';
require_login();
if (!is_admin()) die('Admin only.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare("UPDATE settings SET agency_name=?, currency=?, invoice_note=? WHERE id=1")
        ->execute([trim($_POST['agency_name']), trim($_POST['currency']), trim($_POST['invoice_note'])]);
    log_activity($pdo, 'Updated CRM settings');
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Settings — Mini CRM</title>
    <style>
        body { background:#0b0f19; color:#e2e8f0; font-family:system-ui,sans-serif; padding:24px 16px; }
        .card { max-width:480px; margin:0 auto; background:#131b2e; border:1px solid #1f2b47; border-radius:12px; padding:24px; }
        label { display:block; font-size:0.85rem; color:#94a3b8; margin:12px 0 6px; }
        input { width:100%; box-sizing:border-box; background:#0b0f19; border:1px solid #1f2b47; color:#e2e8f0; padding:10px; border-radius:8px; }
        .btn { background:#38bdf8; color:#08101c; border:none; padding:10px 16px; border-radius:8px; font-weight:600; cursor:pointer; text-decoration:none; }
    </style>
</head>
<body>
<div class="card">
    <h2>⚙️ CRM Settings</h2>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Agency / Company Name</label>
        <input type="text" name="agency_name" value="<?= htmlspecialchars($settings['agency_name']) ?>" required>
        <label>Currency Symbol (e.g. $, IQD)</label>
        <input type="text" name="currency" value="<?= htmlspecialchars($settings['currency']) ?>" required>
        <label>Invoice Footer Note</label>
        <input type="text" name="invoice_note" value="<?= htmlspecialchars($settings['invoice_note']) ?>">
        <div style="margin-top:18px; display:flex; gap:10px;">
            <button type="submit" class="btn">Save Settings</button>
            <a href="index.php" class="btn" style="background:transparent; color:#e2e8f0; border:1px solid #1f2b47;">Back</a>
        </div>
    </form>
</div>
</body>
</html>
