<?php
session_start();
require_once '../includes/db_connect.php';

// Check sitter login
if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];

// Fetch sitter details
$stmt = $conn->prepare("SELECT * FROM sitters WHERE id = ?");
$stmt->execute([$sitter_id]);
$sitter = $stmt->fetch(PDO::FETCH_ASSOC);

$success = "";
$error = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $location = trim($_POST['location']);
    $bio = trim($_POST['bio']);
    $password = trim($_POST['password']);

    $photo = $sitter['profile_photo_path']; 
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "../uploads/sitters/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName = time() . "_" . basename($_FILES['photo']['name']);
        $targetFilePath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png'];
        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                $photo = $fileName;
            } else {
                $error = "Error uploading file.";
            }
        } else {
            $error = "Only JPG, JPEG, and PNG files are allowed.";
        }
    }

    if (empty($error)) {
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE sitters SET full_name=?, email=?, mobile=?, address=?, location=?, bio=?, password=?, profile_photo_path=? WHERE id=?");
            $update->execute([$name, $email, $phone, $address, $location, $bio, $hashedPassword, $photo, $sitter_id]);
        } else {
            $update = $conn->prepare("UPDATE sitters SET full_name=?, email=?, mobile=?, address=?, location=?, bio=?, profile_photo_path=? WHERE id=?");
            $update->execute([$name, $email, $phone, $address, $location, $bio, $photo, $sitter_id]);
        }
        $success = "Profile updated successfully!";
        $stmt = $conn->prepare("SELECT * FROM sitters WHERE id = ?");
        $stmt->execute([$sitter_id]);
        $sitter = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Profile</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
    body {
        font-family: 'Roboto', sans-serif;
        background: #f4f7fb;
        margin: 0;
        padding: 30px;
        display: flex;
        justify-content: center;
    }
    .container {
        display: flex;
        flex-wrap: wrap;
        max-width: 1000px;
        width: 100%;
        gap: 20px;
    }
    .profile-card, .form-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        padding: 25px;
    }
    .profile-card {
        flex: 1 1 280px;
        max-width: 320px;
        text-align: center;
    }
    .profile-pic {
        border-radius: 50%;
        width: 140px;
        height: 140px;
        object-fit: cover;
        position: relative;
        border: 4px solid #eee;
    }
    .pic-wrapper {
        position: relative;
        display: inline-block;
    }
    .edit-overlay {
        position: absolute;
        bottom: 0;
        right: 0;
        background: #4CAF50;
        color: #fff;
        border-radius: 50%;
        width: 38px;
        height: 38px;
        display: flex;
        justify-content: center;
        align-items: center;
        cursor: pointer;
        font-size: 18px;
        border: 3px solid #fff;
    }
    .form-card {
        flex: 2 1 500px;
    }
    h2 {
        margin: 0 0 20px;
        font-weight: 700;
        color: #333;
    }
    .alert {
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 15px;
        font-size: 14px;
    }
    .alert.success { background: #e6f9ed; color: #2e7d32; }
    .alert.error { background: #fdecea; color: #c0392b; }
    .form-group {
        position: relative;
        margin-bottom: 18px;
    }
    .form-group input, .form-group textarea {
        width: 100%;
        padding: 14px 12px;
        border: 1px solid #ccc;
        border-radius: 10px;
        font-size: 15px;
        background: #fafafa;
        outline: none;
    }
    .form-group input:focus, .form-group textarea:focus {
        border-color: #4CAF50;
        box-shadow: 0 0 8px rgba(76,175,80,0.25);
        background: #fff;
    }
    .form-group label {
        position: absolute;
        top: -8px;
        left: 12px;
        background: #fff;
        padding: 0 5px;
        font-size: 13px;
        font-weight: 500;
        color: #4CAF50;
    }
    .btn {
        display: inline-block;
        padding: 14px 20px;
        border-radius: 10px;
        border: none;
        font-weight: 600;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }
    .btn-primary {
        background: #4CAF50;
        color: #fff;
        width: 100%;
    }
    .btn-primary:hover { background: #388e3c; }
    .btn-secondary {
        background: #95a5a6;
        color: #fff;
        text-align: center;
        margin-top: 10px;
        display: block;
    }
    .btn-secondary:hover { background: #7f8c8d; }
    @media (max-width: 768px) {
        .container { flex-direction: column; align-items: center; }
        .form-card, .profile-card { max-width: 100%; }
    }
</style>
</head>
<body>

<div class="container">
    <!-- Left Profile Card -->
    <div class="profile-card">
        <div class="pic-wrapper">
            <img id="preview" 
                 src="../uploads/sitters/<?= !empty($sitter['profile_photo_path']) ? htmlspecialchars($sitter['profile_photo_path']) : 'default-avatar.png' ?>" 
                 class="profile-pic" alt="Profile Picture">
            <label class="edit-overlay">
                ✎
                <input type="file" name="photo" accept="image/*" style="display:none;" form="editForm" onchange="previewImage(this)">
            </label>
        </div>
        <h3><?= htmlspecialchars($sitter['full_name']) ?></h3>
        <p style="color:#666; font-size:14px;"><?= htmlspecialchars($sitter['email']) ?></p>
    </div>

    <!-- Right Form Card -->
    <div class="form-card">
        <h2>Edit Profile</h2>

        <?php if ($success): ?><div class="alert success"><?= $success ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?= $error ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="editForm">

            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($sitter['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label>Bio</label>
                <textarea name="bio" rows="3"><?= htmlspecialchars($sitter['bio']) ?></textarea>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($sitter['email']) ?>" required>
            </div>

            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($sitter['mobile']) ?>" required>
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="2" required><?= htmlspecialchars($sitter['address']) ?></textarea>
            </div>

            <!-- Location Option -->
           <div class="form-group">
               <label>Location</label>
                <input type="text" name="location" value="<?= htmlspecialchars($sitter['location']) ?>" required>
            </div>


            <div class="form-group">
                <label>Change Password</label>
                <input type="password" name="password" placeholder="Leave blank to keep current">
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('preview');
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; };
        reader.readAsDataURL(file);
    }
}
</script>

</body>
</html>
