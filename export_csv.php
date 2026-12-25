<?php
require_once 'config.php';
require_login();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=clients_export_' . date('Y-m-d') . '.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'Name', 'Phone', 'City', 'Source', 'Tag', 'Service', 'Amount', 'Paid', 'Status', 'Created At']);

$rows = $pdo->query("SELECT id, name, phone, city, lead_source, tag, service_title, amount, paid, status, created_at FROM clients WHERE is_deleted = 0 ORDER BY id DESC")->fetchAll();
foreach ($rows as $r) {
    fputcsv($out, $r);
}
fclose($out);
log_activity($pdo, 'Exported clients to CSV');
