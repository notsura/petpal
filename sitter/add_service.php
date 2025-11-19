<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['service_name']);
    $price = trim($_POST['price']);
    $price_type = trim($_POST['price_type']);
    $location = trim($_POST['location']);
    $availability = trim($_POST['availability']);
    $duration = trim($_POST['duration']);
    $description = trim($_POST['description']);
    $agreement = trim($_POST['agreement']);
    $cancellation_policy = trim($_POST['cancellation_policy']);
    $max_pets = $_POST['max_pets'] ?? 0;
    $pet_types = trim($_POST['pet_types']);

    // Handle multiple service photos
    $photoPaths = [];
    if (!empty($_FILES['service_photos']['name'][0])) {
        $uploadDir = "../uploads/services/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        foreach ($_FILES['service_photos']['name'] as $key => $fileName) {
            $photoName = time() . "_" . basename($fileName);
            $targetPath = $uploadDir . $photoName;
            if (move_uploaded_file($_FILES['service_photos']['tmp_name'][$key], $targetPath)) {
                $photoPaths[] = "uploads/services/" . $photoName;
            }
        }
    }
    $photoPath = implode(',', $photoPaths);

    if (!empty($name) && !empty($price) && !empty($price_type) && !empty($location)) {
        $stmt = $conn->prepare("INSERT INTO sitter_services 
            (sitter_id, service_name, price, price_type, location, availability, duration, max_pets, pet_types, description, agreement, cancellation_policy, service_photos, created_at, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'active')");
        $stmt->execute([$sitter_id, $name, $price, $price_type, $location, $availability, $duration, $max_pets, $pet_types, $description, $agreement, $cancellation_policy, $photoPath]);

        header("Location: manage_services.php");
        exit;
    } else {
        $message = "⚠️ Please fill all required fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Service</title>
<style>
/* ===== Body & Container ===== */
body {
    font-family: 'Segoe UI', sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 0;
}
.container {
    max-width: 700px;
    margin: 50px auto;
    background: #fff;
    padding: 40px 35px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
}
h2 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 30px;
    font-weight: 600;
}

/* ===== Form Fields ===== */
label {
    display: block;
    margin-top: 18px;
    font-weight: 600;
    color: #34495e;
}
input, select, textarea {
    width: 100%;
    padding: 14px;
    margin-top: 6px;
    border: 1px solid #ccc;
    border-radius: 10px;
    font-size: 15px;
    background: #fefefe;
    transition: all 0.3s;
}
input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #27ae60;
    box-shadow: 0 0 8px rgba(39, 174, 96, 0.3);
}
textarea { min-height: 90px; resize: vertical; }

/* ===== Buttons ===== */
.btn {
    display: block;
    width: 100%;
    padding: 14px;
    margin-top: 30px;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}
