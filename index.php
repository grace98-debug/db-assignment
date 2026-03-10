<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/session.php';

if (isset($_SESSION['user_id'])) {
    header("Location: pages/dashboard.php");
    exit;
}
header("Location: login.php");
exit;
?>