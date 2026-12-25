<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $stmt = $pdo->prepare("
        INSERT INTO clients (name, phone, city, lead_source, tag, service_title, amount, paid, status, follow_up_date, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        trim($_POST['name']), trim($_POST['phone']), trim($_POST['city']),
        $_POST['lead_source'], $_POST['tag'], trim($_POST['service_title']),
        (float)$_POST['amount'], (float)$_POST['paid'], $_POST['status'],
        $_POST['follow_up_date'] ?: null, trim($_POST['notes']),
    ]);
    log_activity($pdo, "Added order for " . trim($_POST['name']));
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order</title>
    <style>
        body { background:#0b0f19; color:#e2e8f0; font-family:system-ui,sans-serif; padding:24px 16px; }
        .card { max-width:560px; margin:0 auto; background:#131b2e; border:1px solid #1f2b47; border-radius:12px; padding:24px; }
        label { display:block; font-size:0.82rem; color:#94a3b8; margin:11px 0 5px; }
        input, select, textarea { width:100%; box-sizing:border-box; background:#0b0f19; border:1px solid #1f2b47; color:#e2e8f0; padding:10px; border-radius:8px; }
        .row { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
        .btn { background:#38bdf8; color:#08101c; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn-ghost { background:transparent; color:#e2e8f0; border:1px solid #1f2b47; }
    </style>
</head>
<body>
<div class="card">
    <h2>+ New Client / Order</h2>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Client Name</label><input type="text" name="name" required>
        <div class="row">
            <div><label>Phone</label><input type="text" name="phone" required></div>
            <div><label>City</label><input type="text" name="city" value="Erbil"></div>
        </div>
        <div class="row">
            <div><label>Lead Source</label><select name="lead_source"><option>Instagram</option><option>TikTok</option><option>Facebook</option><option>Referral</option><option>Other</option></select></div>
            <div><label>Tag</label><select name="tag"><option>New</option><option>VIP</option><option>Returning</option></select></div>
        </div>
        <label>Service / Order Title</label><input type="text" name="service_title" required>
        <div class="row">
            <div><label>Total Amount</label><input type="number" step="0.01" name="amount" required></div>
            <div><label>Paid Amount</label><input type="number" step="0.01" name="paid" value="0"></div>
        </div>
        <div class="row">
            <div><label>Status</label><select name="status"><option>Pending</option><option>In Progress</option><option>Completed</option><option>Cancelled</option></select></div>
            <div><label>Follow-up Date</label><input type="date" name="follow_up_date"></div>
        </div>
        <label>Notes</label><textarea name="notes" rows="3"></textarea>
        <div style="margin-top:18px; display:flex; gap:10px;">
            <button type="submit" class="btn">Save Order</button>
            <a href="index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>
