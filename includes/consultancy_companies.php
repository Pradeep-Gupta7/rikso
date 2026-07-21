<!-- COMPANIES VIEW -->
<div id="view-companies" class="admin-view">
  <div class="admin-page-header" style="background: linear-gradient(135deg, #0984e3 0%, #00cec9 100%); color: #fff; border-radius: 0.75rem; padding: 1.5rem 2rem; margin-bottom: 1.5rem; border: none;">
    <div>
      <h2 style="color:#fff;" class="m-0"><i class="bi bi-building"></i> Company Management</h2>
      <p style="color:rgba(255,255,255,0.85); margin:0; font-size:0.9rem;" class="mt-1">Manage client companies, monitor active job positions, and review applications pipelines.</p>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-light btn-sm fw-bold shadow-sm" onclick="openAddCompModal()" style="background:#fff; color:#0984e3; border-radius: 50rem;"><i class="bi bi-plus-lg me-1"></i>Add Company</button>
      <button class="btn btn-outline-light btn-sm fw-bold" onclick="exportCompCSV()" style="border-radius: 50rem;"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export CSV</button>
    </div>
  </div>

  <!-- Company Sub-Tab Navigation -->
  <div class="comp-tabs d-flex flex-wrap gap-2 mb-4 border-bottom pb-2">
    <button class="btn btn-sm btn-outline-primary active" id="btn-comp-dash"    onclick="switchCompTab('comp-dashboard')"><i class="bi bi-speedometer2 me-1"></i> Dashboard</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-list"    onclick="switchCompTab('comp-list')"><i class="bi bi-list-task me-1"></i> Companies Directory</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-team"    onclick="switchCompTab('comp-team')"><i class="bi bi-people me-1"></i> Team Management</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-clients" onclick="switchCompTab('comp-clients')"><i class="bi bi-diagram-3 me-1"></i> Client Mapping</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-jobs"    onclick="switchCompTab('comp-jobs')"><i class="bi bi-briefcase me-1"></i> Job Management</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-cands"   onclick="switchCompTab('comp-candidates')"><i class="bi bi-file-earmark-person me-1"></i> Candidates</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-billing" onclick="switchCompTab('comp-billing')"><i class="bi bi-receipt me-1"></i> Billing &amp; Subscriptions</button>
    <button class="btn btn-sm btn-outline-primary"        id="btn-comp-reports" onclick="switchCompTab('comp-reports')"><i class="bi bi-bar-chart-line me-1"></i> Reports</button>
  </div>

  <!-- ===== SUB-TAB 1: PERFORMANCE DASHBOARD & ANALYTICS ===== -->
  <div id="comp-dashboard" class="comp-view active">
    <!-- KPI Cards Grid -->
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm" style="border-radius: 1rem; border-left: 4px solid #0984e3 !important;">
          <div class="card-body p-3 text-start position-relative">
            <h6 class="text-muted small fw-bold text-uppercase">Total Companies</h6>
            <h3 class="fw-bold my-1 text-dark" id="stat-total-companies">-</h3>
            <p class="text-muted small mb-0">Registered clients</p>
            <div style="position:absolute; right:1.5rem; top:1.5rem; font-size:1.8rem; color:rgba(9, 132, 227, 0.2);"><i class="bi bi-building"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm" style="border-radius: 1rem; border-left: 4px solid #00b894 !important;">
          <div class="card-body p-3 text-start position-relative">
            <h6 class="text-muted small fw-bold text-uppercase">Active Clients</h6>
            <h3 class="fw-bold my-1 text-dark" id="stat-active-companies">-</h3>
            <p class="text-muted small mb-0">Currently active</p>
            <div style="position:absolute; right:1.5rem; top:1.5rem; font-size:1.8rem; color:rgba(0, 184, 148, 0.2);"><i class="bi bi-check-circle"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm" style="border-radius: 1rem; border-left: 4px solid #00cec9 !important;">
          <div class="card-body p-3 text-start position-relative">
            <h6 class="text-muted small fw-bold text-uppercase">Jobs Posted</h6>
            <h3 class="fw-bold my-1 text-dark" id="stat-total-jobs">-</h3>
            <p class="text-muted small mb-0" id="stat-active-jobs">- active listings</p>
            <div style="position:absolute; right:1.5rem; top:1.5rem; font-size:1.8rem; color:rgba(0, 206, 201, 0.2);"><i class="bi bi-briefcase"></i></div>
          </div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="card border-0 shadow-sm" style="border-radius: 1rem; border-left: 4px solid #6c5ce7 !important;">
          <div class="card-body p-3 text-start position-relative">
            <h6 class="text-muted small fw-bold text-uppercase">Submissions</h6>
            <h3 class="fw-bold my-1 text-dark" id="stat-total-submissions">-</h3>
            <p class="text-muted small mb-0">Applications received</p>
            <div style="position:absolute; right:1.5rem; top:1.5rem; font-size:1.8rem; color:rgba(108, 92, 231, 0.2);"><i class="bi bi-file-earmark-person"></i></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Analytics Charts Row -->
    <div class="row g-4 mb-4">
      <div class="col-lg-6 col-12">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 1rem;">
          <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-graph-up text-primary me-2"></i>Company Signups</h6>
          <div style="height: 220px; position: relative;">
            <canvas id="consCompSignupsChart"></canvas>
          </div>
        </div>
      </div>
      <div class="col-lg-6 col-12">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 1rem;">
          <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-briefcase text-success me-2"></i>Active Jobs Volume</h6>
          <div style="height: 220px; position: relative;">
            <canvas id="consCompJobsChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 2: COMPANIES DIRECTORY ===== -->
  <div id="comp-list" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 1rem;">
      <div class="row g-3">
        <div class="col-md-5">
          <input type="text" class="form-control form-control-sm rounded-pill" id="consCompSearchInput" oninput="filterConsCompanies()" placeholder="Search companies by name or email...">
        </div>
        <div class="col-md-3">
          <select class="form-select form-select-sm" id="consCompFilterStatus" onchange="filterConsCompanies()">
            <option value="">All Statuses</option>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Suspended">Suspended</option>
          </select>
        </div>
        <div class="col-md-4">
          <select class="form-select form-select-sm" id="consCompFilterCycle" onchange="filterConsCompanies()">
            <option value="">All Payment Cycles</option>
            <option value="Immediate">Immediate</option>
            <option value="15 Days">15 Days</option>
            <option value="30 Days">30 Days</option>
            <option value="45 Days">45 Days</option>
          </select>
        </div>
      </div>
    </div>

    <div class="row g-4" id="consCompCardsContainer">
      <div class="col-12 text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2 text-muted">Loading companies list...</div>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 3: TEAM MANAGEMENT ===== -->
  <div id="comp-team" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem;">
      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <label class="form-label fw-bold">Select Company</label>
          <select class="form-select" id="consCompTeamCompanySelect" onchange="loadConsCompTeam(this.value)">
            <option value="">Select a company to view its recruiters</option>
          </select>
        </div>
        <div class="col-md-6 text-end">
          <button class="btn btn-primary mt-4" onclick="openAddConsCompRecruiterModal()"><i class="bi bi-plus-lg me-1"></i>Add Recruiter to Company</button>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
      <div class="table-responsive">
        <table class="table table-hover mb-0" id="consCompTeamTable">
          <thead class="table-light">
            <tr>
              <th>ID</th><th>Name</th><th>Email</th><th>Base Salary</th><th>Commission %</th><th>Active Jobs</th><th>Candidates</th><th>Placements</th><th>Actions</th>
            </tr>
          </thead>
          <tbody id="consCompTeamBody">
            <tr><td colspan="9" class="text-center text-muted py-4">Please select a company above to view its recruiters.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 4: CLIENT MAPPING ===== -->
  <div id="comp-clients" class="comp-view d-none">
    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
      <div class="table-responsive">
        <table class="table table-hover mb-0" id="consCompClientsTable">
          <thead class="table-light">
            <tr>
              <th>ID</th><th>Company Name</th><th>Email ID</th><th>Industry</th><th>Assigned Recruiter</th><th>Commission Payout</th><th>Status</th><th>Action</th>
            </tr>
          </thead>
          <tbody id="consCompClientsBody">
            <tr><td colspan="8" class="text-center text-muted py-4">Loading client companies...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 5: JOB MANAGEMENT ===== -->
  <div id="comp-jobs" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem;">
      <div class="admin-form-group mb-0">
        <label class="form-label fw-bold">Select Company</label>
        <select class="form-select" id="consCompJobsCompanySelect" onchange="loadConsCompJobs(this.value)">
          <option value="">Select a company to view its job postings</option>
        </select>
      </div>
    </div>
    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>Job ID</th><th>Title</th><th>Recruiter / Owner</th><th>Department</th><th>Total Submissions</th><th>Status</th><th>Posted On</th>
            </tr>
          </thead>
          <tbody id="consCompJobsBody">
            <tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view jobs.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 6: CANDIDATES ===== -->
  <div id="comp-candidates" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem;">
      <div class="admin-form-group mb-0">
        <label class="form-label fw-bold">Select Company</label>
        <select class="form-select" id="consCompCandCompanySelect" onchange="loadConsCompCandidates(this.value)">
          <option value="">Select a company to load candidate pipelines</option>
        </select>
      </div>
    </div>
    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>App ID</th><th>Candidate</th><th>Email ID</th><th>Recruiter</th><th>Applied For Job</th><th>Status</th><th>Last Updated</th>
            </tr>
          </thead>
          <tbody id="consCompCandBody">
            <tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view candidate activities.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 7: BILLING & SUBSCRIPTIONS ===== -->
  <div id="comp-billing" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem;">
      <div class="row g-3 align-items-center">
        <div class="col-md-6">
          <label class="form-label fw-bold">Select Company</label>
          <select class="form-select" id="consCompBillingCompanySelect" onchange="loadConsCompBilling(this.value)">
            <option value="">Select a company to load billing history</option>
          </select>
        </div>
        <div class="col-md-6 text-end">
          <button class="btn btn-primary mt-4"><i class="bi bi-file-earmark-plus me-1"></i>Create Invoice</button>
        </div>
      </div>
    </div>
    <!-- Subscription summary row (hidden until company selected) -->
    <div class="row g-3 mb-4" id="consCompSubSummaryRow" style="display:none;">
      <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><p class="text-muted mb-1">Seats Purchased</p><h4 id="consCompSubSeats" class="mb-0 fw-bold">1</h4></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><p class="text-muted mb-1">Resume Credits</p><h4 id="consCompSubResume" class="mb-0 fw-bold">0</h4></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><p class="text-muted mb-1">Job Post Credits</p><h4 id="consCompSubJob" class="mb-0 fw-bold">0</h4></div></div>
      <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><p class="text-muted mb-1">Unlock Credits</p><h4 id="consCompSubUnlock" class="mb-0 fw-bold">0</h4></div></div>
    </div>
    <div class="card border-0 shadow-sm" style="border-radius:1rem;">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>Invoice #</th><th>Subscription Detail</th><th>Amount</th><th>GST Amount</th><th>Total Amount</th><th>Status</th><th>Due Date</th><th>Action</th>
            </tr>
          </thead>
          <tbody id="consCompBillingBody">
            <tr><td colspan="8" class="text-center text-muted py-4">Please select a company above to view invoice records.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ===== SUB-TAB 8: REPORTS ===== -->
  <div id="comp-reports" class="comp-view d-none">
    <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem;">
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-bold">Report Type</label>
          <select class="form-select" id="consCompReportType">
            <option value="company" selected>Companies Directory</option>
            <option value="recruiter">Recruiter Lists</option>
            <option value="job">Job Postings List</option>
            <option value="candidate">Candidate Pipeline</option>
            <option value="revenue">Invoices &amp; Collections</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold">Select Client Company</label>
          <select class="form-select" id="consCompReportCompId">
            <option value="">All Companies</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold">From Date</label>
          <input type="date" class="form-control" id="consCompReportFrom">
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-primary flex-grow-1" onclick="generateConsCompReport()"><i class="bi bi-bar-chart-line me-1"></i>Generate</button>
          <button class="btn btn-outline-secondary" onclick="exportConsCompReportCSV()" title="Export CSV"><i class="bi bi-file-earmark-arrow-down"></i></button>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm p-4" id="consCompReportOutput" style="border-radius:1rem;">
      <div class="text-center py-4 text-muted">
        <i class="bi bi-file-earmark-bar-graph" style="font-size:2rem;"></i><br>
        Choose your criteria and click "Generate" to preview the report here.
      </div>
    </div>
  </div>

