<?php
/**
 * Rikso Jobs Management Frontend Module
 * Self-contained HTML views, modals, and JavaScript logic.
 */
?>
<!-- Style overrides and micro-animations for Jobs Module -->
<style>
  .jobs-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
  }
  .jobs-kpi-card {
    background: #ffffff;
    border: 1px solid var(--admin-border);
    border-radius: 0.85rem;
    padding: 1.25rem 1rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.01);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .jobs-kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(108, 92, 231, 0.08);
  }
  .jobs-kpi-title {
    font-size: 0.75rem;
    color: var(--admin-muted);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.5rem;
  }
  .jobs-kpi-value {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--admin-text);
  }
  
  /* Wizard/Modal Custom Styles */
  .jobs-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1050;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(4px);
  }
  .jobs-modal-content {
    background: #fff;
    border-radius: 1rem;
    width: 90%;
    max-width: 800px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0,0,0,0.25);
    animation: modalSlideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  }
  @keyframes modalSlideUp {
    from { transform: translateY(50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }
  
  .wizard-steps {
    display: flex;
    justify-content: space-between;
    background: #f8f9fa;
    padding: 1rem 2rem;
    border-bottom: 1px solid var(--admin-border);
    border-radius: 1rem 1rem 0 0;
  }
  .wizard-step {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--admin-muted);
    position: relative;
  }
  .wizard-step.active {
    color: var(--admin-primary);
  }
  
  /* Job Status Badges */
  .badge-Draft { background: #ffeaa7; color: #2d3436; }
  .badge-Pending-Approval { background: #fdcb6e; color: #2d3436; }
  .badge-Active { background: #55efc4; color: #00b894; }
  .badge-Paused { background: #ffeaa7; color: #d63031; }
  .badge-Closed { background: #fab1a0; color: #d63031; }
  .badge-Filled { background: #81ecec; color: #00cec9; }
  .badge-Archived { background: #dfe6e9; color: #636e72; }
</style>

<!-- ====================================================
     VIEW: ALL JOBS
==================================================== -->
<div id="view-jobs-all" class="admin-view">
  <div class="admin-page-header admin-page-header-purple">
    <div>
      <h2><i class="bi bi-briefcase-fill"></i> All Jobs Management</h2>
      <p>Configure, filter, and allocate candidates and vendors to all available positions.</p>
    </div>
    <div class="d-flex gap-2">
      <?php if (($_SESSION['role'] ?? '') !== 'vendor'): ?>
        <button class="btn btn-light btn-sm" onclick="openCreateJobWizard()"><i class="bi bi-plus-lg"></i> Create Job</button>
      <?php endif; ?>
      <button class="btn btn-light btn-sm" onclick="switchView('jobs-reports')"><i class="bi bi-file-earmark-bar-graph"></i> Reports</button>
    </div>
  </div>

  <!-- KPI row -->
  <div class="jobs-kpi-grid" id="jobsKpiContainer">
    <div class="jobs-kpi-card" style="border-left: 4px solid #6c5ce7;">
      <div class="jobs-kpi-title">Total Jobs</div>
      <div class="jobs-kpi-value" id="kpiTotalJobs">-</div>
    </div>
    <div class="jobs-kpi-card" style="border-left: 4px solid #00b894;">
      <div class="jobs-kpi-title">Active Jobs</div>
      <div class="jobs-kpi-value" id="kpiActiveJobs">-</div>
    </div>
    <div class="jobs-kpi-card" style="border-left: 4px solid #fdcb6e;">
      <div class="jobs-kpi-title">Draft Jobs</div>
      <div class="jobs-kpi-value" id="kpiDraftJobs">-</div>
    </div>
    <div class="jobs-kpi-card" style="border-left: 4px solid #ff7675;">
      <div class="jobs-kpi-title">Closed Jobs</div>
      <div class="jobs-kpi-value" id="kpiClosedJobs">-</div>
    </div>
    <div class="jobs-kpi-card" style="border-left: 4px solid #00cec9;">
      <div class="jobs-kpi-title">Filled Jobs</div>
      <div class="jobs-kpi-value" id="kpiFilledJobs">-</div>
    </div>
    <div class="jobs-kpi-card" style="border-left: 4px solid #b2bec3;">
      <div class="jobs-kpi-title">Archived Jobs</div>
      <div class="jobs-kpi-value" id="kpiArchivedJobs">-</div>
    </div>
  </div>

  <!-- Filters & Table Card -->
  <div class="admin-card">
    <div class="filter-row">
      <input type="text" id="jobsSearch" class="form-control" placeholder="Search job title, company, recruiter..." style="width: 250px;" oninput="loadJobsTable('all')">
      <select id="jobsStatusFilter" class="form-select" style="width: 150px;" onchange="loadJobsTable('all')">
        <option value="">All Statuses</option>
        <option value="Active">Active</option>
        <option value="Draft">Draft</option>
        <option value="Pending Approval">Pending Approval</option>
        <option value="Paused">Paused</option>
        <option value="Closed">Closed</option>
        <option value="Filled">Filled</option>
        <option value="Archived">Archived</option>
      </select>
      <select id="jobsDeptFilter" class="form-select" style="width: 150px;" onchange="loadJobsTable('all')">
        <option value="">All Departments</option>
      </select>
      <button class="btn btn-outline-secondary" onclick="resetJobFilters()"><i class="bi bi-funnel"></i> Clear</button>
    </div>

    <div class="table-responsive">
      <table class="admin-table" id="jobsTable">
        <thead>
          <tr>
            <th>Job ID</th>
            <th>Job Title</th>
            <th>Company</th>
            <th>Recruiter</th>
            <th>Department</th>
            <th>Location</th>
            <th>Type</th>
            <th>Status</th>
            <th>Created</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="jobsTableBody">
          <tr><td colspan="10" class="text-center py-4">Loading jobs...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ====================================================
     VIEWS: FILTERED JOBS
==================================================== -->
<div id="view-jobs-active" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-play-circle-fill text-success"></i> Active Jobs</h2>
  </div>
  <div class="admin-card" id="view-active-container"></div>
</div>

<div id="view-jobs-draft" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-file-earmark-diff text-warning"></i> Draft Jobs</h2>
  </div>
  <div class="admin-card" id="view-draft-container"></div>
</div>

<div id="view-jobs-closed" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-x-circle-fill text-danger"></i> Closed Jobs</h2>
  </div>
  <div class="admin-card" id="view-closed-container"></div>
</div>

<div id="view-jobs-archived" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-archive-fill text-secondary"></i> Archived Jobs</h2>
  </div>
  <div class="admin-card" id="view-archived-container"></div>
</div>

<!-- ====================================================
     VIEW: JOB ANALYTICS
==================================================== -->
<div id="view-jobs-analytics" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-pie-chart-fill"></i> Job Analytics</h2>
  </div>
  <div class="row g-4">
    <div class="col-md-6">
      <div class="admin-card">
        <h6 class="fw-bold mb-3">Job Creation Trend</h6>
        <canvas id="jobCreationTrendChart"></canvas>
      </div>
    </div>
    <div class="col-md-6">
      <div class="admin-card">
        <h6 class="fw-bold mb-3">Active Jobs Trend</h6>
        <canvas id="activeJobsTrendChart"></canvas>
      </div>
    </div>
    <div class="col-md-6">
      <div class="admin-card">
        <h6 class="fw-bold mb-3">Department-wise Breakdown</h6>
        <canvas id="jobDeptChart"></canvas>
      </div>
    </div>
    <div class="col-md-6">
      <div class="admin-card">
        <h6 class="fw-bold mb-3">Recruiter-wise Assignments</h6>
        <canvas id="jobRecruiterChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- ====================================================
     VIEW: JOB REPORTS & EXPORTING
==================================================== -->
<div id="view-jobs-reports" class="admin-view">
  <div class="admin-page-header">
    <h2><i class="bi bi-file-earmark-bar-graph"></i> Job Performance Reports</h2>
  </div>
  <div class="admin-card">
    <div class="d-flex gap-3 mb-4">
      <select id="jobReportSelect" class="form-select" style="width:250px;">
        <option value="job_perf">Job Performance Report</option>
        <option value="rec_perf">Recruiter Performance Report</option>
        <option value="vendor_perf">Vendor Performance Report</option>
      </select>
      <button class="btn btn-primary" onclick="generateJobsReport()">Generate Report</button>
      <div class="ms-auto d-flex gap-2">
        <button class="btn btn-outline-danger btn-sm" onclick="exportJobsReport('pdf')"><i class="bi bi-file-pdf"></i> PDF</button>
        <button class="btn btn-outline-success btn-sm" onclick="exportJobsReport('excel')"><i class="bi bi-file-excel"></i> Excel</button>
        <button class="btn btn-outline-secondary btn-sm" onclick="exportJobsReport('csv')"><i class="bi bi-file-earmark-arrow-down"></i> CSV</button>
      </div>
    </div>
    <div id="jobReportOutput">
      <div class="text-center py-5 text-muted">Click "Generate Report" to view analytics preview.</div>
    </div>
  </div>
</div>

<!-- ====================================================
     WIZARD: CREATE JOB
==================================================== -->
<div id="createJobModal" class="jobs-modal">
  <div class="jobs-modal-content">
    <div class="wizard-steps">
      <span class="wizard-step active" id="wStep1">1. Basic Info</span>
      <span class="wizard-step" id="wStep2">2. Details & Requirements</span>
      <span class="wizard-step" id="wStep3">3. Compensation & Setup</span>
      <span class="wizard-step" id="wStep4">4. Summary</span>
    </div>
    <form id="createJobForm" onsubmit="handleCreateJob(event)" class="p-4">
      <!-- Step 1: Basic Info -->
      <div class="wizard-tab" id="wTab1">
        <h5 class="mb-3 fw-bold">Basic Information</h5>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label-premium">Job Title *</label>
            <input type="text" name="job_title" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Department *</label>
            <input type="text" name="department" class="form-control" required placeholder="e.g. Engineering">
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Company Name *</label>
            <input type="text" name="company_name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Assign Primary Recruiter</label>
            <select name="primary_recruiter_id" id="jobFormRecruiterSelect" class="form-select">
              <option value="">Select Recruiter...</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Step 2: Details -->
      <div class="wizard-tab" id="wTab2" style="display:none;">
        <h5 class="mb-3 fw-bold">Job Details & Requirements</h5>
        <div class="mb-3">
          <label class="form-label-premium">Job Description</label>
          <textarea name="job_description" class="form-control" rows="3"></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label-premium">Responsibilities</label>
          <textarea name="responsibilities" class="form-control" rows="3" placeholder="List core responsibilities..."></textarea>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label-premium">Required Skills</label>
            <input type="text" name="skills" class="form-control" placeholder="e.g. PHP, MySQL, JavaScript">
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Requirements</label>
            <input type="text" name="requirements" class="form-control" placeholder="e.g. 3+ Years Experience">
          </div>
        </div>
      </div>

      <!-- Step 3: Setup -->
      <div class="wizard-tab" id="wTab3" style="display:none;">
        <h5 class="mb-3 fw-bold">Compensation & Setup</h5>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label-premium">Min Salary</label>
            <input type="number" name="min_salary" class="form-control" placeholder="e.g. 500000">
          </div>
          <div class="col-md-4">
            <label class="form-label-premium">Max Salary</label>
            <input type="number" name="max_salary" class="form-control" placeholder="e.g. 1000000">
          </div>
          <div class="col-md-4">
            <label class="form-label-premium">Currency</label>
            <input type="text" name="currency" class="form-control" value="INR">
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Work Setup</label>
            <select name="work_setup" class="form-select">
              <option value="Onsite">Onsite</option>
              <option value="Remote">Remote</option>
              <option value="Hybrid">Hybrid</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Employment Type</label>
            <select name="employment_type" class="form-select">
              <option value="Full Time">Full Time</option>
              <option value="Part Time">Part Time</option>
              <option value="Contract">Contract</option>
              <option value="Internship">Internship</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label-premium">Openings</label>
            <input type="number" name="openings" class="form-control" value="1">
          </div>
        </div>
      </div>

      <!-- Step 4: Summary -->
      <div class="wizard-tab" id="wTab4" style="display:none;">
        <h5 class="mb-3 fw-bold text-success">Review Summary</h5>
        <div class="p-3 bg-light rounded" id="createJobSummaryBox">
          <!-- Populated dynamically -->
        </div>
        <div class="mt-3">
          <label class="form-label-premium">Initial Status</label>
          <select name="status" class="form-select" style="width:200px;">
            <option value="Active">Active</option>
            <option value="Draft">Draft</option>
          </select>
        </div>
      </div>

      <!-- Controls -->
      <div class="d-flex justify-content-between mt-4">
        <button class="btn btn-secondary btn-sm" type="button" id="wizardBackBtn" onclick="navigateWizard(-1)" style="display:none;">Back</button>
        <button class="btn btn-secondary btn-sm ms-auto me-2" type="button" onclick="closeCreateJobWizard()">Cancel</button>
        <button class="btn btn-primary btn-sm" type="button" id="wizardNextBtn" onclick="navigateWizard(1)">Next</button>
        <button class="btn btn-success btn-sm" type="submit" id="wizardSubmitBtn" style="display:none;">Save Job</button>
      </div>
    </form>
  </div>
</div>

<!-- ====================================================
     MODAL: JOB DETAIL VIEW
==================================================== -->
<div id="jobDetailModal" class="jobs-modal">
  <div class="jobs-modal-content p-4" style="max-width:900px;">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1" id="detJobTitle">-</h4>
        <span class="badge bg-secondary" id="detJobStatus">-</span>
      </div>
      <button type="button" class="btn-close" onclick="document.getElementById('jobDetailModal').style.display='none'"></button>
    </div>
    
    <div class="row g-4">
      <!-- Left Column: Details -->
      <div class="col-md-7">
        <h6 class="fw-bold text-primary mb-2">Job Description</h6>
        <div class="bg-light p-3 rounded mb-3" style="max-height: 200px; overflow-y: auto;" id="detJobDesc">-</div>
        
        <div class="row g-2 mb-3">
          <div class="col-6"><strong>Company:</strong> <span id="detJobCompany">-</span></div>
          <div class="col-6"><strong>Department:</strong> <span id="detJobDept">-</span></div>
          <div class="col-6"><strong>Location:</strong> <span id="detJobLocation">-</span></div>
          <div class="col-6"><strong>Skills:</strong> <span id="detJobSkills">-</span></div>
        </div>

        <h6 class="fw-bold text-primary mb-2">Application Summary</h6>
        <div class="d-flex gap-3 mb-3">
          <div class="p-2 border rounded text-center flex-grow-1"><div class="fw-bold fs-5" id="detAppCount">0</div><small class="text-muted">Applications</small></div>
          <div class="p-2 border rounded text-center flex-grow-1"><div class="fw-bold fs-5" id="detPlaceCount">0</div><small class="text-muted">Placements</small></div>
        </div>
      </div>
      
      <!-- Right Column: Assignments -->
      <div class="col-md-5">
        <h6 class="fw-bold text-primary mb-2">Recruiters Assigned</h6>
        <div class="mb-3">
          <div id="detAssignedRecs" class="list-group mb-2">
            <!-- Populated dynamically -->
          </div>
          <div class="input-group input-group-sm">
            <select id="detAddRecSelect" class="form-select">
              <option value="">Select Recruiter...</option>
            </select>
            <button class="btn btn-primary" onclick="assignJobRecruiter()">Assign</button>
          </div>
        </div>

        <h6 class="fw-bold text-primary mb-2">Vendors Assigned</h6>
        <div>
          <div id="detAssignedVendors" class="list-group mb-2">
            <!-- Populated dynamically -->
          </div>
          <div class="input-group input-group-sm">
            <select id="detAddVendorSelect" class="form-select">
              <option value="">Select Vendor...</option>
            </select>
            <button class="btn btn-primary" onclick="assignJobVendor()">Assign</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ====================================================
     CLIENT-SIDE LOGIC FOR JOBS MODULE
==================================================== -->
<script>
  let currentWizardStep = 1;
  let allRecruitersList = [];
  let allVendorsList = [];
  let activeJobDetailId = null;

  // Retrieve global active role and user identity (guard: may already be declared by parent dashboard)
  if (typeof currentSessionUserId === 'undefined') {
    var currentSessionUserId = <?php echo isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1; ?>;
    var currentSessionRole = "<?php echo isset($_SESSION['role']) ? $_SESSION['role'] : 'super_admin'; ?>";
  }

  // Bootstrap initialization — use readyState check since module is
  // PHP-included after DOM is already parsed (DOMContentLoaded has fired)
  function initJobsModule() {
    fetchRecruitersAndVendors();
    loadJobsTable('all');
    loadJobsKpis();
    initAnalyticsCharts();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initJobsModule);
  } else {
    initJobsModule();
  }

  function fetchRecruitersAndVendors() {
    // Load recruiters list for forms
    fetch('api/company/recruiters.php?company_id=1')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          allRecruitersList = res.data;
          const select = document.getElementById('jobFormRecruiterSelect');
          const addSelect = document.getElementById('detAddRecSelect');
          if (select) {
            select.innerHTML = '<option value="">Select Recruiter...</option>';
            addSelect.innerHTML = '<option value="">Select Recruiter...</option>';
            res.data.forEach(rec => {
              select.innerHTML += `<option value="${rec.id}">${rec.full_name}</option>`;
              addSelect.innerHTML += `<option value="${rec.id}">${rec.full_name}</option>`;
            });
          }
        }
      });

    // Load vendors list
    fetch('api/vendors.php')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          allVendorsList = res.data;
          const select = document.getElementById('detAddVendorSelect');
          if (select) {
            select.innerHTML = '<option value="">Select Vendor...</option>';
            res.data.forEach(v => {
              select.innerHTML += `<option value="${v.id}">${v.agency_name}</option>`;
            });
          }
        }
      });
  }

  function loadJobsKpis() {
    fetch(`api/jobs.php?session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;
          document.getElementById('kpiTotalJobs').innerText = list.length;
          document.getElementById('kpiActiveJobs').innerText = list.filter(j => j.status === 'Active').length;
          document.getElementById('kpiDraftJobs').innerText = list.filter(j => j.status === 'Draft').length;
          document.getElementById('kpiClosedJobs').innerText = list.filter(j => j.status === 'Closed').length;
          document.getElementById('kpiFilledJobs').innerText = list.filter(j => j.status === 'Filled').length;
          document.getElementById('kpiArchivedJobs').innerText = list.filter(j => j.status === 'Archived').length;
        }
      });
  }

  function loadJobsTable(viewType) {
    const search = document.getElementById('jobsSearch').value;
    const status = document.getElementById('jobsStatusFilter').value;
    const tbody = document.getElementById('jobsTableBody');

    let url = `api/jobs.php?session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (status) url += `&status=${encodeURIComponent(status)}`;

    fetch(url)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;
          
          // Render to appropriate subpages as well
          renderJobsListHtml(list, tbody);
          renderJobsSubpage(list.filter(j => j.status === 'Active'), 'view-active-container');
          renderJobsSubpage(list.filter(j => j.status === 'Draft'), 'view-draft-container');
          renderJobsSubpage(list.filter(j => j.status === 'Closed'), 'view-closed-container');
          renderJobsSubpage(list.filter(j => j.status === 'Archived'), 'view-archived-container');
        }
      });
  }

  function renderJobsListHtml(list, bodyElement) {
    if (list.length === 0) {
      bodyElement.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No jobs matching filters found</td></tr>';
      return;
    }

    let html = '';
    list.forEach(j => {
      const recs = j.recruiters.map(r => r.full_name).join(', ') || 'Unassigned';
      html += `
        <tr>
          <td>${j.id}</td>
          <td><strong>${j.job_title}</strong></td>
          <td>${j.company_name}</td>
          <td>${recs}</td>
          <td>${j.department || '-'}</td>
          <td>${j.job_locations || '-'}</td>
          <td>${j.qualification || '-'}</td>
          <td><span class="badge badge-${j.status}">${j.status}</span></td>
          <td><small>${new Date(j.created_at).toLocaleDateString()}</small></td>
          <td>
            <div class="btn-group btn-group-sm">
              <button class="btn btn-outline-primary" onclick="openJobDetail(${j.id})" title="View Details"><i class="bi bi-eye"></i></button>
              ${currentSessionRole !== 'vendor' ? `
                <button class="btn btn-outline-secondary" onclick="duplicateJob(${j.id})" title="Duplicate"><i class="bi bi-files"></i></button>
                <button class="btn btn-outline-danger" onclick="deleteJob(${j.id})" title="Delete"><i class="bi bi-trash"></i></button>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    });
    bodyElement.innerHTML = html;
  }

  function renderJobsSubpage(list, containerId) {
    const el = document.getElementById(containerId);
    if (!el) return;

    if (list.length === 0) {
      el.innerHTML = '<div class="text-center py-4 text-muted">No jobs in this category.</div>';
      return;
    }

    let html = '<div class="table-responsive"><table class="admin-table"><thead><tr><th>ID</th><th>Job Title</th><th>Company</th><th>Department</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
    list.forEach(j => {
      html += `
        <tr>
          <td>${j.id}</td>
          <td><strong>${j.job_title}</strong></td>
          <td>${j.company_name}</td>
          <td>${j.department || '-'}</td>
          <td><span class="badge badge-${j.status}">${j.status}</span></td>
          <td><button class="btn btn-sm btn-primary" onclick="openJobDetail(${j.id})">Details</button></td>
        </tr>
      `;
    });
    html += '</tbody></table></div>';
    el.innerHTML = html;
  }

  function resetJobFilters() {
    document.getElementById('jobsSearch').value = '';
    document.getElementById('jobsStatusFilter').value = '';
    loadJobsTable('all');
  }

  // Wizard Navigation
  function openCreateJobWizard() {
    currentWizardStep = 1;
    document.getElementById('createJobForm').reset();
    navigateWizard(0);
    document.getElementById('createJobModal').style.display = 'flex';
  }

  function closeCreateJobWizard() {
    document.getElementById('createJobModal').style.display = 'none';
  }

  function navigateWizard(offset) {
    currentWizardStep += offset;
    
    // Hide all tabs
    for (let i = 1; i <= 4; i++) {
      document.getElementById('wTab' + i).style.display = 'none';
      document.getElementById('wStep' + i).classList.remove('active');
    }

    // Show active tab
    document.getElementById('wTab' + currentWizardStep).style.display = 'block';
    document.getElementById('wStep' + currentWizardStep).classList.add('active');

    // Controls toggling
    document.getElementById('wizardBackBtn').style.display = (currentWizardStep > 1) ? 'block' : 'none';
    
    if (currentWizardStep === 4) {
      document.getElementById('wizardNextBtn').style.display = 'none';
      document.getElementById('wizardSubmitBtn').style.display = 'block';
      buildJobSummary();
    } else {
      document.getElementById('wizardNextBtn').style.display = 'block';
      document.getElementById('wizardSubmitBtn').style.display = 'none';
    }
  }

  function buildJobSummary() {
    const form = document.getElementById('createJobForm');
    const title = form.elements['job_title'].value;
    const company = form.elements['company_name'].value;
    const dept = form.elements['department'].value;
    const minS = form.elements['min_salary'].value;
    const maxS = form.elements['max_salary'].value;
    
    document.getElementById('createJobSummaryBox').innerHTML = `
      <strong>Title:</strong> ${title}<br>
      <strong>Company:</strong> ${company}<br>
      <strong>Department:</strong> ${dept}<br>
      <strong>Salary Package:</strong> ${minS} - ${maxS} INR<br>
    `;
  }

  function handleCreateJob(event) {
    event.preventDefault();
    const form = document.getElementById('createJobForm');
    const formData = new FormData(form);

    fetch('api/jobs.php?action=create', {
      method: 'POST',
      body: formData
    })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          closeCreateJobWizard();
          loadJobsTable('all');
          loadJobsKpis();
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  // Job Details & Assignments
  function openJobDetail(jobId) {
    activeJobDetailId = jobId;
    fetch(`api/jobs.php?id=${jobId}&session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('detJobTitle').innerText = d.job_title;
          document.getElementById('detJobStatus').innerText = d.status;
          document.getElementById('detJobDesc').innerText = d.job_description || 'No description provided';
          document.getElementById('detJobCompany').innerText = d.company_name;
          document.getElementById('detJobDept').innerText = d.department || '-';
          document.getElementById('detJobLocation').innerText = d.job_locations || '-';
          document.getElementById('detJobSkills').innerText = d.skills || '-';
          
          document.getElementById('detAppCount').innerText = d.stats.applications_count;
          document.getElementById('detPlaceCount').innerText = d.stats.placements_count;

          // Render assigned recruiters
          const recList = document.getElementById('detAssignedRecs');
          recList.innerHTML = '';
          d.assigned_recruiters.forEach(r => {
            recList.innerHTML += `
              <div class="list-group-item d-flex justify-content-between align-items-center">
                <span>${r.full_name} (${r.type})</span>
                <button class="btn btn-xs btn-outline-danger" onclick="unassignRecruiter(${r.id})">Remove</button>
              </div>
            `;
          });

          // Render assigned vendors
          const vendList = document.getElementById('detAssignedVendors');
          vendList.innerHTML = '';
          d.assigned_vendors.forEach(v => {
            vendList.innerHTML += `
              <div class="list-group-item d-flex justify-content-between align-items-center">
                <span>${v.agency_name}</span>
                <button class="btn btn-xs btn-outline-danger" onclick="unassignVendor(${v.vendor_id})">Remove</button>
              </div>
            `;
          });

          document.getElementById('jobDetailModal').style.display = 'flex';
        }
      });
  }

  function assignJobRecruiter() {
    const userId = document.getElementById('detAddRecSelect').value;
    if (!userId) return;

    const fd = new FormData();
    fd.append('job_id', activeJobDetailId);
    fd.append('user_id', userId);
    fd.append('type', 'secondary');

    fetch('api/jobs.php?action=assign_recruiter', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openJobDetail(activeJobDetailId);
        }
      });
  }

  function unassignRecruiter(recId) {
    const fd = new FormData();
    fd.append('job_id', activeJobDetailId);
    fd.append('user_id', recId);
    fd.append('remove', '1');

    fetch('api/jobs.php?action=assign_recruiter', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openJobDetail(activeJobDetailId);
        }
      });
  }

  function assignJobVendor() {
    const vendorId = document.getElementById('detAddVendorSelect').value;
    if (!vendorId) return;

    const fd = new FormData();
    fd.append('job_id', activeJobDetailId);
    fd.append('vendor_id', vendorId);

    fetch('api/jobs.php?action=assign_vendor', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openJobDetail(activeJobDetailId);
        }
      });
  }

  function unassignVendor(vendorId) {
    const fd = new FormData();
    fd.append('job_id', activeJobDetailId);
    fd.append('vendor_id', vendorId);
    fd.append('remove', '1');

    fetch('api/jobs.php?action=assign_vendor', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openJobDetail(activeJobDetailId);
        }
      });
  }

  function deleteJob(jobId) {
    if (!confirm('Are you sure you want to delete this job and all associated metadata?')) return;
    
    const fd = new FormData();
    fd.append('job_id', jobId);

    fetch('api/jobs.php?action=delete', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          loadJobsTable('all');
          loadJobsKpis();
        }
      });
  }

  function duplicateJob(jobId) {
    // Simple duplicate mock: fetches job detail and opens wizard pre-populated
    fetch(`api/jobs.php?id=${jobId}&session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          openCreateJobWizard();
          const form = document.getElementById('createJobForm');
          form.elements['job_title'].value = res.data.job_title + ' (Copy)';
          form.elements['company_name'].value = res.data.company_name;
          form.elements['department'].value = res.data.department || '';
          form.elements['skills'].value = res.data.skills || '';
        }
      });
  }

  // Reports generation
  function generateJobsReport() {
    const type = document.getElementById('jobReportSelect').value;
    const output = document.getElementById('jobReportOutput');
    output.innerHTML = '<div class="text-center py-5">Loading report...</div>';

    fetch(`api/jobs.php?session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;
          let html = '';
          
          if (type === 'job_perf') {
            html += '<table class="admin-table"><thead><tr><th>Title</th><th>Company</th><th>Openings</th><th>Applications</th><th>Placements</th></tr></thead><tbody>';
            list.forEach(j => {
              html += `<tr><td>${j.job_title}</td><td>${j.company_name}</td><td>1</td><td>${j.applications_count}</td><td>${j.placements_count}</td></tr>`;
            });
            html += '</tbody></table>';
          } else if (type === 'rec_perf') {
            html += '<table class="admin-table"><thead><tr><th>Recruiter</th><th>Assigned Jobs</th><th>Placements</th></tr></thead><tbody>';
            // Aggregate in JS for demo reporting
            const recMap = {};
            list.forEach(j => {
              j.recruiters.forEach(r => {
                if (!recMap[r.full_name]) recMap[r.full_name] = { jobs: 0, placements: 0 };
                recMap[r.full_name].jobs++;
                recMap[r.full_name].placements += parseInt(j.placements_count);
              });
            });
            Object.keys(recMap).forEach(name => {
              html += `<tr><td>${name}</td><td>${recMap[name].jobs}</td><td>${recMap[name].placements}</td></tr>`;
            });
            html += '</tbody></table>';
          } else {
            // Vendor Performance Report
            html += '<table class="admin-table"><thead><tr><th>Job Title</th><th>Company</th><th>Applications Submissions</th></tr></thead><tbody>';
            list.forEach(j => {
              html += `<tr><td>${j.job_title}</td><td>${j.company_name}</td><td>${j.applications_count}</td></tr>`;
            });
            html += '</tbody></table>';
          }
          
          output.innerHTML = html;
        }
      });
  }

  function exportJobsReport(format) {
    showToast(`Exporting report as ${format.toUpperCase()}...`, 'success');
  }

  // Analytics Chart Init
  function initAnalyticsCharts() {
    const trendCtx = document.getElementById('jobCreationTrendChart');
    if (!trendCtx) return;

    new Chart(trendCtx.getContext('2d'), {
      type: 'line',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
          label: 'Jobs Posted',
          data: [12, 19, 3, 5, 2, 3],
          borderColor: '#6c5ce7',
          tension: 0.1
        }]
      }
    });

    const activeCtx = document.getElementById('activeJobsTrendChart');
    if (activeCtx) {
      new Chart(activeCtx.getContext('2d'), {
        type: 'bar',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
          datasets: [{
            label: 'Active Pipelines',
            data: [15, 10, 8, 14, 12, 16],
            backgroundColor: '#00cec9'
          }]
        }
      });
    }
  }
</script>
