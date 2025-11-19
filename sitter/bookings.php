<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}
$sitter_id = $_SESSION['sitter_id'];

$statusFilter = $_GET['status'] ?? 'All';
$search = $_GET['search'] ?? '';

$query = "
    SELECT b.id, b.service_date, b.service_time, b.status, b.created_at,
           b.user_name, b.user_phone, b.user_email, b.user_address,
           b.emergency_name, b.emergency_phone, b.emergency_relation,
           b.pet_note,
           p.name AS pet_name, p.type AS pet_type, p.age AS pet_age, p.breed AS pet_breed, p.photo AS pet_image, p.notes AS pet_notes, p.gender AS pet_gender, p.health AS pet_health, p.medications AS pet_medications, p.feeding AS pet_feeding, p.behavior AS pet_behavior, p.exercise AS pet_exercise,
           COALESCE(GROUP_CONCAT(DISTINCT ss.service_name ORDER BY ss.service_name SEPARATOR ', '), '—') AS service_names,
           COALESCE(SUM(ss.price),0) AS subtotal
    FROM bookings b
    LEFT JOIN pets p              ON p.id = b.pet_id
    LEFT JOIN booking_services bs ON bs.booking_id = b.id
    LEFT JOIN sitter_services ss  ON ss.id = bs.service_id
    WHERE b.sitter_id = ?
";

$params = [$sitter_id];
if ($statusFilter !== 'All') {
    $query .= " AND b.status = ? ";
    $params[] = $statusFilter;
}
if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR b.user_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Order: Pending → Accepted → Completed → Cancelled/Rejected
$query .= " GROUP BY b.id 
            ORDER BY FIELD(b.status,'Pending','Accepted','Completed','Cancelled','Rejected') ASC, 
                     b.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sitter Bookings - PawPal</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* keep your styles — unchanged */
