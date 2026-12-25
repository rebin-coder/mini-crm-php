<?php
require_once 'config.php';
require_login();

// Handle soft delete
if (isset($_GET['trash_id']) && is_admin()) {
    $tid = (int)$_GET['trash_id'];
    $pdo->prepare("UPDATE clients SET is_deleted = 1 WHERE id = ?")->execute([$tid]);
    log_activity($pdo, "Moved order #$tid to Trash");
    header('Location: index.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM clients WHERE is_deleted = 0";
$params = [];

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR phone LIKE ? OR service_title LIKE ? OR city LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like);
}
if ($statusFilter !== '' && in_array($statusFilter, ['Pending', 'In Progress', 'Completed', 'Cancelled'])) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

// KPIs
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_clients,
        COALESCE(SUM(amount), 0) AS total_revenue,
        COALESCE(SUM(paid), 0) AS total_paid,
        COALESCE(SUM(amount - paid), 0) AS total_due
    FROM clients
    WHERE is_deleted = 0 AND status != 'Cancelled'
")->fetch();

// Chart data (status breakdown)
$statusCounts = ['Pending' => 0, 'In Progress' => 0, 'Completed' => 0, 'Cancelled' => 0];
foreach ($pdo->query("SELECT status, COUNT(*) c FROM clients WHERE is_deleted = 0 GROUP BY status")->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['c'];
}

