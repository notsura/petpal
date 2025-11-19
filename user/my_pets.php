<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

$user_id = $_SESSION['user_id'];

// Fetch user pets
$stmt = $conn->prepare("SELECT * FROM pets WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Pets - PawPal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      background: #f5f7fb;
      font-family: 'Inter', sans-serif;
    }
    .container {
      margin-top: 40px;
    }
    h2 {
      font-weight: 700;
      margin-bottom: 25px;
      text-align: center;
      color: #2c3e50;
    }
    .btn-main {
      background: linear-gradient(90deg, #6a11cb, #2575fc);
      border: none;
      border-radius: 10px;
      padding: 10px 18px;
      font-weight: 600;
      color: white;
      text-decoration: none;
      margin-right: 8px;
      transition: 0.3s ease;
    }
    .btn-main:hover {
      transform: translateY(-2px);
      opacity: 0.9;
    }
    /* Pet Card */
    .pet-card {
      border-radius: 15px;
      background: #fff;
      box-shadow: 0 6px 20px rgba(0,0,0,0.08);
      overflow: hidden;
      transition: all 0.3s ease;
      text-align: center;
    }
    .pet-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 25px rgba(0,0,0,0.12);
    }
    .pet-card img {
    width: 120px;
    height: 120px;
    border-radius: 30%; /* Slight curve instead of full circle */
    object-fit: cover;
    margin-top: 20px;
    border: 4px solid #fff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
}

.pet-card img:hover {
    transform: scale(1.05); /* subtle zoom on hover */
}

    .pet-info {
      padding: 20px;
    }
    .pet-info h5 {
      font-weight: 700;
      margin: 12px 0 8px;
      color: #34495e;
    }
    .pet-info p {
      margin: 4px 0;
      font-size: 14px;
      color: #666;
    }
    .action-btns {
      display: flex;
      justify-content: center;
      gap: 10px;
      margin-top: 15px;
    }
    .action-btns a {
      border-radius: 8px;
      font-size: 14px;
      padding: 6px 12px;
      transition: 0.3s ease;
    }
    .action-btns a:hover {
      transform: translateY(-2px);
    }
    /* Responsive */
    @media (max-width: 768px) {
      .pet-card img {
        width: 100px;
        height: 100px;
      }
    }
  </style>
</head>
<body>
<div class="container">
  <h2>🐾 My Pets</h2>

  <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
    <div class="alert alert-success text-center mt-3">
        ✅ Your pet was added successfully!
    </div>
<?php elseif (isset($_GET['deleted']) && $_GET['deleted'] == 1): ?>
    <div class="alert alert-success text-center mt-3">
        🗑️ Your pet was deleted successfully!
    </div>
<?php endif; ?>

  <div class="mb-4 text-center">
    <a href="index.php" class="btn-main"><i class="fas fa-left-long"></i> Back to home</a>
    <a href="add_pet.php" class="btn-main"><i class="fas fa-plus"></i> Add New Pet</a>
  </div>

  <div class="row">
    <?php if ($pets): ?>
      <?php foreach ($pets as $pet): ?>
        <div class="col-md-4 col-sm-6 mb-4">
          <div class="pet-card">
            <?php if ($pet['photo']): ?>
              <img src="../uploads/pets/<?= htmlspecialchars($pet['photo']) ?>" alt="<?= htmlspecialchars($pet['name']) ?>">
            <?php else: ?>
              <img src="https://via.placeholder.com/150?text=No+Photo" alt="No Photo">
            <?php endif; ?>

            <div class="pet-info">
              <h5><?= htmlspecialchars($pet['name']) ?></h5>
              <p><strong>Type:</strong> <?= htmlspecialchars($pet['type']) ?></p>
              <p><strong>Age:</strong> <?= htmlspecialchars($pet['age']) ?> yrs</p>
              <p><strong>Breed:</strong> <?= htmlspecialchars($pet['breed']) ?></p>
              <p><strong>Gender:</strong> <?= htmlspecialchars($pet['gender']) ?></p>
              <?php if (!empty($pet['notes'])): ?>
                <p><em><?= htmlspecialchars($pet['notes']) ?></em></p>
              <?php endif; ?>

              <div class="action-btns">
                <a href="edit_pet.php?id=<?= $pet['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                <a href="delete_pet.php?id=<?= $pet['id'] ?>" 
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Are you sure you want to delete this pet?');">
                   <i class="fas fa-trash"></i> Delete</a>
                <a href="view_pet.php?id=<?= $pet['id'] ?>" class="btn btn-info btn-sm"><i class="fas fa-eye"></i> View</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-center">No pets added yet. <a href="add_pet.php">Add your first pet</a> 🐕🐈</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
