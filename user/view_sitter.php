<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: find_sitters.php");
    exit();
}

$sitter_id = $_GET['id'];

// Fetch sitter details
$stmt = $conn->prepare("SELECT * FROM sitters WHERE id = ?");
$stmt->execute([$sitter_id]);
$sitter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sitter) {
    echo "<h2>Sitter not found</h2>";
    exit();
}

// Fetch sitter services
$stmt = $conn->prepare("SELECT * FROM sitter_services WHERE sitter_id = ?");
$stmt->execute([$sitter_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch rating info
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews WHERE sitter_id = ?");
$stmt->execute([$sitter_id]);
$reviewStats = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = $reviewStats && $reviewStats['avg_rating'] !== null ? round($reviewStats['avg_rating'], 1) : 0;
$review_count = $reviewStats ? intval($reviewStats['review_count']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($sitter['full_name']); ?> - Sitter Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f9fafc;
            font-family: 'Segoe UI', sans-serif;
        }
        .hero-banner {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: #fff;
            padding: 60px 20px;
            text-align: center;
        }
        .hero-banner img {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            border: 6px solid #fff;
            object-fit: cover;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .hero-banner h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .hero-banner .tagline {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        .rating i { color: #FFD700; }
        .section-card {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px;
            margin: 30px auto;
        }
        .section-title {
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.3rem;
            color: #333;
        }
        .service-card {
            background: #f5f7fa;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            transition: all 0.3s ease;
        }
        .service-card:hover { transform: translateY(-5px); }
        .service-card i {
            font-size: 2rem;
            color: #2575fc;
            margin-bottom: 10px;
        }
        .btn-custom {
            border-radius: 30px;
            padding: 12px 30px;
            margin: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-custom:hover { transform: scale(1.05); }
        .service-photo {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 2px solid #fff;
            cursor: pointer;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .service-photo:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .photo-lightbox {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.8);
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }
        .photo-lightbox img {
            max-width: 90%;
            max-height: 85%;
            border-radius: 10px;
            box-shadow: 0 0 25px rgba(255,255,255,0.2);
        }
    </style>
</head>
<body>

<!-- Hero Banner -->
<div class="hero-banner">
    <img src="<?php echo !empty($sitter['profile_photo_path']) ? '../uploads/sitters/'.$sitter['profile_photo_path'] : '../assets/default.png'; ?>" alt="Profile">
    <h1><?php echo htmlspecialchars($sitter['full_name']); ?></h1>
    <p class="tagline">🐾 Experienced Pet Lover in <?php echo htmlspecialchars($sitter['location']); ?></p>
    <p>
        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($sitter['location']); ?> |
        <span class="badge bg-success"><?php echo htmlspecialchars($sitter['availability'] ?? 'Available'); ?></span>
    </p>
    <div class="rating">
        <?php for($i=1; $i<=5; $i++): ?>
            <?php if ($i <= floor($avg_rating)): ?>
                <i class="fas fa-star"></i>
            <?php elseif ($i - 0.5 <= $avg_rating): ?>
                <i class="fas fa-star-half-alt"></i>
            <?php else: ?>
                <i class="far fa-star"></i>
            <?php endif; ?>
        <?php endfor; ?>
        <span>(<?php echo $review_count; ?> review<?php echo $review_count == 1 ? '' : 's'; ?>)</span>
    </div>
    <div class="mt-3">
        <a href="booking.php?id=<?php echo $sitter_id; ?>" class="btn btn-success btn-custom"><i class="fas fa-calendar-check"></i> Book Now</a>
        <a href="find_sitters.php" class="btn btn-outline-light btn-custom"><i class="fas fa-search"></i> Find More Sitters</a>
    </div>
</div>

<div class="container">

    <!-- About Section -->
    <div class="section-card">
        <h3 class="section-title"><i class="fas fa-user"></i> About</h3>
        <p><?php echo nl2br(htmlspecialchars($sitter['bio'])); ?></p>
        <?php if (!empty($sitter['certification'])): ?>
            <p><strong>Certifications:</strong> <?php echo htmlspecialchars($sitter['certification']); ?></p>
        <?php endif; ?>
    </div>

    <!-- Details Section -->
    <div class="section-card">
        <h3 class="section-title"><i class="fas fa-id-card"></i> Sitter Details</h3>
        <ul class="list-group">
            <li class="list-group-item"><strong>Email:</strong> <?php echo htmlspecialchars($sitter['email']); ?></li>
            <li class="list-group-item"><strong>Location:</strong> <?php echo htmlspecialchars($sitter['location'] ?? 'Not Provided'); ?></li>
            <li class="list-group-item"><strong>Experience:</strong> <?php echo htmlspecialchars($sitter['experience'] ?? 'Not specified'); ?> years</li>
            <li class="list-group-item"><strong>Status:</strong>
                <span class="badge bg-<?php echo ($sitter['status'] ?? 'Active') == 'Active' ? 'success' : 'danger'; ?>">
                    <?php echo htmlspecialchars($sitter['status'] ?? 'Active'); ?>
                </span>
            </li>
        </ul>
    </div>

    <!-- Services Section -->
    <div class="section-card">
        <h3 class="section-title"><i class="fas fa-dog"></i> Services</h3>
        <div class="row">
            <?php if (!empty($services)): ?>
                <?php foreach ($services as $index => $service): ?>
                    <div class="col-md-4 mb-3">
                        <div class="service-card p-3 shadow-sm rounded text-center">
                            <i class="fas fa-paw fa-2x text-primary mb-2"></i>
                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($service['service_name']); ?></h6>
                            <p class="text-muted small mb-2">
                                <?php 
                                    $shortDesc = substr($service['description'], 0, 50); 
                                    echo htmlspecialchars($shortDesc) . (strlen($service['description']) > 50 ? "..." : "");
                                ?>
                            </p>
                            <span class="badge bg-<?php echo strtolower($service['availability'])=='available'?'success':'secondary'; ?>">
                                <?php echo htmlspecialchars($service['availability']); ?>
                            </span>
                            <p class="mb-1">₹<?php echo htmlspecialchars($service['price']); ?> (<?php echo htmlspecialchars($service['price_type']); ?>)</p>
                            <span class="badge bg-<?php echo strtolower($service['status'])=='active'?'success':'danger'; ?>"><?php echo htmlspecialchars($service['status']); ?></span>
                            <div class="mt-2">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#serviceModal<?php echo $index; ?>">View More</button>
                            </div>
                        </div>
                    </div>

                    <!-- Modal with Service Photos -->
                    <div class="modal fade" id="serviceModal<?php echo $index; ?>" tabindex="-1" aria-labelledby="serviceModalLabel<?php echo $index; ?>" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title" id="serviceModalLabel<?php echo $index; ?>">
                                        <i class="fas fa-paw me-2"></i><?php echo htmlspecialchars($service['service_name']); ?>
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($service['description'])); ?></p>
                                            <p><strong>Pet Type:</strong> <?php echo htmlspecialchars($service['pet_types']); ?></p>
                                            <p><strong>Duration:</strong> <?php echo htmlspecialchars($service['duration'] ?? 'Not specified'); ?></p>
                                            <p><strong>Location:</strong> <?php echo htmlspecialchars($service['location'] ?? 'Not specified'); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Price:</strong> ₹<?php echo htmlspecialchars($service['price']); ?> (<?php echo htmlspecialchars($service['price_type']); ?>)</p>
                                            <p><strong>Availability:</strong>
                                                <span class="badge bg-<?php echo strtolower($service['availability'])=='available'?'success':'secondary'; ?>"><?php echo htmlspecialchars($service['availability']); ?></span>
                                            </p>
                                            <p><strong>Status:</strong>
                                                <span class="badge bg-<?php echo strtolower($service['status'])=='active'?'success':'danger'; ?>"><?php echo htmlspecialchars($service['status']); ?></span>
                                            </p>
                                            <p><strong>Agreement:</strong><br><?php echo nl2br(htmlspecialchars($service['agreement'] ?? 'Not provided')); ?></p>
                                            <p><strong>Cancellation Policy:</strong><br><?php echo nl2br(htmlspecialchars($service['cancellation_policy'] ?? 'No cancellation policy')); ?></p>
                                        </div>
                                    </div>

                                    <!-- Service Photos -->
                                    <?php if (!empty($service['service_photos'])): ?>
                                        <?php
                                            $photos = [];
                                            $raw = trim($service['service_photos']);
                                            if (str_starts_with($raw, '[')) {
                                                $decoded = json_decode($raw, true);
                                                if (is_array($decoded)) $photos = $decoded;
                                            } else {
                                                $photos = array_filter(array_map('trim', explode(',', $raw)));
                                            }
                                        ?>
                                        <?php if (!empty($photos)): ?>
                                            <div class="mt-4">
                                                <h6 class="fw-bold mb-2"><i class="fas fa-camera me-1 text-primary"></i> Service Photos</h6>
                                                <div class="d-flex flex-wrap gap-3">
                                                    <?php foreach ($photos as $photo):
                                                        $photo = trim($photo);
                                                        if ($photo === '') continue;
                                                        if (!preg_match('/^(\.\.\/|\/|uploads\/)/', $photo)) {
                                                            $photo = '../uploads/services/' . $photo;
                                                        } elseif (strpos($photo, '../') === false && strpos($photo, 'uploads/services/') !== false) {
                                                            $photo = '../' . $photo;
                                                        }
                                                    ?>
                                                        <div class="position-relative">
                                                            <img src="<?php echo htmlspecialchars($photo); ?>" 
                                                                 alt="Service Photo"
                                                                 class="service-photo rounded shadow-sm"
                                                                 onclick="openLightbox('<?php echo htmlspecialchars($photo); ?>')">
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted">No valid photos found for this service.</p>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p class="text-muted">No photos uploaded for this service.</p>
                                    <?php endif; ?>

                                </div>
                                <div class="modal-footer">
                                    <a href="booking.php?id=<?php echo $sitter_id; ?>&service=<?php echo urlencode($service['service_name']); ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-calendar-check me-1"></i> Book This Service
                                    </a>
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No services available.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="section-card">
        <h3 class="section-title mb-4"><i class="fas fa-star"></i> Reviews</h3>
        <?php
            $stmt = $conn->prepare("SELECT r.*, u.name AS reviewer FROM reviews r LEFT JOIN users u ON r.user_id = u.id WHERE r.sitter_id = ? ORDER BY r.created_at DESC");
            $stmt->execute([$sitter_id]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $review): 
                $rating = floatval($review['rating']);
            ?>
                <div class="mb-3 p-3 border rounded bg-light shadow-sm">
                    <div class="d-flex align-items-center mb-2">
                        <strong><?php echo htmlspecialchars($review['reviewer'] ?? 'Anonymous'); ?></strong>
                        <span class="ms-3" style="color:#ffc107;">
                            <?php 
                                for ($i=1; $i<=5; $i++) {
                                    if ($i <= floor($rating)) echo '<i class="fas fa-star"></i>';
                                    elseif ($i - 0.5 == $rating) echo '<i class="fas fa-star-half-alt"></i>';
                                    else echo '<i class="far fa-star"></i>';
                                } 
                            ?>
                        </span>
                        <span class="ms-auto text-muted small"><?php echo htmlspecialchars(date('Y-m-d', strtotime($review['created_at']))); ?></span>
                    </div>
                    <div style="white-space: pre-line;"><?php echo htmlspecialchars($review['comment']); ?></div>
                    <?php if (!empty($review['sitter_reply'])): ?>
                        <div class="mt-2 p-2 bg-white border-start border-3 border-primary rounded" style="font-size:0.95rem;">
                            <strong>Sitter Reply:</strong>
                            <div style="white-space: pre-line;"><?php echo htmlspecialchars($review['sitter_reply']); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">No reviews yet. Be the first to review this sitter!</p>
        <?php endif; ?>
    </div>

</div>

<!-- Lightbox -->
<div id="photoLightbox" class="photo-lightbox" onclick="closeLightbox()">
    <img id="lightboxImage" src="" alt="Preview">
</div>

<script>
    function openLightbox(src) {
        const lb = document.getElementById('photoLightbox');
        const img = document.getElementById('lightboxImage');
        img.src = src;
        lb.style.display = 'flex';
    }
    function closeLightbox() {
        document.getElementById('photoLightbox').style.display = 'none';
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js"></script>
</body>
</html>
