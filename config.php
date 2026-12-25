<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db   = 'mini_crm';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

// Fetch app settings
$settings = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch() ?: [
    'agency_name' => 'Mini CRM',
    'currency' => '$',
    'invoice_note' => 'Thank you for your business!',
];

// CSRF Helpers
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }
}

// Auth Helpers
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}
function is_admin(): bool {
    return ($_SESSION['role'] ?? '') === 'admin';
}

// Activity Logger
function log_activity(PDO $pdo, string $action): void {
    $username = $_SESSION['username'] ?? 'system';
    $stmt = $pdo->prepare("INSERT INTO activity_logs (username, action) VALUES (?, ?)");
    $stmt->execute([$username, $action]);
}
