<?php
session_start();
$error = $_SESSION['register_error'] ?? '';
unset($_SESSION['register_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sitter Registration – PawPal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
      body {
          background: linear-gradient(135deg, #f5f9ff, #e6eefc);
          padding-top: 40px;
          font-family: 'Segoe UI', sans-serif;
      }
      .form-card {
          max-width: 720px;
          margin: auto;
          background: #fff;
          border-radius: 15px;
          box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
          padding: 40px;
          position: relative;
          animation: fadeIn 0.4s ease-in-out;
      }
      @keyframes fadeIn { from { opacity:0; transform:translateY(20px);} to{opacity:1; transform:translateY(0);} }
      h2 { font-weight:700; color:#0d6efd; text-align:center; margin-bottom:30px; }
      .step-circle { width:40px;height:40px;border-radius:50%;background:#d6d8db;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:bold;transition:background 0.3s; }
      .step-circle.active { background:#0d6efd; }
      .form-control, .form-check-input { border-radius:10px; transition:all 0.3s; }
      .form-control:focus { border-color:#0d6efd; box-shadow:0 0 6px rgba(13,110,253,0.3);}
      .btn { border-radius:10px; padding:10px 20px; font-weight:600; transition:all 0.3s;}
      .btn-primary:hover, .btn-success:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(0,0,0,0.1);}
  </style>
</head>
<body>
<div class="form-card">

  <h2>Sitter Registration – PawPal</h2>

  <?php if($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form id="sitterForm" method="POST" enctype="multipart/form-data" action="sitter_register_action.php" onsubmit="return validatePasswords();">

      <!-- Step indicator -->
      <div class="d-flex justify-content-between mb-4">
          <div class="step-circle active" id="indicator1">1</div>
          <div class="step-circle" id="indicator2">2</div>
          <div class="step-circle" id="indicator3">3</div>
      </div>

      <!-- Step 1 -->
      <div class="step-box active" id="step1">
          <h5 class="text-primary mb-3">Step 1: Basic Info</h5>
          <div class="mb-3">
              <label class="form-label">Full Name</label>
              <input type="text" class="form-control" name="full_name" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Mobile Number</label>
              <input type="text" class="form-control" name="mobile" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Date of Birth</label>
              <input type="date" class="form-control" id="dob" name="dob" required>
              <div class="form-text">We'll use this to calculate your age.</div>
          </div>
          <div class="mb-3">
              <label class="form-label">Age</label>
              <input type="number" class="form-control" id="age" name="age" readonly required>
          </div>
          <script>
          (function(){
              const dob = document.getElementById('dob');
              const age = document.getElementById('age');
              function setMax() { const t=new Date(); dob.max = t.toISOString().split("T")[0]; }
              function calcAge() { if(!dob.value){ age.value=""; return;} let b=new Date(dob.value); let t=new Date(); let y=t.getFullYear()-b.getFullYear(); const m=t.getMonth()-b.getMonth(); if(m<0 || (m===0 && t.getDate()<b.getDate())) y--; age.value = y>=0?y:""; }
              document.addEventListener('DOMContentLoaded', setMax); window.addEventListener('load', calcAge); dob.addEventListener('change', calcAge);
          })();
          </script>

          <div class="mb-3">
              <label class="form-label">Gender</label>
              <select class="form-select" name="gender" required>
                  <option value="" disabled selected>Select your gender</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
              </select>
          </div>

          <div class="mb-3">
              <label class="form-label">Address</label>
              <input type="text" class="form-control" name="address" placeholder="Street, City, State, PIN" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Location</label>
              <input type="text" class="form-control" name="location" placeholder="City" required>
          </div>

          <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group">
                  <input type="password" class="form-control" id="password" name="password" required>
                  <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('password')">👁</button>
              </div>
              <div class="form-text text-danger" id="passwordError"></div>
          </div>
          <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <div class="input-group">
                  <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                  <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">👁</button>
              </div>
              <div class="form-text text-danger" id="confirmError"></div>
          </div>

          <div class="mb-3">
              <label class="form-label">Profile Photo</label>
              <input type="file" class="form-control" name="profile_photo" accept=".jpg,.png" required>
          </div>

          <div class="d-flex justify-content-between">
              <a href="../index.php" class="btn btn-outline-primary">Home</a>
              <button type="button" class="btn btn-primary" onclick="nextStep(2)">Next</button>
          </div>
      </div>

      <!-- Step 2 -->
      <div class="step-box" id="step2" style="display:none;">
          <h5 class="text-primary mb-3">Step 2: Experience & Skills</h5>
          <div class="mb-3">
              <label class="form-label">Years of Experience</label>
              <input type="number" class="form-control" name="experience" required min="0">
          </div>
          <div class="mb-3">
              <label class="form-label">Types of Pets</label><br>
              <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" name="pet_types[]" value="Dog"> Dog
              </div>
              <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" name="pet_types[]" value="Cat"> Cat
              </div>
              <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" name="pet_types[]" value="Bird"> Bird
              </div>
              <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" name="pet_types[]" value="Other"> Other
              </div>
          </div>
          <div class="mb-3">
              <label class="form-label">Experience Details / Skills</label>
              <textarea class="form-control" name="experience_details" rows="3" required></textarea>
          </div>
          <div class="mb-3">
              <label class="form-label">Worked Before?</label>
              <div class="form-check">
                  <input class="form-check-input" type="radio" name="worked_before" id="worked_yes" value="Yes" required>
                  <label class="form-check-label" for="worked_yes">Yes</label>
              </div>
              <div class="form-check">
                  <input class="form-check-input" type="radio" name="worked_before" id="worked_no" value="No">
                  <label class="form-check-label" for="worked_no">No</label>
              </div>
          </div>
          <div class="mb-3">
              <label class="form-label">Short Bio</label>
              <textarea class="form-control" name="bio" rows="3" required></textarea>
          </div>
          <div class="d-flex justify-content-between">
              <button type="button" class="btn btn-secondary" onclick="nextStep(1)">Back</button>
              <button type="button" class="btn btn-primary" onclick="nextStep(3)">Next</button>
          </div>
      </div>

      <!-- Step 3 -->
      <div class="step-box" id="step3" style="display:none;">
          <h5 class="text-primary mb-3">Step 3: Verification</h5>
          <div class="mb-3">
              <label class="form-label">Pet Care Certificate</label>
              <input type="file" class="form-control" name="certificate" accept=".pdf,.jpg,.png" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Government ID Proof</label>
              <input type="file" class="form-control" name="id_proof" accept=".pdf,.jpg,.png" required>
          </div>
          <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="agree" required>
              <label class="form-check-label">I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms & conditions</a>.</label>
          </div>
          <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="confirm_truth" required>
              <label class="form-check-label">I confirm all information is true and accurate.</label>
          </div>
          <div class="d-flex justify-content-between">
              <button type="button" class="btn btn-secondary" onclick="nextStep(2)">Back</button>
              <button type="submit" class="btn btn-success">Submit</button>
          </div>
      </div>

  </form>
</div>

<!-- Terms Modal (same as your previous one) -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Terms & Conditions</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" style="max-height:400px; overflow-y:auto;">
        <strong>1. Purpose</strong><br>PawPal connects pet owners with sitters. Sitters are independent contractors.<br><br>
        <strong>2. Sitter Responsibilities</strong><br>Provide safe care, accurate info, maintain hygiene, respect client property.<br><br>
        <strong>... other terms ...</strong>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function nextStep(step){
    document.querySelectorAll('.step-box').forEach(box=>box.style.display='none');
    document.getElementById('step'+step).style.display='block';
    document.querySelectorAll('.step-circle').forEach((c,i)=>c.classList.toggle('active',i+1===step));
}
function validatePasswords(){
    const p=document.getElementById("password").value;
    const c=document.getElementById("confirm_password").value;
    const strong=/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
    document.getElementById("passwordError").textContent="";
    document.getElementById("confirmError").textContent="";
    if(!strong.test(p)){document.getElementById("passwordError").textContent="Password must include uppercase, lowercase, number, and min 8 chars.";return false;}
    if(p!==c){document.getElementById("confirmError").textContent="Passwords do not match.";return false;}
    return true;
}
function togglePassword(id){
    const field=document.getElementById(id); field.type = field.type==="password"?"text":"password";
}
</script>
</body>
</html>
