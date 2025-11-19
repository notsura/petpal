<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Delete service only if belongs to sitter
    $stmt = $conn->prepare("DELETE FROM sitter_services WHERE id = ? AND sitter_id = ?");
    $stmt->execute([$id, $sitter_id]);
}

header("Location: manage_services.php");
exit;
