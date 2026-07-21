<!-- OVERVIEW VIEW (Consultancy Dashboard Home) -->
<div id="view-overview" class="admin-view active">
  <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 1rem;">
    <h5 class="mb-0 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-grid-1x2-fill me-2"></i> Consultancy Dashboard Home</h5>
    <span class="badge bg-light text-primary px-3 py-2 fw-semibold">Standard Premium Plan</span>
  </div>

  <!-- KPI CARDS -->
  <div class="row g-3 mb-4" id="consultancy-kpis">
    <!-- Stat Card 1 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card border-blue" style="border-left: 4px solid #0984e3; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Total Recruiters</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-total-recruiters">0</h3>
          </div>
          <div class="stat-icon-wrapper bg-blue-light" style="background:#e1f5fe; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-person-badge text-blue" style="color:#0288d1;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;"><span class="text-success"><i class="bi bi-arrow-up-short"></i> Active Recruiters: </span><span id="kpi-active-recruiters" class="fw-semibold">0</span></div>
      </div>
    </div>
    <!-- Stat Card 2 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card border-purple" style="border-left: 4px solid #6c5ce7; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Total Clients</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-total-clients">0</h3>
          </div>
          <div class="stat-icon-wrapper" style="background:#f3e5f5; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-building" style="color:#8e24aa;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;"><span class="text-success"><i class="bi bi-arrow-up-short"></i> Active Clients: </span><span id="kpi-active-clients" class="fw-semibold">0</span></div>
      </div>
    </div>
    <!-- Stat Card 3 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card border-green" style="border-left: 4px solid #00b894; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Active Jobs</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-active-jobs">0</h3>
          </div>
          <div class="stat-icon-wrapper" style="background:#e8f5e9; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-briefcase" style="color:#2e7d32;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;">Drafts: <span id="kpi-draft-jobs" class="fw-semibold me-2">0</span> Closed: <span id="kpi-closed-jobs" class="fw-semibold">0</span></div>
      </div>
    </div>
    <!-- Stat Card 4 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card border-yellow" style="border-left: 4px solid #fdcb6e; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Applications</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-total-applications">0</h3>
          </div>
          <div class="stat-icon-wrapper" style="background:#fffde7; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-file-earmark-text" style="color:#f57f17;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;">Interviews: <span id="kpi-interviews" class="fw-semibold me-1">0</span> Placements: <span id="kpi-placements" class="fw-semibold text-success">0</span></div>
      </div>
    </div>
  </div>

  <!-- SECOND ROW OF KPIS -->
  <div class="row g-3 mb-4">
    <!-- Stat Card 5 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card" style="border-left: 4px solid #e17055; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Monthly Revenue</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-monthly-revenue">$0.00</h3>
          </div>
          <div class="stat-icon-wrapper" style="background:#fbe9e7; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-cash-stack" style="color:#d84315;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;">Pending: <span id="kpi-pending-payments" class="fw-semibold text-danger">$0.00</span></div>
      </div>
    </div>
    <!-- Stat Card 6 -->
    <div class="col-md-3 col-sm-6">
      <div class="stat-card" style="border-left: 4px solid #9c27b0; background:#fff; padding:1.5rem; border-radius:1rem; box-shadow:0 2px 4px rgba(0,0,0,0.02);">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <div>
            <span class="text-muted text-uppercase fw-bold" style="font-size:0.75rem;">Remaining Credits</span>
            <h3 class="mb-0 fw-extrabold mt-1" id="kpi-remaining-credits">0</h3>
          </div>
          <div class="stat-icon-wrapper" style="background:#f3e5f5; padding:0.5rem; border-radius:0.5rem;"><i class="bi bi-coin" style="color:#7b1fa2;"></i></div>
        </div>
        <div class="text-muted" style="font-size:0.8rem;">Resume: <span id="kpi-resume-credits" class="fw-semibold me-2">0</span> Job: <span id="kpi-job-credits" class="fw-semibold">0</span></div>
      </div>
    </div>
  </div>

  <!-- QUICK ACTIONS -->
  <div class="row g-3 mb-4">
    <div class="col-12">
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3" style="color:#6c5ce7;"><i class="bi bi-lightning-charge-fill me-1"></i> Quick Actions</h6>
        <div class="d-flex flex-wrap gap-2">
          <button class="btn btn-primary" onclick="switchView('jobs-all')"><i class="bi bi-briefcase me-1"></i> Post a Job</button>
          <button class="btn btn-outline-primary" onclick="switchView('recruiters')"><i class="bi bi-person-plus me-1"></i> Add Recruiter</button>
          <button class="btn btn-outline-primary" onclick="switchView('companies')"><i class="bi bi-building-add me-1"></i> Add Client Company</button>
          <button class="btn btn-outline-success" onclick="switchView('candidates')"><i class="bi bi-person-workspace me-1"></i> View Candidates</button>
          <button class="btn btn-outline-secondary" onclick="switchView('vendors')"><i class="bi bi-shop me-1"></i> Vendor Management</button>
          <button class="btn btn-outline-secondary" onclick="switchView('apps-all')"><i class="bi bi-file-earmark-text me-1"></i> View Applications</button>
        </div>
      </div>
    </div>
  </div>

  <!-- CHARTS AND PERFORMANCE -->
  <div class="row g-3 mb-4">
    <!-- Chart Column -->
    <div class="col-lg-8">
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3">Revenue & Placements Growth</h6>
        <div style="height:300px; position:relative;">
          <canvas id="consultancyHomeChart"></canvas>
        </div>
      </div>
    </div>
    <!-- Recruiter Target Checklist -->
    <div class="col-lg-4">
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius:1rem; background:#fff;">
        <h6 class="fw-bold mb-3">Recruiter Pipeline Activity</h6>
        <div class="d-flex flex-column gap-3" id="recruiter-activity-log">
          <div class="d-flex align-items-center gap-3">
            <span class="badge bg-primary rounded-circle p-2"><i class="bi bi-telephone text-white"></i></span>
            <div>
              <p class="mb-0 fw-semibold" style="font-size:0.85rem;">Amit Kumar Interview Scheduled</p>
              <small class="text-muted">By Riya Sharma • Today</small>
            </div>
          </div>
          <div class="d-flex align-items-center gap-3">
            <span class="badge bg-success rounded-circle p-2"><i class="bi bi-check-circle text-white"></i></span>
            <div>
              <p class="mb-0 fw-semibold" style="font-size:0.85rem;">Offer Accepted for Suresh Rao</p>
              <small class="text-muted">By Riya Sharma • Yesterday</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Load home KPIs
    fetch('api/consultancy/stats.php')
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          const kpis = data.kpis;
          document.getElementById('kpi-total-recruiters').innerText = kpis.total_recruiters;
          document.getElementById('kpi-active-recruiters').innerText = kpis.active_recruiters;
          document.getElementById('kpi-total-clients').innerText = kpis.total_clients;
          document.getElementById('kpi-active-clients').innerText = kpis.active_clients;
          document.getElementById('kpi-active-jobs').innerText = kpis.active_jobs;
          document.getElementById('kpi-draft-jobs').innerText = kpis.draft_jobs;
          document.getElementById('kpi-closed-jobs').innerText = kpis.closed_jobs;
          document.getElementById('kpi-total-applications').innerText = kpis.total_applications;
          document.getElementById('kpi-interviews').innerText = kpis.interviews;
          document.getElementById('kpi-placements').innerText = kpis.placements;
          document.getElementById('kpi-monthly-revenue').innerText = '$' + kpis.monthly_revenue.toFixed(2);
          document.getElementById('kpi-pending-payments').innerText = '$' + kpis.pending_payments.toFixed(2);
          document.getElementById('kpi-remaining-credits').innerText = kpis.remaining_credits;
          document.getElementById('kpi-resume-credits').innerText = kpis.resume_credits;
          document.getElementById('kpi-job-credits').innerText = kpis.job_credits;
        }
      });

    // Render Home Chart
    const ctx = document.getElementById('consultancyHomeChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Revenue ($)',
                    data: [12000, 19000, 3000, 5000, 2000, 30000],
                    borderColor: '#6c5ce7',
                    backgroundColor: 'rgba(108, 92, 231, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Placements',
                    data: [5, 8, 3, 5, 2, 12],
                    borderColor: '#00b894',
                    backgroundColor: 'transparent',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }
});
</script>