body { background: linear-gradient(135deg, #f9fafb, #f3f4f6); font-family: 'Segoe UI', Tahoma, sans-serif; }
.header-box { background: linear-gradient(135deg, #15803d, #16a34a);
  color: white;
  padding: 25px 30px;
  border-radius: 12px;
  margin-bottom: 25px;
  display: flex;
  align-items: center;
  justify-content: space-between;
 }
.filter-bar { background: white; border-radius: 14px; padding: 15px 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 30px; }
.request-card { border: none; border-radius: 18px; box-shadow: 0 6px 18px rgba(0,0,0,0.1); transition: all 0.25s ease; background: #ffffff; }
.request-card:hover { transform: translateY(-6px); box-shadow: 0 10px 26px rgba(0,0,0,0.12); }
.status-badge { padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
.status-Pending { background: #fff3cd; color: #856404; }
.status-Accepted { background: #d4edda; color: #155724; }
.status-Completed { background: #d1fae5; color: #065f46; }
.status-Cancelled { background: #fdecea; color: #c62828; } /* red */

.status-Rejected { background: #ffedd5; color: #9a3412; } /* orange/brown */

.btn-details { background: #2563eb; color: white; border-radius: 25px; transition: 0.3s; }
.btn-details:hover { transform: scale(1.05); }
.high-payment { border: 2px solid #facc15; background: #fffbe6; }
.card-footer { display:flex; justify-content: center; align-items: center; }
.card { border: none; border-radius: 18px; box-shadow: 0 6px 18px rgba(0,0,0,0.1); transition: all 0.25s ease; background: #ffffff; }
.card:hover { transform: translateY(-6px); box-shadow: 0 10px 26px rgba(0,0,0,0.12); }
.card img {
  width: 120px;
  height: 120px;
  border-radius: 10px;
  object-fit: cover;
}
.btn-back { background: #0f172a; color: white; border-radius: 8px; padding: 10px 18px; font-weight: 600; text-decoration: none; transition: 0.3s; }
.btn-back:hover { background: #1e293b; color: #fff; }
.btn-accept { background-color: #16a34a; color: white; border-radius: 25px; border: none; padding: 8px 12px; transition: 0.3s; }
.btn-accept:hover { background-color: #15803d; transform: scale(1.05); }
.btn-reject { background-color: #dc2626; color: white; border-radius: 25px; border: none; padding: 8px 12px; transition: 0.3s; }
.btn-reject:hover { background-color: #b91c1c; transform: scale(1.05); }
.btn-decline { background-color: #dc2626; color: white; border: none; border-radius: 8px; padding: 8px 12px; transition: 0.3s; }
.btn-decline:hover { background-color: #b91c1c; transform: scale(1.05); }
</style>
</head>
<body>

<div class="container my-4">
<div class="header-box">
    <div>
      <h2><i class="fa-solid fa-paw"></i> Booking Requests</h2>
      <p class="mb-0">Manage your booking requests efficiently.</p>
    </div>
    <a href="dashboard.php" class="btn btn-dark"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
  </div>
<!-- Filter/Search -->
<form method="get" class="filter-bar row g-3 align-items-center">
    <div class="col-md-3">
        <select name="status" class="form-select">
            <?php foreach (['All','Pending','Accepted','Completed','Cancelled','Rejected'] as $st): ?>
                <option value="<?= $st ?>" <?= $statusFilter===$st?'selected':'' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <input type="text" name="search" class="form-control" placeholder="Search by pet or owner..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3 text-end">
        <button type="submit" class="btn btn-success"><i class="fa-solid fa-filter"></i> Apply</button>
    </div>
</form>

<div class="row g-4">
<?php if ($requests): ?>
    <?php foreach ($requests as $b): ?>
        <div class="col-md-6 col-lg-4 mb-4 booking-card">
  <div class="card p-3 <?= $b['subtotal']>2000?'high-payment':'' ?>">
    <div class="d-flex align-items-center">
      <img src="<?= !empty($b['pet_image']) ? '../uploads/pets/'.htmlspecialchars($b['pet_image']) : 'https://via.placeholder.com/120' ?>" class="me-3" width="90" height="90" style="object-fit:cover;border-radius:12px;">
      <div>
        <h5 class="mb-1"><?= htmlspecialchars($b['pet_name']) ?> <small>(<?= htmlspecialchars($b['pet_type']) ?>)</small></h5>
        <p class="mb-1"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($b['user_name']) ?></p>
        <p class="mb-1"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($b['service_date']) ?> @ <?= htmlspecialchars($b['service_time']) ?></p>
        <span class="status-badge status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span>
        <?php if($b['subtotal']>2000): ?><span class="badge bg-warning text-dark ms-1">High Payment</span><?php endif; ?>
      </div>
    </div>

    <hr>

    <div class="d-flex justify-content-between">
      <span><strong>Total:</strong> ₹<?= number_format($b['subtotal'],2) ?></span>

      <div>
        <!-- View -->
        <button class="btn btn-action btn-details" data-bs-toggle="modal" data-bs-target="#detailsModal<?= $b['id'] ?>">
            <i class="fa-solid fa-eye"></i>
        </button>
      </div>
    </div>
  </div>
</div>


        <!-- Modal (kept as before with tabs) -->
        <div class="modal fade" id="detailsModal<?= $b['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-scrollable modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="fa-solid fa-circle-info"></i> Booking Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="nav nav-tabs mb-3" id="tab<?= $b['id'] ?>" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pet<?= $b['id'] ?>">Pet Details</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#owner<?= $b['id'] ?>">Owner Info</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#emergency<?= $b['id'] ?>">Emergency Contact</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#services<?= $b['id'] ?>">Services & Payment</button></li>
                        </ul>
                        <div class="tab-content" id="tabContent<?= $b['id'] ?>">
                            <!-- Pet Details -->
                            <div class="tab-pane fade show active" id="pet<?= $b['id'] ?>">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <img src="<?= !empty($b['pet_image']) ? '../uploads/pets/'.htmlspecialchars($b['pet_image']) : 'https://via.placeholder.com/200x200.png?text=Pet+Image' ?>" class="img-fluid rounded-3 mb-3">
                                       <br> <span class="badge bg-primary"><?= htmlspecialchars($b['pet_type']) ?></span>
                                    </div>
                                    <div class="col-md-8">
                                        <h5><?= htmlspecialchars($b['pet_name']) ?> (<?= htmlspecialchars($b['pet_breed']) ?>, <?= htmlspecialchars($b['pet_age']) ?> yrs)</h5>
                                        <p><strong>Gender:</strong> <?= htmlspecialchars($b['pet_gender']) ?></p>
                                        <p><strong>Health:</strong> <?= !empty($b['pet_health'])?htmlspecialchars($b['pet_health']):'—' ?></p>
                                        <p><strong>Medications:</strong> <?= !empty($b['pet_medications'])?htmlspecialchars($b['pet_medications']):'—' ?></p>
                                        <p><strong>Feeding:</strong> <?= !empty($b['pet_feeding'])?htmlspecialchars($b['pet_feeding']):'—' ?></p>
                                        <p><strong>Behavior:</strong> <?= !empty($b['pet_behavior'])?htmlspecialchars($b['pet_behavior']):'—' ?></p>
                                        <p><strong>Exercise:</strong> <?= !empty($b['pet_exercise'])?htmlspecialchars($b['pet_exercise']):'—' ?></p>
                                        <p><strong>Notes:</strong> <?= !empty($b['pet_notes'])?htmlspecialchars($b['pet_notes']):'—' ?></p>
                                        <?php if($b['status']=='Pending'): ?>
                                        <div class="mt-3 d-flex gap-2">
                                            <form method="post" action="update_booking_status.php">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                <input type="hidden" name="action" value="Accepted">
                                                <button class="btn btn-accept w-100"><i class="fa-solid fa-check"></i> Accept</button>
                                            </form>
                                            <form method="post" action="update_booking_status.php">
                                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                <input type="hidden" name="action" value="Rejected">
                                                <button class="btn btn-reject w-100"><i class="fa-solid fa-xmark"></i> Reject</button>
                                            </form>
                                        </div>
                                        <?php elseif ($b['status'] === 'Accepted'): ?>
         <button type="button" class="action-btn btn-decline cancel-btn" 
    data-bs-toggle="modal" data-bs-target="#cancelModal" 
    data-id="<?= $b['id'] ?>" data-action="Cancelled">
    <i class="fa-solid fa-ban"></i> Cancel / Reject (Warning)
</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <!-- Owner Info -->
                            <div class="tab-pane fade" id="owner<?= $b['id'] ?>">
                                <p><strong>Name:</strong> <?= htmlspecialchars($b['user_name']) ?></p>
                                <p><strong>Email:</strong> <?= htmlspecialchars($b['user_email']) ?></p>
                                <p><strong>Phone:</strong> <?= htmlspecialchars($b['user_phone']) ?></p>
                                <p><strong>Address:</strong> <?= htmlspecialchars($b['user_address']) ?></p>
                            </div>
                            <!-- Emergency Contact -->
                            <div class="tab-pane fade" id="emergency<?= $b['id'] ?>">
                                <p><strong>Name:</strong> <?= htmlspecialchars($b['emergency_name']) ?></p>
                                <p><strong>Relation:</strong> <?= htmlspecialchars($b['emergency_relation']) ?></p>
                                <p><strong>Phone:</strong> <?= htmlspecialchars($b['emergency_phone']) ?></p>
                            </div>
                            <!-- Services & Payment -->
                            <div class="tab-pane fade" id="services<?= $b['id'] ?>">
                                <p><strong>Services:</strong> <?= htmlspecialchars($b['service_names']) ?></p>
                                <p><strong>Booking Date:</strong> <?= htmlspecialchars($b['service_date']) ?></p>
                                <p><strong>Booking Time:</strong> <?= htmlspecialchars($b['service_time']) ?></p>
                                <p><strong>Total Payment:</strong> ₹<?= number_format($b['subtotal'],2) ?></p>
                                <p><strong>Status:</strong> <span class="status-badge status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span></p>
                                <?php if(!empty($b['pet_note'])): ?>
                                    <p><strong>Special Notes:</strong> <?= htmlspecialchars($b['pet_note']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

    <?php endforeach; ?>
<?php else: ?>
    <p class="text-center text-muted mt-4">No bookings found.</p>
<?php endif; ?>
</div>
</div>
<!-- SINGLE Cancel Confirmation Modal (used for cancel after accepted) -->
<div class="modal fade" id="cancelModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="update_booking_status.php" id="cancelForm">
        <div class="modal-header">
          <h5 class="modal-title">Confirm Cancellation</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p> This booking has already been accepted. Cancelling at this stage affects platform trust. Your reliability score may be reduced if you proceed. Confirm cancellation?</p>

          <div class="form-check mt-3" id="warningAgreement">
            <!-- IMPORTANT: name="agreeWarning" -> server will receive it -->
            <input class="form-check-input" type="checkbox" id="agreeWarning" name="agreeWarning" required>
            <label class="form-check-label" for="agreeWarning">
              I understand rejecting after approval may affect my reliability rating.
            </label>
          </div>

          <div class="mt-3">
    <label class="form-label">Reason for Cancellation (Required)</label>
    <textarea class="form-control" name="cancel_reason" rows="3" required placeholder="Explain why you are cancelling..."></textarea>
</div>


          <input type="hidden" name="booking_id" id="cancel_booking_id" value="">
          <!-- we post action as "Cancelled" (so server maps to Cancelled if currentStatus was Accepted) -->
          <input type="hidden" name="action" id="cancel_action" value="Cancelled">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Back</button>
          <button type="submit" class="btn btn-danger">Confirm Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    // Wire all cancel buttons to populate and show the single cancel modal
    document.querySelectorAll(".cancel-btn").forEach(btn => {
        btn.addEventListener("click", function () {
            const id = this.getAttribute("data-id");
            const action = this.getAttribute("data-action") || 'Rejected';
            // set hidden inputs in the modal form
            document.getElementById('cancel_booking_id').value = id;
            document.getElementById('cancel_action').value = action;
            // clear checkbox state each time
            const cb = document.getElementById('agreeWarning');
            cb.checked = false;
            cb.required = true;
            // show modal (bootstrap handles via data-bs-toggle but ensure consistency)
            // let m = new bootstrap.Modal(document.getElementById('cancelModal'));
            // m.show(); // not needed because data-bs-toggle already opened modal on button click
        });
    });

    // Optional: ensure when modal closes the checkbox is cleared
    const cancelModalEl = document.getElementById('cancelModal');
    cancelModalEl.addEventListener('hidden.bs.modal', () => {
        const cb = document.getElementById('agreeWarning');
        if (cb) cb.checked = false;
    });
});
</script>

</body>
</html>