</div>

<!-- Add Company Modal -->
<div class="modal fade" id="addCompModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:1rem; overflow:hidden;">
      <div class="modal-header border-0 text-white py-3 px-4" style="background: linear-gradient(135deg, #0984e3 0%, #00cec9 100%);">
        <h5 class="modal-title fw-bold"><i class="bi bi-building-add me-2"></i>Add New Client Company</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="addCompForm">
        <div class="modal-body p-4 bg-light">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control border-0 shadow-sm" name="company_name" required placeholder="e.g. Acme Corp">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email Address</label>
              <input type="email" class="form-control border-0 shadow-sm" name="email" placeholder="contact@company.com">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="tel" class="form-control border-0 shadow-sm" name="phone" placeholder="+91 98765 43210">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Industry</label>
              <input type="text" class="form-control border-0 shadow-sm" name="industry" placeholder="e.g. Technology, Health">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Website</label>
              <input type="url" class="form-control border-0 shadow-sm" name="website" placeholder="https://example.com">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Size</label>
              <select class="form-select border-0 shadow-sm" name="company_size">
                <option value="">Select Size</option>
                <option value="1-10 employees">1-10 employees</option>
                <option value="11-50 employees">11-50 employees</option>
                <option value="51-200 employees">51-200 employees</option>
                <option value="200+ employees">200+ employees</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Payout Rate (%)</label>
              <input type="number" step="0.01" class="form-control border-0 shadow-sm" name="payout_rate" placeholder="e.g. 15.00" value="0.00">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Payment Cycle</label>
              <select class="form-select border-0 shadow-sm" name="payment_cycle">
                <option value="Immediate">Immediate</option>
                <option value="15 Days">15 Days</option>
                <option value="30 Days">30 Days</option>
                <option value="45 Days">45 Days</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">GST Number</label>
              <input type="text" class="form-control border-0 shadow-sm" name="gst_number" placeholder="22AAAAA0000A1Z5">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">PAN Number</label>
              <input type="text" class="form-control border-0 shadow-sm" name="pan_number" placeholder="ABCDE1234F">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Office Address</label>
              <textarea class="form-control border-0 shadow-sm" name="address" rows="2" placeholder="Full office address details..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 p-3 bg-light">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-radius: 50rem;">Cancel</button>
          <button type="submit" class="btn btn-primary" style="background:#0984e3; border-radius: 50rem;">Register & Map</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Company Modal -->
