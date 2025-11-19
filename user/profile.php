<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db_connect.php';

$msg = "";

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $msg = "❌ Passwords do not match.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $new_password)) {
        $msg = "❌ Password must have 8+ chars, uppercase, lowercase, number & special char.";
    } else {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$new_hash, $_SESSION['user_id']]);
        $msg = "✅ Password updated successfully!";
    }
}

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$name = htmlspecialchars($user['name'] . '  ');
$email = htmlspecialchars($user['email'] . '    ');
$phone = htmlspecialchars($user['phone'] . '    ');
$address = htmlspecialchars($user['address'] . '    ');
$initials = strtoupper(substr($name, 0, 2));
$avatarColor = "#" . substr(md5($name), 0, 6);

// Fetch stats
$petCount = $conn->prepare("SELECT COUNT(*) FROM pets WHERE user_id = ?");
$petCount->execute([$_SESSION['user_id']]);
$petCount = $petCount->fetchColumn();

$bookingCount = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$bookingCount->execute([$_SESSION['user_id']]);
$bookingCount = $bookingCount->fetchColumn();

$upcomingCount = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND service_date >= CURDATE()");
$upcomingCount->execute([$_SESSION['user_id']]);
$upcomingCount = $upcomingCount->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile - PawPal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
    font-family: 'Inter', sans-serif;
    background: #f8f9fa;
    min-height: 100vh;
}
.profile-container {
    max-width: 900px;
    margin: 60px auto;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.06);
    overflow: hidden;
    padding: 30px;
    transition: all 0.3s ease;
}
.row-profile {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
}

/* Left Column */
.left-col {
    flex: 1 1 320px;
    text-align: center;
}
.avatar-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: <?= $avatarColor ?>;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 40px;
    color: white;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    position: relative;
    margin-bottom: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.avatar-circle:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
