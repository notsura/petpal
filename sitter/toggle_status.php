<?php
require_once '../includes/db_connect.php';
session_start();

// Validate sitter login
if (!isset($_SESSION['sitter_id'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $service_id = (int) $_GET['id'];

    // Get current status
    $stmt = $conn->prepare("SELECT status FROM sitter_services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($service) {
        $new_status = ($service['status'] === 'active') ? 'inactive' : 'active';

        $update = $conn->prepare("UPDATE sitter_services SET status = ? WHERE id = ?");
        $update->execute([$new_status, $service_id]);
    }
}

header("Location: manage_services.php");
exit();