<div class="modal fade" id="editCompModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:1rem; overflow:hidden;">
      <div class="modal-header border-0 text-white py-3 px-4" style="background: linear-gradient(135deg, #0984e3 0%, #00cec9 100%);">
        <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Company Profile</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="editCompForm">
        <input type="hidden" name="id" id="edit-comp-id">
        <div class="modal-body p-4 bg-light">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Name <span class="text-danger">*</span></label>
              <input type="text" class="form-control border-0 shadow-sm" name="company_name" id="edit-comp-name" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Email Address</label>
              <input type="email" class="form-control border-0 shadow-sm" name="email" id="edit-comp-email">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="tel" class="form-control border-0 shadow-sm" name="phone" id="edit-comp-phone">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Industry</label>
              <input type="text" class="form-control border-0 shadow-sm" name="industry" id="edit-comp-industry">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Website</label>
              <input type="url" class="form-control border-0 shadow-sm" name="website" id="edit-comp-website">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Size</label>
              <select class="form-select border-0 shadow-sm" name="company_size" id="edit-comp-size">
                <option value="">Select Size</option>
                <option value="1-10 employees">1-10 employees</option>
                <option value="11-50 employees">11-50 employees</option>
                <option value="51-200 employees">51-200 employees</option>
                <option value="200+ employees">200+ employees</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Payout Rate (%)</label>
              <input type="number" step="0.01" class="form-control border-0 shadow-sm" name="payout_rate" id="edit-comp-rate">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Payment Cycle</label>
              <select class="form-select border-0 shadow-sm" name="payment_cycle" id="edit-comp-cycle">
                <option value="Immediate">Immediate</option>
                <option value="15 Days">15 Days</option>
                <option value="30 Days">30 Days</option>
                <option value="45 Days">45 Days</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Status</label>
              <select class="form-select border-0 shadow-sm" name="status" id="edit-comp-status">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Suspended">Suspended</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">GST Number</label>
              <input type="text" class="form-control border-0 shadow-sm" name="gst_number" id="edit-comp-gst">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">PAN Number</label>
              <input type="text" class="form-control border-0 shadow-sm" name="pan_number" id="edit-comp-pan">
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Office Address</label>
              <textarea class="form-control border-0 shadow-sm" name="address" id="edit-comp-address" rows="2"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 p-3 bg-light">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-radius: 50rem;">Cancel</button>
          <button type="submit" class="btn btn-primary" style="background:#0984e3; border-radius: 50rem;">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Company Details Modal -->