// Recent activity logs
$logs = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 6")->fetchAll();
$cur = htmlspecialchars($settings['currency']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($settings['agency_name']) ?> — Mini CRM</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --bg:#0b0f19; --card:#131b2e; --border:#1f2b47; --text:#e2e8f0; --muted:#94a3b8; --accent:#38bdf8; --green:#22c55e; --amber:#f59e0b; --red:#ef4444; }
        * { box-sizing:border-box; margin:0; padding:0; font-family:system-ui,-apple-system,sans-serif; }
        body { background:var(--bg); color:var(--text); padding:20px 16px; }
        .container { max-width:1200px; margin:0 auto; }
        header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
        .nav { display:flex; flex-wrap:wrap; gap:8px; }
        .btn { background:var(--accent); color:#08101c; padding:8px 14px; border-radius:8px; text-decoration:none; font-weight:600; font-size:0.85rem; border:none; cursor:pointer; }
        .btn-ghost { background:var(--card); color:var(--text); border:1px solid var(--border); }
        .btn-sm { padding:5px 9px; font-size:0.75rem; }
        .btn-danger { background:rgba(239,68,68,.15); color:var(--red); border:1px solid rgba(239,68,68,.3); }
        .stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; margin-bottom:18px; }
        .card { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:16px; }
        .stat-label { color:var(--muted); font-size:0.8rem; margin-bottom:6px; }
        .stat-val { font-size:1.4rem; font-weight:700; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
        @media(max-width:800px){ .grid-2 { grid-template-columns:1fr; } }
        .filters { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
        input, select { background:var(--card); border:1px solid var(--border); color:var(--text); padding:9px 12px; border-radius:8px; font-size:0.85rem; }
        input[type="text"] { flex:1; min-width:200px; }
        .table-wrap { background:var(--card); border:1px solid var(--border); border-radius:12px; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; min-width:820px; }
        th, td { padding:12px 14px; text-align:left; border-bottom:1px solid var(--border); font-size:0.85rem; }
        th { color:var(--muted); font-size:0.75rem; text-transform:uppercase; }
        .badge { padding:3px 9px; border-radius:999px; font-size:0.72rem; font-weight:600; }
        .Pending { background:rgba(245,158,11,.15); color:var(--amber); }
        .In\ Progress { background:rgba(56,189,248,.15); color:var(--accent); }
        .Completed { background:rgba(34,197,94,.15); color:var(--green); }
        .Cancelled { background:rgba(239,68,68,.15); color:var(--red); }
        .tag { font-size:0.7rem; padding:2px 7px; border-radius:6px; background:rgba(255,255,255,.08); color:var(--muted); margin-left:4px; }
        .log-item { font-size:0.8rem; color:var(--muted); padding:6px 0; border-bottom:1px solid var(--border); }
        .actions { display:flex; flex-wrap:wrap; gap:5px; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <div>
            <h1>⚡ <?= htmlspecialchars($settings['agency_name']) ?></h1>
            <p style="color:var(--muted); font-size:0.85rem;">Logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)</p>
        </div>
        <div class="nav">
            <a href="add_order.php" class="btn">+ New Order</a>
            <a href="export_csv.php" class="btn btn-ghost">Export CSV</a>
            <a href="import_csv.php" class="btn btn-ghost">Import CSV</a>
            <a href="trash.php" class="btn btn-ghost">Trash</a>
            <?php if (is_admin()): ?><a href="settings.php" class="btn btn-ghost">Settings</a><?php endif; ?>
            <a href="logout.php" class="btn btn-danger">Logout</a>
        </div>
    </header>

    <div class="stats">
        <div class="card"><div class="stat-label">Active Orders</div><div class="stat-val"><?= (int)$stats['total_clients'] ?></div></div>
        <div class="card"><div class="stat-label">Total Revenue</div><div class="stat-val"><?= $cur . number_format($stats['total_revenue'], 2) ?></div></div>
        <div class="card"><div class="stat-label">Collected</div><div class="stat-val" style="color:var(--green);"><?= $cur . number_format($stats['total_paid'], 2) ?></div></div>
        <div class="card"><div class="stat-label">Balance Due</div><div class="stat-val" style="color:var(--amber);"><?= $cur . number_format($stats['total_due'], 2) ?></div></div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3 style="font-size:0.95rem; margin-bottom:10px;">Orders by Status</h3>
            <canvas id="statusChart" height="150"></canvas>
        </div>
        <div class="card">
            <h3 style="font-size:0.95rem; margin-bottom:10px;">Recent Activity Log</h3>
            <?php foreach ($logs as $l): ?>
                <div class="log-item">
                    <strong style="color:var(--text);"><?= htmlspecialchars($l['username']) ?>:</strong>
                    <?= htmlspecialchars($l['action']) ?>
                    <span style="float:right; font-size:0.72rem;"><?= htmlspecialchars($l['created_at']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <form class="filters" method="GET">
        <input type="text" name="q" placeholder="Search client, phone, city, service..." value="<?= htmlspecialchars($search) ?>">
        <select name="status">
            <option value="">All Statuses</option>
            <?php foreach (['Pending', 'In Progress', 'Completed', 'Cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Filter</button>
        <a href="index.php" class="btn btn-ghost">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Client & Tag</th>
                    <th>Phone / Source</th>
                    <th>Service</th>
                    <th>Paid / Due</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$clients): ?>
                    <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:24px;">No records found.</td></tr>
                <?php else: foreach ($clients as $c):
                    $due = $c['amount'] - $c['paid'];
                    $waPhone = preg_replace('/\D/', '', $c['phone']);
                ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($c['name']) ?></strong>
                            <span class="tag"><?= htmlspecialchars($c['tag']) ?></span><br>
                            <small style="color:var(--muted);"><?= htmlspecialchars($c['city']) ?></small>
                        </td>
                        <td>
                            <?= htmlspecialchars($c['phone']) ?><br>
                            <small style="color:var(--accent);"><?= htmlspecialchars($c['lead_source']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($c['service_title']) ?></td>
                        <td>
                            <span style="color:var(--green);"><?= $cur . number_format($c['paid'], 2) ?></span> / <?= $cur . number_format($c['amount'], 2) ?>
                            <?php if ($due > 0): ?><br><small style="color:var(--amber);">Due: <?= $cur . number_format($due, 2) ?></small><?php endif; ?>
                        </td>
                        <td><span class="badge <?= htmlspecialchars($c['status']) ?>"><?= htmlspecialchars($c['status']) ?></span></td>
                        <td class="actions">
                            <a href="invoice.php?id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm" target="_blank">Invoice</a>
                            <a href="https://wa.me/<?= $waPhone ?>" class="btn btn-ghost btn-sm" target="_blank">WhatsApp</a>
                            <a href="edit_order.php?id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                            <?php if (is_admin()): ?>
                                <a href="index.php?trash_id=<?= (int)$c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Move to Trash?')">Trash</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($statusCounts)) ?>,
        datasets: [{
            data: <?= json_encode(array_values($statusCounts)) ?>,
            backgroundColor: ['#f59e0b', '#38bdf8', '#22c55e', '#ef4444'],
            borderWidth: 0
        }]
    },
    options: { plugins: { legend: { position: 'right', labels: { color: '#e2e8f0' } } } }
});
</script>
</body>
</html>
