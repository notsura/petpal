<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sitter_id = $_POST['sitter_id'] ?? null;
    $action = $_POST['action'] ?? '';

    if ($sitter_id && in_array($action, ['approve', 'reject'])) {
        $new_status = $action === 'approve' ? 'approved' : 'rejected';

        $stmt = $conn->prepare("UPDATE sitters SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $sitter_id]);

        $_SESSION['success'] = "Sitter " . ucfirst($action) . "d!";
    }
}

header("Location: approve_sitters.php");
exit;
