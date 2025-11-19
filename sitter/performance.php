<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}
$sitter_id = (int)$_SESSION['sitter_id'];

function avatarColor($id) {
    $colors = ['#86efac','#a5f3fc','#c4b5fd','#f9a8d4','#fcd34d','#fca5a5','#fdba74','#99f6e4','#d8b4fe','#fbbf24'];
    return $colors[$id % count($colors)];
}

function h($x){ return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8'); }

/* ---------------------------------------------------
   1) TOTAL BOOKING METRICS
----------------------------------------------------*/

// total bookings
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE sitter_id = ?");
$stmt->execute([$sitter_id]);
$total_bookings = (int)$stmt->fetchColumn();

// completed
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE sitter_id = ? AND status='completed'");
$stmt->execute([$sitter_id]);
$total_completed = (int)$stmt->fetchColumn();

// cancelled
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE sitter_id = ? AND status='cancelled'");
$stmt->execute([$sitter_id]);
$total_cancelled = (int)$stmt->fetchColumn();

// rejected
$stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE sitter_id = ? AND status='rejected'");
$stmt->execute([$sitter_id]);
$total_rejected = (int)$stmt->fetchColumn();

// ongoing (pending/accepted/in-progress)
$stmt = $conn->prepare("
    SELECT COUNT(*) 
    FROM bookings 
    WHERE sitter_id = ? 
    AND status IN ('pending','accepted','in-progress')
");
$stmt->execute([$sitter_id]);
$total_ongoing = (int)$stmt->fetchColumn();

/* ---------------------------------------------------
   2) Average rating + RATING TREND
   (assumes reviews.rating and reviews.created_at exist)
----------------------------------------------------*/

// current avg rating
$stmt = $conn->prepare("SELECT AVG(rating) FROM reviews WHERE sitter_id = ?");
$stmt->execute([$sitter_id]);
$avg_rating = round((float)$stmt->fetchColumn(),1);
if (!$avg_rating) $avg_rating = 0;

// a comparison window (previous 30-day window vs current 30-day window)
$stmt = $conn->prepare("
    SELECT AVG(rating) FROM reviews 
    WHERE sitter_id = ? 
    AND created_at BETWEEN DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND DATE_SUB(CURDATE(), INTERVAL 30 DAY)
");
$stmt->execute([$sitter_id]);
$prev_rating = round((float)$stmt->fetchColumn(),1);
if (!$prev_rating) $prev_rating = 0;



/* ---------------------------------------------------
   3) Unique customers & repeat customers
----------------------------------------------------*/
$stmt = $conn->prepare("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE sitter_id = ?");
$stmt->execute([$sitter_id]);
$total_customers = (int)$stmt->fetchColumn();

$stmt = $conn->prepare("
    SELECT COUNT(*) FROM (
      SELECT user_id 
      FROM bookings 
      WHERE sitter_id = ?
      GROUP BY user_id HAVING COUNT(id) > 1
    ) t
");
$stmt->execute([$sitter_id]);
$repeat_customers = (int)$stmt->fetchColumn();

/* ---------------------------------------------------
   4) WEEK / MONTH / YEAR BOOKING DATA
----------------------------------------------------*/

/* WEEK (last 7 days) */
$stmt = $conn->prepare("
  SELECT DATE(created_at) AS d, COUNT(*) AS cnt
  FROM bookings
  WHERE sitter_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY DATE(created_at)
");
$stmt->execute([$sitter_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$week_labels=[]; $week_values=[];
for ($i=6;$i>=0;$i--) {
    $d = date("Y-m-d", strtotime("-$i days"));
    $week_labels[] = date("D", strtotime($d));
    $found=0;
    foreach ($rows as $r) if ($r['d']==$d) { $found=(int)$r['cnt']; break; }
    $week_values[]=$found;
}

/* MONTH (last 12 months) */
$stmt = $conn->prepare("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COUNT(*) AS cnt
    FROM bookings
    WHERE sitter_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
    GROUP BY ym
");
$stmt->execute([$sitter_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$month_labels=[]; $month_values=[];
for ($i=11;$i>=0;$i--) {
    $m = date("Y-m", strtotime("-$i months"));
    $month_labels[] = date("M Y", strtotime("$m-01"));
    $found=0;
    foreach($rows as $r) if ($r['ym']==$m) { $found=(int)$r['cnt']; break; }
    $month_values[]=$found;
}

/* YEAR (last 5 years) */
$year_labels = []; $year_values = [];
$start_year = date("Y") - 4;
$stmt = $conn->prepare("
    SELECT YEAR(created_at) AS y, COUNT(*) AS cnt
    FROM bookings
    WHERE sitter_id = ? AND created_at >= ?
    GROUP BY y
");
$stmt->execute([$sitter_id, $start_year."-01-01"]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
for ($y=$start_year;$y<=date("Y");$y++){
    $year_labels[] = (string)$y;
    $found = 0;
    foreach($rows as $r) if ((int)$r['y']==(int)$y) { $found=(int)$r['cnt']; break; }
    $year_values[] = $found;
}

    

/* ---------------------------------------------------
   6) RATING - day by day (last 7 days)
   (average rating per day, for chart)
----------------------------------------------------*/
$stmt = $conn->prepare("
    SELECT DATE(created_at) AS d, ROUND(AVG(rating),2) AS avg_rating
    FROM reviews
    WHERE sitter_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) ASC
");
$stmt->execute([$sitter_id]);
$rrows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rating_labels = [];
$rating_values = [];
for ($i=6;$i>=0;$i--){
    $d = date("Y-m-d", strtotime("-$i days"));
    $rating_labels[] = date("D", strtotime($d));
    $found = null;
    foreach ($rrows as $rr) {
        if ($rr['d'] == $d) { $found = (float)$rr['avg_rating']; break; }
    }
    // use null to render gaps or 0 as preferred — choose 0 to show line at 0 if no data
    $rating_values[] = $found === null ? 0 : $found;
}

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Sitter Performance — PawPal</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    :root{
      --bg:#f7fbf9;
      --card:#ffffff;
      --muted:#6b7280;
      --accent:#16a34a;
      --accent-2:#059669;
    }
    body{background:var(--bg); font-family:'Segoe UI',system-ui,-apple-system; color:#0f172a;}
    .wrap{max-width:1100px; margin:28px auto; padding:0 16px;}
    .topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
    .title{display:flex;gap:12px;align-items:center}
    .title h1{font-size:20px;margin:0;font-weight:700;color:#052e20}
    .subtitle{color:var(--muted);font-size:13px}

    /* Dashboard grid */
    .grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px}

    .card { background:var(--card); border-radius:14px; padding:16px; box-shadow:0 6px 18px rgba(2,6,23,0.04); }
    .stat { display:flex;flex-direction:column; gap:6px; align-items:flex-start }
    .stat .num { font-size:24px; font-weight:700; color:var(--accent-2) }
    .stat .label{ font-size:13px; color:var(--muted) }

    /* main chart area */
    .main-chart{ grid-column: span 8; padding:18px; border-radius:12px }
    .side-panel{ grid-column: span 4; display:flex; flex-direction:column; gap:12px }

    /* small components */
    .chip { display:inline-flex; align-items:center; gap:8px; padding:8px 12px; border-radius:999px; background:#f0fdf4; color:var(--accent-2); font-weight:600; border:1px solid rgba(5,102,84,0.06) }
    .toggle-group { display:flex; gap:8px; align-items:center; }

    /* top customers */
    .customer { display:flex; gap:12px; align-items:center; padding:10px; border-radius:10px; transition:background .12s; }
    .customer:hover{ background:#f8fffb; }
    .avatar { width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;flex:0 0 48px }

    /* responsive */
    @media (max-width: 900px){
      .main-chart{ grid-column: span 12; }
      .side-panel{ grid-column: span 12; }
    }
  </style>
</head>
<body>

<div class="wrap">

<!-- top bar -->
<div class="topbar">
  <div class="title">
    <div class="chip"><i class="fa-solid fa-paw"></i> PawPal</div>
    <div>
      <h1>Sitter Performance</h1>
      <div class="subtitle">Overview of your bookings & customers</div>
    </div>
  </div>

  <div class="d-flex gap-3">
    <a class="btn btn-outline-secondary" href="dashboard.php"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
  </div>
</div>

<div class="grid">

<!-- Booking stats (first row) -->
<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_bookings) ?></div><div class="label">Total Bookings</div></div>
</div>
<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_cancelled) ?></div><div class="label">Cancelled</div></div>
</div>
<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_rejected) ?></div><div class="label">Rejected</div></div>
</div>
<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_ongoing) ?></div><div class="label">Ongoing</div></div>
</div>

<!-- Booking & customer stats (second row) -->
<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_completed) ?></div><div class="label">Completed</div></div>
</div>

<div class="card" style="grid-column: span 3;">
  <div class="stat">
    <div class="num"><?= h($avg_rating) ?> ★</div>
    <div class="label">Average Rating</div>
  </div>
</div>

<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($repeat_customers) ?></div><div class="label">Repeat Customers</div></div>
</div>

<div class="card" style="grid-column: span 3;">
  <div class="stat"><div class="num"><?= h($total_customers) ?></div><div class="label">Total Customers</div></div>
</div>

<!-- MAIN CHART -->
<div class="main-chart card">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <div>
      <h5 style="margin:0">Bookings Trend</h5>
      <div class="subtitle">Switch between weekly, monthly or yearly views</div>
    </div>

    <div class="toggle-group">
      <div class="btn-group" role="group" aria-label="Data range">
        <button id="btn-week" class="btn btn-outline-success active" data-range="week">Week</button>
        <button id="btn-month" class="btn btn-outline-success" data-range="month">Month</button>
        <button id="btn-year" class="btn btn-outline-success" data-range="year">Year</button>
      </div>
    </div>
  </div>

  <canvas id="trendChart" height="110"></canvas>
</div>

<!-- SIDE PANEL -->
<div class="side-panel">

  <!-- Rating - day by day -->
  <div class="card">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div>
        <h6 style="margin:0">Rating — Last 7 days</h6>
        <div class="subtitle">Daily average rating</div>
      </div>
      <div style="font-weight:700;color:#065f46"><?= h($avg_rating) ?>★</div>
    </div>
    <canvas id="ratingChart" height="110"></canvas>
  </div>

  

</div><!-- side-panel -->

</div><!-- grid -->

</div><!-- wrap -->

<script>
/* ======== Data from PHP ======== */
const weekLabels = <?= json_encode($week_labels) ?>;
const weekValues = <?= json_encode($week_values) ?>;

const monthLabels = <?= json_encode($month_labels) ?>;
const monthValues = <?= json_encode($month_values) ?>;

const yearLabels = <?= json_encode($year_labels) ?>;
const yearValues = <?= json_encode($year_values) ?>;

const ratingLabels = <?= json_encode($rating_labels) ?>;
const ratingValues = <?= json_encode($rating_values) ?>;

/* ======== Bookings trend chart ======== */
const ctx = document.getElementById('trendChart').getContext('2d');
const trendChart = new Chart(ctx, {
  type: 'line',
  data: {
    labels: weekLabels,
    datasets: [{
      label: 'Bookings',
      data: weekValues,
      borderColor: '#16a34a',
      backgroundColor: 'rgba(22,163,74,0.12)',
      tension: 0.35,
      fill: true,
      pointRadius: 4,
      borderWidth: 3
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
  }
});

/* ======== Rating chart (day-by-day) ======== */
const rctx = document.getElementById('ratingChart').getContext('2d');
const ratingChart = new Chart(rctx, {
  type: 'line',
  data: {
    labels: ratingLabels,
    datasets: [{
      label: 'Avg Rating',
      data: ratingValues,
      borderColor: '#0ea5a3',
      backgroundColor: 'rgba(14,165,163,0.08)',
      tension: 0.25,
      fill: true,
      pointRadius: 4,
      borderWidth: 2
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: false, suggestedMin: 0, suggestedMax: 5, ticks: { stepSize: 1 } },
      x: { grid: { display: false } }
    }
  }
});

/* ======== Toggle handlers for bookings ======== */
function setActive(rangeBtn){
  document.querySelectorAll('[data-range]').forEach(b => b.classList.remove('active'));
  document.querySelector('[data-range="'+rangeBtn+'"]').classList.add('active');
}

document.getElementById('btn-week').addEventListener('click', function(){
  trendChart.data.labels = weekLabels;
  trendChart.data.datasets[0].data = weekValues;
  trendChart.update();
  setActive('week');
});
document.getElementById('btn-month').addEventListener('click', function(){
  trendChart.data.labels = monthLabels;
  trendChart.data.datasets[0].data = monthValues;
  trendChart.update();
  setActive('month');
});
document.getElementById('btn-year').addEventListener('click', function(){
  trendChart.data.labels = yearLabels;
  trendChart.data.datasets[0].data = yearValues;
  trendChart.update();
  setActive('year');
});
</script>

</body>
</html>
