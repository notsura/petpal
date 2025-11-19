<?php
require_once '../includes/db_connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['feedback_id'];
    $reply = trim($_POST['admin_reply']);

    $stmt = $conn->prepare("UPDATE feedbacks SET admin_reply=?, status='Replied', replied_at=NOW() WHERE id=?");
    $stmt->execute([$reply, $id]);
    
    header("Location: view_reports.php?msg=reply_sent");
    exit;
}
?>
