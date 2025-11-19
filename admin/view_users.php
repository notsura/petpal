<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// Handle search
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM users WHERE name LIKE :search OR email LIKE :search ORDER BY id DESC";
$stmt = $conn->prepare($query);
$stmt->execute(['search' => "%$search%"]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Users – Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body {
    font-family: 'Quicksand', sans-serif;
    background-color: #f7f7f7;
    margin: 0;
    display: flex;
}
.main-content {
    margin-left: 270px;
    padding: 40px;
    flex-grow: 1;
}
h1 {
    color: #2d3436;
    margin-bottom: 20px;
}
.search-bar {
    margin-bottom: 30px;
}
.search-bar input[type="text"] {
    padding: 10px;
    width: 300px;
    border: 1px solid #ccc;
    border-radius: 6px;
}
.search-bar button {
    padding: 10px 15px;
    background-color: #ff9f43;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}
.table-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}
thead {
    background-color: #ff9f43;
    color: #fff;
}
th, td {
    padding: 14px 18px;
    text-align: left;
    border-bottom: 1px solid #ddd;
    font-size: 15px;
}
tbody tr:hover {
    background-color: #f9f9f9;
}
.actions a {
    display: inline-block;
    margin-right: 8px;
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    color: #fff;
}
.delete { background-color: #e74c3c; }
.block { background-color: #d35400; }
.unblock { background-color: #27ae60; }
.view { background-color: #2980b9; }
</style>
</head>

<body>
<!-- Sidebar -->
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
}
.sidebar h2 span { color: #f39c12; }
.sidebar-menu { list-style: none; padding: 0; margin: 0; }
.sidebar-menu li { margin: 10px 0; }
.sidebar-menu a {
  display: block;
  padding: 12px 20px;
  color: #ecf0f1;
  text-decoration: none;
  font-size: 16px;
  transition: all 0.3s ease;
  border-left: 4px solid transparent;
}
.sidebar-menu a i { margin-right: 10px; }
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
</style>

<div class="main-content">
  <h1>Registered Users</h1>

  <div class="search-bar">
      <form method="get" action="">
          <input type="text" name="search" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>">
          <button type="submit">Search</button>
      </form>
  </div>

  <?php if (count($users) > 0): ?>
  <div class="table-container">
      <table>
          <thead>
              <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Status</th>
                  <th>Registered On</th>
                  <th style="text-align:right;">Actions</th>
              </tr>
          </thead>
          <tbody>
          <?php foreach ($users as $user): ?>
              <tr>
                  <td><?= $user['id'] ?></td>
                  <td><?= htmlspecialchars($user['name']) ?></td>
                  <td><?= htmlspecialchars($user['email']) ?></td>
                  <td><?= htmlspecialchars(ucfirst($user['status'])) ?></td>
                  <td><?= $user['created_at'] ?? '—' ?></td>
                  <td style="text-align:right;">
                      <div class="actions">
                          <a href="delete_user.php?id=<?= $user['id'] ?>" class="delete" onclick="return confirm('Delete this user?')">Delete</a>
                          <?php if ($user['status'] == 'blocked'): ?>
                              <a href="unblock_user.php?id=<?= $user['id'] ?>" class="unblock">Unblock</a>
                          <?php else: ?>
                              <a href="block_user.php?id=<?= $user['id'] ?>" class="block">Block</a>
                          <?php endif; ?>
                      </div>
                  </td>
              </tr>
          <?php endforeach; ?>
          </tbody>
      </table>
  </div>
  <?php else: ?>
      <p>No users found.</p>
  <?php endif; ?>
</div>
</body>
</html>
