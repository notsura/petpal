<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

// Default status filter
$status = $_GET['status'] ?? 'pending';
$stmt = $conn->prepare("SELECT * FROM sitters WHERE status = ?");
$stmt->execute([$status]);
$sitters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Approve Sitters – Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Quicksand', sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            padding: 0;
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
        .filter-buttons {
            margin-bottom: 25px;
        }
        .btn {
            padding: 8px 16px;
            margin-right: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn-blue { background-color: #0984e3; color: white; }
        .btn-green { background-color: #00b894; color: white; }
        .btn-red { background-color: #d63031; color: white; }
        .approve { background-color: #27ae60; color: white; }
        .reject { background-color: #e74c3c; color: white; }
        .card {
            background-color: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: transform 0.2s ease;
        }
        .card:hover {
            transform: translateY(-3px);
        }
        .sitter-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .sitter-header img {
            border-radius: 50%;
            width: 80px;
            height: 80px;
            object-fit: cover;
            margin-right: 20px;
            border: 3px solid #f1f1f1;
        }
        .sitter-header h3 {
            margin: 0;
            color: #2d3436;
        }
        .sitter-details p {
            margin: 6px 0;
            color: #555;
        }
        .status {
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 5px;
            display: inline-block;
        }
        .status.pending { background: #ffeaa7; color: #2d3436; }
        .status.approved { background: #55efc4; color: #2d3436; }
        .status.rejected { background: #fab1a0; color: #2d3436; }
        .cert-link {
            color: #0984e3;
            font-weight: bold;
            text-decoration: none;
        }
    </style>
</head>

<body>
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
</style>

<!-- FontAwesome (add in <head> if not already included) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


    <div class="main-content">
        <h1>Sitter Approvals</h1>

        <?php if (isset($_GET['msg'])): ?>
            <p style="color: green; font-weight: bold;">
                <?= htmlspecialchars($_GET['msg']) ?>
            </p>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div style="background-color: #dff0d8; padding: 10px; border-left: 5px solid #3c763d; margin-bottom: 20px;">
                <?= $_SESSION['success']; ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="filter-buttons">
            <a href="?status=pending" class="btn btn-blue">Pending</a>
            <a href="?status=approved" class="btn btn-green">Approved</a>
            <a href="?status=rejected" class="btn btn-red">Rejected</a>
        </div>

        <?php if (count($sitters) === 0): ?>
            <p>No <?= htmlspecialchars($status) ?> sitters to display.</p>
        <?php else: ?>
            <?php foreach ($sitters as $sitter): ?>
                <div class="card">
                    <div class="sitter-header">
                        <img src="../uploads/sitters/<?= htmlspecialchars($sitter['profile_photo_path']) ?>" alt="Profile Photo">
                        <h3><?= htmlspecialchars($sitter['full_name']) ?></h3>
                    </div>
                    <div class="sitter-details">
                        <p><strong>Email:</strong> <?= htmlspecialchars($sitter['email']) ?></p>
                        <p><strong>Mobile:</strong> <?= htmlspecialchars($sitter['mobile']) ?></p>
                        
                        <p><strong>Created At:</strong> <?= htmlspecialchars($sitter['created_at']) ?></p>
                        
                        <p><strong>View Details:</strong> 
                            <a href="approve details.php?id=<?= $sitter['id'] ?>" class="cert-link">View Full Details</a>  
                        </p>
                    </div>

                    <?php if ($status === 'pending'): ?>
                        <form method="post" action="approve_sitter_action.php" style="margin-top: 15px;" onsubmit="return confirmAction(this);">
                            <input type="hidden" name="sitter_id" value="<?= $sitter['id'] ?>">
                            <button type="submit" name="action" value="approve" class="btn approve">Approve</button>
                            <button type="submit" name="action" value="reject" class="btn reject">Reject</button>
                        </form>
                    <?php else: ?>
                        <p class="status <?= $sitter['status'] ?>"><?= ucfirst($sitter['status']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
    function confirmAction(form) {
        const action = form.querySelector('[type=submit][clicked=true]').value;
        return confirm(`Are you sure you want to ${action} this sitter?`);
    }

    document.addEventListener("DOMContentLoaded", function () {
        const buttons = document.querySelectorAll("form button[type=submit]");
        buttons.forEach(btn => {
            btn.addEventListener("click", function () {
                buttons.forEach(b => b.removeAttribute("clicked"));
                this.setAttribute("clicked", "true");
            });
        });
    });
    </script>
</body>
</html>
