<?php
session_start();
require_once '../includes/db_connect.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch bookings
$sql = "
    SELECT b.id, b.service_date, b.service_time, b.status, b.created_at,
           COALESCE(SUM(ss.price),0) AS subtotal,
           s.full_name AS sitter_name, s.profile_photo_path AS sitter_photo,
           p.name AS pet_name,
           GROUP_CONCAT(DISTINCT ss.service_name SEPARATOR ', ') AS service_names
    FROM bookings b
    LEFT JOIN pets p              ON p.id = b.pet_id
    LEFT JOIN sitters s           ON s.id = b.sitter_id
    LEFT JOIN booking_services bs ON bs.booking_id = b.id
    LEFT JOIN sitter_services ss  ON ss.id = bs.service_id
    WHERE b.user_id = ?
    GROUP BY b.id
    ORDER BY b.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary counts
$totalBookings = count($bookings);
$active = count(array_filter($bookings, fn($b) => $b['status'] == 'Accepted' || $b['status'] == 'Pending'));
$completed = count(array_filter($bookings, fn($b) => $b['status'] == 'Completed'));
$cancelled = count(array_filter($bookings, fn($b) => $b['status'] == 'Cancelled'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Bookings</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background: #f9fafc; }
    .summary-card { border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #fff; }
    .booking-card { border-radius: 15px; box-shadow: 0 2px 12px rgba(0,0,0,0.08); background: #fff; transition: transform 0.2s; }
    .booking-card:hover { transform: translateY(-4px); }
    .status-badge { font-size: 0.9rem; padding: 6px 12px; border-radius: 20px; display: inline-flex; align-items: center; gap: 6px; }
    .status-upcoming { background: #e3f2fd; color: #0d6efd; }
    .status-completed { background: #e8f5e9; color: #28a745; }
    .status-cancelled { background: #fdecea; color: #dc3545; }
    .filter-bar { margin-bottom: 20px; }
    .filter-bar .btn { border-radius: 20px; }
    .action-btn { border-radius: 10px; }
  </style>
</head>
<body>
<div class="container py-4">

  <!-- Header -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">My Bookings</h2>
    <a href="index.php" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Back
    </a>
  </div>

  <!-- Summary -->
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="summary-card text-center"><h5>Total</h5><h3><?= $totalBookings ?></h3></div></div>
    <div class="col-md-3"><div class="summary-card text-center"><h5>Active</h5><h3><?= $active ?></h3></div></div>
    <div class="col-md-3"><div class="summary-card text-center"><h5>Completed</h5><h3><?= $completed ?></h3></div></div>
    <div class="col-md-3"><div class="summary-card text-center"><h5>Cancelled</h5><h3><?= $cancelled ?></h3></div></div>
  </div>

  <!-- Filters -->
  <div class="d-flex justify-content-between filter-bar">
    <div class="btn-group" role="group">
      <button class="btn btn-outline-primary active filter-btn" data-filter="all">All</button>
      <button class="btn btn-outline-primary filter-btn" data-filter="upcoming">Active</button>
      <button class="btn btn-outline-primary filter-btn" data-filter="completed">Completed</button>
      <button class="btn btn-outline-primary filter-btn" data-filter="cancelled">Cancelled</button>
    </div>
    <div>
      <input type="text" id="searchBox" class="form-control" placeholder="Search bookings...">
    </div>
  </div>

  <!-- Booking Cards -->
  <div class="row g-4" id="bookingsContainer">
    <?php if ($bookings): ?>
      <?php foreach ($bookings as $booking): ?>
        <?php 
          $statusClass = $booking['status'] == 'Completed' ? 'completed' : ($booking['status'] == 'Cancelled' ? 'cancelled' : 'upcoming');
          $statusBadgeClass = $statusClass == 'completed' ? 'status-completed' : ($statusClass == 'cancelled' ? 'status-cancelled' : 'status-upcoming');
          $statusIcon = $statusClass == 'completed' ? 'bi-check-circle-fill' : ($statusClass == 'cancelled' ? 'bi-x-circle-fill' : 'bi-hourglass-split');
        ?>
        <div class="col-md-4 booking-card-wrapper" data-status="<?= $statusClass ?>">
          <div class="booking-card p-4 h-100">
            <div class="d-flex align-items-center mb-3">
              <img src="../uploads/sitters/<?= htmlspecialchars($booking['sitter_photo'] ?: 'default.png') ?>" 
                   class="rounded-circle me-3" width="60" height="60" style="object-fit:cover;">
              <div>
                <h5 class="mb-0"><?= htmlspecialchars($booking['sitter_name']) ?></h5>
                <small class="text-muted"><?= htmlspecialchars($booking['pet_name']) ?> • <?= htmlspecialchars($booking['service_names'] ?? 'Service Deleted') ?>
                </small>
              </div>
            </div>
            <div class="mb-2">
              <i class="bi bi-calendar-event"></i> <?= htmlspecialchars($booking['service_date']) ?> 
              at <?= htmlspecialchars($booking['service_time']) ?>
            </div>
            <div class="mb-2">
              <i class="bi bi-currency-rupee"></i> <?= htmlspecialchars($booking['subtotal']) ?>
            </div>
            <div class="mb-3">
              <span class="status-badge <?= $statusBadgeClass ?>"><i class="bi <?= $statusIcon ?>"></i> <?= htmlspecialchars($booking['status']) ?></span>
            </div>
            <div class="d-flex gap-2">
              <a href="booking_details.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-primary action-btn"><i class="bi bi-eye"></i> View</a>
              <?php if ($booking['status'] == 'Accepted' || $booking['status'] == 'Pending'): ?>
                <a href="cancel_booking.php?id=<?= $booking['id'] ?>" 
                   class="btn btn-sm btn-danger action-btn">
                   <i class="bi bi-x-circle"></i> Cancel</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12 text-center text-muted">No bookings found.</div>
    <?php endif; ?>
  </div>
</div>

<script>
  // Filter functionality
  const filterBtns = document.querySelectorAll('.filter-btn');
  const bookingCards = document.querySelectorAll('.booking-card-wrapper');
  const searchBox = document.getElementById('searchBox');

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const filter = btn.dataset.filter;

      bookingCards.forEach(card => {
        const status = card.dataset.status;
        if (filter === 'all' || status === filter) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });
    });
  });

  // Search functionality
  searchBox.addEventListener('keyup', () => {
    const term = searchBox.value.toLowerCase();
    bookingCards.forEach(card => {
      const text = card.innerText.toLowerCase();
      card.style.display = text.includes(term) ? 'block' : 'none';
    });
  });
</script>
</body>
</html>
