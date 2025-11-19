<?php
session_start();
require_once '../includes/db_connect.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch booking details
$sql = "
    SELECT b.id, b.service_date, b.service_time, b.status, b.created_at,
           b.user_name, b.user_phone, b.user_email, b.user_address,
           b.emergency_name, b.emergency_phone, b.emergency_relation,
           b.pet_note,
           p.name AS pet_name, p.type AS pet_type, p.age AS pet_age, p.breed AS pet_breed, p.photo AS pet_image,
           s.full_name AS sitter_name, s.profile_photo_path AS sitter_photo,s.email AS sitter_email, s.mobile AS sitter_phone,
           s.address AS sitter_address, s.location AS sitter_location, s.experience AS sitter_experience,
           s.bio AS sitter_about,
           COALESCE(GROUP_CONCAT(DISTINCT ss.service_name ORDER BY ss.service_name SEPARATOR ', '), '—') AS service_names,
COALESCE(GROUP_CONCAT(DISTINCT ss.agreement ORDER BY ss.service_name SEPARATOR ' || '), '') AS service_terms,
COALESCE(SUM(ss.price),0) AS subtotal

    FROM bookings b
    LEFT JOIN pets p              ON p.id = b.pet_id
    LEFT JOIN sitters s           ON s.id = b.sitter_id
    LEFT JOIN booking_services bs ON bs.booking_id = b.id
    LEFT JOIN sitter_services ss  ON ss.id = bs.service_id
    WHERE b.id = ? AND b.user_id = ?
    GROUP BY b.id
";

