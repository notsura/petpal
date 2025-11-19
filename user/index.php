<?php
session_start();
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}
require_once '../includes/db_connect.php';

// Fetch user details
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch upcoming booking
$bookingStmt = $conn->prepare("
    SELECT b.id, b.service_date, b.service_time, s.full_name AS sitter_name
    FROM bookings b
    JOIN sitters s ON b.sitter_id = s.id
    WHERE b.user_id = ? AND b.service_date >= CURDATE()
    ORDER BY b.service_date ASC LIMIT 1
");
$bookingStmt->execute([$_SESSION['user_id']]);
$upcomingBooking = $bookingStmt->fetch(PDO::FETCH_ASSOC);

// Fetch unread notification count
$notifyStmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notifyStmt->execute([$_SESSION['user_id']]);
$unreadCount = $notifyStmt->fetchColumn();



?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Dashboard - PawPal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* --- Base styling (kept your background color) --- */
    body {
      background: linear-gradient(135deg, #fdfbfb, #ebedee);
      font-family: 'Inter', 'Segoe UI', sans-serif;
      min-height: 100vh;
    }

    /* Navbar styling */
    .navbar {
      background: rgba(255,255,255,0.85);
      backdrop-filter: blur(10px);
      box-shadow: 0 2px 20px rgba(0,0,0,0.05);
    }
    .navbar-brand {
      font-weight: 700;
      color: #2575fc !important;
      font-size: 1.6rem;
      letter-spacing: -0.5px;
    }

    .nav-link {
      color: #333 !important;
      margin: 0 10px;
      font-weight: 500;
      transition: color 0.3s ease;
    }
    .nav-link:hover {
      color: #2575fc !important;
    }

    /* --- Dashboard Header Section --- */
    .dashboard-header {
      margin-top: 40px;
      text-align: center;
      background: rgba(255, 255, 255, 0.6);
      backdrop-filter: blur(8px);
      padding: 40px 20px;
      border-radius: 20px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.08);
      animation: fadeInDown 0.8s ease;
    }
    .dashboard-header h2 {
      font-weight: 800;
      color: #222;
    }
    .dashboard-header p {
      color: #555;
      font-size: 1rem;
      margin-top: 8px;
    }

    /* --- User Info / Profile Section --- */
    .user-info {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      margin-top: 10px;
      margin-right: 20px;
    }
    .user-info img {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      object-fit: cover;
      margin-right: 10px;
      box-shadow: 0 0 8px rgba(0,0,0,0.1);
    }
    .user-info span {
      font-weight: 600;
      color: #333;
    }

    /* --- Card Redesign --- */
    .card {
      border: none;
      border-radius: 18px;
      padding: 30px 20px;
      text-align: center;
      background: rgba(255,255,255,0.7);
      backdrop-filter: blur(12px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      height: 100%;
    }
    .card:hover {
      transform: translateY(-6px);
      box-shadow: 0 12px 35px rgba(0,0,0,0.15);
    }

    /* Gradient icon circles */
    .icon-circle {
      width: 70px;
      height: 70px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 15px;
      font-size: 30px;
      color: white;
      transition: transform 0.3s;
    }
    .card:hover .icon-circle {
      transform: scale(1.1);
    }

    .icon-add { background: linear-gradient(135deg, #6a11cb, #2575fc); }
    .icon-pets { background: linear-gradient(135deg, #ff6a00, #ee0979); }
    .icon-sitters { background: linear-gradient(135deg, #00c9ff, #92fe9d); }
    .icon-booking { background: linear-gradient(135deg, #ff416c, #ff4b2b); }
    .icon-history { background: linear-gradient(135deg, #17ba4aff, #0e391cff); }

    .card h5 {
      font-weight: 700;
      font-size: 1.1rem;
      color: #222;
    }
    .card p {
      font-size: 0.9rem;
      color: #555;
      margin-top: 8px;
    }

    /* --- Booking Card Enhancements --- */
    .booking-card {
      position: relative;
      overflow: hidden;
    }
    
    .booking-preview {
      font-size: 0.9rem;
      color: #444;
      margin-top: 10px;
    }
    .view-all {
      display: inline-block;
      margin-top: 8px;
      font-size: 0.85rem;
      text-decoration: underline;
      color: #2575fc;
    }

    @keyframes fadeInDown {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
      .dashboard-header h2 {
        font-size: 1.6rem;
      }
      .card {
        padding: 25px 15px;
      }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand" href="index.php">PawPal</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="messages.php">Messages</a></li>
        <li class="nav-item position-relative">
  <a class="nav-link" href="notifications.php" style="position: relative;">
    Notifications
    <?php if ($unreadCount > 0): ?>
      <span class="badge bg-danger rounded-pill" style="position:absolute; top:-5px; right:-10px; font-size:10px;">
        <?= $unreadCount ?>
      </span>
    <?php endif; ?>
  </a>
</li>


        <!-- Elegant Profile Dropdown -->
<li class="nav-item dropdown position-relative">
  <?php 
    $name = htmlspecialchars($user['name']);
    $initials = strtoupper(substr($name, 0, 2)); // first two letters

    function stringToColor($str) {
        $code = substr(md5($str), 0, 6);
        return "#$code";
    }
    $avatarColor = stringToColor($name);
  ?>
  <a class="nav-link d-flex align-items-center" href="#" id="profileDropdown">
    <div class="avatar-circle" style="background:<?= $avatarColor ?>;">
      <?= $initials ?>
    </div>
    <span class="ms-2"><?= $name ?></span>
  </a>
  <ul class="dropdown-menu dropdown-menu-end shadow-elegant">

    <li><a class="dropdown-item" href="profile.php">View Profile</a></li>  

    <li><a class="dropdown-item" href="feedback_submit.php">Feedback</a></li>

    <li><a class="dropdown-item" href="my_reviews.php">My Reviews</a></li>
    
    <li><hr class="dropdown-divider"></li>
    <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
  </ul>
</li>
      </ul>
    </div>
  </div>
</nav>

<style>
/* Avatar Circle */
/* --- Avatar Circle --- */
.avatar-circle {
    width:40px;
    height:40px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:700;
    font-size:14px;
    color:white;
    box-shadow:0 3px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.avatar-circle:hover {
    transform: scale(1.1);
    box-shadow:0 6px 15px rgba(0,0,0,0.15);
}

/* --- Dropdown styling --- */
.navbar .dropdown-menu {
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: all 0.3s ease;
    border-radius: 12px;
    padding: 10px 0;
    min-width: 180px;
    background: #f9fafc; /* light background */
    border: none;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

/* Show dropdown on hover */
.nav-item.dropdown:hover .dropdown-menu {
    display: block;
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

/* --- Dropdown items --- */
.dropdown-menu li a.dropdown-item {
    padding: 10px 20px;
    font-size: 14px;
    transition: background 0.2s ease, color 0.2s ease;
    border-radius: 8px;
    color: #374151; /* soft dark text */
}

.dropdown-menu li a.dropdown-item:hover {
    background: #e0f2fe; /* light blue pastel */
    color: #1e3a8a; /* slightly darker text */
}

/* Logout hover */
.dropdown-menu li a.text-danger:hover {
    background: #fee2e2; /* light red pastel */
    color: #b91c1c;
}

/* Remove default arrow */
.navbar .dropdown-toggle::after {
    display: none;
}
.carousel-caption h2 {
  text-shadow:0 0 12px rgba(0,0,0,0.55);
}
.carousel-caption p {
  text-shadow:0 0 8px rgba(0,0,0,0.45);
  font-size:1rem;
}

</style>


<!-- Dashboard Header -->
<div class="container mt-4 mb-5">


  <div id="heroCarousel" class="carousel slide mb-5" data-bs-ride="carousel" data-bs-interval="2800">
  <div class="carousel-inner rounded-4 shadow-lg">

    <div class="carousel-item active position-relative">
      <img src="../assets/slide5.jpg" class="d-block w-100" style="height:380px; object-fit:cover;">
      <div class="carousel-caption d-none d-md-block">
        <h2 class="fw-bold">Trust. Care. Comfort.</h2>
        <p>Your pet deserves the best hands.</p>
      </div>
    </div>

    <div class="carousel-item position-relative">
      <img src="../assets/slide4.jpg" class="d-block w-100" style="height:380px; object-fit:cover;">
      <div class="carousel-caption d-none d-md-block">
        <h2 class="fw-bold">Book Sitters Any Time</h2>
        <p>Reliable certified pet sitters near you.</p>
      </div>
    </div>

    <div class="carousel-item position-relative">
      <img src="../assets/slide2.jpg" class="d-block w-100" style="height:380px; object-fit:cover;">
      <div class="carousel-caption d-none d-md-block">
        <h2 class="fw-bold">Happiness Begins Here</h2>
        <p>Because they are family.</p>
      </div>
    </div>

    <div class="carousel-item position-relative">
      <img src="../assets/slide7.jpg" class="d-block w-100" style="height:380px; object-fit:cover;">
      <div class="carousel-caption d-none d-md-block">
        <h2 class="fw-bold">Your Pet's Second Home</h2>
        <p>Safe, loving, and fun environment.</p>
      </div>
    </div>

    <div class="carousel-item position-relative">
      <img src="../assets/slide9.jpg" class="d-block w-100" style="height:380px; object-fit:cover;">
      <div class="carousel-caption d-none d-md-block">
        <h2 class="fw-bold">Because They Deserve the Best</h2>
        <p>Compassionate care when you're away.</p>
      </div>
    </div>

  </div>
</div>


  <!-- Quick Actions -->
  <div class="row mt-5 g-4">

   <!-- Find Sitters -->
    <div class="col-md-3 col-sm-6">
      <a href="find_sitters.php" class="text-decoration-none">
        <div class="card">
          <div class="icon-circle icon-sitters"><i class="bi bi-search-heart-fill"></i></div>
          <h5>Find Sitters</h5>
          <p>Explore trusted local pet sitters.</p>
        </div>
      </a>
    </div>

    <!-- Upcoming Booking -->
    <div class="col-md-3 col-sm-6">
      <div class="card booking-card">
        <div class="icon-circle icon-booking"><i class="bi bi-calendar-event-fill"></i></div>
        <h5>Upcoming Booking</h5>
        <div class="booking-preview">
          <?php if ($upcomingBooking): ?>
            <p>
              With <strong><?= htmlspecialchars($upcomingBooking['sitter_name']); ?></strong><br>
              On <?= htmlspecialchars($upcomingBooking['service_date']); ?> at <?= htmlspecialchars($upcomingBooking['service_time']); ?>
            </p>
            <a href="my_bookings.php" class="btn btn-sm btn-primary mt-2">View Details</a><br>
            
          <?php else: ?>
            <p>No upcoming bookings</p>
            <a href="find_sitters.php" class="btn btn-sm btn-outline-primary">Book Now</a>
          <?php endif; ?>
        </div>
      </div>
    </div>


    <!-- My Pets -->
    <div class="col-md-3 col-sm-6">
      <a href="my_pets.php" class="text-decoration-none">
        <div class="card">
          <div class="icon-circle icon-pets"><i class="bi bi-collection-fill"></i></div>
          <h5>My Pets</h5>
          <p>Manage your pets anytime.</p>
        </div>
      </a>
    </div>

    <!-- Booking history -->

    <div class="col-md-3 col-sm-6">
      <a href="my_bookings.php" class="text-decoration-none">
        <div class="card">
          <div class="icon-circle icon-history"><i class="bi bi-clock-history"></i></div>
          <h5>Booking History</h5>
          <p>View your past bookings.</p>
        </div>
      </a>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
