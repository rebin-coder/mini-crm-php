<?php
require_once 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();
if (!$client) die('Order not found.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare("
        UPDATE clients SET name=?, phone=?, city=?, lead_source=?, tag=?, service_title=?, amount=?, paid=?, status=?, follow_up_date=?, notes=? WHERE id=?
    ")->execute([
        trim($_POST['name']), trim($_POST['phone']), trim($_POST['city']),
        $_POST['lead_source'], $_POST['tag'], trim($_POST['service_title']),
        (float)$_POST['amount'], (float)$_POST['paid'], $_POST['status'],
        $_POST['follow_up_date'] ?: null, trim($_POST['notes']), $id
    ]);
    log_activity($pdo, "Updated order #$id ({$_POST['status']})");
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order</title>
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
    <h2>Edit Order #<?= $id ?></h2>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Client Name</label><input type="text" name="name" value="<?= htmlspecialchars($client['name']) ?>" required>
        <div class="row">
            <div><label>Phone</label><input type="text" name="phone" value="<?= htmlspecialchars($client['phone']) ?>" required></div>
            <div><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($client['city']) ?>"></div>
        </div>
        <div class="row">
            <div><label>Lead Source</label><select name="lead_source"><?php foreach(['Instagram','TikTok','Facebook','Referral','Other'] as $s): ?><option <?= $client['lead_source']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div>
            <div><label>Tag</label><select name="tag"><?php foreach(['New','VIP','Returning'] as $t): ?><option <?= $client['tag']===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        </div>
        <label>Service</label><input type="text" name="service_title" value="<?= htmlspecialchars($client['service_title']) ?>" required>
        <div class="row">
            <div><label>Total Amount</label><input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($client['amount']) ?>" required></div>
            <div><label>Paid Amount</label><input type="number" step="0.01" name="paid" value="<?= htmlspecialchars($client['paid']) ?>"></div>
        </div>
        <div class="row">
            <div><label>Status</label><select name="status"><?php foreach(['Pending','In Progress','Completed','Cancelled'] as $st): ?><option <?= $client['status']===$st?'selected':'' ?>><?= $st ?></option><?php endforeach; ?></select></div>
            <div><label>Follow-up Date</label><input type="date" name="follow_up_date" value="<?= htmlspecialchars($client['follow_up_date'] ?? '') ?>"></div>
        </div>
        <label>Notes</label><textarea name="notes" rows="3"><?= htmlspecialchars($client['notes']) ?></textarea>
        <div style="margin-top:18px; display:flex; gap:10px;">
            <button type="submit" class="btn">Update Order</button>
            <a href="index.php" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</div>
</body>
</html>
