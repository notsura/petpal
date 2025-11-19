<?php
session_start();
require_once '../includes/db_connect.php';

// Check sitter login
if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];

// Helper to parse both JSON and comma-separated photos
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

// Fetch sitter services
$stmt = $conn->prepare("SELECT * FROM sitter_services WHERE sitter_id = ? ORDER BY created_at DESC");
$stmt->execute([$sitter_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Services - PawPal</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
  background: linear-gradient(135deg, #f9fafb, #f3f4f6);
  font-family: 'Segoe UI', Tahoma, sans-serif;
  padding: 30px;
}
.header-box {
  background: linear-gradient(135deg, #16a34a, #15803d);
  color: white;
  border-radius: 14px;
  padding: 28px;
  margin-bottom: 30px;
  text-align: center;
  box-shadow: 0 6px 20px rgba(0,0,0,0.15);
}
.header-box h2 {
  font-weight: 700;
  margin-bottom: 10px;
}
.header-box p {
  opacity: 0.9;
  font-size: 15px;
}
.service-card {
  border: none;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 6px 20px rgba(0,0,0,0.1);
  transition: all 0.3s ease;
  background: #fff;
}
.service-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.12);
}
.service-title {
  font-size: 1.25rem;
  font-weight: 600;
  color: #1e293b;
  margin-bottom: 8px;
}
.text-muted {
  color: #64748b !important;
}
.badge-status {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 600;
}
.badge-active { background: #dcfce7; color: #166534; }
.badge-inactive { background: #fee2e2; color: #991b1b; }
.action-btn {
  border-radius: 30px;
  padding: 7px 16px;
  font-weight: 500;
  transition: 0.25s;
}
.action-btn:hover { transform: scale(1.05); }
.btn-back {
  background: #0f172a; color: white; border-radius: 8px;
  padding: 10px 18px; font-weight: 600;
  text-decoration: none; transition: 0.3s;
}
.btn-back:hover { background: #1e293b; color: #fff; }
.card-footer {
  background: #f9fafb;
  border-top: 1px solid #eee;
  padding: 15px 20px;
}
.carousel-inner img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}
@media (max-width: 768px) {
    .carousel-inner img {
        height: 160px;
    }
}
</style>
</head>
<body>

<!-- Header -->
<div class="header-box d-flex justify-content-between align-items-center">
  <div class="text-start">
    <h3><i class="fa-solid fa-paw"></i> Manage Your Services</h3>
    <p class="mb-0"> View, edit, and manage your pet sitting services easily.</p>
    </div>
    <a href="dashboard.php" class="btn-back btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
</div>

<!-- Services -->
<div class="container">
  <div class="row g-4">
    <?php if ($services): ?>
      <?php foreach ($services as $service): 
        $photos = parse_photos($service['service_photos']);
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="card service-card h-100">
          <!-- Carousel -->
          <?php if(count($photos) > 0 && !empty($photos[0])): ?>
          <div id="carousel<?= $service['id'] ?>" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner">
              <?php foreach($photos as $index => $photo): ?>
                <?php $src = "../" . ltrim($photo, './'); ?>
                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                  <img src="<?= htmlspecialchars($src) ?>" class="d-block w-100" alt="Service Image">
                </div>
              <?php endforeach; ?>
            </div>
            <?php if(count($photos) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?= $service['id'] ?>" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carousel<?= $service['id'] ?>" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Next</span>
            </button>
            <?php endif; ?>
          </div>
          <?php else: ?>
            <img src="https://placehold.co/400x300?text=No+Image" class="w-100" alt="No image">
          <?php endif; ?>

          <div class="card-body">
            <h5 class="service-title">
              <i class="fa-solid fa-paw text-success"></i>
              <?= htmlspecialchars($service['service_name']) ?>
            </h5>
            <p class="text-muted mb-2"><?= htmlspecialchars(substr($service['description'], 0, 80)) ?>...</p>
            <p class="mb-1"><strong>💰 Price:</strong> ₹<?= number_format($service['price'], 2) ?> <?= htmlspecialchars($service['price_type']) ?></p>
            <p class="mb-1"><strong>📍 Location:</strong> <?= htmlspecialchars($service['location']) ?></p>
            <p class="mb-1"><strong>🕒 Availability:</strong> <?= htmlspecialchars($service['availability']) ?></p>
            <p class="mb-2">
              <strong>Status:</strong>
              <span class="badge-status <?= $service['status'] == 'active' ? 'badge-active' : 'badge-inactive' ?>">
                <?= ucfirst($service['status']) ?>
              </span>
            </p>
          </div>
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center">
            <a href="toggle_status.php?id=<?= $service['id'] ?>" class="btn btn-warning btn-sm action-btn">
              <?= $service['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
            </a>
            <div class="d-flex gap-2">
              <a href="edit_service.php?id=<?= $service['id'] ?>" class="btn btn-primary btn-sm action-btn">
                <i class="fa-solid fa-pen"></i> Edit
              </a>
              <a href="delete_service.php?id=<?= $service['id'] ?>" class="btn btn-danger btn-sm action-btn" onclick="return confirm('Are you sure you want to delete this service?');">
                <i class="fa-solid fa-trash"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="text-center py-5">
        <img src="https://cdn-icons-png.flaticon.com/512/616/616408.png" width="80" alt="No services">
        <h5 class="mt-3 text-muted">No services found</h5>
        <p>Add your first service to start offering pet care!</p>
        <a href="add_service.php" class="btn btn-success"><i class="fa-solid fa-plus"></i> Add Service</a>
      </div>
    <?php endif; ?>
  </div>

  <div class="text-center mt-5">
    <a href="add_service.php" class="btn btn-success"><i class="fa-solid fa-plus"></i> Add Service</a>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
