<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

// Fetch pet details
if (!isset($_GET['id'])) {
    header("Location: my_pets.php");
    exit();
}

$pet_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Fetch pet info
$stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? AND user_id = ?");
$stmt->execute([$pet_id, $user_id]);
$pet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pet) {
    header("Location: my_pets.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $type = trim($_POST['type']);
    $breed = trim($_POST['breed']);
    $age = trim($_POST['age']);
    $gender = trim($_POST['gender']);
    $notes = trim($_POST['notes']);
    $health = trim($_POST['health']);
    $medications = trim($_POST['medications']);
    $feeding = trim($_POST['feeding']);
    $behavior = trim($_POST['behavior']);
    $exercise = trim($_POST['exercise']);
    $photo = $pet['photo'];

    // Handle new photo upload
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "../uploads/pets/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $photo = $fileName;
        }
    }

    // Update pet in DB
    $stmt = $conn->prepare("UPDATE pets SET 
        name=?, type=?, breed=?, age=?, gender=?, notes=?, health=?, medications=?, feeding=?, behavior=?, exercise=?, photo=? 
        WHERE id=? AND user_id=?");
    $stmt->execute([$name, $type, $breed, $age, $gender, $notes, $health, $medications, $feeding, $behavior, $exercise, $photo, $pet_id, $user_id]);

    header("Location: my_pets.php?updated=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Pet - PawPal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body {
    background: linear-gradient(135deg, #e0eafc, #cfdef3);
    font-family: 'Poppins', sans-serif;
}
.form-container {
    max-width: 800px;
    margin: 60px auto;
    background: #fff;
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    transition: transform 0.2s ease;
}
.form-container:hover { transform: translateY(-4px); }
h2 {
    font-weight: 700;
    margin-bottom: 25px;
    color: #222;
    text-align: center;
}
.form-control, .form-select, textarea {
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 15px;
    border: 1px solid #ddd;
    transition: all 0.2s ease;
}
.form-control:focus, .form-select:focus, textarea:focus {
    border-color: #6a11cb;
    box-shadow: 0 0 0 0.2rem rgba(106,17,203,0.2);
}
.btn-primary {
    background: linear-gradient(90deg, #6a11cb, #2575fc);
    border: none;
    border-radius: 12px;
    padding: 12px 20px;
    font-weight: 600;
    font-size: 16px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(0,0,0,0.2);
}
label { font-weight: 500; margin-bottom: 6px; color: #444; }
.pet-photo {
    display: block;
    margin: 0 auto 20px auto;
    border-radius: 12px;
    max-width: 180px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.home-btn {
    display: inline-block;
    margin-bottom: 20px;
    text-decoration: none;
    color: #2575fc;
    font-weight: 600;
    transition: color 0.2s ease;
}
.home-btn:hover { color: #6a11cb; }
</style>
</head>
<body>
<div class="container">
<div class="form-container">
  <a href="my_pets.php" class="home-btn">← Back to My Pets</a>
  <h2>✏️ Edit Pet</h2>

  <?php if ($pet['photo']): ?>
    <img src="../uploads/pets/<?= htmlspecialchars($pet['photo']) ?>" class="pet-photo" alt="Pet Photo">
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <div class="row">
      <div class="col-md-6 mb-3">
        <label for="name">Pet Name</label>
        <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($pet['name']) ?>" required>
      </div>
      <div class="col-md-6 mb-3">
        <label for="type">Pet Type</label>
        <input type="text" class="form-control" id="type" name="type" value="<?= htmlspecialchars($pet['type']) ?>" required>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label for="breed">Breed</label>
        <input type="text" class="form-control" id="breed" name="breed" value="<?= htmlspecialchars($pet['breed']) ?>">
      </div>
      <div class="col-md-3 mb-3">
        <label for="age">Age</label>
        <input type="number" class="form-control" id="age" name="age" min="0" value="<?= htmlspecialchars($pet['age']) ?>">
      </div>
      <div class="col-md-3 mb-3">
        <label for="gender">Gender</label>
        <select class="form-select" id="gender" name="gender" required>
          <option value="">Select Gender</option>
          <option <?= $pet['gender']=='Male'?'selected':'' ?>>Male</option>
          <option <?= $pet['gender']=='Female'?'selected':'' ?>>Female</option>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label for="notes">Special Notes</label>
      <textarea class="form-control" id="notes" name="notes" rows="2"><?= htmlspecialchars($pet['notes']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="health">Health / Allergies</label>
      <textarea class="form-control" id="health" name="health" rows="2"><?= htmlspecialchars($pet['health']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="medications">Medications</label>
      <textarea class="form-control" id="medications" name="medications" rows="2"><?= htmlspecialchars($pet['medications']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="feeding">Feeding Details</label>
      <textarea class="form-control" id="feeding" name="feeding" rows="2"><?= htmlspecialchars($pet['feeding']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="behavior">Behavior / Temperament</label>
      <textarea class="form-control" id="behavior" name="behavior" rows="2"><?= htmlspecialchars($pet['behavior']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="exercise">Exercise / Routine</label>
      <textarea class="form-control" id="exercise" name="exercise" rows="2"><?= htmlspecialchars($pet['exercise']) ?></textarea>
    </div>

    <div class="mb-3">
      <label for="photo">Change Photo</label>
      <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
    </div>

    <button type="submit" class="btn btn-primary w-100">Update Pet</button>
  </form>
</div>
</div>
</body>
</html>