.btn-primary { background: #27ae60; color: white; }
.btn-primary:hover { background: #219150; }
.btn-cancel {
    background: #ecf0f1;
    color: #2c3e50;
    text-decoration: none;
    text-align: center;
    display: block;
    padding: 12px;
    border-radius: 10px;
    margin-top: 12px;
}
.btn-cancel:hover { background: #d0d3d4; }

/* ===== Error & Notes ===== */
.error { color: #e74c3c; text-align: center; margin-bottom: 15px; }
small { color: #7f8c8d; font-size: 13px; }

/* ===== Image Preview ===== */
#photoPreview { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 15px; }
#photoPreview div {
    position: relative;
    width: 100px;
    height: 100px;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #ddd;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
#photoPreview img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.2s; }
#photoPreview img:hover { transform: scale(1.05); }
#photoPreview span {
    position: absolute;
    top: 3px;
    right: 5px;
    background: rgba(0,0,0,0.6);
    color: #fff;
    font-size: 16px;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    text-align: center;
    line-height: 22px;
    cursor: pointer;
}
</style>
</head>
<body>
<div class="container">
    <h2>➕ Add a New Service</h2>
    <?php if ($message) echo "<p class='error'>$message</p>"; ?>

    <form method="POST" enctype="multipart/form-data">
        <!-- Service Name -->
        <label for="service_name">Service Name</label>
        <input type="text" name="service_name" id="service_name" placeholder="e.g., Dog Walking" list="service_suggestions" required>
        <datalist id="service_suggestions">
            <option value="Dog Walking">
            <option value="Pet Grooming">
            <option value="Overnight Pet Sitting">
            <option value="Small Pet Care">
            <option value="Pet Boarding">
            <option value="Pet Training">
        </datalist>

        <!-- Service Photos -->
        <label>Service Photos</label>
        <input type="file" name="service_photos[]" id="service_photos" accept="image/*" multiple>
        <small>You can select multiple images (up to 5 recommended)</small>
        <div id="photoPreview"></div>

        <!-- Price -->
        <label>Price (₹)</label>
        <input type="number" step="0.01" name="price" placeholder="e.g., 500" required>

        <!-- Price Type -->
        <label>Price Type</label>
        <input type="text" name="price_type" id="price_type" placeholder="e.g., /hour" list="price_suggestions" required>
        <datalist id="price_suggestions">
            <option value="/hour">
            <option value="/day">
            <option value="/night">
            <option value="/visit">
            <option value="/service">
            <option value="/walk">
            <option value="/session">
            <option value="/trip">
            <option value="/treatment">
        </datalist>

        <!-- Location -->
        <label>Location</label>
        <input type="text" name="location" placeholder="e.g., Sitter's Home, Owner's Home, Both" required>

        <!-- Availability -->
        <label>Availability</label>
        <input type="text" name="availability" id="availability" placeholder="e.g., Morning(7 AM – 12 PM)" list="availability_suggestions" required>
        <datalist id="availability_suggestions">
            <option value="Morning(7 AM – 12 PM)">
            <option value="Evening(5 PM – 9 PM)">
            <option value="Full Day(10AM - 9PM)">
            <option value="All Days(10 AM – 8 PM)">
            <option value="Weekdays(Morning & Evening)">
            <option value="Night(9 PM - 7 AM)">
            <option value="Weeknights(5 PM - 9 AM)">
        </datalist>

        <!-- Other Details -->
        <label>Duration</label>
        <input type="text" name="duration" placeholder="e.g., 30 mins, 2 hours">
        <label>Maximum Pets</label>
        <input type="number" name="max_pets" placeholder="e.g., 3">
        <label>Pet Types Accepted</label>
        <input type="text" name="pet_types" placeholder="e.g., Dogs, Cats, Birds">
        <label>Description</label>
        <textarea name="description" placeholder="Enter service details, activities, and what you offer"></textarea>
        <label>Agreement Terms</label>
        <textarea name="agreement" placeholder="Enter any special terms or sitter conditions"></textarea>
        <label>Cancellation Policy</label>
        <textarea name="cancellation_policy" placeholder="e.g., Free cancellation up to 24 hours before start, 50% after"></textarea>

        <button type="submit" class="btn btn-primary">Save Service</button>
        <a href="manage_services.php" class="btn-cancel">Cancel</a>
    </form>
</div>

<script>
// ===== Image Preview =====
const fileInput = document.getElementById('service_photos');
const previewContainer = document.getElementById('photoPreview');
let selectedFiles = [];

fileInput.addEventListener('change', function() {
    const files = Array.from(fileInput.files);
    selectedFiles = [...selectedFiles, ...files];
    if (selectedFiles.length > 5) { selectedFiles = selectedFiles.slice(0,5); alert("Up to 5 photos allowed."); }
    updatePreview();
});

function updatePreview() {
    previewContainer.innerHTML = "";
    selectedFiles.forEach((file,index)=>{
        if(file.type.startsWith('image/')){
            const reader = new FileReader();
            reader.onload = function(event){
                const wrapper = document.createElement('div');
                const img = document.createElement('img');
                img.src = event.target.result;
                const removeBtn = document.createElement('span');
                removeBtn.textContent = "×";
                removeBtn.addEventListener('click',()=>{selectedFiles.splice(index,1); updatePreview();});
                wrapper.appendChild(img);
                wrapper.appendChild(removeBtn);
                previewContainer.appendChild(wrapper);
            };
            reader.readAsDataURL(file);
        }
    });
    const dt = new DataTransfer();
    selectedFiles.forEach(f => dt.items.add(f));
    fileInput.files = dt.files;
}
</script>
</body>
</html>
