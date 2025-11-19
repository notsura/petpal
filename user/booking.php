<?php
session_start();
require_once '../includes/db_connect.php';

// Ensure sitter id
if (!isset($_GET['id'])) {
    die("Invalid request. No sitter selected.");
}
$sitter_id = (int)$_GET['id'];

// Optional: fetch sitter for header
$sitterStmt = $conn->prepare("SELECT full_name, profile_photo_path FROM sitters WHERE id = ?");
$sitterStmt->execute([$sitter_id]);
$sitter = $sitterStmt->fetch(PDO::FETCH_ASSOC);

// Fetch sitter services (must include: id, service_name, price, price_type, agreement)
$svcStmt = $conn->prepare("SELECT id, price, price_type, agreement, location, service_name AS display_service_name, availability AS display_availability
                           FROM sitter_services 
                           WHERE sitter_id = ? AND status = 'active'");
$svcStmt->execute([$sitter_id]);
$services = $svcStmt->fetchAll(PDO::FETCH_ASSOC);




?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>PawPal | Book Services</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  :root{
    --primary:#6a11cb;
    --primary-2:#2575fc;
    --bg:#f5f7fb;
    --card:#ffffff;
    --muted:#6b7280;
    --text:#111827;
    --ring:rgba(106,17,203,.12);
    --shadow:0 10px 30px rgba(0,0,0,.08);
    --radius:16px;
  }
  *{box-sizing:border-box}
  html,body{margin:0;padding:0}
  body{
    font-family:'Inter',system-ui,Segoe UI,Roboto,Arial,sans-serif;
    background:linear-gradient(120deg,#f8faff 0%, #eef3ff 100%);
    color:var(--text);
  }
  .wrap{
    max-width:1200px;
    margin:40px auto;
    padding:0 16px;
  }

  /* Header */
  .hero{
    position:relative;
    background:linear-gradient(135deg,var(--primary),var(--primary-2));
    color:#fff;
    border-radius:24px;
    padding:28px 28px 24px 28px;
    box-shadow:var(--shadow);
    overflow:hidden;
  }
  .hero::after{
    content:'';
    position:absolute;
    right:-80px; top:-80px;
    width:220px; height:220px;
    border-radius:50%;
    background:radial-gradient(closest-side,rgba(255,255,255,.25),transparent);
    filter:blur(1px);
  }
  .heroRow{
    display:flex; align-items:center; gap:16px;
  }
  .avatar{
    width:64px; height:64px; border-radius:50%; object-fit:cover;
    border:3px solid rgba(255,255,255,.4);
    box-shadow:0 8px 20px rgba(0,0,0,.12);
  }
  .hero h1{margin:0; font-size:24px; letter-spacing:-.2px}
  .hero p{margin:4px 0 0; opacity:.9}

  /* Layout */
  .grid{
    display:grid;
    grid-template-columns: 1.15fr .85fr;
    gap:20px;
    margin-top:20px;
  }
  @media (max-width: 980px){
    .grid{grid-template-columns:1fr}
  }

  /* Card */
  .card{
    background:var(--card);
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    padding:22px;
  }
  .card h2{
    margin:0 0 14px;
    font-size:18px; font-weight:700;
  }
  .subtle{color:var(--muted); font-size:14px}

  /* Stepper */
  .stepper{
    display:flex; gap:18px; align-items:center; margin-bottom:14px;
  }
  .step{
    display:flex; align-items:center; gap:10px;
  }
  .dot{
    width:28px; height:28px; border-radius:50%;
    display:grid; place-items:center; font-weight:700;
    background:#eef2ff; color:#4f46e5;
    box-shadow:0 0 0 4px rgba(79,70,229,.12);
  }
  .step.active .dot{ background:#4f46e5; color:#fff; }
  .bar{
    height:2px; flex:1; background:#e5e7eb; position:relative;
  }
  .barFill{
    position:absolute; left:0; top:0; bottom:0;
    background:#4f46e5; width:0%; transition:width .35s ease;
  }

  /* Services grid */
  .services{
    display:grid; gap:14px;
    grid-template-columns:repeat(auto-fill, minmax(240px,1fr));
  }
  .svc{
    position:relative;
    border:1px solid #eef0f6;
    background:linear-gradient(180deg,#fff, #f9fbff);
    padding:16px 14px;
    border-radius:14px;
    transition:.22s ease;
    cursor:pointer;
  }
  .svc:hover{ transform:translateY(-4px); box-shadow:0 10px 20px rgba(0,0,0,.06); border-color:#dfe6ff; }
  .svc.selected{ outline:3px solid rgba(79,70,229,.22); box-shadow:0 12px 24px rgba(79,70,229,.12); }
  .svc h3{ margin:0 0 6px; font-size:16px; }
  .priceTag{
    display:inline-block; font-size:13px; font-weight:700;
    background:#eef2ff; color:#4f46e5; padding:6px 10px; border-radius:999px;
  }
  .svc input[type="checkbox"]{
    position:absolute; right:12px; top:12px; transform:scale(1.2); accent-color:#4f46e5; cursor:pointer;
  }

  /* Forms */
  .field{ margin-bottom:14px; }
  .label{ font-size:13px; font-weight:600; margin-bottom:6px; display:block; }
  .req::after{ content:'*'; color:#ef4444; margin-left:4px; }
  .input, .textarea, .select{
    width:100%; border:1.5px solid #e5e7eb; border-radius:12px; background:#fff;
    padding:12px 14px; font-size:14px; transition:border-color .2s, box-shadow .2s;
  }
  .input:focus, .textarea:focus, .select:focus{
    border-color:#4f46e5; box-shadow:0 0 0 4px rgba(79,70,229,.15); outline:0;
  }
  .textarea{ min-height:110px; resize:vertical; }

  .grid2{ display:grid; gap:12px; grid-template-columns:1fr 1fr; }
  @media (max-width:720px){ .grid2{ grid-template-columns:1fr; } }

  /* Agreements */
  .agreements .agreeBox{
    background:#f3f6ff; border:1px solid #e3e9ff; padding:14px; border-radius:12px; max-height:220px; overflow:auto;
  }
  .agreements .terms{
    background:#f8fafc; border:1px solid #e5e7eb; padding:14px; border-radius:12px;
  }
  .tick{ display:flex; align-items:flex-start; gap:10px; margin-top:10px; font-size:14px}
  .tick input{ transform:translateY(3px); accent-color:#4f46e5;}

  /* Summary */
  .summary h3{ margin:0 0 10px; font-size:16px; }
  .sumRow{ display:flex; justify-content:space-between; align-items:center; font-size:14px; margin:6px 0; color:#374151;}
  .sumRow.total{ font-weight:800; font-size:16px; color:#111; padding-top:8px; border-top:1px dashed #e5e7eb; }
  .pill{
    display:inline-block; padding:6px 10px; border-radius:999px; background:#f3f4f6; font-size:12px; color:#374151;
  }

  /* Nav buttons */
  .actions{ display:flex; justify-content:space-between; gap:12px; margin-top:18px; }
  .btn{
    padding:14px 18px; border:none; border-radius:12px; font-weight:700; cursor:pointer; transition:.22s;
  }
  .muted{ background:#eef2ff; color:#4338ca; }
  .muted:hover{ filter:brightness(.95); }
  .primary{
    background:linear-gradient(90deg,#4f46e5,#6d28d9); color:#fff;
    box-shadow:0 10px 18px rgba(79,70,229,.22);
  }
  .primary:hover{ transform:translateY(-1px); box-shadow:0 12px 22px rgba(79,70,229,.28); }
  .ghost{ background:#e5e7eb; }
  .ghost:hover{ filter:brightness(.95); }

  /* Hide steps utility */
  .stepPanel{ display:none; }
  .stepPanel.active{ display:block; animation:fade .28s ease; }
  @keyframes fade{ from{opacity:.5; transform:translateY(6px)} to{opacity:1; transform:none} }

  /* Sticky summary on desktop */
  .sticky{ position:sticky; top:18px; }
</style>
</head>
<body>
<div class="wrap">

  <!-- Header -->
  <div class="hero">
    <div class="heroRow">
      <img class="avatar" src="<?php echo !empty($sitter['profile_photo_path']) ? '../uploads/sitters/'.$sitter['profile_photo_path'] : 'https://api.dicebear.com/7.x/identicon/svg?seed=pawpal'; ?>" alt="Sitter">
      <div>
        <h1>Book services with <?php echo htmlspecialchars($sitter['full_name'] ?? 'your sitter'); ?></h1>
        <p class="subtle"><i class="fa-solid fa-shield-dog"></i> Trusted care • Clear pricing • Easy steps</p>
      </div>
    </div>
  </div>

  <form action="confirm_booking.php" method="POST" id="bookingForm">
    <input type="hidden" name="sitter_id" value="<?php echo $sitter_id; ?>">

    <div class="grid">

      <!-- Left: Main content / steps -->
      <div>

        <!-- Stepper -->
        <div class="card">
          <div class="stepper" aria-label="progress">
            <div class="step step1 active"><div class="dot">1</div><div>Services</div></div>
            <div class="bar"><div class="barFill" id="barFill" style="width:0%"></div></div>
            <div class="step step2"><div class="dot">2</div><div>Details</div></div>
            <div class="bar"></div>
            <div class="step step3"><div class="dot">3</div><div>Agreements</div></div>
            <div class="bar"></div>
            <div class="step step4"><div class="dot">4</div><div>Confirm</div></div>
          </div>
        </div>

        <!-- STEP 1: SERVICES -->
        <div class="card stepPanel active" data-step="1">
          <h2><i class="fa-solid fa-list-check"></i> Choose your services</h2>
          <p class="subtle">Pick one or more — pricing shows per <em>type</em> (e.g., hour/day).</p>

          <div class="services" id="servicesGrid">
            <?php foreach($services as $svc): ?>
              <label class="svc" data-id="<?= (int)$svc['id']; ?>">
                <h3>🐾 <?= htmlspecialchars($svc['display_service_name']); ?></h3>
                <div class="priceTag">₹<?= htmlspecialchars($svc['price']); ?> / <?= htmlspecialchars($svc['price_type']); ?></div>
                <div class="subtle" style="margin-top:6px; font-size:13px;">
                  <strong>Location:</strong> <?= htmlspecialchars($svc['location']); ?><br>
                  <strong>Availability:</strong> <?= htmlspecialchars($svc['display_availability']); ?> <br>
                </div>
                <input
                  type="checkbox"
                  class="svc-check"
                  name="services[]"
                  value="<?= (int)$svc['id']; ?>"
                  data-name="<?= htmlspecialchars($svc['display_service_name']); ?>"
                  data-price="<?= htmlspecialchars($svc['price']); ?>"
                  data-type="<?= htmlspecialchars($svc['price_type']); ?>"
                  data-location="<?= htmlspecialchars($svc['location']); ?>"
                  data-availability="<?= htmlspecialchars($svc['display_availability']); ?>"
                  data-agreement="<?= htmlspecialchars($svc['agreement']); ?>"
                >
              </label>
            <?php endforeach; ?>
          </div>

          <!-- Service Agreement preview (Step 1) -->
          <div style="margin-top:16px">
            <h3 class="subtle">Service agreement preview</h3>
            <div class="agreements agreeBox" id="servicePreview">Select a service to preview its agreement here.</div>
          </div>

          <div class="grid2" style="margin-top:14px">
            <div class="field">
              <label class="label req" for="service_date"><i class="fa-regular fa-calendar"></i> Date</label>
              <input class="input" type="date" id="service_date" name="service_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="field">
              <label class="label req" for="service_time"><i class="fa-regular fa-clock"></i> Time (check availability)</label>
              <input class="input" type="time" id="service_time" name="service_time">
            </div>
          </div>

          <div class="actions">
            <button type="button" class="btn muted" onclick="history.back()"><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button type="button" class="btn primary" id="toStep2">Continue to Details <i class="fa-solid fa-arrow-right"></i></button>
          </div>
        </div>

        
<?php
// Fetch user's pets (before HTML, near other queries)
$user_id = $_SESSION['user_id'];
$petStmt = $conn->prepare("SELECT * FROM pets WHERE user_id = ?");
$petStmt->execute([$user_id]);
$pets = $petStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- STEP 2: DETAILS -->
<div class="card stepPanel" data-step="2">
  <h2><i class="fa-solid fa-user"></i> Your details</h2>

  <div class="grid2">
    <div class="field">
      <label class="label req" for="user_name">Full name</label>
      <input class="input" type="text" id="user_name" name="user_name" required>
    </div>
    <div class="field">
      <label class="label req" for="user_email">Email</label>
      <input class="input" type="email" id="user_email" name="user_email" required>
    </div>
  </div>

  <div class="grid2">
    <div class="field">
      <label class="label req" for="user_phone">Phone</label>
      <input class="input" type="tel" id="user_phone" name="user_phone" required>
    </div>
    <div class="field">
      <label class="label req" for="user_address">Address</label>
      <input class="input" type="text" id="user_address" name="user_address" required>
    </div>
  </div>

  <div class="grid2">
    <div class="field">
      <label class="label req" for="em_name">Emergency contact name</label>
      <input class="input" type="text" id="em_name" name="emergency_name" required>
    </div>
    <div class="field">
      <label class="label req" for="em_phone">Emergency contact phone</label>
      <input class="input" type="tel" id="em_phone" name="emergency_phone" required>
    </div>
  </div>

  <div class="field">
    <label class="label req" for="em_rel">Emergency contact relation</label>
    <input class="input" type="text" id="em_rel" name="emergency_relation" required>
  </div>

  <!-- New: Pet Selection -->
  <div class="field">
    <label class="label req">Select your pet</label>
    <?php if ($pets): ?>
      <div class="pet-cards">
        <?php foreach ($pets as $pet): ?>
          <label class="pet-card">
            <input type="radio" name="pet_id" value="<?= $pet['id'] ?>" required hidden>
            <div class="card-content">
              <img src="../uploads/pets/<?= htmlspecialchars($pet['photo']) ?>" alt="<?= htmlspecialchars($pet['name']) ?>">
              <h4><?= htmlspecialchars($pet['name']) ?></h4>
              <p>Type: <?= htmlspecialchars($pet['type']) ?></p>
              <p>Age: <?= htmlspecialchars($pet['age']) ?> yrs</p>
            </div>
          </label>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="no-pets">You don’t have any pets yet. <a href="add_pet.php">Add one</a>.</p>
    <?php endif; ?>
  </div>

  <!-- Optional notes -->
  <div class="field">
    <label class="label" for="pet_note">Pet notes (temperament, meds, etc.)</label>
    <textarea class="textarea" id="pet_note" name="pet_note"></textarea>
  </div>

  <div class="actions">
    <button type="button" class="btn ghost" data-back><i class="fa-solid fa-arrow-left"></i> Back</button>
    <button type="button" class="btn primary" id="toStep3">Continue to Agreements <i class="fa-solid fa-arrow-right"></i></button>
  </div>
</div>

<style>
.pet-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-top: 10px;
}
.pet-card {
  cursor: pointer;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  overflow: hidden;
  transition: 0.3s;
}
.pet-card:hover {
  border-color: var(--primary);
  box-shadow: 0 6px 16px rgba(0,0,0,0.08);
}
.pet-card input:checked + .card-content,
.pet-card:has(input:checked) {
  border: 2px solid var(--primary);
  background: #f9faff;
}
.card-content {
  padding: 12px;
  text-align: center;
}
.card-content img {
  width: 100%;
  height: 120px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 8px;
}
.card-content h4 {
  margin: 5px 0;
  color: #333;
}
.card-content p {
  margin: 2px 0;
  font-size: 13px;
  color: #666;
}
.no-pets {
  font-size: 14px;
  color: #888;
}
.no-pets a {
  color: var(--primary);
  font-weight: 600;
  text-decoration: none;
}
</style>




        <!-- STEP 3: AGREEMENTS -->
        <div class="card stepPanel agreements" data-step="3">
          <h2><i class="fa-solid fa-file-contract"></i> Agreements</h2>

          <h3 class="subtle" style="margin:6px 0 8px">Service agreement (for selected services)</h3>
          <div class="agreeBox" id="sitterAgreements">
            <em>Select services to load the service agreement(s) here.</em>
          </div>

          <div class="tick">
            <input type="checkbox" id="agree_sitter">
            <label for="agree_sitter">I have read and agree to the service agreement(s) for my selected services.</label>
          </div>

          <h3 class="subtle" style="margin:14px 0 8px">Website Terms & Conditions</h3>
          <div class="terms">
            <ul style="margin:0 0 6px 18px; padding:0; line-height:1.7">
              <li>PawPal is a platform connecting pet owners and sitters.</li>
              <!--<li>Payments are securely handled until service completion.</li>-->
              <li>Check the sitter Agreements and cancellation policies.</li>
              <li>PawPal may suspend accounts for violations, fraud, or abuse.</li>
              <li>Users must provide accurate information and ensure safe handovers.</li>
            </ul>
          </div>
          <div class="tick">
            <input type="checkbox" id="agree_terms">
            <label for="agree_terms">I agree to PawPal’s Terms & Conditions.</label>
          </div>

          <div class="actions">
            <button type="button" class="btn ghost" data-back><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button type="button" class="btn primary" id="toStep4">Continue to Confirm <i class="fa-solid fa-arrow-right"></i></button>
          </div>
        </div>

        <!-- STEP 4: CONFIRM -->
        <div class="card stepPanel" data-step="4">
          <h2><i class="fa-solid fa-check-circle"></i> Confirm Booking</h2>

          <div style="margin-bottom:12px">
            <h3 class="subtle">Services</h3>
            <div id="confirmServices" class="agreeBox">No services selected.</div>
          </div>

          <div style="margin-bottom:12px">
            <h3 class="subtle">Booking details</h3>
            <div class="card" style="padding:12px">
              <div class="sumRow"><span>Name</span><span id="confirmName" class="pill">—</span></div>
              <div class="sumRow"><span>Email</span><span id="confirmEmail" class="pill">—</span></div>
              <div class="sumRow"><span>Phone</span><span id="confirmPhone" class="pill">—</span></div>
              <div class="sumRow"><span>Address</span><span id="confirmAddress" class="pill">—</span></div>
              <div class="sumRow"><span>Emergency</span><span id="confirmEmergency" class="pill">—</span></div>
              <div class="sumRow"><span>Date</span><span id="confirmDate" class="pill">—</span></div>
              <div class="sumRow"><span>Time</span><span id="confirmTime" class="pill">—</span></div>
            </div>
          </div>

          <div style="margin-top:12px">
            <h3 class="subtle">Price summary</h3>
            <div class="card" style="padding:12px">
              <div class="sumRow"><span>Subtotal</span><strong id="confirmSubtotal">₹0</strong></div>
              <div class="sumRow"><span>Platform fee</span><span class="pill">₹0</span></div>
              <div class="sumRow total"><span>Total</span><strong id="confirmTotal">₹0</strong></div>
            </div>
          </div>

          <div class="actions" style="margin-top:16px">
            <button type="button" class="btn ghost" data-back><i class="fa-solid fa-arrow-left"></i> Back</button>
            <button type="submit" class="btn primary" id="finalSubmit"><i class="fa-solid fa-check"></i> Confirm Booking</button>
          </div>
        </div>

      </div>

      <!-- Right: Live Summary -->
      <aside class="card sticky">
        <h2><i class="fa-solid fa-receipt"></i> Summary</h2>

        <div class="summary" id="summaryBox">
          <h3>Selected services</h3>
          <div id="sumServices" class="subtle">No services selected yet.</div>

          <div style="margin-top:14px">
            <div class="sumRow"><span>Date</span><span id="sumDate" class="pill">—</span></div>
            <div class="sumRow"><span>Time</span><span id="sumTime" class="pill">—</span></div>
          </div>

          <div style="margin-top:14px">
            <div class="sumRow"><span>Subtotal</span><strong id="sumSubtotal">₹0</strong></div>
            <div class="sumRow"><span>Platform fee</span><span class="pill">₹0</span></div>
            <div class="sumRow total"><span>Total</span><strong id="sumTotal">₹0</strong></div>
          </div>
        </div>
      </aside>

    </div><!-- /grid -->
  </form>
</div>

<script>
(function(){
  const INR = new Intl.NumberFormat('en-IN', { style:'currency', currency:'INR', maximumFractionDigits:0 });

  const panels = document.querySelectorAll('.stepPanel');
  const barFill = document.getElementById('barFill');
  const stepEls = [document.querySelector('.step1'), document.querySelector('.step2'), document.querySelector('.step3'), document.querySelector('.step4')];
  let step = 1;

  const servicesGrid = document.getElementById('servicesGrid');
  // we will query checkboxes dynamically where needed
  function getSvcChecks(){ return document.querySelectorAll('.svc-check'); }

  const sumServices = document.getElementById('sumServices');
  const sumSubtotal = document.getElementById('sumSubtotal');
  const sumTotal = document.getElementById('sumTotal');
  const sumDate = document.getElementById('sumDate');
  const sumTime = document.getElementById('sumTime');

  const dateInput = document.getElementById('service_date');
  const timeInput = document.getElementById('service_time');

  const servicePreview = document.getElementById('servicePreview');
  const sitterAgreements = document.getElementById('sitterAgreements');
  const agreeSitter = document.getElementById('agree_sitter');
  const agreeTerms = document.getElementById('agree_terms');

  const toStep2 = document.getElementById('toStep2');
  const toStep3 = document.getElementById('toStep3');
  const toStep4 = document.getElementById('toStep4');

  // confirm step elements
  const confirmServices = document.getElementById('confirmServices');
  const confirmName = document.getElementById('confirmName');
  const confirmEmail = document.getElementById('confirmEmail');
  const confirmPhone = document.getElementById('confirmPhone');
  const confirmAddress = document.getElementById('confirmAddress');
  const confirmEmergency = document.getElementById('confirmEmergency');
  const confirmDate = document.getElementById('confirmDate');
  const confirmTime = document.getElementById('confirmTime');
  const confirmSubtotal = document.getElementById('confirmSubtotal');
  const confirmTotal = document.getElementById('confirmTotal');

  // Update selected card visual, summary and agreement preview
  servicesGrid.addEventListener('change', (e)=>{
    if(e.target.classList.contains('svc-check')){
      const card = e.target.closest('.svc');
      card.classList.toggle('selected', e.target.checked);
      refreshSummary();
      refreshAgreements();
      refreshServicePreview();
    }
  });

  // Date/time -> summary
  [dateInput, timeInput].forEach(el=>{
    el.addEventListener('input', ()=>{
      sumDate.textContent = dateInput.value || '—';
      sumTime.textContent = timeInput.value || '—';
    });
  });

  function getSelectedServices(){
    const arr = [];
    getSvcChecks().forEach(ch=>{
      if(ch.checked){
        arr.push({
          id: ch.value,
          name: ch.dataset.name,
          price: Number(ch.dataset.price || 0),
          type: ch.dataset.type,
          agreement: ch.dataset.agreement || ''
        });
      }
    });
    return arr;
  }

  function refreshSummary(){
    const selected = getSelectedServices();
    if(!selected.length){
      sumServices.innerHTML = '<span class="subtle">No services selected yet.</span>';
    } else {
      sumServices.innerHTML = selected.map(s=>{
        return `<div class="sumRow"><span>${escapeHTML(s.name)} <span class="pill">/ ${escapeHTML(s.type)}</span></span><strong>${INR.format(s.price)}</strong></div>`;
      }).join('');
    }
    const subtotal = selected.reduce((a,b)=>a + (b.price||0), 0);
    sumSubtotal.textContent = INR.format(subtotal);
    sumTotal.textContent = INR.format(subtotal); // platform fee = 0 for now
    // date/time already handled by inputs
  }

  function refreshAgreements(){
    const selected = getSelectedServices();
    if(!selected.length){
      sitterAgreements.innerHTML = '<em>Select services to load the service agreement(s) here.</em>';
      return;
    }
    sitterAgreements.innerHTML = selected.map(s=>{
      return `<div style="margin-bottom:10px">
        <strong>${escapeHTML(s.name)}</strong>
        <div style="font-size:14px; color:#374151; margin-top:6px; white-space:pre-wrap;">${escapeHTML(s.agreement)}</div>
      </div>`;
    }).join('<hr style="border:none;border-top:1px dashed #e5e7eb;margin:10px 0">');
  }

  // show service preview (step 1) — concatenates agreements of selected services
  function refreshServicePreview(){
    const selected = getSelectedServices();
    if(!selected.length){
      servicePreview.innerHTML = 'Select a service to preview its agreement here.';
      return;
    }
    servicePreview.innerHTML = selected.map(s=>{
      return `<div style="margin-bottom:10px">
        <strong>${escapeHTML(s.name)}</strong>
        <div style="font-size:14px; color:#374151; margin-top:6px; white-space:pre-wrap;">${escapeHTML(s.agreement)}</div>
      </div>`;
    }).join('<hr style="border:none;border-top:1px dashed #e5e7eb;margin:10px 0">');
  }

  // Step navigation
  const backButtons = document.querySelectorAll('[data-back]');
  backButtons.forEach(btn=> btn.addEventListener('click', ()=> gotoStep(step-1)));

  toStep2.addEventListener('click', ()=>{
    const selected = getSelectedServices();
    if(!selected.length){ alert('Please select at least one service.'); return; }
    if(!dateInput.value){ alert('Please select a preferred date.'); return; }
    gotoStep(2);
  });

  toStep3 && toStep3.addEventListener('click', ()=>{
    // validate details
    const reqIds = ['user_name','user_email','user_phone','user_address','em_name','em_phone','em_rel'];
    for(const id of reqIds){
      const el = document.getElementById(id);
      if(!el || !el.value.trim()){
        el?.focus();
        alert('Please fill all required details.');
        return;
      }
    }
    // load agreements
    refreshAgreements();
    gotoStep(3);
  });

  toStep4 && toStep4.addEventListener('click', ()=>{
    // check agreement checkboxes
    if(!agreeSitter.checked){
      alert('Please accept the service agreement(s) before continuing.');
      return;
    }
    if(!agreeTerms.checked){
      alert('Please accept PawPal Terms & Conditions before continuing.');
      return;
    }
    // prepare confirm page
    prepareConfirmStep();
    gotoStep(4);
  });

  function prepareConfirmStep(){
    const selected = getSelectedServices();
    if(!selected.length){
      confirmServices.innerHTML = '<em>No services selected.</em>';
    } else {
      confirmServices.innerHTML = selected.map(s=>{
        return `<div style="margin-bottom:8px"><strong>${escapeHTML(s.name)}</strong> <span class="pill">/${escapeHTML(s.type)}</span> <strong style="float:right">${INR.format(s.price)}</strong></div>`;
      }).join('');
    }

    // fill user details
    confirmName.textContent = document.getElementById('user_name').value || '—';
    confirmEmail.textContent = document.getElementById('user_email').value || '—';
    confirmPhone.textContent = document.getElementById('user_phone').value || '—';
    confirmAddress.textContent = document.getElementById('user_address').value || '—';
    confirmEmergency.textContent = (document.getElementById('em_name').value ? document.getElementById('em_name').value + ' (' + document.getElementById('em_phone').value + ')' : '—');
    confirmDate.textContent = dateInput.value || '—';
    confirmTime.textContent = timeInput.value || '—';

    const subtotal = selected.reduce((a,b)=>a + (b.price||0), 0);
    confirmSubtotal.textContent = INR.format(subtotal);
    confirmTotal.textContent = INR.format(subtotal);
  }

  function gotoStep(n){
    step = Math.min(4, Math.max(1, n));
    panels.forEach(p => p.classList.toggle('active', Number(p.dataset.step) === step));
    stepEls.forEach((s, i) => s.classList.toggle('active', (i+1) === step));
    // progress fill: 0%, 33%, 66%, 100%
    barFill.style.width = (step === 1 ? '0%' : step === 2 ? '33%' : step === 3 ? '66%' : '100%');
    window.scrollTo({top:0, behavior:'smooth'});
  }

  // Final submit guard - form should have all required inputs
  document.getElementById('bookingForm').addEventListener('submit', (e)=>{
    const selected = getSelectedServices();
    if(selected.length === 0){
      alert('Please select at least one service.'); e.preventDefault(); return;
    }
    if(!agreeSitter.checked || !agreeTerms.checked){
      alert('Please agree to the service agreement(s) and the website terms.'); e.preventDefault(); return;
    }
    // everything OK -> form submits to confirm_booking.php
  });

  // Helpers
  function escapeHTML(str){
    return String(str||'').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
  }

  // initialize UI
  refreshSummary();
  refreshAgreements();
  refreshServicePreview();

})();
</script>
</body>
</html>
