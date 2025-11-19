<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// Handle search
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM feedbacks 
          WHERE feedback_text LIKE :search 
          OR sender_type LIKE :search 
          OR type LIKE :search 
          ORDER BY created_at DESC";
$stmt = $conn->prepare($query);
$stmt->execute(['search' => "%$search%"]);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports & Feedbacks – Admin</title>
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
  margin-bottom: 25px;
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
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  width: 100%;
}
table {
  width: 100%;
  border-collapse: collapse;
}
th, td {
  text-align: left;
  padding: 12px 15px;
  border-bottom: 1px solid #eee;
}
th {
  background-color: #ff9f43;
  color: #fff;
  font-weight: 600;
}
td {
  color: #2d3436;
}
.badge {
  padding: 5px 10px;
  color: #fff;
  border-radius: 5px;
  font-size: 13px;
}
.badge-feedback {
  background-color: #1abc9c;
}
.badge-complaint {
  background-color: #e74c3c;
}
.status-pending {
  color: #d35400;
  font-weight: 600;
}
.status-replied {
  color: #27ae60;
  font-weight: 600;
}
.action-btn {
  border: none;
  padding: 6px 12px;
  border-radius: 6px;
  color: #fff;
  cursor: pointer;
  font-size: 13px;
}
.btn-reply {
  background-color: #2980b9;
}
.btn-view {
  background-color: #0ba357ff;
}
.action-btn:hover {
  opacity: 0.9;
}

/* Sidebar */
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
/* Modals */
.modal-overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.5);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.modal {
  background: #fff;
  border-radius: 10px;
  padding: 20px;
  width: 400px;
  box-shadow: 0 5px 20px rgba(0,0,0,0.3);
}
.modal h3 {
  margin-top: 0;
  color: #2c3e50;
}
.modal textarea {
  width: 100%;
  height: 100px;
  border-radius: 6px;
  border: 1px solid #ccc;
  padding: 10px;
  resize: none;
  font-family: 'Quicksand';
}
.modal button {
  margin-top: 10px;
  padding: 8px 14px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
.modal .btn-close {
  float: right;
  background: none;
  color: #999;
  font-size: 18px;
  cursor: pointer;
}
.modal .btn-send {
  background: #27ae60;
  color: #fff;
}
.modal .btn-cancel {
  background: #e74c3c;
  color: #fff;
}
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

<!-- Main Content -->
<div class="main-content">
  <h1>Reports & Feedbacks</h1>

  <div class="search-bar">
    <form method="get" action="">
      <input type="text" name="search" placeholder="Search by text, sender, or type..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit">Search</button>
    </form>
  </div>

  <?php if (count($feedbacks) > 0): ?>
  <div class="table-container">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Sender Type</th>
          <th>Sender ID</th>
          <th>Type</th>
          <th>Feedback</th>
          <th>Status</th>
          <th>Created</th>
          <th>Replied</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($feedbacks as $f): ?>
        <tr>
          <td><?= $f['id'] ?></td>
          <td><?= htmlspecialchars($f['sender_type']) ?></td>
          <td><?= htmlspecialchars($f['sender_id']) ?></td>
          <td><span class="badge <?= $f['type']=='Complaint'?'badge-complaint':'badge-feedback' ?>">
              <?= htmlspecialchars($f['type']) ?></span></td>
          <td><?= nl2br(htmlspecialchars($f['feedback_text'])) ?></td>
          <td class="<?= $f['status']=='Replied'?'status-replied':'status-pending' ?>">
            <?= htmlspecialchars($f['status']) ?>
          </td>
          <td><?= htmlspecialchars($f['created_at']) ?></td>
          <td><?= $f['replied_at'] ? htmlspecialchars($f['replied_at']) : '—' ?></td>
          <td>
            <?php if ($f['status'] == 'Pending'): ?>
              <button class="action-btn btn-reply" 
                onclick="openReplyModal(<?= $f['id'] ?>, `<?= htmlspecialchars($f['feedback_text'], ENT_QUOTES) ?>`)">Reply</button>
            <?php else: ?>
              <button class="action-btn btn-view" 
                onclick="openViewModal(`<?= htmlspecialchars($f['feedback_text'], ENT_QUOTES) ?>`, `<?= htmlspecialchars($f['admin_reply'], ENT_QUOTES) ?>`)">View</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p>No feedbacks found.</p>
  <?php endif; ?>
</div>

<!-- Reply Modal -->
<div class="modal-overlay" id="replyModal">
  <div class="modal">
    <span class="btn-close" onclick="closeModal('replyModal')">&times;</span>
    <h3>Reply to Feedback</h3>
    <form method="post" action="reply_feedback.php">
      <input type="hidden" name="feedback_id" id="feedback_id">
      <p id="feedback_text" style="font-size:15px; color:#555;"></p>
      <textarea name="admin_reply" placeholder="Write your reply..." required></textarea>
      <div style="text-align:right;">
        <button type="button" class="btn-cancel" onclick="closeModal('replyModal')">Cancel</button>
        <button type="submit" class="btn-send">Send</button>
      </div>
    </form>
  </div>
</div>

<!-- View Modal -->
<div class="modal-overlay" id="viewModal">
  <div class="modal">
    <span class="btn-close" onclick="closeModal('viewModal')">&times;</span>
    <h3>View Reply</h3>
    <p><strong>Feedback:</strong></p>
    <p id="view_feedback_text" style="color:#555;"></p>
    <hr>
    <p><strong>Admin Reply:</strong></p>
    <p id="view_admin_reply" style="color:#27ae60; font-weight:500;"></p>
  </div>
</div>

<script>
function openReplyModal(id, text) {
  document.getElementById('feedback_id').value = id;
  document.getElementById('feedback_text').innerText = text;
  document.getElementById('replyModal').style.display = 'flex';
}
function openViewModal(feedback, reply) {
  document.getElementById('view_feedback_text').innerText = feedback;
  document.getElementById('view_admin_reply').innerText = reply;
  document.getElementById('viewModal').style.display = 'flex';
}
function closeModal(id) {
  document.getElementById(id).style.display = 'none';
}
</script>

</body>
</html>
