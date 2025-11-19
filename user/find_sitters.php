<?php
session_start();
require_once '../includes/db_connect.php';

// Filters
$loc       = trim($_GET['location']    ?? '');
$svc       = trim($_GET['service']     ?? '');
$minPrice  = $_GET['min_price']        ?? '';
$maxPrice  = $_GET['max_price']        ?? '';
$priceType = $_GET['price_type']       ?? '';
$avail     = $_GET['availability']     ?? '';
$sort      = $_GET['sort']             ?? 'price_asc';

// Service filters
$svcWhere  = ["status = 'active'"];
$svcParams = [];

if ($svc !== '') { $svcWhere[] = "service_name LIKE ?"; $svcParams[] = "%{$svc}%"; }
if ($priceType !== '') { $svcWhere[] = "price_type LIKE  ?"; $svcParams[] = "%$priceType%"; }
if ($avail !== '') {
    $svcWhere[] = "availability LIKE ?";
    $svcParams[] = "%$avail%";
}

if ($minPrice !== '' && is_numeric($minPrice)) { $svcWhere[] = "price >= ?"; $svcParams[] = $minPrice; }
if ($maxPrice !== '' && is_numeric($maxPrice)) { $svcWhere[] = "price <= ?"; $svcParams[] = $maxPrice; }

$svcWhereSql = $svcWhere ? ('WHERE ' . implode(' AND ', $svcWhere)) : '';

// Aggregate services per sitter
$svcAggSql = "
  SELECT sitter_id, MIN(price) AS min_price,
         GROUP_CONCAT(DISTINCT service_name ORDER BY service_name SEPARATOR ', ') AS services_list
  FROM sitter_services
  $svcWhereSql
  GROUP BY sitter_id
";

// Main sitter filters
$mainWhere  = ["s.status = 'approved'"];
$mainParams = [];
if ($loc !== '') { $mainWhere[] = "s.location LIKE ?"; $mainParams[] = "%{$loc}%"; }
$mainWhereSql = $mainWhere ? ('WHERE ' . implode(' AND ', $mainWhere)) : '';

// Sorting
$orderBy = match($sort) {
    'price_desc' => "ORDER BY svc.min_price DESC, s.full_name ASC",
    'name_asc'   => "ORDER BY s.full_name ASC",
    'name_desc'  => "ORDER BY s.full_name DESC",
    default      => "ORDER BY svc.min_price ASC, s.full_name ASC",
};

// Final SQL
$sql = "
  SELECT s.id, s.full_name, s.location, s.bio, s.profile_photo_path, svc.min_price, svc.services_list
  FROM sitters s
  INNER JOIN ( $svcAggSql ) AS svc ON svc.sitter_id = s.id
  $mainWhereSql
  $orderBy
";

