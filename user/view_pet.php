<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: my_pets.php");
    exit();
}

$pet_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Fetch pet details
$stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? AND user_id = ?");
$stmt->execute([$pet_id, $user_id]);
$pet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pet) {
    header("Location: my_pets.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($pet['name']) ?> - Pet Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
    background: #f0f2f7;
    font-family: 'Poppins', sans-serif;
}
.container {
    margin-top: 50px;
    max-width: 850px;
}
.profile-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: all 0.3s ease;
}
.profile-header {
    text-align: center;
    padding: 30px;
    background: linear-gradient(135deg, #6a11cb, #2575fc);
    color: #fff;
}
.profile-photo img {
    width: 120px;
    height: 120px;
    border-radius: 30%; /* Slight curve instead of full circle */
    object-fit: cover;
    margin-top: 20px;
    border: 4px solid #fff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.profile-header h2 {
    font-weight: 700;
    margin-bottom: 5px;
}
.profile-header p {
    font-size: 16px;
    font-weight: 500;
}
.profile-details {
    padding: 30px;
}
.detail-section {
    margin-bottom: 20px;
}
.detail-section h5 {
    font-weight: 600;
    color: #6a11cb;
    margin-bottom: 10px;
}
.detail-item {
    font-size: 15px;
    color: #34495e;
    padding: 6px 0;
}
.detail-item strong {
    width: 140px;
    display: inline-block;
    color: #2c3e50;
}
.action-btns {
    text-align: center;
    padding: 20px;
    border-top: 1px solid #eee;
}
.btn-main {
    background: linear-gradient(90deg, #6a11cb, #2575fc);
    border: none;
    border-radius: 12px;
    padding: 10px 18px;
    font-weight: 600;
    color: white;
    text-decoration: none;
    margin: 0 8px 8px 8px;
    transition: 0.3s ease;
}
.btn-main:hover {
    transform: translateY(-2px);
    opacity: 0.9;
}
.btn-delete {
    background: linear-gradient(90deg, #ff416c, #ff4b2b);
}
@media (max-width: 576px) {
    .detail-item strong {
        width: 100px;
    }
}
</style>
</head>
<body>
<div class="container">
  <div class="profile-card">
    <div class="profile-header">
      <?php if ($pet['photo']): ?>
        <img src="../uploads/pets/<?= htmlspecialchars($pet['photo']) ?>" alt="<?= htmlspecialchars($pet['name']) ?>">
      <?php else: ?>
        <img src="https://via.placeholder.com/160?text=No+Photo" alt="No Photo">
      <?php endif; ?>
      <h2><?= htmlspecialchars($pet['name']) ?></h2>
      <p><i class="fas fa-paw"></i> <?= htmlspecialchars($pet['type']) ?></p>
    </div>
    <div class="profile-details">
      <div class="detail-section">
        <h5>Basic Info</h5>
        <div class="detail-item"><strong>Age:</strong> <?= htmlspecialchars($pet['age']) ?> years</div>
        <div class="detail-item"><strong>Breed:</strong> <?= htmlspecialchars($pet['breed']) ?></div>
        <div class="detail-item"><strong>Gender:</strong> <?= htmlspecialchars($pet['gender']) ?></div>
      </div>

      <div class="detail-section">
        <h5>Health & Medications</h5>
        <?php if (!empty($pet['health'])): ?>
          <div class="detail-item"><strong>Health Issues:</strong> <?= htmlspecialchars($pet['health']) ?></div>
        <?php endif; ?>
        <?php if (!empty($pet['medications'])): ?>
          <div class="detail-item"><strong>Medications:</strong> <?= htmlspecialchars($pet['medications']) ?></div>
        <?php endif; ?>
      </div>

      <div class="detail-section">
        <h5>Daily Routine</h5>
        <?php if (!empty($pet['feeding'])): ?>
          <div class="detail-item"><strong>Feeding:</strong> <?= htmlspecialchars($pet['feeding']) ?></div>
        <?php endif; ?>
        <?php if (!empty($pet['exercise'])): ?>
          <div class="detail-item"><strong>Exercise:</strong> <?= htmlspecialchars($pet['exercise']) ?></div>
        <?php endif; ?>
      </div>

      <div class="detail-section">
        <h5>Behavior & Notes</h5>
        <?php if (!empty($pet['behavior'])): ?>
          <div class="detail-item"><strong>Behavior:</strong> <?= htmlspecialchars($pet['behavior']) ?></div>
        <?php endif; ?>
        <?php if (!empty($pet['notes'])): ?>
          <div class="detail-item"><strong>Notes:</strong> <?= htmlspecialchars($pet['notes']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="action-btns">
      <a href="my_pets.php" class="btn-main"><i class="fas fa-arrow-left"></i> Back</a>
      <a href="edit_pet.php?id=<?= $pet['id'] ?>" class="btn-main"><i class="fas fa-edit"></i> Edit</a>
      <a href="delete_pet.php?id=<?= $pet['id'] ?>" class="btn-main btn-delete"
         onclick="return confirm('Are you sure you want to delete this pet?');">
         <i class="fas fa-trash"></i> Delete
      </a>
    </div>
  </div>
</div>
</body>
</html>
