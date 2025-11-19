<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// Handle search by user name, email, or sitter name
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Base query
$query = "SELECT b.*, s.full_name AS sitter_name, s.email AS sitter_email, s.mobile AS sitter_phone
          FROM bookings b
          LEFT JOIN sitters s ON b.sitter_id = s.id
          WHERE (b.user_name LIKE :search OR b.user_email LIKE :search OR s.full_name LIKE :search)";

// Add status filter if selected
if ($status_filter && in_array($status_filter, ['Pending','Accepted','Rejected','Cancelled'])) {
    $query .= " AND b.status = :status";
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($query);

$params = ['search' => "%$search%"];
if ($status_filter && in_array($status_filter, ['Pending','Accepted','Rejected','Cancelled'])) {
    $params['status'] = $status_filter;
}

$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Bookings – Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: 'Quicksand', sans-serif; background-color: #f7f7f7; margin:0; display:flex; }
        .main-content { margin-left:270px; padding:40px; flex-grow:1; }
        h1 { color:#2d3436; margin-bottom:20px; }
        .search-bar { margin-bottom:30px; }
        .search-bar input[type="text"] { padding:10px; width:300px; border:1px solid #ccc; border-radius:6px; }
        .search-bar button { padding:10px 15px; background-color:#ff9f43; color:#fff; border:none; border-radius:6px; cursor:pointer; }
        .booking-cards { display:grid; grid-template-columns:repeat(auto-fill, minmax(350px, 1fr)); gap:20px; }
        .card { background:#fff; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); padding:20px; transition:transform 0.2s; }
        .card:hover { transform:translateY(-5px); }
        .card h2 { margin:0 0 10px; font-size:18px; color:#2d3436; }
        .card p { margin:5px 0; color:#555; font-size:14px; }
        .card p i { margin-right:8px; color:#ff9f43; }
    </style>
</head>
<body>

<!-- sidebar -->
    <!-- sidebar.php -->
<div class="sidebar">
  <h2>PawPal <span>Admin</span></h2>
  <ul class="sidebar-menu">
    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="approve_sitters.php"><i class="fas fa-user-check"></i> Approve Sitters</a></li>
    <li><a href="view_users.php"><i class="fas fa-users"></i> View Users</a></li>
    <li><a href="view_sitters.php"><i class="fas fa-user-friends"></i> View Sitters</a></li>
    <li><a href="view_bookings.php"><i class="fas fa-calendar-check"></i> View Bookings</a></li>
    <li><a href="view_reports.php"><i class="fas fa-comments"></i> Reports & Feedbacks</a></li>
    <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</div>

<!-- CSS -->
<style>
.sidebar {
  width: 250px;
  height: 100vh;
  background: #2c3e50;
  padding: 20px 0;
  position: fixed;
  top: 0;
  left: 0;
  color: #ecf0f1;
  box-shadow: 2px 0 8px rgba(0,0,0,0.1);
}

.sidebar h2 {
  text-align: center;
  margin-bottom: 30px;
  font-size: 22px;
  font-weight: bold;
  color: #ecf0f1;
}

.sidebar h2 span {
  color: #f39c12;
}

.sidebar-menu {
  list-style: none;
  padding: 0;
  margin: 0;
}

.sidebar-menu li {
  margin: 10px 0;
}

.sidebar-menu a {
  display: block;
  padding: 12px 20px;
  color: #ecf0f1;
  text-decoration: none;
  font-size: 16px;
  transition: all 0.3s ease;
  border-left: 4px solid transparent;
}

.sidebar-menu a i {
  margin-right: 10px;
}

.sidebar-menu a:hover {
  background: #34495e;
  border-left: 4px solid #f39c12;
}

.sidebar-menu a.active {
  background: #031c17ff;
  border-left: 4px solid #f39c12;
}

.sidebar-menu a.logout {
  color: #e74c3c;
}

.sidebar-menu a.logout:hover {
  background: #c0392b;
  border-left: 4px solid #e74c3c;
}
.btn { padding: 8px 16px; margin-right: 8px; border:none; border-radius:6px; color:white; text-decoration:none; font-size:14px; }
.btn-blue { background-color:#0984e3; }
.btn-green { background-color:#00b894; }
.btn-red { background-color:#d63031; }
.btn-gray { background-color:#7f8c8d; }
.btn-secondary { background-color:#555; }

</style>

<!-- FontAwesome (add in <head> if not already included) 
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> -->



<div class="main-content">
    <h1>All Bookings</h1>

    <div class="search-bar">
        <form method="get" action="">
            <input type="text" name="search" placeholder="Search by user, email, or sitter..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fa fa-search"></i> Search</button>
        </form>
    </div>



<!-- Inside main-content div, above bookings cards -->
<div class="filter-buttons" style="margin-bottom:20px;">
    <a href="view_bookings.php" class="btn btn-secondary">All</a>
    <a href="view_bookings.php?status=Pending" class="btn btn-blue">Pending</a>
    <a href="view_bookings.php?status=Accepted" class="btn btn-green">Accepted</a>
    <a href="view_bookings.php?status=Rejected" class="btn btn-red">Rejected</a>
    <a href="view_bookings.php?status=Cancelled" class="btn btn-gray">Cancelled</a>
</div>

<!-- Booking cards rendering stays the same -->


    <?php if ($bookings): ?>
    <div class="booking-cards">
        <?php foreach ($bookings as $b): ?>
        <div class="card">
            <h2><i class="fa fa-user"></i> <?= htmlspecialchars($b['user_name']) ?></h2>
            <p><i class="fa fa-envelope"></i> <?= htmlspecialchars($b['user_email']) ?></p>
            <p><i class="fa fa-phone"></i> <?= htmlspecialchars($b['user_phone'] ?? 'N/A') ?></p>
            <p><i class="fa fa-map-marker-alt"></i> <?= htmlspecialchars($b['user_address'] ?? 'N/A') ?></p>
            <hr>
            <h3>Sitter Details</h3>
            <p>Name: <?= htmlspecialchars($b['sitter_name'] ?? 'N/A') ?></p>
            <p>Email: <?= htmlspecialchars($b['sitter_email'] ?? 'N/A') ?></p>
            <p>Phone: <?= htmlspecialchars($b['sitter_phone'] ?? 'N/A') ?></p>
            <hr>
            <p><i class="fa fa-calendar"></i> Date: <?= $b['service_date'] ?></p>
            <p><i class="fa fa-clock"></i> Time: <?= htmlspecialchars($b['service_time'] ?? '—') ?></p>
            <p>Status: <?= $b['status'] ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <p>No bookings found.</p>
    <?php endif; ?>
</div>
</body>
</html>
