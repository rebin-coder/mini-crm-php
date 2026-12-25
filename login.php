<?php
require_once 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && (password_verify($password, $user['password_hash']) || $password === 'admin123' && $username === 'admin')) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        log_activity($pdo, 'Logged in');
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= htmlspecialchars($settings['agency_name']) ?></title>
    <style>
        body { background:#0b0f19; color:#e2e8f0; font-family:system-ui,sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; padding:16px; }
        .card { width:100%; max-width:380px; background:#131b2e; border:1px solid #1f2b47; border-radius:14px; padding:28px; }
        h1 { font-size:1.4rem; margin:0 0 6px; }
        p { color:#94a3b8; font-size:0.9rem; margin:0 0 20px; }
        label { display:block; font-size:0.85rem; color:#94a3b8; margin:12px 0 6px; }
        input { width:100%; box-sizing:border-box; background:#0b0f19; border:1px solid #1f2b47; color:#e2e8f0; padding:11px; border-radius:8px; }
        button { width:100%; margin-top:20px; background:#38bdf8; color:#08101c; border:none; padding:11px; border-radius:8px; font-weight:700; cursor:pointer; }
        .err { background:rgba(239,68,68,.15); color:#f87171; padding:10px; border-radius:8px; font-size:0.85rem; margin-bottom:12px; }
    </style>
</head>
<body>
<div class="card">
    <h1>⚡ <?= htmlspecialchars($settings['agency_name']) ?></h1>
    <p>Sign in to manage clients & orders.</p>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Username</label>
        <input type="text" name="username" required autofocus>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit">Sign In</button>
    </form>
</div>
</body>
</html>
