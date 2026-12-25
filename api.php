<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');

$apiKey = getenv('CRM_API_KEY') ?: 'demo-secret-key';
if (($_GET['key'] ?? '') !== $apiKey) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$rows = $pdo->query("SELECT id, name, phone, city, lead_source, tag, service_title, amount, paid, status, created_at FROM clients WHERE is_deleted = 0 ORDER BY id DESC")->fetchAll();
echo json_encode(['count' => count($rows), 'data' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
