<?php
require_once 'db.php';

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM clients WHERE 1=1";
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

// Dashboard KPIs
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_clients,
        COALESCE(SUM(amount), 0) AS total_revenue,
        COALESCE(SUM(paid), 0) AS total_paid,
        COALESCE(SUM(amount - paid), 0) AS total_due
    FROM clients
    WHERE status != 'Cancelled'
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mini CRM — Client & Order Manager</title>
    <style>
        :root {
            --bg: #0b0f19;
            --card: #131b2e;
            --border: #1f2b47;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --green: #22c55e;
            --amber: #f59e0b;
            --red: #ef4444;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
        body { background: var(--bg); color: var(--text); padding: 24px 16px; }
        .container { max-width: 1100px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
        h1 { font-size: 1.5rem; }
        .btn { background: var(--accent); color: #08101c; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; }
        .btn-ghost { background: var(--card); color: var(--text); border: 1px solid var(--border); }
        .btn-sm { padding: 6px 10px; font-size: 0.8rem; }
        .btn-danger { background: rgba(239,68,68,.15); color: var(--red); border: 1px solid rgba(239,68,68,.3); }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .stat-card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 18px; }
        .stat-label { color: var(--muted); font-size: 0.85rem; margin-bottom: 6px; }
        .stat-val { font-size: 1.5rem; font-weight: 700; }
        .filters { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        input, select { background: var(--card); border: 1px solid var(--border); color: var(--text); padding: 10px 12px; border-radius: 8px; font-size: 0.9rem; }
        input[type="text"] { flex: 1; min-width: 200px; }
        .table-wrap { background: var(--card); border: 1px solid var(--border); border-radius: 12px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 720px; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        th { color: var(--muted); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .badge { padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .Pending { background: rgba(245,158,11,.15); color: var(--amber); }
        .In\ Progress { background: rgba(56,189,248,.15); color: var(--accent); }
        .Completed { background: rgba(34,197,94,.15); color: var(--green); }
        .Cancelled { background: rgba(239,68,68,.15); color: var(--red); }
        .actions { display: flex; gap: 6px; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <div>
            <h1>⚡ Mini CRM Dashboard</h1>
            <p style="color: var(--muted); font-size: 0.9rem;">Client, Order & Payment Management System</p>
        </div>
        <a href="add_order.php" class="btn">+ Add Client / Order</a>
    </header>

    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">Active Orders</div>
            <div class="stat-val"><?= (int)$stats['total_clients'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-val">$<?= number_format($stats['total_revenue'], 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Collected</div>
            <div class="stat-val" style="color: var(--green);">$<?= number_format($stats['total_paid'], 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Balance Due</div>
            <div class="stat-val" style="color: var(--amber);">$<?= number_format($stats['total_due'], 2) ?></div>
        </div>
    </div>

    <form class="filters" method="GET">
        <input type="text" name="q" placeholder="Search by client, phone, city, or service..." value="<?= htmlspecialchars($search) ?>">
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
                    <th>Client</th>
                    <th>Phone</th>
                    <th>Service</th>
                    <th>Amount</th>
                    <th>Paid / Due</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$clients): ?>
                    <tr><td colspan="7" style="text-align:center; color: var(--muted); padding: 28px;">No records found.</td></tr>
                <?php else: foreach ($clients as $c):
                    $due = $c['amount'] - $c['paid'];
                ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($c['name']) ?></strong><br>
                            <small style="color: var(--muted);"><?= htmlspecialchars($c['city']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($c['phone']) ?></td>
                        <td><?= htmlspecialchars($c['service_title']) ?></td>
                        <td>$<?= number_format($c['amount'], 2) ?></td>
                        <td>
                            <span style="color: var(--green);">$<?= number_format($c['paid'], 2) ?></span>
                            <?php if ($due > 0): ?>
                                <br><small style="color: var(--amber);">Due: $<?= number_format($due, 2) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= htmlspecialchars($c['status']) ?>"><?= htmlspecialchars($c['status']) ?></span></td>
                        <td class="actions">
                            <a href="edit_order.php?id=<?= (int)$c['id'] ?>" class="btn btn-ghost btn-sm">Edit</a>
                            <a href="delete.php?id=<?= (int)$c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this record?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
