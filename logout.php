<?php
require_once 'config.php';
if (!empty($_SESSION['username'])) {
    log_activity($pdo, 'Logged out');
}
session_destroy();
header('Location: login.php');
exit;
