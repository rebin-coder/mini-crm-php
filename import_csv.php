<?php
require_once 'config.php';
require_login();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv'])) {
    verify_csrf();
    $fh = fopen($_FILES['csv']['tmp_name'], 'r');
    if ($fh) {
        fgetcsv($fh); // skip header
        $count = 0;
        $stmt = $pdo->prepare("INSERT INTO clients (name, phone, city, service_title, amount, paid, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) >= 5) {
                $stmt->execute([
                    trim($row[0]), trim($row[1]), trim($row[2] ?? 'Erbil'),
                    trim($row[3]), (float)$row[4], (float)($row[5] ?? 0), trim($row[6] ?? 'Pending')
                ]);
                $count++;
            }
        }
        fclose($fh);
        log_activity($pdo, "Imported $count clients from CSV");
        $msg = "Imported $count records successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Import CSV</title>
    <style>
        body { background:#0b0f19; color:#e2e8f0; font-family:system-ui,sans-serif; padding:24px 16px; }
        .card { max-width:500px; margin:0 auto; background:#131b2e; border:1px solid #1f2b47; border-radius:12px; padding:24px; }
        .btn { background:#38bdf8; color:#08101c; border:none; padding:10px 16px; border-radius:8px; font-weight:600; cursor:pointer; text-decoration:none; }
        .btn-ghost { background:transparent; color:#e2e8f0; border:1px solid #1f2b47; }
    </style>
</head>
<body>
<div class="card">
    <h2>Import Clients from CSV</h2>
    <p style="color:#94a3b8; font-size:0.85rem;">Columns: <code>name, phone, city, service_title, amount, paid, status</code></p>
    <?php if ($msg): ?><p style="color:#22c55e;"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="file" name="csv" accept=".csv" required style="margin:14px 0;">
        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn">Upload & Import</button>
            <a href="index.php" class="btn btn-ghost">Back</a>
        </div>
    </form>
</div>
</body>
</html>
