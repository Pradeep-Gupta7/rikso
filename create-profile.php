<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Profile – Rikso</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Inter', sans-serif; box-sizing: border-box; }
    body { background: #f5f6fa; min-height: 100vh; margin: 0; }

    /* Header */
    .cp-header { background: white; border-bottom: 1px solid #e8e9ec; padding: 14px 32px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; box-shadow: 0 1px 4px rgba(0,0,0,0.04); }
    .cp-header-right { display: flex; align-items: center; gap: 20px; font-size: 0.875rem; color: #555; }

    /* Progress Steps */
    .progress-strip { background: white; border-bottom: 1px solid #eee; padding: 16px 0; }
    .step-list { display: flex; align-items: center; justify-content: center; gap: 0; }
    .step-item { display: flex; align-items: center; gap: 8px; font-size: 0.875rem; }
    .step-icon { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; flex-shrink: 0; }
    .step-icon.done { background: #198754; color: white; }
    .step-icon.active { background: white; border: 2.5px solid #0d6efd; color: #0d6efd; }
    .step-icon.pending { background: white; border: 2px solid #ced4da; color: #adb5bd; }
    .step-label.done { color: #212529; font-weight: 500; }
    .step-label.active { color: #0d6efd; font-weight: 600; }
    .step-label.pending { color: #adb5bd; }
    .step-connector { width: 60px; height: 1.5px; background: #dee2e6; margin: 0 6px; }
    .step-connector.done { background: #198754; }

    /* Main Layout */
    .cp-main { max-width: 900px; margin: 36px auto; padding: 0 16px 80px; display: flex; gap: 24px; align-items: flex-start; }

    /* Job Card */
    .job-card { background: white; border: 1px solid #e8e9ec; border-radius: 8px; padding: 20px; min-width: 220px; max-width: 240px; flex-shrink: 0; }
    .job-card-title { font-size: 1.1rem; font-weight: 700; color: #111; margin-bottom: 14px; }
    .job-card-meta { display: flex; flex-direction: column; gap: 8px; }
    .job-card-meta-item { display: flex; align-items: center; gap: 7px; font-size: 0.82rem; color: #555; }
    .job-card-meta-item i { color: #adb5bd; font-size: 0.9rem; width: 14px; text-align: center; }
    .job-card-illus { margin-top: 18px; display: flex; justify-content: flex-end; }

    /* Profile Form Card */
    .profile-card { background: white; border: 1px solid #e8e9ec; border-radius: 8px; padding: 28px 32px; flex: 1; }
    .profile-card h5 { font-size: 1.1rem; font-weight: 700; color: #111; margin-bottom: 22px; }
    .profile-company-row { font-size: 0.875rem; color: #555; margin-bottom: 18px; }
    .profile-company-row span { font-weight: 700; color: #111; margin-left: 4px; }
    .profile-label { font-size: 0.875rem; font-weight: 500; color: #333; margin-bottom: 5px; display: block; }
    .profile-input { width: 100%; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px 12px; font-size: 0.875rem; color: #212529; outline: none; transition: border-color 0.15s; font-family: 'Inter', sans-serif; }
    .profile-input:focus { border-color: #86b7fe; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.1); }
    .profile-select { width: 100%; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px 12px; font-size: 0.875rem; color: #6c757d; outline: none; background: white; cursor: pointer; appearance: auto; }
    .profile-select:focus { border-color: #86b7fe; }
    .profile-select.filled { color: #212529; }
    .profile-textarea { width: 100%; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px 12px; font-size: 0.875rem; color: #212529; outline: none; resize: vertical; min-height: 90px; font-family: 'Inter', sans-serif; transition: border-color 0.15s; }
    .profile-textarea:focus { border-color: #86b7fe; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.1); }
    .profile-email-row { font-size: 0.875rem; color: #555; margin-bottom: 4px; }
    .profile-email-row strong { color: #111; font-weight: 600; }
    .pw-wrapper { position: relative; }
    .pw-wrapper .profile-input { padding-right: 40px; }
    .pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #adb5bd; font-size: 1rem; border: none; background: none; padding: 0; }
    .pw-toggle:hover { color: #6c757d; }
    .divider-row { border-top: 1px solid #f1f1f1; margin: 18px 0; }
    .btn-make-live { width: 100%; background: #d0d5db; color: #8a9099; border: none; border-radius: 5px; padding: 12px; font-size: 0.95rem; font-weight: 600; cursor: not-allowed; transition: all 0.2s; font-family: 'Inter', sans-serif; }
    .btn-make-live.ready { background: #0d6efd; color: white; cursor: pointer; }
    .btn-make-live.ready:hover { background: #0b5ed7; }
    .error-msg { color: #dc3545; font-size: 0.75rem; margin-top: 4px; display: none; }
    .error-msg.show { display: block; }
    .mb-field { margin-bottom: 16px; }
  </style>
</head>
<body>

  <!-- Header -->
  <header class="cp-header">
    <a href="index.php">
      <img src="assets/img/logo.png" alt="Rikso" height="34" onerror="this.src='https://via.placeholder.com/110x34?text=Rikso'">
    </a>
    <div class="cp-header-right">
      <span><i class="bi bi-telephone-fill me-1 text-muted"></i> xxxx-xxx-xxxx</span>
      <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-4" style="font-weight:500;">Exit</a>
    </div>
  </header>

  <!-- Progress Strip -->
  <div class="progress-strip">
    <div class="step-list">
      <div class="step-item">
        <div class="step-icon done"><i class="bi bi-check-lg"></i></div>
        <span class="step-label done">Job submitted</span>
      </div>
      <div class="step-connector done"></div>
      <div class="step-item">
        <div class="step-icon active"><i class="bi bi-circle-fill" style="font-size:0.6rem;"></i></div>
        <span class="step-label active">Create profile</span>
      </div>
      <div class="step-connector"></div>
      <div class="step-item">
        <div class="step-icon pending"><i class="bi bi-circle" style="font-size:0.7rem;"></i></div>
        <span class="step-label pending">Job live</span>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="cp-main">

    <!-- Left: Job Summary Card -->
    <div class="job-card">
      <div class="job-card-title" id="jcTitle">Sales Manager</div>
      <div class="job-card-meta">
        <div class="job-card-meta-item"><i class="bi bi-briefcase"></i> <span id="jcExp">2-7 years</span></div>
        <div class="job-card-meta-item"><i class="bi bi-currency-rupee"></i> <span id="jcSalary">Not disclosed</span></div>
        <div class="job-card-meta-item"><i class="bi bi-geo-alt"></i> <span id="jcLocation">Location</span></div>
      </div>
      <div class="job-card-illus">
        <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="8" y="20" width="38" height="28" rx="3" fill="#FFF3CD" stroke="#FFC107" stroke-width="1.5"/>
          <rect x="14" y="14" width="26" height="10" rx="2" fill="#FFE082" stroke="#FFC107" stroke-width="1.5"/>
          <rect x="22" y="10" width="10" height="6" rx="1.5" fill="#FFD54F" stroke="#FFC107" stroke-width="1.2"/>
          <line x1="8" y1="33" x2="46" y2="33" stroke="#FFC107" stroke-width="1.2"/>
          <rect x="20" y="30" width="14" height="10" rx="2" fill="white" stroke="#FFC107" stroke-width="1.2"/>
        </svg>
      </div>
    </div>

    <!-- Right: Profile Form -->
    <div class="profile-card">
      <h5>Create your profile to make this job live</h5>

      <div class="profile-company-row">Company: <span id="pcCompany">Your Company</span></div>

      <div class="mb-field">
        <label class="profile-label">Industry</label>
        <select class="profile-select" id="pcIndustry" onchange="this.classList.add('filled'); checkFormReady()">
          <option value="" disabled selected>Select industry</option>
          <option>IT Services &amp; Consulting</option>
          <option>Analytics / KPO / Research</option>
          <option>BPM / BPO</option>
          <option>Software Product</option>
          <option>Banking / Finance</option>
          <option>Insurance</option>
          <option>Pharma / Biotech</option>
          <option>Medical / Hospital</option>
          <option>Automobile / Auto Ancillary</option>
          <option>Retail / Wholesale</option>
          <option>Education / Training</option>
          <option>Real Estate / Property</option>
          <option>FMCG / Foods / Beverage</option>
          <option>Advertising &amp; Marketing</option>
          <option>Logistics / Supply Chain</option>
          <option>Government / Defence</option>
          <option>Hospitality / Travel</option>
          <option>Agriculture / Forestry</option>
          <option>Other</option>
        </select>
        <div class="error-msg" id="industryErr">Please select an industry</div>
      </div>

      <div class="mb-field">
        <label class="profile-label">Pin code</label>
        <input type="text" class="profile-input" id="pcPincode" placeholder="Enter company pincode" maxlength="6" oninput="this.value=this.value.replace(/\D/g,''); checkFormReady()">
        <div class="error-msg" id="pincodeErr">Please enter a valid 6-digit pin code</div>
      </div>

      <div class="mb-field">
        <label class="profile-label">Company address</label>
        <textarea class="profile-textarea" id="pcAddress" placeholder="Enter company address" oninput="checkFormReady()"></textarea>
        <div class="error-msg" id="addressErr">Please enter company address</div>
      </div>

      <div class="divider-row"></div>

      <div class="profile-email-row mb-field">
        Email: <strong id="pcEmail">your@email.com</strong>
      </div>

      <div class="mb-field">
        <label class="profile-label">Create password</label>
        <div class="pw-wrapper">
          <input type="password" class="profile-input" id="pcPassword" placeholder="Enter new password" oninput="checkFormReady()">
          <button class="pw-toggle" onclick="togglePW()" type="button" id="pwToggleBtn">
            <i class="bi bi-eye-slash" id="pwIcon"></i>
          </button>
        </div>
        <div class="error-msg" id="passwordErr">Password must be at least 6 characters</div>
      </div>

      <button class="btn-make-live" id="btnMakeLive" onclick="submitProfile()">Make this job live</button>
    </div>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Pull job details from sessionStorage (set by post-job.php on submit)
    const jobData = (() => {
      try { return JSON.parse(sessionStorage.getItem('rikso_job') || '{}'); } catch { return {}; }
    })();

    if (jobData.jobTitle)    document.getElementById('jcTitle').textContent   = jobData.jobTitle;
    if (jobData.company)     { document.getElementById('jcTitle');  document.getElementById('pcCompany').textContent = jobData.company; }
    if (jobData.expMin != null) document.getElementById('jcExp').textContent = `${jobData.expMin}-${jobData.expMax} years`;
    if (jobData.salary)      document.getElementById('jcSalary').textContent  = jobData.salary;
    if (jobData.location)    document.getElementById('jcLocation').textContent = jobData.location;
    if (jobData.email)       document.getElementById('pcEmail').textContent    = jobData.email;

    function togglePW() {
      const inp  = document.getElementById('pcPassword');
      const icon = document.getElementById('pwIcon');
      if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye';
      } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye-slash';
      }
    }

    function checkFormReady() {
      const industry = document.getElementById('pcIndustry').value;
      const pincode  = document.getElementById('pcPincode').value;
      const address  = document.getElementById('pcAddress').value.trim();
      const password = document.getElementById('pcPassword').value;
      const ready = industry && pincode.length === 6 && address.length > 0 && password.length >= 6;
      const btn = document.getElementById('btnMakeLive');
      btn.classList.toggle('ready', ready);
    }

    function submitProfile() {
      const btn = document.getElementById('btnMakeLive');
      if (!btn.classList.contains('ready')) return;

      let valid = true;

      const industry = document.getElementById('pcIndustry').value;
      const industryErr = document.getElementById('industryErr');
      industryErr.classList.toggle('show', !industry);
      if (!industry) valid = false;

      const pincode = document.getElementById('pcPincode').value;
      const pincodeErr = document.getElementById('pincodeErr');
      pincodeErr.classList.toggle('show', pincode.length !== 6);
      if (pincode.length !== 6) valid = false;

      const address = document.getElementById('pcAddress').value.trim();
      const addressErr = document.getElementById('addressErr');
      addressErr.classList.toggle('show', !address);
      if (!address) valid = false;

      const password = document.getElementById('pcPassword').value;
      const passwordErr = document.getElementById('passwordErr');
      passwordErr.classList.toggle('show', password.length < 6);
      if (password.length < 6) valid = false;

      if (!valid) return;

      btn.textContent = 'Processing…';
      btn.classList.remove('ready');
      btn.style.cursor = 'not-allowed';

      // Simulate API call then redirect
      setTimeout(() => {
        alert('🎉 Your job is now live on Rikso!');
        window.location.href = 'index.php';
      }, 1500);
    }
  </script>
</body>
</html>
