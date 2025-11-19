<?php
require_once '../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM sitters WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: view_sitters.php");
exit;
