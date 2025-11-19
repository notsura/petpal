<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_reviews.php");
    exit();
}

// CSRF check
$token = $_POST['csrf'] ?? '';
if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    die("Invalid CSRF token.");
}

$user_id = (int)$_SESSION['user_id'];
$rid = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$rid) {
    header("Location: my_reviews.php");
    exit();
}

// ensure ownership
$check = $conn->prepare("SELECT id FROM reviews WHERE id = ? AND user_id = ?");
$check->execute([$rid, $user_id]);
if (!$check->fetch()) {
    header("Location: my_reviews.php");
    exit();
}

// delete
$del = $conn->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
$del->execute([$rid, $user_id]);

header("Location: my_reviews.php?msg=deleted");
exit();
