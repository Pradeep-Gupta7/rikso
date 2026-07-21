<!-- VENDOR MANAGEMENT VIEW -->
<div id="view-vms" class="admin-view">
  <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 1rem;">
    <h5 class="mb-0 fw-bold"><i class="bi bi-diagram-3-fill me-2"></i> Vendor Management System (VMS)</h5>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignVendorModal"><i class="bi bi-link-45deg me-1"></i> Map Vendor to Job</button>
  </div>

  <!-- VMS Tabs -->
  <div class="details-tab-nav mb-4">
    <button class="details-tab-btn active" id="vms-tab-partners-btn" onclick="switchVmsTab('partners')">Partner Vendors</button>
    <button class="details-tab-btn" id="vms-tab-submissions-btn" onclick="switchVmsTab('submissions')">Submissions Tracker</button>
    <button class="details-tab-btn" id="vms-tab-payments-btn" onclick="switchVmsTab('payments')">Vendor Payouts</button>
  </div>

  <!-- Tab 1: Partner Vendors -->
  <div class="vms-pane" id="vms-pane-partners">
    <div class="admin-card border-0 shadow-sm p-4" style="border-radius: 1rem; background:#fff;">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Agency Name</th>
              <th>Contact Person</th>
              <th>Email</th>
              <th>Mobile</th>
              <th>Status</th>
              <th>Payout Action</th>
            </tr>
          </thead>
          <tbody id="vms-partners-list">
            <!-- Dynamically populated -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab 2: Submissions Tracker -->
  <div class="vms-pane" id="vms-pane-submissions" style="display:none;">
    <div class="admin-card border-0 shadow-sm p-4" style="border-radius: 1rem; background:#fff;">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Candidate</th>
              <th>Vendor</th>
              <th>Applied Position</th>
              <th>Workflow Stage</th>
              <th>Vendor Rating</th>
            </tr>
          </thead>
          <tbody id="vms-submissions-list">
            <!-- Dynamically populated -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Tab 3: Vendor Payouts -->
  <div class="vms-pane" id="vms-pane-payments" style="display:none;">
    <div class="admin-card border-0 shadow-sm p-4" style="border-radius: 1rem; background:#fff;">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th>Payout ID</th>
              <th>Vendor Agency</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Record Date</th>
            </tr>
          </thead>
          <tbody id="vms-payments-list">
            <!-- Dynamically populated -->
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Map Vendor Modal -->
<div class="modal fade" id="assignVendorModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="assign-vendor-form">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Map Vendor to Job</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Select Vendor</label>
            <select class="form-select" name="vendor_id" id="vms-vendor-select" required></select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Select Active Job</label>
            <select class="form-select" name="job_id" id="vms-job-select" required></select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Assignment Priority</label>
            <select class="form-select" name="priority">
              <option value="Low">Low</option>
              <option value="Medium" selected>Medium</option>
              <option value="High">High</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create Assignment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Record Payout Modal -->
<div class="modal fade" id="recordPayoutModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="record-payout-form">
        <input type="hidden" name="vendor_id" id="payout-vendor-id">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Record Vendor Payout</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Vendor Agency</label>
            <input type="text" class="form-control bg-light" id="payout-vendor-name" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Payout Amount ($)</label>
            <input type="number" step="0.01" class="form-control" name="amount" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Payment Status</label>
            <select class="form-select" name="status">
              <option value="Paid">Paid</option>
              <option value="Pending">Pending</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Record Payment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    loadVmsPartners();
    populateVmsMappingDropdowns();

    document.getElementById('assign-vendor-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'assign');

        fetch('api/consultancy/vms.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('assignVendorModal')).hide();
                switchVmsTab('partners');
                this.reset();
            } else {
                alert(data.message);
            }
        });
    });

    document.getElementById('record-payout-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'record_payout');

        fetch('api/consultancy/vms.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('recordPayoutModal')).hide();
                switchVmsTab('payments');
                this.reset();
            } else {
                alert(data.message);
            }
        });
    });
});

function switchVmsTab(tabName) {
    document.querySelectorAll('.vms-pane').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.details-tab-nav .details-tab-btn').forEach(b => b.classList.remove('active'));

    if (tabName === 'partners') {
        document.getElementById('vms-pane-partners').style.display = 'block';
        document.getElementById('vms-tab-partners-btn').classList.add('active');
        loadVmsPartners();
    } else if (tabName === 'submissions') {
        document.getElementById('vms-pane-submissions').style.display = 'block';
        document.getElementById('vms-tab-submissions-btn').classList.add('active');
        loadVmsSubmissions();
    } else {
        document.getElementById('vms-pane-payments').style.display = 'block';
        document.getElementById('vms-tab-payments-btn').classList.add('active');
        loadVmsPayments();
    }
}

