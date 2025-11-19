<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}
require_once '../includes/db_connect.php';

// Counts
$userCount = $conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
$sitterApproved = $conn->query("SELECT COUNT(*) FROM sitters WHERE status='approved'")->fetchColumn();
$sitterPending = $conn->query("SELECT COUNT(*) FROM sitters WHERE status='pending'")->fetchColumn();

$activeBookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE status='active'")->fetchColumn();
$completedBookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE status='completed'")->fetchColumn();
$cancelledBookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE status='cancelled'")->fetchColumn();

$feedbackNotReplied = $conn->query("SELECT COUNT(*) FROM feedbacks WHERE admin_reply IS NULL OR admin_reply=''")->fetchColumn();

// Recent activities
$recentPendingSitters = $conn->query("SELECT full_name, email, created_at FROM sitters WHERE status='pending' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recentApprovedSitters = $conn->query("SELECT full_name, email, updated_at FROM sitters WHERE status='approved' ORDER BY updated_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

$recentNotRepliedFeedbacks = $conn->query("SELECT sender_type, feedback_text, created_at FROM feedbacks WHERE admin_reply IS NULL OR admin_reply='' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recentRepliedFeedbacks = $conn->query("SELECT sender_type, feedback_text, created_at FROM feedbacks WHERE admin_reply IS NOT NULL AND admin_reply!='' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PawPal Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
  font-family: 'Quicksand', sans-serif;
  background-color: #f7f7f7;
  margin: 0;
  display: flex;
}
.sidebar {
  width: 250px;
  height: 100vh;
  background: #2c3e50;
  padding: 20px 0;
  position: fixed;
  top: 0; left: 0;
  color: #ecf0f1;
  box-shadow: 2px 0 8px rgba(0,0,0,0.1);
}
.sidebar h2 {
  text-align: center;
  margin-bottom: 30px;
  font-size: 22px;
  font-weight: bold;
}
.sidebar h2 span { color: #f39c12; }
.sidebar-menu { list-style: none; padding: 0; margin: 0; }
.sidebar-menu li { margin: 10px 0; }
.sidebar-menu a {
  display: block; padding: 12px 20px;
  color: #ecf0f1; text-decoration: none;
  transition: all 0.3s ease;
  border-left: 4px solid transparent;
}
.sidebar-menu a i { margin-right: 10px; }
.sidebar-menu a:hover {
  background: #34495e;
  border-left: 4px solid #f39c12;
}
.sidebar-menu a.logout { color: #e74c3c; }
.sidebar-menu a.logout:hover {
  background: #c0392b;
  border-left: 4px solid #e74c3c;
}
.main-content {
  margin-left: 270px;
  padding: 40px;
  flex-grow: 1;
}
h1 {
  color: #2d3436;
  margin-bottom: 30px;
}
.dashboard-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
  gap: 25px;
}
.card {
  background-color: #fff;
  padding: 25px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  text-decoration: none;
  color: inherit;
}
.card:hover {
  transform: translateY(-4px);
  box-shadow: 0 6px 15px rgba(0,0,0,0.12);
}
.card i {
  font-size: 32px;
  margin-bottom: 10px;
}
.card h3 {
  font-size: 17px;
  margin: 8px 0;
  color: #2d3436;
}
.card p {
  font-size: 22px;
  font-weight: bold;
  color: #0984e3;
}
.activity-section {
  margin-top: 50px;
}
.activity-section h2 {
  font-size: 22px;
  color: #2c3e50;
  margin-bottom: 15px;
}
.activity-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
  gap: 25px;
}
.activity-card {
  background: #fff;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}
.activity-card h3 {
  margin-bottom: 15px;
  font-size: 18px;
  color: #0984e3;
}
table {
  width: 100%;
  border-collapse: collapse;
}
th, td {
  padding: 10px;
  border-bottom: 1px solid #eee;
  text-align: left;
}
th {
  color: #555;
  font-weight: 600;
}
td {
  color: #333;
  font-size: 15px;
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">
  <h2>PawPal <span>Admin</span></h2>
  <ul class="sidebar-menu">
    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="approve_sitters.php"><i class="fas fa-user-check"></i> Approve Sitters</a></li>
    <li><a href="view_users.php"><i class="fas fa-users"></i> View Users</a></li>
    <li><a href="view_sitters.php"><i class="fas fa-user-friends"></i> View Sitters</a></li>
    <li><a href="view_bookings.php"><i class="fas fa-calendar-check"></i> View Bookings</a></li>
    <li><a href="view_feedbacks.php"><i class="fas fa-comments"></i> Reports & Feedbacks</a></li>
    <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
  </ul>
</div>

<!-- Main Dashboard -->
<div class="main-content">
  <h1>Welcome, Admin 👋</h1>

  <div class="dashboard-cards">
    <a href="view_users.php" class="card">
      <i class="fas fa-users" style="color:#0984e3;"></i>
      <h3>Total Users</h3>
      <p><?= $userCount ?></p>
    </a>
    <a href="view_sitters.php" class="card">
      <i class="fas fa-user-check" style="color:#00b894;"></i>
      <h3>Approved Sitters</h3>
      <p><?= $sitterApproved ?></p>
    </a>
    <a href="approve_sitters.php" class="card">
      <i class="fas fa-user-clock" style="color:#fdcb6e;"></i>
      <h3>Pending Sitters</h3>
      <p><?= $sitterPending ?></p>
    </a>
    <a href="view_bookings.php" class="card">
      <i class="fas fa-calendar-check" style="color:#6c5ce7;"></i>
      <h3>Active Bookings</h3>
      <p><?= $activeBookings ?></p>
    </a>
    <a href="view_bookings.php" class="card">
      <i class="fas fa-check-circle" style="color:#00cec9;"></i>
      <h3>Completed Bookings</h3>
      <p><?= $completedBookings ?></p>
    </a>
    <a href="view_bookings.php" class="card">
      <i class="fas fa-times-circle" style="color:#d63031;"></i>
      <h3>Cancelled Bookings</h3>
      <p><?= $cancelledBookings ?></p>
    </a>
    <a href="view_reports.php" class="card">
      <i class="fas fa-comment-dots" style="color:#e17055;"></i>
      <h3>Feedbacks (Not Replied)</h3>
      <p><?= $feedbackNotReplied ?></p>
    </a>
  </div>

  <!-- Recent Activities -->
  <div class="activity-section">
    <h2>Recent Activities</h2>
    <div class="activity-grid">

      <div class="activity-card">
        <h3 style="color:#fdcb6e;"><i class="fas fa-user-clock"></i> Newly Pending Sitters</h3>
        <table>
          <tr><th>Name</th><th>Email</th><th>Requested</th></tr>
          <?php foreach ($recentPendingSitters as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['full_name']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td><?= htmlspecialchars($s['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>

     <!-- <div class="activity-card">
        <h3 style="color:#00b894;"><i class="fas fa-user-check"></i> Recently Approved Sitters</h3>
        <table>
          <tr><th>Name</th><th>Email</th><th>Approved On</th></tr>
          <?php foreach ($recentApprovedSitters as $s): ?>
          <tr>
            <td><?= htmlspecialchars($s['full_name']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td><?= htmlspecialchars($s['updated_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div> -->

      <div class="activity-card">
        <h3 style="color:#e17055;"><i class="fas fa-comment-dots"></i> Latest Not Replied Feedbacks</h3>
        <table>
          <tr><th>Sender</th><th>Feedback</th><th>Date</th></tr>
          <?php foreach ($recentNotRepliedFeedbacks as $f): ?>
          <tr>
            <td><?= htmlspecialchars($f['sender_type']) ?></td>
            <td><?= htmlspecialchars(mb_strimwidth($f['feedback_text'],0,40,'...')) ?></td>
            <td><?= htmlspecialchars($f['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>

     <!-- <div class="activity-card">
        <h3 style="color:#6c5ce7;"><i class="fas fa-reply"></i> Latest Replied Feedbacks</h3>
        <table>
          <tr><th>Sender</th><th>Feedback</th><th>Date</th></tr>
          <?php foreach ($recentRepliedFeedbacks as $f): ?>
          <tr>
            <td><?= htmlspecialchars($f['sender_type']) ?></td>
            <td><?= htmlspecialchars(mb_strimwidth($f['feedback_text'],0,40,'...')) ?></td>
            <td><?= htmlspecialchars($f['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div> -->

    </div>
  </div>
</div>

</body>
</html>
