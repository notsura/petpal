<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];
$service_id = $_GET['id'] ?? null;

if (!$service_id) {
    header("Location: manage_services.php");
    exit;
}

// Fetch existing service
$stmt = $conn->prepare("SELECT * FROM sitter_services WHERE sitter_id = ? AND id = ?");
$stmt->execute([$sitter_id, $service_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    header("Location: manage_services.php");
    exit;
}

// Helper: normalize + parse stored photos
function parse_photos($field) {
    if (!$field) return [];
    $field = trim($field);
    if (empty($field)) return [];
    if ($field[0] === '[') {
        $decoded = json_decode($field, true);
        if (is_array($decoded)) return array_values($decoded);
    }
    return array_values(array_filter(array_map('trim', explode(',', $field))));
}

$photos = parse_photos($service['service_photos']);
$message = "";

// Handle update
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

    $existingPhotos = parse_photos($service['service_photos']);
    $removed = json_decode($_POST['removed_photos'] ?? '[]', true);
    if (!is_array($removed)) $removed = [];

    // Remove marked photos
    $existingPhotos = array_values(array_diff($existingPhotos, $removed));

    // Handle uploads
    $uploadDir = "../uploads/services/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    if (!empty($_FILES['service_photos']['name'][0])) {
        foreach ($_FILES['service_photos']['name'] as $i => $nameFile) {
            $tmp = $_FILES['service_photos']['tmp_name'][$i];
            if (is_uploaded_file($tmp)) {
                $safeName = time() . "_" . preg_replace("/[^A-Za-z0-9_\-.]/", "_", basename($nameFile));
                $target = $uploadDir . $safeName;
                if (move_uploaded_file($tmp, $target)) {
                    $existingPhotos[] = "uploads/services/" . $safeName;
                }
            }
        }
    }

    // Save updated data
    $photosJSON = json_encode(array_values($existingPhotos));

    $update = $conn->prepare("UPDATE sitter_services SET
        service_name=?, price=?, price_type=?, location=?, availability=?, duration=?,
        max_pets=?, pet_types=?, description=?, agreement=?, cancellation_policy=?, service_photos=?
        WHERE id=? AND sitter_id=?");

    $ok = $update->execute([
        $name, $price, $price_type, $location, $availability, $duration,
        $max_pets, $pet_types, $description, $agreement, $cancellation_policy,
        $photosJSON, $service_id, $sitter_id
    ]);

    if ($ok) {
        header("Location: manage_services.php");
        exit;
    } else {
        $message = "<div class='alert alert-danger'>❌ Update failed. Try again.</div>";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Service</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f4f6f9; font-family: 'Segoe UI', sans-serif; }
.container { max-width:900px; margin:40px auto; background:#fff; padding:30px; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.1); }
.photo-preview { display:flex; flex-wrap:wrap; gap:12px; margin-top:10px; }
.photo-box { position:relative; width:140px; height:100px; border-radius:8px; overflow:hidden; border:1px solid #ddd; }
.photo-box img { width:100%; height:100%; object-fit:cover; }
.remove { position:absolute; top:6px; right:6px; width:24px; height:24px; border-radius:50%; background:rgba(0,0,0,0.6); color:#fff; text-align:center; line-height:24px; cursor:pointer; font-size:18px; }
.btn-primary { background:#27ae60; border:none; }
.btn-primary:hover { background:#219150; }
</style>
</head>
<body>
<div class="container">
<h2 class="mb-4">✏️ Edit Service</h2>
<?= $message ?>

<form method="POST" enctype="multipart/form-data">
<div class="row g-3">
    <div class="col-md-8">
        <label>Service Name</label>
        <input type="text" name="service_name" class="form-control" value="<?= htmlspecialchars($service['service_name']) ?>" required>

        <label>Price (₹)</label>
        <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($service['price']) ?>" required>

        <label>Price Type</label>
        <input type="text" name="price_type" class="form-control" value="<?= htmlspecialchars($service['price_type']) ?>">

        <label>Location</label>
        <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($service['location']) ?>" required>

        <label>Availability</label>
        <input type="text" name="availability" class="form-control" value="<?= htmlspecialchars($service['availability']) ?>">

        <label>Duration</label>
        <input type="text" name="duration" class="form-control" value="<?= htmlspecialchars($service['duration']) ?>">

        <label>Maximum Pets</label>
        <input type="number" name="max_pets" class="form-control" value="<?= htmlspecialchars($service['max_pets']) ?>">

        <label>Pet Types Accepted</label>
        <input type="text" name="pet_types" class="form-control" value="<?= htmlspecialchars($service['pet_types']) ?>">

        <label>Description</label>
        <textarea name="description" class="form-control"><?= htmlspecialchars($service['description']) ?></textarea>

        <label>Agreement Terms</label>
        <textarea name="agreement" class="form-control"><?= htmlspecialchars($service['agreement']) ?></textarea>

        <label>Cancellation Policy</label>
        <textarea name="cancellation_policy" class="form-control"><?= htmlspecialchars($service['cancellation_policy']) ?></textarea>
    </div>

    <div class="col-md-4">
        <label>Existing Photos</label>
        <div class="photo-preview" id="existingPhotos">
            <?php if (!empty($photos)): ?>
                <?php foreach ($photos as $p):
                    $clean = ltrim($p, './');
                    $src = "../" . $clean;
                ?>
                    <div class="photo-box" data-path="<?= htmlspecialchars($p) ?>">
                        <img src="<?= htmlspecialchars($src) ?>" alt="">
                        <div class="remove" onclick="removePhoto(this)">×</div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No photos found.</p>
            <?php endif; ?>
        </div>

        <input type="hidden" name="removed_photos" id="removed_photos" value="[]">

        <label class="mt-3">Add New Photos</label>
        <input type="file" name="service_photos[]" id="newPhotos" accept="image/*" multiple class="form-control">
        <div class="photo-preview" id="newPreview"></div>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">💾 Update Service</button>
    <a href="manage_services.php" class="btn btn-secondary">Cancel</a>
</div>
</form>
</div>

<script>
let removed = [];
function removePhoto(el) {
    const box = el.closest('.photo-box');
    const path = box.dataset.path;
    removed.push(path);
    box.remove();
    document.getElementById('removed_photos').value = JSON.stringify(removed);
}

// Preview new uploads
document.getElementById('newPhotos').addEventListener('change', e => {
    const preview = document.getElementById('newPreview');
    preview.innerHTML = '';
    [...e.target.files].forEach(file => {
        const reader = new FileReader();
        reader.onload = ev => {
            const div = document.createElement('div');
            div.className = 'photo-box';
            div.innerHTML = `<img src="${ev.target.result}" alt="">`;
            preview.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
});
</script>
</body>
</html>
