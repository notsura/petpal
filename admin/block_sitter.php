<?php
require_once '../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE sitters SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: view_sitters.php");
exit;