<div class="modal fade" id="compDetailModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:1rem; overflow:hidden;">
      <div class="modal-header border-0 text-white py-3 px-4" style="background: linear-gradient(135deg, #0984e3 0%, #00cec9 100%);">
        <h5 class="modal-title fw-bold" id="detail-comp-title">Company Profile Details</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4 bg-light">
        <div class="row g-4">
          <!-- Left details block -->
          <div class="col-md-5">
            <div class="card border-0 shadow-sm text-center p-3" style="border-radius: 0.75rem;">
              <div id="detail-logo-container" class="my-3"></div>
              <h5 class="fw-bold mb-1" id="detail-comp-name-txt">-</h5>
              <span class="badge bg-primary px-3 py-2 rounded-pill" id="detail-comp-industry-txt">-</span>
              <div class="border-top pt-3 mt-3 text-start small">
                <div class="d-flex justify-content-between mb-2"><strong>Email:</strong> <span id="detail-comp-email-txt">-</span></div>
                <div class="d-flex justify-content-between mb-2"><strong>Phone:</strong> <span id="detail-comp-phone-txt">-</span></div>
                <div class="d-flex justify-content-between mb-2"><strong>Website:</strong> <span id="detail-comp-web-txt">-</span></div>
                <div class="d-flex justify-content-between mb-2"><strong>Payout Rate:</strong> <span id="detail-comp-rate-txt">-</span></div>
                <div class="d-flex justify-content-between mb-2"><strong>Billing Cycle:</strong> <span id="detail-comp-cycle-txt">-</span></div>
                <div class="d-flex justify-content-between mb-2"><strong>Status:</strong> <span id="detail-comp-status-txt">-</span></div>
              </div>
            </div>
          </div>
          <!-- Right jobs list block -->
          <div class="col-md-7">
            <div class="card border-0 shadow-sm p-3 h-100" style="border-radius: 0.75rem; max-height: 380px; overflow-y: auto;">
              <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-briefcase me-2 text-primary"></i>Posted Jobs</h6>
              <div class="list-group" id="detail-comp-jobs-list">
                <div class="text-muted text-center py-4">No jobs posted yet.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let consCompaniesData = [];
let chartSignups = null;
let chartJobs = null;

// Tab switcher — maps tabId -> button element ID
const CONS_COMP_TAB_BTN_MAP = {
  'comp-dashboard':  'btn-comp-dash',
  'comp-list':       'btn-comp-list',
  'comp-team':       'btn-comp-team',
  'comp-clients':    'btn-comp-clients',
  'comp-jobs':       'btn-comp-jobs',
  'comp-candidates': 'btn-comp-cands',
  'comp-billing':    'btn-comp-billing',
  'comp-reports':    'btn-comp-reports',
};

function switchCompTab(tabId) {
  // Hide all sub-views
  document.querySelectorAll('.comp-view').forEach(view => {
    view.classList.add('d-none');
    view.classList.remove('active');
  });
  
  const target = document.getElementById(tabId);
  if (target) {
    target.classList.remove('d-none');
    target.classList.add('active');
  }

  // Remove active from all tab buttons
  Object.values(CONS_COMP_TAB_BTN_MAP).forEach(btnId => {
    const btn = document.getElementById(btnId);
    if (btn) btn.classList.remove('active');
  });

  // Activate the clicked button
  const activeBtn = document.getElementById(CONS_COMP_TAB_BTN_MAP[tabId]);
  if (activeBtn) activeBtn.classList.add('active');

  // Lazy-load data for specific tabs
  if (tabId === 'comp-clients') populateConsCompClientMappingTable();
  if (tabId === 'comp-reports') populateConsCompReportDropdowns();
}

// Initial load
async function loadConsCompanies() {
  const container = document.getElementById('consCompCardsContainer');
  try {
    const res = await fetch('api/consultancy/companies.php');
    const json = await res.json();
    if (!json.success) throw new Error(json.message);

    consCompaniesData = json.data;

    // Render Stats
    document.getElementById('stat-total-companies').textContent = json.stats.total_companies;
    document.getElementById('stat-active-companies').textContent = json.stats.active_companies;
    document.getElementById('stat-total-jobs').textContent = json.stats.total_jobs;
    document.getElementById('stat-active-jobs').textContent = json.stats.active_jobs;
    document.getElementById('stat-total-submissions').textContent = json.stats.total_submissions;

    // Render Cards
    renderCompanyCards(consCompaniesData);

    // Initialize Charts
    initCompCharts(consCompaniesData);

    // Populate company dropdowns for Team / Jobs / Candidates / Billing sub-tabs
    populateConsCompDropdowns();

  } catch (e) {
    container.innerHTML = `<div class="col-12"><div class="alert alert-danger text-center">${e.message}</div></div>`;
  }
}

