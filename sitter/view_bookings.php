<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notification_helper.php'; // uses addNotification($conn,$user_id,$type,$message)

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}
$sitter_id = (int)$_SESSION['sitter_id'];

/* === CONFIG === */
$buffer_minutes = 60;   // extra buffer after service end before auto-complete
$default_minutes = 60;  // fallback if no duration found

/* === Duration Parser === */
function parse_duration_to_minutes($str) {
    $str = strtolower(trim((string)$str));
    if ($str === '') return 0;
    $minutes = 0;
    if (preg_match_all('/(\d+(?:\.\d+)?)\s*(hours|hour|hrs|hr|h)\b/', $str, $m))
        foreach ($m[1] as $v) $minutes += floatval($v) * 60;
    if (preg_match_all('/(\d+(?:\.\d+)?)\s*(minutes|minute|mins|min|m)\b/', $str, $m))
        foreach ($m[1] as $v) $minutes += intval(round(floatval($v)));
    if ($minutes === 0 && preg_match('/^\s*(\d+(?:\.\d+)?)\s*$/', $str, $m)) {
        $num = floatval($m[1]);
        $minutes = ($num > 0 && $num <= 12) ? intval($num * 60) : intval($num);
    }
    return intval(round($minutes));
}

/* === AUTO MARK COMPLETED ===
   We'll fetch each accepted booking, compute total duration (from booking_services -> sitter_services.duration),
   compute booking end time and compare against current time with buffer.
*/
$autoStmt = $conn->prepare("
    SELECT b.id, b.user_id, b.service_date, b.service_time,
           COALESCE(GROUP_CONCAT(ss.duration SEPARATOR '||'), '') AS durations,
           s.full_name AS sitter_name,
           p.name AS pet_name,
           -- If booking_services used (multiple services), service_names aggregated below in main query; here we just attempt a single representative name if needed
           NULL AS service_name_approx
    FROM bookings b
    LEFT JOIN booking_services bs ON bs.booking_id = b.id
    LEFT JOIN sitter_services ss ON ss.id = bs.service_id
    LEFT JOIN sitters s ON s.id = b.sitter_id
    LEFT JOIN pets p ON p.id = b.pet_id
    WHERE b.sitter_id = ? AND b.status = 'Accepted'
    GROUP BY b.id
");
$autoStmt->execute([$sitter_id]);
$rows = $autoStmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    // parse durations string to minutes
    $durations = $r['durations'] === '' ? [] : explode('||', $r['durations']);
    $total_minutes = 0;
    foreach ($durations as $d) {
        $total_minutes += parse_duration_to_minutes($d);
    }
    if ($total_minutes <= 0) $total_minutes = $default_minutes;

    // start timestamp from service_date + service_time
    $start_ts = strtotime($r['service_date'] . ' ' . $r['service_time']);
    if ($start_ts === false) continue;

    $end_ts = $start_ts + ($total_minutes * 60) + ($buffer_minutes * 60);
    if (time() > $end_ts) {
        // mark booking completed (safely with prepared stmt)
        $u = $conn->prepare("UPDATE bookings SET status = 'Completed' WHERE id = ? AND status = 'Accepted'");
        $u->execute([$r['id']]);

        // Build a human-readable message: we need the service name (aggregate) for better UX
        // Fetch aggregated service_names for the booking (multiple services possible)
        $svcStmt = $conn->prepare("
            SELECT COALESCE(GROUP_CONCAT(ss.service_name ORDER BY ss.service_name SEPARATOR ', '), '') AS service_names
            FROM booking_services bs
            LEFT JOIN sitter_services ss ON ss.id = bs.service_id
            WHERE bs.booking_id = ?
        ");
        $svcStmt->execute([$r['id']]);
        $svcRow = $svcStmt->fetch(PDO::FETCH_ASSOC);
        $service_names = $svcRow ? ($svcRow['service_names'] ?: 'Service') : 'Service';

        // fetch sitter / pet / date / time (we have sitter_name and pet_name from earlier; ensure availability)
        $sitter_name = $r['sitter_name'] ?? 'Sitter';
        $pet_name = $r['pet_name'] ?? 'Pet';
        $service_date = date("d M Y", strtotime($r['service_date']));
        $service_time = $r['service_time']; // stored as string per your DB (you indicated B earlier)

        // final message (exact format you asked)
        $msg = "Your booking with {$sitter_name} for {$pet_name} scheduled on {$service_date} at {$service_time} has auto Completed.";

        // notify the user
        // If you have addNotification helper: addNotification($conn, $user_id, $type, $message)
        // Using 'completed' type
        addNotification($conn, (int)$r['user_id'], 'completed', $msg);
    }
}

/* === FETCH ACCEPTED BOOKINGS ===
   This is your original query to render the sitter accepted bookings list.
   Keep it similar to what you had but include necessary pet + service aggregation.
*/
$stmt = $conn->prepare("
    SELECT b.*, 
           p.name AS pet_name, p.type AS pet_type, p.breed AS pet_breed, p.age AS pet_age, p.photo AS pet_image, p.gender AS pet_gender,
           p.health AS pet_health, p.medications AS pet_medications, p.feeding AS pet_feeding, p.behavior AS pet_behavior, p.exercise AS pet_exercise, p.notes AS pet_notes,
           COALESCE(GROUP_CONCAT(DISTINCT ss.service_name ORDER BY ss.service_name SEPARATOR ', '), '—') AS service_names,
           COALESCE(SUM(ss.price),0) AS subtotal
    FROM bookings b
    LEFT JOIN pets p ON p.id = b.pet_id
    LEFT JOIN booking_services bs ON bs.booking_id = b.id
    LEFT JOIN sitter_services ss ON ss.id = bs.service_id
    WHERE b.sitter_id = ? AND b.status = 'Accepted'
    GROUP BY b.id
    ORDER BY b.service_date ASC, b.service_time ASC
");
$stmt->execute([$sitter_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Accepted Bookings - PawPal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body { background: #f9fafb; font-family: 'Segoe UI', sans-serif; }
.header {
  background: linear-gradient(135deg, #15803d, #16a34a);
  color: white;
  padding: 25px 30px;
  border-radius: 12px;
  margin-bottom: 25px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.filter-bar { display:flex; gap:10px; margin-bottom:25px; }
.filter-bar input, .filter-bar select { border-radius:8px; border:1px solid #ccc; padding:8px 12px; }
.card { border: none; border-radius: 18px; box-shadow: 0 6px 18px rgba(0,0,0,0.1); transition: all 0.25s ease; background: #ffffff; }
.card:hover { transform: translateY(-6px); box-shadow: 0 10px 26px rgba(0,0,0,0.12); }
.card img { width: 120px; height: 120px; border-radius: 10px; object-fit: cover; }
.status-badge { padding:5px 12px; border-radius:20px; font-size:0.85rem; font-weight:600; }
.status-Accepted { background:#d4edda; color:#155724; }
.btn-action { border:none; border-radius:8px; padding:6px 12px; font-size:0.9rem; }
.btn-details { background:#2563eb; color:#fff; }
.btn-message { background:#10b981; color:#fff; }
.btn-complete { background:#16a34a; color:#fff; }
.btn:hover { opacity:0.9; }
</style>
</head>
<body>

<div class="container my-4">
  <div class="header">
    <div>
      <h2><i class="fa-solid fa-check-circle"></i> Accepted Bookings</h2>
      <p class="mb-0">All your ongoing bookings listed below.</p>
    </div>
    <a href="dashboard.php" class="btn btn-dark"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
  </div>

  <!-- Filter & Search -->
  <div class="filter-bar">
    <input type="text" id="search" placeholder="Search pet, owner, or service..." class="form-control">
  </div>

  <!-- Cards -->
  <div class="row" id="bookingList">
    <?php if ($bookings): foreach ($bookings as $b): ?>
    <div class="col-md-6 col-lg-4 mb-4 booking-card">
      <div class="card p-3">
        <div class="d-flex align-items-center">
          <img src="<?= !empty($b['pet_image']) ? '../uploads/pets/'.htmlspecialchars($b['pet_image']) : 'https://via.placeholder.com/120' ?>" class="me-3">
          <div>
            <h5 class="mb-1"><?= htmlspecialchars($b['pet_name']) ?>(<?= htmlspecialchars($b['user_name'] ?? '') ?>)</h5>
            <p class="mb-1"><strong>Service:</strong> <?= htmlspecialchars($b['service_names']) ?></p>
            <p class="mb-1"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($b['service_date']) ?> at <?= htmlspecialchars($b['service_time']) ?></p>
            <span class="status-badge status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span>
          </div>
        </div>
        <hr>
        <div class="d-flex justify-content-between">
          <span><strong>Total:</strong> ₹<?= htmlspecialchars($b['subtotal']) ?></span>
          <div>
            <button class="btn btn-action btn-details" data-bs-toggle="modal" data-bs-target="#details<?= $b['id'] ?>"><i class="fa-solid fa-eye"></i></button>
            <a href="chat.php?id=<?= $b['id'] ?>" class="btn btn-action btn-message"><i class="fa-solid fa-comments"></i></a>
            <button class="btn btn-action btn-complete" data-bs-toggle="modal" data-bs-target="#complete<?= $b['id'] ?>"><i class="fa-solid fa-check"></i></button>
          </div>
        </div>
      </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="details<?= $b['id'] ?>" tabindex="-1">
      <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
          <div class="modal-header bg-success text-white">
            <h5 class="modal-title"><i class="fa-solid fa-circle-info"></i> Booking Details</h5>
            <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <h5><?= htmlspecialchars($b['pet_name']) ?> (<?= htmlspecialchars($b['pet_breed']) ?>, <?= htmlspecialchars($b['pet_age']) ?> yrs)</h5>
            <p><strong>Owner:</strong> <?= htmlspecialchars($b['user_name'] ?? '') ?></p>
            <p><strong>Contact:</strong> <?= htmlspecialchars($b['user_phone'] ?? '') ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($b['user_email'] ?? '') ?></p>
            <p><strong>Address:</strong> <?= htmlspecialchars($b['user_address'] ?? '') ?></p>
            <hr>
            <p><strong>Service:</strong> <?= htmlspecialchars($b['service_names']) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($b['service_date']) ?>, <strong>Time:</strong> <?= htmlspecialchars($b['service_time']) ?></p>
            <p><strong>Total:</strong> ₹<?= htmlspecialchars($b['subtotal']) ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($b['status']) ?></p>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Complete Modal -->
    <div class="modal fade" id="complete<?= $b['id'] ?>" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-success text-white">
            <h5 class="modal-title">Mark as Completed</h5>
            <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">Confirm marking this booking as completed?</div>
          <div class="modal-footer">
            <form method="POST" action="mark_completed.php">
              <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
              <button type="submit" class="btn btn-success">Yes, Complete</button>
            </form>
            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </div>
      </div>
    </div>

    <?php endforeach; else: ?>
      <div class="text-center text-muted py-5">No accepted bookings found.</div>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('search').addEventListener('keyup', function() {
  let q = this.value.toLowerCase();
  document.querySelectorAll('.booking-card').forEach(card => {
    card.style.display = card.innerText.toLowerCase().includes(q) ? '' : 'none';
  });
});
</script>
</body>
</html>