function loadVmsPartners() {
    fetch('api/consultancy/vms.php?type=vendors')
      .then(res => res.json())
      .then(data => {
          const tbody = document.getElementById('vms-partners-list');
          tbody.innerHTML = '';

          if (data.success && data.data.length > 0) {
              data.data.forEach(v => {
                  tbody.innerHTML += `
                      <tr>
                          <td class="fw-bold">${v.agency_name}</td>
                          <td>${v.contact_person}</td>
                          <td>${v.email}</td>
                          <td>${v.mobile || '-'}</td>
                          <td><span class="badge bg-success-subtle text-success">${v.status || 'Active'}</span></td>
                          <td>
                              <button class="btn btn-sm btn-outline-success" onclick="openPayoutModal(${v.id}, '${v.agency_name}')"><i class="bi bi-wallet2"></i> Record Payout</button>
                          </td>
                      </tr>
                  `;
              });
          } else {
              tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No vendor agencies registered.</td></tr>';
          }
      });
}

function populateVmsMappingDropdowns() {
    // Populate vendors
    fetch('api/consultancy/vms.php?type=vendors')
      .then(res => res.json())
      .then(data => {
          const select = document.getElementById('vms-vendor-select');
          select.innerHTML = '<option value="">Select Vendor...</option>';
          if (data.success && data.data.length > 0) {
              data.data.forEach(v => {
                  select.innerHTML += `<option value="${v.id}">${v.agency_name}</option>`;
              });
          }
      });

    // Populate active jobs
    fetch('api/jobs.php')
      .then(res => res.json())
      .then(data => {
          const select = document.getElementById('vms-job-select');
          select.innerHTML = '<option value="">Select Job...</option>';
          if (data.success && data.data.length > 0) {
              data.data.filter(j => j.status === 'Active').forEach(j => {
                  select.innerHTML += `<option value="${j.id}">${j.job_title} at ${j.company_name}</option>`;
              });
          }
      });
}

function loadVmsSubmissions() {
    fetch('api/consultancy/vms.php?type=submissions')
      .then(res => res.json())
      .then(data => {
          const tbody = document.getElementById('vms-submissions-list');
          tbody.innerHTML = '';

          if (data.success && data.data.length > 0) {
              data.data.forEach(sub => {
                  const rate = parseInt(sub.rating || 5);
                  let starsHtml = '';
                  for (let i = 1; i <= 5; i++) {
                      const starClass = i <= rate ? 'bi-star-fill text-warning' : 'bi-star text-secondary';
                      starsHtml += `<i class="bi ${starClass} me-1" style="cursor:pointer;" onclick="rateVendorSubmission(${sub.id}, ${i})"></i>`;
                  }

                  tbody.innerHTML += `
                      <tr>
                          <td>
                              <strong>${sub.candidate_name}</strong><br>
                              <small class="text-muted">${sub.email}</small>
                          </td>
                          <td class="fw-medium">${sub.agency_name}</td>
                          <td><strong>${sub.job_title}</strong></td>
                          <td><span class="badge bg-purple-light text-primary">${sub.current_stage || 'Submitted'}</span></td>
                          <td>
                              <div class="d-flex align-items-center">${starsHtml}</div>
                          </td>
                      </tr>
                  `;
              });
          } else {
              tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No vendor submissions tracked.</td></tr>';
          }
      });
}

function rateVendorSubmission(subId, newRating) {
    const formData = new FormData();
    formData.append('action', 'rate');
    formData.append('submission_id', subId);
    formData.append('rating', newRating);

    fetch('api/consultancy/vms.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadVmsSubmissions();
        }
    });
}

function openPayoutModal(vendorId, agencyName) {
    document.getElementById('payout-vendor-id').value = vendorId;
    document.getElementById('payout-vendor-name').value = agencyName;
    new bootstrap.Modal(document.getElementById('recordPayoutModal')).show();
}

function loadVmsPayments() {
    fetch('api/consultancy/vms.php?type=payments')
      .then(res => res.json())
      .then(data => {
          const tbody = document.getElementById('vms-payments-list');
          tbody.innerHTML = '';

          if (data.success && data.data.length > 0) {
              data.data.forEach(p => {
                  const date = new Date(p.billing_date).toLocaleDateString();
                  tbody.innerHTML += `
                      <tr>
                          <td>#VP-${p.id}</td>
                          <td class="fw-bold">${p.agency_name}</td>
                          <td class="fw-semibold text-primary">$${parseFloat(p.amount).toFixed(2)}</td>
                          <td><span class="badge ${p.status === 'Paid' ? 'bg-success' : 'bg-warning text-dark'}">${p.status}</span></td>
                          <td>${date}</td>
                      </tr>
                  `;
              });
          } else {
              tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No payouts recorded yet.</td></tr>';
          }
      });
}
</script>