$stmt = $conn->prepare($sql);
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found or access denied.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f9fafb; }
        .card { border-radius: 16px; }
        .btn-back {
            border-radius: 50px;
            padding: 6px 18px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .btn-back:hover { background: #0d6efd; color: #fff; }
        .timeline {
            display: flex;
            justify-content: space-between;
            margin: 20px 0;
            position: relative;
        }
        .timeline::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 10%;
            right: 10%;
            height: 4px;
            background: #dee2e6;
            z-index: 0;
        }
        .timeline-step {
            position: relative;
            text-align: center;
            z-index: 1;
            flex: 1;
        }
        .timeline-step .icon {
            width: 40px; height: 40px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: auto;
            background: #e9ecef;
            font-size: 18px;
            transition: 0.3s ease;
        }
        .timeline-step.active .icon {
            background: #0d6efd; color: #fff;
            transform: scale(1.1);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .timeline-step small { display: block; margin-top: 6px; font-size: 13px; }
    </style>
</head>
<body>
<div class="container py-4">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">
            Booking Details
        </h2>
        <a href="my_bookings.php" class="btn btn-light btn-back">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>

    <!-- Sitter Card -->
    <div class="card shadow-sm mb-4 p-4">
        <div class="d-flex align-items-center">
            <img src="../uploads/sitters/<?php echo htmlspecialchars($booking['sitter_photo']); ?>" 
                 class="rounded-circle me-3" width="80" height="80">
            <div>
                <h5 class="mb-1"><?php echo htmlspecialchars($booking['sitter_name']); ?></h5>
                <?php
                // Fetch average rating for this sitter
                $avg_rating = null;
                $sitter_id = $booking['sitter_name'] ? $booking['sitter_name'] : null;
                if (!empty($booking['sitter_name'])) {
                    $sitter_id_sql = "SELECT id FROM sitters WHERE full_name = ?";
                    $sitter_stmt = $conn->prepare($sitter_id_sql);
                    $sitter_stmt->execute([$booking['sitter_name']]);
                    $sitter_row = $sitter_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($sitter_row) {
                        $sitter_id = $sitter_row['id'];
                    }
                }
                if ($sitter_id) {
                    $rating_sql = "SELECT AVG(rating) as avg_rating FROM reviews WHERE sitter_id = ?";
                    $rating_stmt = $conn->prepare($rating_sql);
                    $rating_stmt->execute([$sitter_id]);
                    $rating_row = $rating_stmt->fetch(PDO::FETCH_ASSOC);
                    $avg_rating = $rating_row && $rating_row['avg_rating'] !== null ? round($rating_row['avg_rating'], 1) : null;
                }
                ?>
                <?php if ($avg_rating): ?>
                    <div class="text-warning">
                        <?php
                        $full_stars = floor($avg_rating);
                        $half_star = ($avg_rating - $full_stars) >= 0.5 ? 1 : 0;
                        $empty_stars = 5 - $full_stars - $half_star;
                        for ($i = 0; $i < $full_stars; $i++) echo '<i class="bi bi-star-fill"></i>';
                        if ($half_star) echo '<i class="bi bi-star-half"></i>';
                        for ($i = 0; $i < $empty_stars; $i++) echo '<i class="bi bi-star"></i>';
                        ?>
                        <span class="ms-2 fw-semibold"><?php echo $avg_rating; ?>/5</span>
                    </div>
                <?php endif; ?>
                <small class="text-muted">Professional Pet Sitter</small>
            </div>
        </div>
    </div>

    <!-- Timeline -->
<div class="timeline" id="timeline" data-status="<?php echo htmlspecialchars($booking['status']); ?>">
    <div class="timeline-step">
        <div class="icon"><i class="bi bi-calendar-event"></i></div>
        <small>Requested</small>
    </div>
    <div class="timeline-step">
        <div class="icon"><i class="bi bi-check2-circle"></i></div>
        <small>Accepted</small>
    </div>
    <div class="timeline-step">
        <div class="icon"><i class="bi bi-hand-thumbs-up"></i></div>
        <small>Completed</small>
    </div>
    <div class="timeline-step">
        <div class="icon"><i class="bi bi-x-circle"></i></div>
        <small>Cancelled</small>
    </div>
</div>

<style>
.timeline::before {
    content: "";
    position: absolute;
    top: 50%;
    left: 10%;
    right: 10%;
    height: 4px;
    background: #dee2e6;
    z-index: 0;
}
.timeline::after {
    content: "";
    position: absolute;
    top: 50%;
    left: 10%;
    height: 4px;
    background: #0d6efd;
    z-index: 1;
    width: 0;
    transition: width 0.5s ease;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const timeline = document.getElementById("timeline");
    const steps = timeline.querySelectorAll(".timeline-step");
    const status = timeline.getAttribute("data-status");

    // Define order mapping
    const statusOrder = ["Pending", "Accepted", "Completed", "Cancelled"];
    const currentIndex = statusOrder.indexOf(status);

    let i = 0;
    function activateStep() {
        if (i <= currentIndex) {
            steps[i].classList.add("active");

            // animate blue line (after)
            let progress = ((i) / (statusOrder.length - 1)) * 100;
            timeline.style.setProperty("--progress", progress + "%");
            
            i++;
            setTimeout(activateStep, 700); // delay for animation
        }
    }

    activateStep();

    // dynamically animate the line
    const style = document.createElement("style");
    style.innerHTML = `
      .timeline::after {
        width: var(--progress, 0%);
      }
    `;
    document.head.appendChild(style);
});
</script>


            <!-- Sitter Contact Info -->

<div class="card shadow-sm p-4 mb-4">
    <h5 class="mb-3">Contact Information</h5>
    <p class="mb-1"><i class="bi bi-envelope-fill me-2"></i> <?php echo htmlspecialchars($booking['sitter_email']); ?></p>
    <p class="mb-1"><i class="bi bi-phone-fill me-2"></i> <?php echo htmlspecialchars($booking['sitter_phone']); ?></p>
    <p class="mb-1"><i class="bi bi-geo-alt-fill me-2"></i> <?php echo htmlspecialchars($booking['sitter_address'] . ', ' . $booking['sitter_location']); ?></p>
    <p class="mb-0"><i class="bi bi-briefcase-fill me-2"></i> Experience: <?php echo htmlspecialchars($booking['sitter_experience']); ?> years</p>
</div>





    <!-- Booking Info -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3">Booking Information</h5>
        <p><b>Services:</b> <?php echo htmlspecialchars($booking['service_names']); ?></p>
        <p><b>Date:</b> <?php echo htmlspecialchars($booking['service_date']); ?></p>
        <p><b>Time:</b> <?php echo htmlspecialchars($booking['service_time']); ?></p>
        <p><b>Status:</b> 
            <span class="badge bg-<?php 
                echo $booking['status']=='Accepted'?'success':
                    ($booking['status']=='Rejected'?'danger':
                    ($booking['status']=='Cancelled'?'danger':'secondary')); ?>">
                <?php echo htmlspecialchars($booking['status']); ?>
            </span>
        </p>
        <p><b>Total Price:</b> ₹<?php echo htmlspecialchars($booking['subtotal']); ?></p>
    </div>


<!-- Service Agreement Terms -->
<?php if (!empty($booking['service_terms'])): ?>
<div class="card shadow-sm p-4 mb-4">
    <h5 class="mb-3">
        <i class="bi bi-file-earmark-text me-2"></i> Service Agreement Terms
    </h5>
    <div class="p-3 bg-light rounded border" style="max-height:200px; overflow-y:auto;">
        <?php 
            $terms = explode(" || ", $booking['service_terms']);
            foreach ($terms as $term): ?>
                <p class="mb-2"><i class="bi bi-check-circle text-primary me-2"></i> 
                    <?php echo nl2br(htmlspecialchars($term)); ?>
                </p>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>



    <!-- Pet Info -->
    <div class="card shadow-sm p-4 mb-4">
        <h5 class="mb-3">Pet Information</h5>
        <div class="d-flex align-items-center">
            <img src="../uploads/pets/<?php echo htmlspecialchars($booking['pet_image']); ?>" 
                 class="rounded me-3" width="80" height="80">
            <div>
                <p class="mb-1"><b>Name:</b> <?php echo htmlspecialchars($booking['pet_name']); ?></p>
                <p class="mb-1"><b>Breed:</b> <?php echo htmlspecialchars($booking['pet_breed']); ?></p>
                <p class="mb-1"><b>Type:</b> <?php echo htmlspecialchars($booking['pet_type']); ?></p>
                <p class="mb-0"><b>Age:</b> <?php echo htmlspecialchars($booking['pet_age']); ?> years</p>
            </div>
        </div>
    </div>

   
        <!-- Actions -->
    <div class="d-flex flex-wrap gap-2">
        <?php if ($booking['status'] == 'Accepted' || $booking['status'] == 'Pending'): ?>
            <a href="cancel_booking.php?id=<?php echo $booking['id']; ?>" 
               class="btn btn-danger">
               <i class="bi bi-x-circle"></i> Cancel Booking
            </a>
        <?php endif; ?>

        <?php if ($booking['status'] == 'Accepted'): ?>
<!-- Floating Chat Bubble -->
<a href="chat.php?id=<?php echo $booking['id']; ?>" class="chat-bubble">
  <i class="bi bi-chat-dots-fill"></i>
</a>
<?php endif; ?>

<style>
.chat-bubble {
  position: fixed;
  bottom: 30px;
  right: 30px;
  background: #16a34a;
  color: #fff;
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 28px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.2);
  text-decoration: none;
  transition: all 0.3s ease;
  z-index: 9999;
}
.chat-bubble:hover {
  background: #15803d;
  transform: scale(1.1);
}
@media (max-width: 768px) {
  .chat-bubble {
    bottom: 20px;
    right: 20px;
    width: 55px;
    height: 55px;
    font-size: 24px;
  }
}
</style>


        <?php if ($booking['status'] == 'Completed'): ?>
            <a href="review.php?id=<?php echo $booking['id']; ?>" class="btn btn-warning">
                <i class="bi bi-star-fill"></i> Leave a Review
            </a>
        <?php endif; ?>

    
    </div>


</div>
</body>
</html>