.edit-avatar {
    position: absolute;
    right: -5px;
    top: -5px;
    background: #4a90e2;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: white;
    font-size: 16px;
    transition: transform 0.3s, background 0.3s;
}
.edit-avatar:hover { transform: scale(1.2); background: #3571c1; }
.profile-info h2 { margin-bottom: 8px; font-weight:700; font-size:1.5rem; }
.profile-info p { color:#555; font-size:0.95rem; margin-bottom:6px; display:flex; align-items:center; gap:6px; }

/* Right Column */
.right-col {
    flex: 1 1 320px;
}
.stats-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.stat-box {
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    font-weight: 600;
    transition: transform 0.3s, box-shadow 0.3s, background 0.5s ease;
    color: #333;
}

/* Pastel gradients */
.stat-box:nth-child(1) { background: linear-gradient(135deg, #a8edea, #fed6e3); }
.stat-box:nth-child(2) { background: linear-gradient(135deg, #fbc2eb, #a6c1ee); }
.stat-box:nth-child(3) { background: linear-gradient(135deg, #cfd9df, #e2ebf0); }

.stat-box:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    background-position: right center;
}
.stat-box h4 { margin-bottom: 10px; font-size:1rem; font-weight:700; }
.stat-box span { font-size:1.5rem; font-weight:700; }

/* Back button */
.back-btn {
    text-align: center;
    margin-top: 30px;
}
.back-btn a {
    background: #4a90e2;
    color:white;
    padding: 10px 25px;
    border-radius: 8px;
    font-weight:600;
    text-decoration:none;
    transition: all 0.3s ease, box-shadow 0.3s ease;
}
.back-btn a:hover { background:#3571c1; transform:translateY(-3px); box-shadow: 0 6px 15px rgba(0,0,0,0.2); }

/* Modal */
.modal-content {
    border-radius: 20px;
    backdrop-filter: blur(12px);
    background: #fff;
}
.modal-header { border-bottom: none; }
.password-wrapper { position: relative; margin-bottom: 20px; }
.password-wrapper button {
    position: absolute;
    right: 10px;
    top: 69%;
    transform: translateY(-50%);
    border: none;
    background: none;
    cursor: pointer;
    font-size: 16px;
}
#strengthBar {
    height: 6px;
    border-radius: 5px;
    background: #e0e0e0;
    margin-top: 6px;
    overflow: hidden;
}
#strengthBarFill {
    height: 100%;
    width: 0%;
    transition: width 0.3s, background 0.3s;
}
.success-msg { text-align:center; color:green; margin-bottom:10px; font-weight:600; font-size:0.95rem; }
@media(max-width:768px){
    .row-profile { flex-direction: column; }
    .profile-info { text-align: center; padding-left:0; }
}
</style>
</head>
<body>

<div class="profile-container">
    <div class="row-profile">
        <!-- Left Column: Avatar + Info -->
        <div class="left-col">
            <div class="avatar-circle" id="avatarCircle"><?= $initials ?>
                <div class="edit-avatar" data-bs-toggle="modal" data-bs-target="#editPasswordModal">
                    <i class="bi bi-pencil-fill"></i>
                </div>
            </div>
            <div class="profile-info text-start ps-3">
                <h2><?= $name ?></h2>
                <p><i class="bi bi-envelope-fill"></i> <?= $email ?></p>
                <p><i class="bi bi-telephone-fill"></i> <?= $phone ?></p>
                <p><i class="bi bi-geo-alt-fill"></i> <?= $address ?></p>
            </div>
        </div>

        <!-- Right Column: Stats + Back -->
        <div class="right-col">
            <?php if($msg): ?>
                <p class="success-msg"><?= $msg ?></p>
            <?php endif; ?>

            <div class="stats-container">
                <div class="stat-box">
                    <h4>Pets Registered</h4>
                    <span><?= $petCount ?></span>
                </div>
                <div class="stat-box">
                    <h4>Total Bookings</h4>
                    <span><?= $bookingCount ?></span>
                </div>
                <div class="stat-box">
                    <h4>Upcoming Bookings</h4>
                    <span><?= $upcomingCount ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="back-btn">
                <a href="index.php"><i class="bi bi-arrow-left-circle-fill"></i> Back</a>
    </div>
</div>

<!-- Edit Password Modal -->
<div class="modal fade" id="editPasswordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold">Change Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" id="editPasswordForm">
        <div class="modal-body">
          <div class="password-wrapper">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control rounded-pill shadow-sm" id="newPassword" required>
            
            <div id="strengthBar"><div id="strengthBarFill"></div></div>
            <div id="strengthMessage" style="font-size:0.85rem; margin-top:4px; font-weight:500;"></div>
          </div>
          <div class="password-wrapper">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control rounded-pill shadow-sm" required>
            
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" name="update_password" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.togglePassword').forEach(btn => {
    btn.addEventListener('click', function(){
        const input = this.previousElementSibling;
        input.type = input.type === 'password' ? 'text' : 'password';
    });
});

const newPw = document.getElementById('newPassword');
const strengthMsg = document.getElementById('strengthMessage');
const strengthBarFill = document.getElementById('strengthBarFill');

newPw?.addEventListener('input', () => {
    const val = newPw.value;
    const strongRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;
    const mediumRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{6,}$/;

    if(strongRegex.test(val)){
        strengthMsg.textContent = "Strong ";
        strengthMsg.style.color = "green";
        strengthBarFill.style.width = "100%";
        strengthBarFill.style.background = "green";
    } else if(mediumRegex.test(val)){
        strengthMsg.textContent = "Medium ";
        strengthMsg.style.color = "#f0ad4e";
        strengthBarFill.style.width = "60%";
        strengthBarFill.style.background = "#f0ad4e";
    } else {
        strengthMsg.textContent = "Weak ";
        strengthMsg.style.color = "red";
        strengthBarFill.style.width = "30%";
        strengthBarFill.style.background = "red";
    }
});

document.getElementById('editPasswordForm').addEventListener('submit', function(e){
    if(!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/.test(newPw.value)){
        e.preventDefault();
        alert("Password is too weak! Please follow the requirements.");
        newPw.focus();
    }
});
</script>
</body>
</html>
