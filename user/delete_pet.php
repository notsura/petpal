<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header("Location: my_pets.php");
    exit();
}

$pet_id = $_GET['id'];

// Ensure user owns this pet
$stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? AND user_id = ?");
$stmt->execute([$pet_id, $user_id]);
$pet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pet) {
    header("Location: my_pets.php?error=notfound");
    exit();
}

// Delete pet photo if exists
if ($pet['photo'] && file_exists("../uploads/pets/" . $pet['photo'])) {
    unlink("../uploads/pets/" . $pet['photo']);
}

// Delete from DB
$stmt = $conn->prepare("DELETE FROM pets WHERE id = ? AND user_id = ?");
$stmt->execute([$pet_id, $user_id]);

header("Location: my_pets.php?success=deleted");
exit();