function renderCompanyCards(list) {
  const container = document.getElementById('consCompCardsContainer');
  if (!list.length) {
    container.innerHTML = `
      <div class="col-12">
        <div class="alert alert-info text-center py-5" style="border-radius:1rem;">
          <i class="bi bi-building-fill-dash text-muted mb-3" style="font-size: 3rem; display: block;"></i>
          <h5>No client companies registered</h5>
          <p class="text-muted mb-0">Click "Add Company" in the header to map your first client profile.</p>
        </div>
      </div>`;
    return;
  }

  container.innerHTML = list.map(c => {
    let logoHtml = '';
    if (c.logo_path) {
      logoHtml = `<img src="${escapeHtml(c.logo_path)}" alt="Logo" class="company-logo" style="width:48px; height:48px; object-fit:cover; border-radius:0.5rem; border:1px solid var(--admin-border);">`;
    } else {
      const initials = (c.company_name || 'CO').substring(0, 2).toUpperCase();
      const colors = ['#e67e22', '#6c5ce7', '#00b894', '#0984e3', '#e17055', '#3498db', '#9b59b6'];
      const bg = colors[Math.abs(c.id) % colors.length];
      logoHtml = `<div class="company-logo" style="background:${bg}; width:48px; height:48px; line-height:48px; font-size:1.1rem; color:#fff; text-align:center; border-radius:0.5rem; font-weight:700;">${initials}</div>`;
    }

    const statusClass = c.status.toLowerCase() === 'active' ? 'bg-success' : 'bg-warning text-dark';

    return `
      <div class="col-md-4 cons-comp-card-wrapper" data-status="${escapeHtml(c.status)}" data-cycle="${escapeHtml(c.payment_cycle)}" data-search="${escapeHtml(c.company_name.toLowerCase())}">
        <div class="card border-0 shadow-sm h-100 p-3" style="border-radius:1rem; min-height: 320px; display: flex; flex-direction: column; justify-content: space-between;">
          <div>
            <div class="d-flex align-items-center mb-3">
              ${logoHtml}
              <div class="ms-3 text-start">
                <h6 class="fw-bold mb-1 text-dark">${escapeHtml(c.company_name)}</h6>
                <span class="badge ${statusClass} small">${escapeHtml(c.status)}</span>
                <span class="badge bg-light text-secondary ms-1 small">${escapeHtml(c.industry || 'Technology')}</span>
              </div>
            </div>
            <div class="row g-2 text-center my-3 bg-light p-2 rounded-3 small">
              <div class="col-6 border-end">
                <div class="text-muted mb-1" style="font-size:0.7rem;">Active Jobs</div>
                <h5 class="fw-bold mb-0 text-success">${c.active_jobs_count}</h5>
              </div>
              <div class="col-6">
                <div class="text-muted mb-1" style="font-size:0.7rem;">Applications</div>
                <h5 class="fw-bold mb-0 text-primary">${c.applications_count}</h5>
              </div>
            </div>
            <div class="text-start small text-muted lh-lg mb-3">
              <div><i class="bi bi-envelope me-1"></i> ${escapeHtml(c.email || 'No email')}</div>
              <div><i class="bi bi-telephone me-1"></i> ${escapeHtml(c.phone || 'No phone')}</div>
              <div><i class="bi bi-credit-card me-1"></i> Cycle: <strong class="text-dark">${escapeHtml(c.payment_cycle)}</strong></div>
              <div><i class="bi bi-percent me-1"></i> Rate: <strong class="text-dark">${c.payout_rate}%</strong></div>
            </div>
          </div>
          <div class="d-flex gap-2 justify-content-end border-top pt-3">
            <button class="btn btn-sm btn-outline-secondary" onclick="viewConsCompDetails(${c.id})" title="View Profile" style="border-radius: 50rem;"><i class="bi bi-eye"></i></button>
            <button class="btn btn-sm btn-outline-primary" onclick="editConsCompProfile(${c.id})" title="Edit Details" style="border-radius: 50rem;"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-warning" onclick="toggleConsCompStatus(${c.id}, '${c.status.toLowerCase() === 'active' ? 'Inactive' : 'Active'}')" title="Toggle Status" style="border-radius: 50rem;"><i class="bi bi-power"></i></button>
            <button class="btn btn-sm btn-outline-danger" onclick="removeConsCompMapping(${c.id})" title="Remove Client Mapping" style="border-radius: 50rem;"><i class="bi bi-trash"></i></button>
          </div>
        </div>
      </div>`;
  }).join('');
}

// Add Comp Modal openers & submissions
function openAddCompModal() {
  document.getElementById('addCompForm').reset();
  new bootstrap.Modal(document.getElementById('addCompModal')).show();
}

document.getElementById('addCompForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action', 'create');

  try {
    const res = await fetch('api/consultancy/companies.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      bootstrap.Modal.getInstance(document.getElementById('addCompModal')).hide();
      showToast(json.message, 'success');
      loadConsCompanies();
    } else {
      alert(json.message);
    }
  } catch (e) { alert(e.message); }
});

// Edit Comp Modal openers & submissions
async function editConsCompProfile(id) {
  try {
    const res = await fetch(`api/consultancy/companies.php?action=detail&id=${id}`);
    const json = await res.json();
    if (json.success && json.data) {
      const d = json.data;
      document.getElementById('edit-comp-id').value = d.id;
      document.getElementById('edit-comp-name').value = d.company_name;
      document.getElementById('edit-comp-email').value = d.email || '';
      document.getElementById('edit-comp-phone').value = d.phone || '';
      document.getElementById('edit-comp-industry').value = d.industry || '';
      document.getElementById('edit-comp-website').value = d.website || '';
      document.getElementById('edit-comp-size').value = d.company_size || '';
      document.getElementById('edit-comp-rate').value = d.payout_rate || '0.00';
      document.getElementById('edit-comp-cycle').value = d.payment_cycle || 'Immediate';
      document.getElementById('edit-comp-status').value = d.status || 'Active';
      document.getElementById('edit-comp-gst').value = d.gst_number || '';
      document.getElementById('edit-comp-pan').value = d.pan_number || '';
      document.getElementById('edit-comp-address').value = d.address || '';

      new bootstrap.Modal(document.getElementById('editCompModal')).show();
    }
  } catch (e) { alert(e.message); }
}

