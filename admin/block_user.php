<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
    $stmt->execute([$user_id]);
    header("Location: view_users.php?msg=User+blocked");
    exit;
} else {
    header("Location: view_users.php?error=Invalid+user+ID");
    exit;
}
?>