$params = array_merge($svcParams, $mainParams);
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$sitters = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Find Sitters — PawPal</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background:#f5f7fb; font-family:"Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; }
.container-page { max-width:1200px; margin:30px auto; padding:0 16px; }
.page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
.page-title { margin:0; font-weight:700; color:#111827; font-size:28px; }
.btn-home { background:#111827; color:#fff; border:none; border-radius:8px; padding:10px 16px; text-decoration:none; }
.btn-home:hover { background:#0b1220; }

.filter-card { background:#fff; border-radius:12px; box-shadow:0 6px 16px rgba(17,24,39,0.06); padding:20px; position:sticky; top:20px; }
.filter-card .form-label { font-weight:600; color:#374151; }
.btn-apply { background:#16a34a; color:#fff; border:none; border-radius:8px; padding:10px 14px; }
.btn-apply:hover { background:#15803d; }
.btn-reset { background:#e5e7eb; color:#111827; border:none; border-radius:8px; padding:10px 14px; }
.btn-reset:hover { background:#d1d5db; }

.sitter-card { background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 8px 24px rgba(15,23,42,0.06); transition: transform .2s ease, box-shadow .2s ease; display:flex; flex-direction:column; height:100%; }
.sitter-card:hover { transform: translateY(-4px); box-shadow:0 12px 32px rgba(15,23,42,0.1); }
.sitter-photo { width:100%; height:220px; object-fit:cover; background:#f3f4f6; }
.sitter-body { padding:16px; display:flex; flex-direction:column; gap:8px; }
.sitter-name { font-weight:700; font-size:18px; color:#111827; margin:0; }
.sitter-meta { color:#6b7280; font-size:14px; }
.pill { display:inline-flex; align-items:center; gap:6px; background:#f3f4f6; padding:6px 10px; border-radius:999px; font-size:12px; color:#374151; transition: background .2s; }
.pill:hover { background:#e5e7eb; }
.sitter-services { color:#374151; font-size:13px; min-height:36px; }
.sitter-price { font-weight:700; color:#111827; }
.actions { display:flex; gap:8px; margin-top:auto; }
.btn-outline-primary { border-radius:8px; }
.btn-book { background:#ef4444; color:#fff; border:none; border-radius:8px; }
.btn-book:hover { background:#dc2626; }

.sort-bar { display:flex; justify-content:flex-end; align-items:center; gap:12px; margin-bottom:16px; font-size:14px; color:#6b7280; }
.empty { color:#6b7280; font-style:italic; }
@media(max-width:767px){ .filter-card{position:static;margin-bottom:20px;} }
</style>
</head>
<body>

<div class="container-page">
  <div class="page-header">
    <h1 class="page-title">Find Sitters</h1>
    <a href="index.php" class="btn-home"><i class="bi bi-house-door-fill me-1"></i> Back to Home</a>
  </div>

  <div class="row g-4">
    <!-- Filters -->
    <div class="col-lg-3">
      <div class="filter-card">
        <form method="GET">
          <div class="mb-3">
            <label class="form-label">Location</label>
            <input type="text" class="form-control" name="location" placeholder="City / Area" value="<?= htmlspecialchars($loc) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Service</label>
            <input type="text" class="form-control" name="service" placeholder="e.g. Dog Walking" value="<?= htmlspecialchars($svc) ?>">
          </div>
          <div class="mb-3">
  <label class="form-label">Availability</label>
  <input 
    type="text" 
    class="form-control" 
    name="availability" 
    placeholder="e.g. Weekdays, Weekends, or Custom Schedule"
    value="<?= htmlspecialchars($avail ?? '') ?>"
  >
</div>

          <div class="mb-3">
            <label class="form-label">Price Type</label>
            <input 
              type="text" 
              class="form-control" 
              name="price_type" 
              placeholder="e.g. Per Hour, Per Day"
              value="<?= htmlspecialchars($priceType ?? '') ?>"
            >
          </div>

          <div class="mb-3">
            <label class="form-label">Price Range (₹)</label>
            <div class="d-flex gap-2">
              <input type="number" class="form-control" name="min_price" min="0" placeholder="Min" value="<?= htmlspecialchars($minPrice) ?>">
              <input type="number" class="form-control" name="max_price" min="0" placeholder="Max" value="<?= htmlspecialchars($maxPrice) ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Sort By</label>
            <select class="form-select" name="sort">
              <option value="price_asc"  <?= $sort==='price_asc'?'selected':''; ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort==='price_desc'?'selected':''; ?>>Price: High to Low</option>
              <option value="name_asc"   <?= $sort==='name_asc'?'selected':''; ?>>Name: A → Z</option>
              <option value="name_desc"  <?= $sort==='name_desc'?'selected':''; ?>>Name: Z → A</option>
            </select>
          </div>
          <div class="d-grid gap-2">
            <button type="submit" class="btn-apply"><i class="bi bi-filter me-1"></i> Apply Filters</button>
            <a href="find_sitters.php" class="btn-reset text-center"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</a>
          </div>
        </form>
      </div>
    </div>

    <!-- Results -->
    <div class="col-lg-9">
      <div class="sort-bar">
        <small><?= count($sitters) ?> result<?= count($sitters)===1?'':'s' ?><?= ($svc||$loc||$minPrice!==''||$maxPrice!==''||$priceType||$avail)?' (filtered)':'' ?></small>
      </div>
      <div class="row g-4">
        <?php if($sitters): foreach($sitters as $s): 
          $photo = 'assets/img/default-avatar.png';
          if(!empty($s['profile_photo_path'])){
              $candidate = '../uploads/sitters/'.$s['profile_photo_path'];
              if(file_exists($candidate)) $photo = $candidate;
          }
          $bioShort = trim($s['bio']??''); if(mb_strlen($bioShort)>110) $bioShort = mb_substr($bioShort,0,110).'…';
        ?>
        <div class="col-md-6">
          <div class="sitter-card">
            <img class="sitter-photo" src="<?= $photo ?>" alt="Sitter photo" onerror="this.src='assets/img/default-avatar.png'">
            <div class="sitter-body">
              <h5 class="sitter-name"><?= htmlspecialchars($s['full_name']) ?></h5>
              <div class="d-flex flex-wrap gap-2 mb-1">
                <span class="pill"><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($s['location']?:'—') ?></span>
                <?php if($s['min_price']!==null): ?>
                <span class="pill"><i class="bi bi-wallet2"></i> From ₹<?= number_format((float)$s['min_price'],2) ?></span>
                <?php endif; ?>
              </div>
              <div class="sitter-services"><strong>Services:</strong> <?= htmlspecialchars($s['services_list']?:'—') ?></div>
              <?php if(!empty($bioShort)): ?><div class="sitter-meta"><?= htmlspecialchars($bioShort) ?></div><?php endif; ?>
              <div class="actions mt-2">
                <a class="btn btn-outline-primary btn-sm" href="view_sitter.php?id=<?= (int)$s['id'] ?>"><i class="bi bi-person-lines-fill me-1"></i> View Profile</a>
                <a class="btn btn-book btn-sm" href="booking.php?id=<?= (int)$s['id'] ?>"><i class="bi bi-calendar2-check me-1"></i> Book Now</a>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; else: ?>
        <div class="col-12"><p class="empty">No sitters found matching your filters.</p></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</body>
</html>