document.getElementById('editCompForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  fd.append('action', 'update');

  try {
    const res = await fetch('api/consultancy/companies.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      bootstrap.Modal.getInstance(document.getElementById('editCompModal')).hide();
      showToast(json.message, 'success');
      loadConsCompanies();
    } else {
      alert(json.message);
    }
  } catch (e) { alert(e.message); }
});

// View Details
async function viewConsCompDetails(id) {
  try {
    const res = await fetch(`api/consultancy/companies.php?action=detail&id=${id}`);
    const json = await res.json();
    if (json.success && json.data) {
      const d = json.data;
      document.getElementById('detail-comp-name-txt').textContent = d.company_name;
      document.getElementById('detail-comp-industry-txt').textContent = d.industry || 'Technology';
      document.getElementById('detail-comp-email-txt').textContent = d.email || 'Not provided';
      document.getElementById('detail-comp-phone-txt').textContent = d.phone || 'Not provided';
      document.getElementById('detail-comp-web-txt').textContent = d.website || 'Not provided';
      document.getElementById('detail-comp-rate-txt').textContent = d.payout_rate + '%';
      document.getElementById('detail-comp-cycle-txt').textContent = d.payment_cycle || 'Immediate';
      document.getElementById('detail-comp-status-txt').textContent = d.status;

      const container = document.getElementById('detail-logo-container');
      if (d.logo_path) {
        container.innerHTML = `<img src="${escapeHtml(d.logo_path)}" alt="Logo" class="rounded-circle" style="width:70px; height:70px; object-fit:cover; border: 2px solid var(--mgr-primary);">`;
      } else {
        const initials = d.company_name.substring(0, 2).toUpperCase();
        container.innerHTML = `<div class="rounded-circle d-flex align-items-center justify-content-center mx-auto text-white fw-bold" style="width:70px; height:70px; font-size:1.75rem; background:var(--mgr-primary);">${initials}</div>`;
      }

      // Populate jobs list
      const jobsList = document.getElementById('detail-comp-jobs-list');
      if (d.jobs && d.jobs.length > 0) {
        jobsList.innerHTML = d.jobs.map(j => `
          <div class="list-group-item list-group-item-action border-0 px-2 py-2 mb-1 rounded-3 text-start small d-flex justify-content-between align-items-center bg-white shadow-sm">
            <div>
              <div class="fw-bold text-dark">${escapeHtml(j.job_title)}</div>
              <div class="text-muted" style="font-size:0.7rem;">Posted on ${new Date(j.created_at).toLocaleDateString()}</div>
            </div>
            <span class="badge ${j.status.toLowerCase() === 'active' ? 'bg-success' : 'bg-secondary'} small">${escapeHtml(j.status)}</span>
          </div>`).join('');
      } else {
        jobsList.innerHTML = '<div class="text-muted text-center py-4 small">No jobs posted yet.</div>';
      }

      new bootstrap.Modal(document.getElementById('compDetailModal')).show();
    }
  } catch (e) { alert(e.message); }
}

// Action helpers
async function toggleConsCompStatus(id, newStatus) {
  if (!confirm(`Toggle status to ${newStatus} for this company?`)) return;
  try {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('status', newStatus);
    fd.append('action', 'update_status');
    const res = await fetch('api/consultancy/companies.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      showToast(json.message, 'success');
      loadConsCompanies();
    }
  } catch (e) { alert(e.message); }
}

async function removeConsCompMapping(id) {
  if (!confirm('Are you sure you want to remove the client association for this company? This will not delete the company data, but it will hide it from your dashboard.')) return;
  try {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('action', 'delete');
    const res = await fetch('api/consultancy/companies.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success) {
      showToast(json.message, 'success');
      loadConsCompanies();
    }
  } catch (e) { alert(e.message); }
}

// Client-side filtering
function filterConsCompanies() {
  const search = document.getElementById('consCompSearchInput').value.toLowerCase();
  const status = document.getElementById('consCompFilterStatus').value;
  const cycle = document.getElementById('consCompFilterCycle').value;

  document.querySelectorAll('.cons-comp-card-wrapper').forEach(card => {
    const cardSearch = card.getAttribute('data-search') || '';
    const cardStatus = card.getAttribute('data-status') || '';
    const cardCycle = card.getAttribute('data-cycle') || '';

    const matchesSearch = cardSearch.includes(search);
    const matchesStatus = !status || cardStatus === status;
    const matchesCycle  = !cycle || cardCycle === cycle;

    if (matchesSearch && matchesStatus && matchesCycle) {
      card.classList.remove('d-none');
    } else {
      card.classList.add('d-none');
    }
  });
}

// Export CSV
function exportCompCSV() {
  if (!consCompaniesData.length) { showToast('No company data to export', 'warning'); return; }
  const headers = ['Company Name', 'Email', 'Phone', 'Industry', 'Size', 'Payment Cycle', 'Payout Rate (%)', 'Status'];
  const rows = consCompaniesData.map(c => [c.company_name, c.email||'', c.phone||'', c.industry||'', c.company_size||'', c.payment_cycle, c.payout_rate, c.status]);
  const csv = [headers, ...rows].map(r => r.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n');
  const blob = new Blob([csv], { type: 'text/csv' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'client_companies.csv';
  a.click();
}

// Charts rendering (Signups & Job Listings distribution)
function initCompCharts(data) {
  // Signups Trend (grouped by industry or just status for visual mock)
  const signupCtx = document.getElementById('consCompSignupsChart');
  if (signupCtx) {
    if (chartSignups) chartSignups.destroy();

    const industries = {};
    data.forEach(c => {
      const ind = c.industry || 'Other';
      industries[ind] = (industries[ind] || 0) + 1;
    });

    chartSignups = new Chart(signupCtx.getContext('2d'), {
      type: 'doughnut',
      data: {
        labels: Object.keys(industries),
        datasets: [{
          data: Object.values(industries),
          backgroundColor: ['#6c5ce7', '#00cec9', '#ffeaa7', '#ff7675', '#00b894', '#0984e3'],
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'right', labels: { boxWidth: 12, font: { size: 10 } } }
        }
      }
    });
  }

  // Active Jobs Volume distribution
  const jobsCtx = document.getElementById('consCompJobsChart');
  if (jobsCtx) {
    if (chartJobs) chartJobs.destroy();

    const labels = data.map(c => c.company_name.substring(0, 12));
    chartJobs = new Chart(jobsCtx.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Active Jobs',
          data: activeJobs,
          backgroundColor: '#0984e3',
          borderRadius: 4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 9 } } },
          x: { ticks: { font: { size: 8 } } }
        },
        plugins: {
          legend: { display: false }
        }
      }
    });
  }
}

