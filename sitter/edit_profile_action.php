<?php
session_start();
require_once 'includes/db_connect.php';

// Ensure sitter is logged in
if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit();
}

$sitter_id = $_SESSION['sitter_id'];

// Get form inputs
$full_name = trim($_POST['full_name']);
$email = trim($_POST['email']);
$mobile = trim($_POST['mobile']);
$address = trim($_POST['address']);
$experience = trim($_POST['experience']);
$pet_types = trim($_POST['pet_types']);
$bio = trim($_POST['bio']);

// Handle profile photo upload
$profile_photo_path = null;

// Get current photo (in case no new one uploaded)
$stmt = $conn->prepare("SELECT profile_photo_path FROM sitters WHERE id = ?");
$stmt->execute([$sitter_id]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);
$current_photo = $current['profile_photo_path'];

if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $target_dir = "uploads/profile_photos/";
    
    // Create folder if not exists
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
    $file_name = "sitter_" . $sitter_id . "_" . time() . "." . $file_ext;
    $target_file = $target_dir . $file_name;

    // Move uploaded file
    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_file)) {
        $profile_photo_path = $target_file;

        // Optionally delete old photo if exists
        if (!empty($current_photo) && file_exists($current_photo)) {
            unlink($current_photo);
        }
    } else {
        $_SESSION['error'] = "Error uploading profile photo.";
        header("Location: edit_profile.php");
        exit();
    }
} else {
    // No new photo — keep old one
    $profile_photo_path = $current_photo;
}

// Update sitter profile
$sql = "UPDATE sitters SET 
            full_name = ?, 
            email = ?, 
            mobile = ?, 
            address = ?, 
            experience = ?, 
            pet_types = ?, 
            bio = ?, 
            profile_photo_path = ? 
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$updated = $stmt->execute([
    $full_name,
    $email,
    $mobile,
    $address,
    $experience,
    $pet_types,
    $bio,
    $profile_photo_path,
    $sitter_id
]);

if ($updated) {
    $_SESSION['success'] = "Profile updated successfully!";
} else {
    $_SESSION['error'] = "Failed to update profile.";
}

header("Location: edit_profile.php");
exit();
?>
