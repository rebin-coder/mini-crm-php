<?php
require_once 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) die('Invoice not found.');

$due = $c['amount'] - $c['paid'];
$cur = htmlspecialchars($settings['currency']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Invoice #<?= $id ?></title>
    <style>
        body { font-family:system-ui,sans-serif; background:#f8fafc; color:#0f172a; padding:24px; }
        .inv { max-width:720px; margin:0 auto; background:#fff; padding:36px; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,.06); }
        .top { display:flex; justify-content:space-between; border-bottom:2px solid #e2e8f0; padding-bottom:16px; margin-bottom:24px; }
        table { width:100%; border-collapse:collapse; margin:20px 0; }
        th, td { padding:12px; border-bottom:1px solid #e2e8f0; text-align:left; }
        .totals { text-align:right; font-size:1rem; line-height:1.8; }
        @media print { .no-print { display:none; } body { background:#fff; padding:0; } .inv { box-shadow:none; } }
    </style>
</head>
<body>
<div class="inv">
    <div class="top">
        <div>
            <h1 style="margin:0;"><?= htmlspecialchars($settings['agency_name']) ?></h1>
            <p style="margin:4px 0 0; color:#64748b;">Official Invoice</p>
        </div>
        <div style="text-align:right;">
            <strong>Invoice #INV-<?= str_pad($id, 4, '0', STR_PAD_LEFT) ?></strong><br>
            <small style="color:#64748b;"><?= htmlspecialchars($c['created_at']) ?></small>
        </div>
    </div>
    <p><strong>Billed To:</strong> <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['city']) ?>)<br>
       <strong>Phone:</strong> <?= htmlspecialchars($c['phone']) ?><br>
       <strong>Status:</strong> <?= htmlspecialchars($c['status']) ?></p>
    <table>
        <thead><tr><th>Description</th><th style="text-align:right;">Amount</th></tr></thead>
        <tbody><tr><td><?= htmlspecialchars($c['service_title']) ?></td><td style="text-align:right;"><?= $cur . number_format($c['amount'], 2) ?></td></tr></tbody>
    </table>
    <div class="totals">
        Paid: <strong><?= $cur . number_format($c['paid'], 2) ?></strong><br>
        Balance Due: <strong style="color:<?= $due > 0 ? '#d97706' : '#16a34a' ?>;"><?= $cur . number_format($due, 2) ?></strong>
    </div>
    <p style="margin-top:28px; color:#64748b; font-size:0.9rem;"><?= htmlspecialchars($settings['invoice_note']) ?></p>
    <button class="no-print" onclick="window.print()" style="margin-top:16px; padding:10px 18px; background:#0f172a; color:#fff; border:none; border-radius:8px; cursor:pointer;">🖨️ Print / Save PDF</button>
</div>
</body>
</html>