// ──────────────────────────────────────────────────────
// SUB-TAB: TEAM MANAGEMENT
// ──────────────────────────────────────────────────────

// Populate the company dropdowns for sub-tabs that require a company selector
function populateConsCompDropdowns() {
  const selectors = [
    'consCompTeamCompanySelect',
    'consCompJobsCompanySelect',
    'consCompCandCompanySelect',
    'consCompBillingCompanySelect',
  ];
  selectors.forEach(selId => {
    const sel = document.getElementById(selId);
    if (!sel) return;
    const alreadyLoaded = sel.querySelectorAll('option[value]:not([value=""])').length > 0;
    if (!alreadyLoaded) {
      consCompaniesData.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.company_name;
        sel.appendChild(opt);
      });
    }
  });
}

async function loadConsCompTeam(companyId) {
  const tbody = document.getElementById('consCompTeamBody');
  if (!companyId) { tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Please select a company to view its recruiters.</td></tr>'; return; }
  tbody.innerHTML = '<tr><td colspan="9" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
  try {
    const res = await fetch(`api/consultancy/companies.php?action=team&company_id=${companyId}`);
    const json = await res.json();
    if (!json.success || !json.data.length) {
      tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No recruiters found for this company.</td></tr>';
      return;
    }
    tbody.innerHTML = json.data.map(r => `
      <tr>
        <td>${r.id}</td>
        <td><strong>${escapeHtml(r.full_name)}</strong></td>
        <td>${escapeHtml(r.email)}</td>
        <td>${r.base_salary ? '₹' + Number(r.base_salary).toLocaleString() : '-'}</td>
        <td>${r.commission_percent ?? '-'}%</td>
        <td><span class="badge bg-success">${r.active_jobs ?? 0}</span></td>
        <td><span class="badge bg-info text-white">${r.candidates ?? 0}</span></td>
        <td><span class="badge bg-primary">${r.placements ?? 0}</span></td>
        <td>
          <button class="btn btn-sm btn-outline-secondary" title="View Profile"><i class="bi bi-eye"></i></button>
        </td>
      </tr>`).join('');
  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-3">${e.message}</td></tr>`;
  }
}

function openAddConsCompRecruiterModal() {
  showToast('Recruiter assignment coming soon.', 'info');
}

// ──────────────────────────────────────────────────────
// SUB-TAB: CLIENT MAPPING (all companies under this consultancy)
// ──────────────────────────────────────────────────────

function populateConsCompClientMappingTable() {
  const tbody = document.getElementById('consCompClientsBody');
  if (!tbody) return;
  if (!consCompaniesData.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No client companies mapped yet. Click "Add Company" to get started.</td></tr>';
    return;
  }
  tbody.innerHTML = consCompaniesData.map(c => {
    const badgeCls = c.status.toLowerCase() === 'active' ? 'bg-success' : (c.status.toLowerCase() === 'suspended' ? 'bg-danger' : 'bg-secondary');
    return `
      <tr>
        <td>${c.id}</td>
        <td><strong>${escapeHtml(c.company_name)}</strong></td>
        <td>${escapeHtml(c.email || '-')}</td>
        <td><span class="badge bg-secondary">${escapeHtml(c.industry || 'General')}</span></td>
        <td>${escapeHtml(c.assigned_recruiter || 'Unassigned')}</td>
        <td>${escapeHtml(c.payment_cycle)} (${c.payout_rate}%)</td>
        <td><span class="badge ${badgeCls}">${escapeHtml(c.status)}</span></td>
        <td>
          <button class="btn btn-sm btn-outline-primary" onclick="editConsCompProfile(${c.id})"><i class="bi bi-pencil me-1"></i>Edit</button>
        </td>
      </tr>`;
  }).join('');
}

// ──────────────────────────────────────────────────────
// SUB-TAB: JOB MANAGEMENT
// ──────────────────────────────────────────────────────

async function loadConsCompJobs(companyId) {
  const tbody = document.getElementById('consCompJobsBody');
  if (!companyId) { tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view jobs.</td></tr>'; return; }
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
  try {
    const res = await fetch(`api/consultancy/companies.php?action=jobs&company_id=${companyId}`);
    const json = await res.json();
    if (!json.success || !json.data.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No jobs posted for this company yet.</td></tr>';
      return;
    }
    tbody.innerHTML = json.data.map(j => {
      const stCls = j.status === 'Active' ? 'bg-success' : (j.status === 'Draft' ? 'bg-warning text-dark' : 'bg-secondary');
      return `<tr>
        <td>${j.id}</td>
        <td><strong>${escapeHtml(j.title)}</strong></td>
        <td>${escapeHtml(j.recruiter_name || '-')}</td>
        <td>${escapeHtml(j.department || '-')}</td>
        <td><span class="badge bg-info text-white">${j.submissions_count ?? 0}</span></td>
        <td><span class="badge ${stCls}">${escapeHtml(j.status)}</span></td>
        <td>${j.created_at ? new Date(j.created_at).toLocaleDateString() : '-'}</td>
      </tr>`;
    }).join('');
  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-3">${e.message}</td></tr>`;
  }
}

// ──────────────────────────────────────────────────────
// SUB-TAB: CANDIDATES
// ──────────────────────────────────────────────────────

async function loadConsCompCandidates(companyId) {
  const tbody = document.getElementById('consCompCandBody');
  if (!companyId) { tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view candidate activities.</td></tr>'; return; }
  tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
  try {
    const res = await fetch(`api/consultancy/companies.php?action=candidates&company_id=${companyId}`);
    const json = await res.json();
    if (!json.success || !json.data.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No candidate submissions found for this company yet.</td></tr>';
      return;
    }
    tbody.innerHTML = json.data.map(a => {
      const stCls = a.status === 'Hired' ? 'bg-success' : (a.status === 'Rejected' ? 'bg-danger' : 'bg-info text-white');
      return `<tr>
        <td>${a.id}</td>
        <td><strong>${escapeHtml(a.candidate_name)}</strong></td>
        <td>${escapeHtml(a.candidate_email || '-')}</td>
        <td>${escapeHtml(a.recruiter_name || '-')}</td>
        <td>${escapeHtml(a.job_title || '-')}</td>
        <td><span class="badge ${stCls}">${escapeHtml(a.status)}</span></td>
        <td>${a.updated_at ? new Date(a.updated_at).toLocaleDateString() : '-'}</td>
      </tr>`;
    }).join('');
  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-3">${e.message}</td></tr>`;
  }
}

// ──────────────────────────────────────────────────────
// SUB-TAB: BILLING & SUBSCRIPTIONS
// ──────────────────────────────────────────────────────

async function loadConsCompBilling(companyId) {
  const tbody = document.getElementById('consCompBillingBody');
  if (!companyId) { tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Please select a company above to view invoice records.</td></tr>'; return; }
  tbody.innerHTML = '<tr><td colspan="8" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';
  try {
    const res = await fetch(`api/consultancy/companies.php?action=billing&company_id=${companyId}`);
    const json = await res.json();
    document.getElementById('consCompSubSummaryRow').style.display = 'flex';
    if (!json.success || !json.data.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No invoice records found for this company.</td></tr>';
      return;
    }
    tbody.innerHTML = json.data.map(inv => {
      const stCls = inv.status === 'Paid' ? 'bg-success' : (inv.status === 'Overdue' ? 'bg-danger' : 'bg-warning text-dark');
      return `<tr>
        <td><strong>#${inv.id}</strong></td>
        <td>${escapeHtml(inv.subscription_detail || '-')}</td>
        <td>₹${Number(inv.amount||0).toFixed(2)}</td>
        <td>₹${Number(inv.gst_amount||0).toFixed(2)}</td>
        <td><strong>₹${Number(inv.total_amount||0).toFixed(2)}</strong></td>
        <td><span class="badge ${stCls}">${escapeHtml(inv.status)}</span></td>
        <td>${inv.due_date ? new Date(inv.due_date).toLocaleDateString() : '-'}</td>
        <td><button class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></button></td>
      </tr>`;
    }).join('');
  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-3">${e.message}</td></tr>`;
  }
}

// ──────────────────────────────────────────────────────
// SUB-TAB: REPORTS
// ──────────────────────────────────────────────────────

function populateConsCompReportDropdowns() {
  const sel = document.getElementById('consCompReportCompId');
  if (!sel) return;
  const alreadyLoaded = sel.querySelectorAll('option[value]:not([value=""])').length > 0;
  if (!alreadyLoaded) {
    consCompaniesData.forEach(c => {
      const opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.company_name;
      sel.appendChild(opt);
    });
  }
}

async function generateConsCompReport() {
  const type   = document.getElementById('consCompReportType').value;
  const compId = document.getElementById('consCompReportCompId').value;
  const from   = document.getElementById('consCompReportFrom').value;
  const output = document.getElementById('consCompReportOutput');
  output.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2 text-muted">Generating report...</p></div>';
  try {
    const params = new URLSearchParams({ action: 'report', report_type: type });
    if (compId) params.set('company_id', compId);
    if (from)   params.set('from', from);
    const res  = await fetch('api/consultancy/companies.php?' + params);
    const json = await res.json();
    if (!json.success || !json.data.length) {
      output.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><p class="mt-2">No records found for the selected criteria.</p></div>';
      return;
    }
    // Render generic table from first row keys
    const keys   = Object.keys(json.data[0]);
    const header = keys.map(k => `<th>${k.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase())}</th>`).join('');
    const rows   = json.data.map(row =>
      `<tr>${keys.map(k => `<td>${escapeHtml(String(row[k]??''))}</td>`).join('')}</tr>`
    ).join('');
    output.innerHTML = `
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light"><tr>${header}</tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>`;
  } catch(e) {
    output.innerHTML = `<div class="alert alert-danger">${e.message}</div>`;
  }
}

function exportConsCompReportCSV() {
  const output = document.getElementById('consCompReportOutput');
  const table  = output.querySelector('table');
  if (!table) { showToast('Generate a report first', 'warning'); return; }
  const rows  = [...table.querySelectorAll('tr')].map(tr =>
    [...tr.querySelectorAll('th,td')].map(td => `"${td.innerText.replace(/"/g,'""')}"`).join(',')
  );
  const blob  = new Blob([rows.join('\n')], { type: 'text/csv' });
  const a     = document.createElement('a');
  a.href      = URL.createObjectURL(blob);
  a.download  = 'companies_report.csv';
  a.click();
}
</script>
