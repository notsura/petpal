<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// search
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM sitters 
          WHERE full_name LIKE :search OR email LIKE :search OR mobile LIKE :search 
          ORDER BY id DESC";
$stmt = $conn->prepare($query);
$stmt->execute(['search' => "%$search%"]);
$sitters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Sitters – Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body{font-family:'Quicksand',sans-serif;background:#f7f7f7;margin:0;display:flex;}
.main-content{margin-left:270px;padding:40px;flex-grow:1;}
h1{color:#2d3436;margin-bottom:20px;}
.search-bar{margin-bottom:30px;}
.search-bar input{padding:10px;width:300px;border:1px solid #ccc;border-radius:6px;}
.search-bar button{padding:10px 15px;background:#ff9f43;color:#fff;border:none;border-radius:6px;cursor:pointer;}
.table-container{background:#fff;border-radius:12px;box-shadow:0 4px 10px rgba(0,0,0,0.1);overflow:auto;}
table{width:100%;border-collapse:collapse;min-width:900px;}
thead{background:#ff9f43;color:#fff;}
th,td{padding:14px 18px;text-align:left;border-bottom:1px solid #ddd;font-size:15px;}
tbody tr:hover{background:#f9f9f9;}
.status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            text-transform: capitalize;
        }
        .status.approved { background-color: #2ecc71; color: white; }
        .status.rejected { background-color: #e74c3c; color: white; }
        .status.pending { background-color: #f1c40f; color: white; }
        .status.blocked { background-color: #555; color: white; }
.actions a{display:inline-block;margin-right:8px;text-decoration:none;padding:6px 12px;border-radius:6px;font-size:13px;color:#fff;}
.view{background:#2980b9;}
.block{background:#d35400;}
.unblock{background:#27ae60;}
.delete{background:#e74c3c;}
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
<h1>Registered Sitters</h1>

<div class="search-bar">
<form method="get" action="">
    <input type="text" name="search" placeholder="Search name email mobile..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">Search</button>
</form>
</div>

<?php if(count($sitters)>0): ?>
<div class="table-container">
<table>
<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Mobile</th>
    <th>Status</th>
    <th style="text-align:right;">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($sitters as $sitter): ?>
<tr>
    <td><?= $sitter['id'] ?></td>
    <td><?= htmlspecialchars($sitter['full_name']) ?></td>
    <td><?= htmlspecialchars($sitter['email']) ?></td>
    <td><?= htmlspecialchars($sitter['mobile']) ?></td>
    <td><span class="status <?= htmlspecialchars($sitter['status']) ?>"><?= htmlspecialchars(ucfirst($sitter['status'])) ?></span></td>
    <td style="text-align:right;">
        <div class="actions">
            <a href="sitter_details.php?id=<?= $sitter['id'] ?>" class="view">View</a>

            <?php if($sitter['status'] == 'rejected'): ?>
                <a href="unblock_sitter.php?id=<?= $sitter['id'] ?>" class="unblock">Unblock</a>
            <?php else: ?>
                <a href="block_sitter.php?id=<?= $sitter['id'] ?>" class="block"
                onclick="return confirm('Block this sitter?')">Block</a>
            <?php endif; ?>

            <a href="delete_sitter.php?id=<?= $sitter['id'] ?>" class="delete"
            onclick="return confirm('Delete this sitter permanently?')">Delete</a>
        </div>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php else: ?>
<p>No sitters found.</p>
<?php endif; ?>

</div>
</body>
</html>
