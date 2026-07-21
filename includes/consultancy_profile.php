<!-- PROFILE & SETTINGS VIEW -->
<div id="view-profile" class="admin-view">
  <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 1rem;">
    <h5 class="mb-0 fw-bold"><i class="bi bi-person-fill-gear me-2"></i> Consultancy Profile</h5>
  </div>

  <div class="row g-3">
    <!-- Consultancy Details Edit Form -->
    <div class="col-md-6">
      <div class="card p-4 border-0 shadow-sm" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3">Agency Info</h6>
        <form id="update-profile-form">
          <div class="mb-3">
            <label class="form-label fw-semibold">Agency Name</label>
            <input type="text" class="form-control" name="name" id="prof-name" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Owner Name</label>
            <input type="text" class="form-control" name="owner_name" id="prof-owner" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Mobile Number</label>
            <input type="text" class="form-control" name="mobile" id="prof-mobile">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">GST Identification Number</label>
            <input type="text" class="form-control" name="gst_number" id="prof-gst">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">PAN Number</label>
            <input type="text" class="form-control" name="pan_number" id="prof-pan">
          </div>
          <button type="submit" class="btn btn-primary w-100">Update Profile</button>
        </form>
      </div>
    </div>

    <!-- Bank & Branding Settings -->
    <div class="col-md-6">
      <div class="card p-4 border-0 shadow-sm mb-3" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3">Bank Details (Invoicing payout)</h6>
        <form id="update-bank-form">
          <div class="mb-3">
            <label class="form-label fw-semibold">Bank Name</label>
            <input type="text" class="form-control" name="bank_name" id="prof-bank">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Account Number</label>
            <input type="text" class="form-control" name="account_no" id="prof-acc">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">IFSC Code</label>
            <input type="text" class="form-control" name="ifsc_code" id="prof-ifsc">
          </div>
          <button type="submit" class="btn btn-primary w-100">Save Bank Details</button>
        </form>
      </div>

      <div class="card p-4 border-0 shadow-sm" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3">SaaS Subscription Info</h6>
        <div class="p-3 bg-light rounded-3">
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Current Plan:</span>
            <span class="fw-bold text-primary">ATS Professional</span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span class="text-muted">Seats:</span>
            <span class="fw-semibold">10 Purchased / 1 Used</span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Expiry Date:</span>
            <span class="fw-semibold text-danger">July 26, 2026</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    loadProfileDetails();

    document.getElementById('update-profile-form').addEventListener('submit', function(e) {
        e.preventDefault();
        saveProfileData('profile');
    });

    document.getElementById('update-bank-form').addEventListener('submit', function(e) {
        e.preventDefault();
        saveProfileData('bank');
    });
});

function loadProfileDetails() {
    fetch('api/consultancies.php?id=<?php echo $consultancyId; ?>')
      .then(res => res.json())
      .then(data => {
          if (data.success && data.data) {
              const d = data.data;
              document.getElementById('prof-name').value = d.name || '';
              document.getElementById('prof-owner').value = d.owner_name || '';
              document.getElementById('prof-mobile').value = d.mobile || '';
              document.getElementById('prof-gst').value = d.gst_number || '';
              document.getElementById('prof-pan').value = d.pan_number || '';
              document.getElementById('prof-bank').value = d.bank_name || '';
              document.getElementById('prof-acc').value = d.account_no || '';
              document.getElementById('prof-ifsc').value = d.ifsc_code || '';
          }
      });
}

function saveProfileData(section) {
    const form = section === 'profile' ? document.getElementById('update-profile-form') : document.getElementById('update-bank-form');
    const formData = new FormData(form);
    formData.append('id', '<?php echo $consultancyId; ?>');
    formData.append('action', 'update');

    fetch('api/consultancy/update.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("Profile settings saved successfully.");
            loadProfileDetails();
        } else {
            alert(data.message);
        }
    });
}
</script>
