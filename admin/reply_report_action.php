<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $admin_reply = trim($_POST['admin_reply']);

    if (!empty($id) && !empty($admin_reply)) {
        $stmt = $conn->prepare("UPDATE feedbacks 
                                SET admin_reply = ?, status = 'Replied', replied_at = NOW() 
                                WHERE id = ?");
        $stmt->execute([$admin_reply, $id]);
    }
}

header("Location: view_reports.php");
exit();
?>
