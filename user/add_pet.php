<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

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
    $user_id = $_SESSION['user_id'];
    $photo = null;

    // Handle photo upload
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "../uploads/pets/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $photo = $fileName;
        }
    }

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO pets 
        (user_id, name, type, breed, age, gender, notes, health, medications, feeding, behavior, exercise, photo) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $name, $type, $breed, $age, $gender, $notes, $health, $medications, $feeding, $behavior, $exercise, $photo]);

    header("Location: my_pets.php?success=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add New Pet - PawPal</title>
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
    .form-container:hover {
      transform: translateY(-4px);
    }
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
      box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.2);
    }
    .btn-primary {
      background: linear-gradient(90deg, #6a11cb, #2575fc);
      border: none;
      border-radius: 12px;
      padding: 12px 20px;
      font-weight: 600;
      font-size: 16px;
      letter-spacing: 0.5px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(0,0,0,0.2);
    }
    label {
      font-weight: 500;
      margin-bottom: 6px;
      color: #444;
    }
    .home-btn {
      display: inline-block;
      margin-bottom: 20px;
      text-decoration: none;
      color: #2575fc;
      font-weight: 600;
      transition: color 0.2s ease;
    }
    .home-btn:hover {
      color: #6a11cb;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="form-container">
      <a href="view_pet.php" class="home-btn">← Back</a>
      <h2>🐾 Add a New Pet</h2>
      <form method="post" enctype="multipart/form-data">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="name">Pet Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
          </div>
          <div class="col-md-6 mb-3">
            <label for="type">Pet Type</label>
            <input type="text" class="form-control" id="type" name="type" placeholder="e.g., Dog, Cat" required>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label for="breed">Breed</label>
            <input type="text" class="form-control" id="breed" name="breed">
          </div>
          <div class="col-md-3 mb-3">
            <label for="age">Age</label>
            <input type="number" class="form-control" id="age" name="age" min="0">
          </div>
          <div class="col-md-3 mb-3">
            <label for="gender">Gender</label>
            <select class="form-select" id="gender" name="gender" required>
              <option value="">Select Gender</option>
              <option>Male</option>
              <option>Female</option>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label for="notes">Special Notes</label>
          <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
        </div>
        <div class="mb-3">
          <label for="health">Health / Allergies</label>
          <textarea class="form-control" id="health" name="health" rows="2" placeholder="Vaccinations, allergies, medical conditions"></textarea>
        </div>
        <div class="mb-3">
          <label for="medications">Medications</label>
          <textarea class="form-control" id="medications" name="medications" rows="2" placeholder="Any ongoing medications and schedule"></textarea>
        </div>
        <div class="mb-3">
          <label for="feeding">Feeding Details</label>
          <textarea class="form-control" id="feeding" name="feeding" rows="2" placeholder="Food type, schedule, treats"></textarea>
        </div>
        <div class="mb-3">
          <label for="behavior">Behavior / Temperament</label>
          <textarea class="form-control" id="behavior" name="behavior" rows="2" placeholder="Friendly, shy, aggressive, social with other pets"></textarea>
        </div>
        <div class="mb-3">
          <label for="exercise">Exercise / Routine</label>
          <textarea class="form-control" id="exercise" name="exercise" rows="2" placeholder="Walks, playtime, favorite activities"></textarea>
        </div>
        <div class="mb-3">
          <label for="photo">Pet Photo</label>
          <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
        </div>
        <button type="submit" class="btn btn-primary w-100">➕ Add Pet</button>
      </form>
    </div>
  </div>
</body>
</html>
