<?php
session_start();
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Recruiter Dashboard';

// Demo mode: if no user_id in session, auto-load first recruiter for preview
if (empty($_SESSION['user_id'])) {
    $stmtDemo = $conn->query("SELECT id FROM users WHERE role = 'recruiter' LIMIT 1");
    $demoId = $stmtDemo ? $stmtDemo->fetchColumn() : null;
    if ($demoId) {
        $_SESSION['user_id'] = $demoId;
        $_SESSION['role']    = 'recruiter';
    }
}

// Fetch current user info
$recUserId    = $_SESSION['user_id'] ?? null;
$recUserName  = 'Recruiter';
$recUserEmail = '';
$recPhone     = '';
$recSpec      = '';
$recExpYears  = '';
$recLocation  = '';
$recBio       = '';

if ($recUserId) {
    $stmtU = $conn->prepare("SELECT full_name, email FROM users WHERE id = :id LIMIT 1");
    $stmtU->execute(['id' => $recUserId]);
    $uRow = $stmtU->fetch();
    if ($uRow) {
        $recUserName  = $uRow['full_name'];
        $recUserEmail = $uRow['email'];
    }

    // Recruiter profile extras
    try {
        $stmtRP = $conn->prepare("SELECT phone, specialization, experience_years, location, bio FROM recruiter_profiles WHERE user_id = :uid LIMIT 1");
        $stmtRP->execute(['uid' => $recUserId]);
        $rpRow = $stmtRP->fetch();
        if ($rpRow) {
            $recPhone    = $rpRow['phone'];
            $recSpec     = $rpRow['specialization'];
            $recExpYears = $rpRow['experience_years'];
            $recLocation = $rpRow['location'];
            $recBio      = $rpRow['bio'];
        }
    } catch (\Exception $e) { /* recruiter_profiles table may not exist yet */ }
}

// Fetch user settings
$recSettings = [];
if ($recUserId) {
    try {
        $stmtS = $conn->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :uid");
        $stmtS->execute(['uid' => $recUserId]);
        $recSettings = $stmtS->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (\Exception $e) { /* user_settings table may not exist yet */ }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recruiter Dashboard - Rikso</title>
  
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Bootstrap CSS (Grid & Utils only) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <!-- Admin CSS -->
  <link href="assets/css/admin.css" rel="stylesheet">
</head>
<body>

<div class="admin-layout">
  
  <!-- Topbar -->
  <div class="admin-topbar">
    <div class="admin-logo">
      <img src="assets/img/logo.png" alt="Rikso Logo" height="40">
    </div>
    <div class="d-flex align-items-center gap-3">
      <div class="admin-profile-menu" onclick="switchView('profile', event)" style="cursor:pointer;">
        <div class="avatar-placeholder rounded-circle bg-light text-secondary d-flex justify-content-center align-items-center" style="width:32px;height:32px;">
          <i class="bi bi-person-fill"></i>
        </div>
        <div class="admin-profile-info">
          <span class="admin-profile-name fw-medium text-dark" id="rec-nav-profile-name" style="font-size:0.85rem;"><?= htmlspecialchars($recUserName) ?></span>
          <span class="admin-profile-role text-muted" style="font-size:0.75rem;">Recruiter</span>
        </div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1" style="font-size: 0.8rem; border-radius: 50rem; padding: 0.4rem 1rem; font-weight: 500;">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>

  <!-- Sidebar -->
  <div class="admin-sidebar">
    <div class="admin-sidebar-user text-center py-4" style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%);">
      <div class="avatar-placeholder rounded-circle bg-light text-secondary mx-auto mb-2 d-flex justify-content-center align-items-center" style="width:48px;height:48px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <i class="bi bi-person-fill fs-4" style="color:#6c5ce7;"></i>
      </div>
      <h6 class="mb-0 fw-bold text-white" id="rec-sidebar-profile-name"><?= htmlspecialchars($recUserName) ?></h6>
      <small class="text-white-50" style="font-size:0.7rem;">Recruiter</small>
    </div>

    <div class="admin-nav-label" style="font-size:0.75rem; font-weight:700; color:#a0a0a0; padding:1rem 1.5rem 0.5rem; text-transform:uppercase; letter-spacing:1px;">Navigation</div>
    <ul class="admin-nav">
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link active" onclick="switchView('overview')"><i class="bi bi-grid-1x2"></i> Dashboard</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-briefcase"></i> Jobs Management</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-all')">All Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-active')">Active Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-draft')">Draft Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-closed')">Closed Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-archived')">Archived Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-analytics')">Job Analytics</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-reports')">Job Reports</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-file-earmark-text"></i> Applications Management</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-all')">All Applications</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-pipeline')">ATS Pipeline</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-interviews')">Interviews</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-offers')">Offers</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-placements')">Placements</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-analytics')">Hiring Analytics</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-reports')">Application Reports</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('candidates')"><i class="bi bi-person-workspace"></i> Candidates</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-people-fill text-indigo"></i> Vendors Management</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-subnav-link" onclick="switchView('vendors-overview', event)">Vendor Dashboard</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('vendors-all', event)">All Vendors</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('vendors-assignments', event)">Job Assignments</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('vendors-submissions', event)">Submissions</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('vendors-performance', event)">Performance &amp; Analytics</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('settings', event)"><i class="bi bi-gear-fill"></i> Settings</a>
      </li>
    </ul>
  </div>

  <!-- Main Content -->
  <div class="admin-main">

    <!-- OVERVIEW VIEW (Recruiter Dashboard) -->
    <div id="view-overview" class="admin-view active">
      <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center" style="border-radius: 1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-command me-2"></i> Dashboard</h5>
      </div>
      
      <div class="row g-3">
        <!-- Stat Cards -->
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-blue" style="border-left: 4px solid #0984e3;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Companies</h6>
              <div class="text-primary"><i class="bi bi-file-earmark-text-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold">3</h4>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-teal" style="border-left: 4px solid #00cec9;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Opened Jobs</h6>
              <div class="text-info"><i class="bi bi-briefcase-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold">3</h4>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-blue" style="border-left: 4px solid #0984e3;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Total Applications</h6>
              <div class="text-primary"><i class="bi bi-file-earmark-text-fill fs-5"></i></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <h4 class="mb-0 fw-bold">9</h4>
              <small class="text-primary fw-medium" style="font-size: 0.7rem;">+ 0 Today</small>
            </div>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-purple" style="border-left: 4px solid #6c5ce7;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Job Offered</h6>
              <div class="text-purple" style="color: #6c5ce7;"><i class="bi bi-award-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold">0</h4>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-green" style="border-left: 4px solid #00b894;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Shortlisted</h6>
              <div class="text-success"><i class="bi bi-clock-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold">2</h4>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-red" style="border-left: 4px solid #ff7675;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Rejected</h6>
              <div class="text-danger"><i class="bi bi-x-circle-fill fs-5"></i></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <h4 class="mb-0 fw-bold">1</h4>
              <small class="text-primary fw-medium" style="font-size: 0.7rem;">+ 1 Today</small>
            </div>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-grey" style="border-left: 4px solid #b2bec3;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Hold</h6>
              <div class="text-secondary"><i class="bi bi-clock-fill fs-5"></i></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <h4 class="mb-0 fw-bold">1</h4>
              <small class="text-primary fw-medium" style="font-size: 0.7rem;">+ 0 Today</small>
            </div>
          </div>
        </div>
        
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-yellow" style="border-left: 4px solid #fdcb6e;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Feedback Awaited</h6>
              <div class="text-warning"><i class="bi bi-card-checklist fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold">40</h4>
          </div>
        </div>

        <div class="col-md-4 col-sm-6">
          <div class="stat-card border-green" style="border-left: 4px solid #00b894;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Joined</h6>
              <div class="text-success"><i class="bi bi-briefcase-fill fs-5"></i></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <h4 class="mb-0 fw-bold">0</h4>
              <small class="text-primary fw-medium" style="font-size: 0.7rem;">+ 0 Monthly joined</small>
            </div>
          </div>
        </div>
        
        <div class="col-md-4 col-sm-6">
          <div class="stat-card border-orange" style="border-left: 4px solid #e17055;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">My Team Members</h6>
              <div class="text-danger"><i class="bi bi-people-fill fs-5"></i></div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <h4 class="mb-0 fw-bold">0</h4>
              <small class="text-primary fw-medium" style="font-size: 0.65rem;">+ 24 Freelance Recruiters + 3 Vendors</small>
            </div>
          </div>
        </div>
      </div>

      <div class="row mt-4 g-4">
        <!-- Recent Job Applications Table -->
        <div class="col-xl-8 col-lg-7">
          <div class="admin-card h-100 shadow-sm border-0 rounded-3">
            <h5 class="admin-card-title fw-bold" style="color:var(--admin-primary); margin-bottom:1.5rem;">Recent Job Applications</h5>
            <div class="table-responsive">
              <table class="table align-middle table-hover">
                <thead style="background-color: #f8f9fa;">
                  <tr>
                    <th class="text-muted fw-medium border-0 py-3">#</th>
                    <th class="text-muted fw-medium border-0 py-3">Candidate Name</th>
                    <th class="text-muted fw-medium border-0 py-3">Recruiter Name</th>
                    <th class="text-muted fw-medium border-0 py-3">Job Title</th>
                    <th class="text-muted fw-medium border-0 py-3">Company</th>
                    <th class="text-muted fw-medium border-0 py-3">Status</th>
                    <th class="text-muted fw-medium border-0 py-3">Applied On</th>
                    <th class="text-muted fw-medium border-0 py-3">Action</th>
                  </tr>
                </thead>
                <tbody class="border-top-0">
                  <tr>
                    <td class="text-muted">1</td>
                    <td class="text-primary">Javid Ahmad rather</td>
                    <td class="text-muted">Monika Tiwari</td>
                    <td class="text-muted">BDE Edutech</td>
                    <td class="text-muted">Therecai</td>
                    <td><span class="badge bg-secondary px-2 py-1 rounded-pill fw-normal" style="font-size:0.75rem;">Shortlisted</span></td>
                    <td class="text-muted" style="font-size:0.85rem;">03 Dec<br>2025</td>
                    <td><button class="btn btn-sm btn-primary rounded-1" style="background-color:#6c5ce7; border:none; padding: 0.25rem 0.75rem; font-size: 0.8rem;">View</button></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        
        <!-- My Team Report Table -->
        <div class="col-xl-4 col-lg-5">
          <div class="admin-card h-100 shadow-sm border-0 rounded-3">
            <h5 class="admin-card-title fw-bold text-muted" style="margin-bottom:1.5rem; font-size:1rem;">My Team Report</h5>
            <div class="table-responsive">
              <table class="table align-middle text-center">
                <thead style="background-color: #f8f9fa;">
                  <tr>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">#</th>
                    <th class="text-muted fw-medium border-0 py-3 text-start" style="font-size:0.8rem;">Recruiter Name</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Total Profiles Submitted</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Today profile Submitted</th>
                  </tr>
                </thead>
                <tbody class="border-top-0">
                  <tr>
                    <td colspan="4" class="text-muted py-4">No data available</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Team Performance -->
      <div class="row mt-4">
        <div class="col-12">
          <div class="admin-card shadow-sm border-0 rounded-3 mb-4">
            <h5 class="admin-card-title fw-bold" style="color:#6c5ce7; margin-bottom:1rem; padding-bottom:1rem; border-bottom:1px solid #eee;">Team Performance of last 7 days</h5>
            <div class="row text-center text-muted py-4">
              <div class="col-md-6" style="border-right: 1px solid #eee;">
                <p class="mb-0" style="font-size: 0.85rem;">No profiles submitted by your team in the last 7 days.</p>
              </div>
              <div class="col-md-6">
                <p class="mb-0" style="font-size: 0.85rem;">No team members found.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- JOBS VIEW -->
    <div id="view-jobs" class="admin-view" style="margin: -1.5rem; padding: 2rem; background-color: #6c5ce7; min-height: calc(100vh - 60px);">
      
      <!-- Top Header Card -->
      <div class="admin-card border-0 shadow-sm p-3 mb-4" style="border-radius: 1rem;">
        <h5 class="mb-3 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-briefcase me-2"></i> Active Jobs</h5>
        <button class="btn btn-sm text-white px-3" style="background-color: #6c5ce7; border-radius: 1rem; font-size: 0.8rem;">+ Add job</button>
      </div>

      <!-- Stats Row -->
      <div class="row g-3 mb-4 text-center">
        <div class="col-md-3">
          <div class="p-3" style="background-color: #f8f9fa; border-radius: 0.85rem;">
            <h4 class="mb-1" style="color: #3498db; font-weight: 600;">1231</h4>
            <div class="text-muted" style="font-size: 0.75rem;">Total Jobs</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="p-3" style="background-color: #f8f9fa; border-radius: 0.85rem;">
            <h4 class="mb-1" style="color: #3498db; font-weight: 600;">59</h4>
            <div class="text-muted" style="font-size: 0.75rem;">Open Positions</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="p-3" style="background-color: #f8f9fa; border-radius: 0.85rem;">
            <h4 class="mb-1" style="color: #3498db; font-weight: 600;">2674</h4>
            <div class="text-muted" style="font-size: 0.75rem;">Total Applications</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="p-3" style="background-color: #f8f9fa; border-radius: 0.85rem;">
            <h4 class="mb-1" style="color: #3498db; font-weight: 600;">250</h4>
            <div class="text-muted" style="font-size: 0.75rem;">Active Companies</div>
          </div>
        </div>
      </div>

      <!-- Manage Jobs Container -->
      <div class="admin-card border-0 shadow-sm p-4 mb-0" style="border-radius: 1rem;">
        <h5 class="mb-4 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-briefcase me-2"></i> Manage Jobs</h5>
        
        <!-- Filters -->
        <div class="d-flex flex-wrap gap-2 mb-4">
          <div class="position-relative flex-grow-1" style="max-width: 300px;">
            <input type="text" class="form-control form-control-sm border rounded-pill px-3 py-2" placeholder="Search jobs, companies, locations...">
            <i class="bi bi-search position-absolute text-muted" style="right: 12px; top: 50%; transform: translateY(-50%); font-size: 0.75rem;"></i>
          </div>
          <select class="form-select form-select-sm border rounded-pill px-3 py-2" style="width: auto;">
            <option>All Status</option>
          </select>
          <select class="form-select form-select-sm border rounded-pill px-3 py-2" style="width: auto;">
            <option>All Types</option>
          </select>
          <select class="form-select form-select-sm border rounded-pill px-3 py-2" style="width: auto;">
            <option>12 per page</option>
          </select>
          <div class="ms-auto">
            <span class="btn btn-sm btn-outline-secondary rounded-pill disabled py-1" style="font-size: 0.75rem; border-color: #ddd;">Showing 1231 jobs</span>
          </div>
        </div>

        <!-- Job Cards Grid -->
        <div class="row g-4 mb-4">
          <!-- Card 1 -->
          <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; overflow: hidden;">
              <div class="p-4" style="background: linear-gradient(135deg, #8176e9 0%, #6c5ce7 100%); color: white;">
                <div class="d-flex align-items-start gap-2 mb-2">
                  <div class="bg-white bg-opacity-25 rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;"><i class="bi bi-building"></i></div>
                  <div>
                    <div style="font-size: 0.7rem; font-weight: 500;">IBM</div>
                    <div style="font-size: 0.6rem;"><i class="bi bi-geo-alt"></i></div>
                  </div>
                </div>
                <h6 class="fw-bold mb-0 lh-base" style="font-size: 1rem;">Application Developer Open Source</h6>
              </div>
              <div class="card-body p-4 pb-2">
                <div class="d-flex gap-2 mb-4">
                  <span class="badge" style="background-color: #6c5ce7; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-briefcase"></i></span>
                  <span class="badge" style="background-color: #ff4757; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-x-circle me-1"></i>Close</span>
                </div>
                <div class="mb-2" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1">$</span> <span class="text-muted">Salary: 8.00 LPA</span>
                </div>
                <div class="mb-4" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1"><i class="bi bi-geo-alt-fill"></i></span> <span class="text-muted">Location: Hyderabad</span>
                </div>

                <div class="text-center p-3 mb-3" style="background-color: #f8f9fa; border-radius: 0.75rem;">
                  <h3 class="mb-0" style="color: #3498db; font-weight: 600;">0</h3>
                  <div class="text-muted mt-1" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="bi bi-people me-1"></i> Applications Received</div>
                </div>

                <p class="text-muted mb-0" style="font-size: 0.7rem; line-height: 1.5;">An Application Developer specializing in the Microsoft .NET Stack is responsible for designing, creating, and maintainin...</p>
              </div>
              <div class="card-footer bg-white border-0 p-4 pt-0 d-flex justify-content-between align-items-end">
                <div class="text-muted" style="font-size: 0.65rem;">
                  <i class="bi bi-calendar3 me-1"></i> Posted: May 04, 2026
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #00b894;"><i class="bi bi-eye"></i></button>
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #6c5ce7;"><i class="bi bi-pencil"></i></button>
                  <button class="btn btn-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; color: white; background-color: #ff4757;"><i class="bi bi-trash"></i></button>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 2 -->
          <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; overflow: hidden;">
              <div class="p-4" style="background: linear-gradient(135deg, #8176e9 0%, #6c5ce7 100%); color: white;">
                <div class="d-flex align-items-start gap-2 mb-2">
                  <div class="bg-white bg-opacity-25 rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;"><i class="bi bi-building"></i></div>
                  <div>
                    <div style="font-size: 0.7rem; font-weight: 500;">IBM</div>
                    <div style="font-size: 0.6rem;"><i class="bi bi-geo-alt"></i></div>
                  </div>
                </div>
                <h6 class="fw-bold mb-0 lh-base" style="font-size: 1rem;">Infrastructure Specialist System Administration</h6>
              </div>
              <div class="card-body p-4 pb-2">
                <div class="d-flex gap-2 mb-4">
                  <span class="badge" style="background-color: #6c5ce7; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-briefcase"></i></span>
                  <span class="badge" style="background-color: #ff4757; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-x-circle me-1"></i>Close</span>
                </div>
                <div class="mb-2" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1">$</span> <span class="text-muted">Salary: 8.00 LPA</span>
                </div>
                <div class="mb-4" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1"><i class="bi bi-geo-alt-fill"></i></span> <span class="text-muted">Location: Chennai</span>
                </div>

                <div class="text-center p-3 mb-3" style="background-color: #f8f9fa; border-radius: 0.75rem;">
                  <h3 class="mb-0" style="color: #3498db; font-weight: 600;">0</h3>
                  <div class="text-muted mt-1" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="bi bi-people me-1"></i> Applications Received</div>
                </div>

                <p class="text-muted mb-0" style="font-size: 0.7rem; line-height: 1.5;">An Application Developer specializing in the Microsoft .NET Stack is responsible for designing, creating, and maintainin...</p>
              </div>
              <div class="card-footer bg-white border-0 p-4 pt-0 d-flex justify-content-between align-items-end">
                <div class="text-muted" style="font-size: 0.65rem;">
                  <i class="bi bi-calendar3 me-1"></i> Posted: May 04, 2026
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #00b894;"><i class="bi bi-eye"></i></button>
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #6c5ce7;"><i class="bi bi-pencil"></i></button>
                  <button class="btn btn-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; color: white; background-color: #ff4757;"><i class="bi bi-trash"></i></button>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 3 -->
          <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; overflow: hidden;">
              <div class="p-4" style="background: linear-gradient(135deg, #8176e9 0%, #6c5ce7 100%); color: white;">
                <div class="d-flex align-items-start gap-2 mb-2">
                  <div class="bg-white bg-opacity-25 rounded d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;"><i class="bi bi-building"></i></div>
                  <div>
                    <div style="font-size: 0.7rem; font-weight: 500;">IBM</div>
                    <div style="font-size: 0.6rem;"><i class="bi bi-geo-alt"></i></div>
                  </div>
                </div>
                <h6 class="fw-bold mb-0 lh-base" style="font-size: 1rem;">Quality Engineer Automation</h6>
              </div>
              <div class="card-body p-4 pb-2">
                <div class="d-flex gap-2 mb-4">
                  <span class="badge" style="background-color: #6c5ce7; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-briefcase"></i></span>
                  <span class="badge" style="background-color: #ff4757; border-radius: 1rem; padding: 0.35rem 0.6rem;"><i class="bi bi-x-circle me-1"></i>Close</span>
                </div>
                <div class="mb-2" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1">$</span> <span class="text-muted">Salary: 5.5-5.9 LPA</span>
                </div>
                <div class="mb-4" style="font-size: 0.75rem;">
                  <span style="color: #3498db; font-weight: bold;" class="me-1"><i class="bi bi-geo-alt-fill"></i></span> <span class="text-muted">Location: Bangalore</span>
                </div>

                <div class="text-center p-3 mb-3" style="background-color: #f8f9fa; border-radius: 0.75rem;">
                  <h3 class="mb-0" style="color: #3498db; font-weight: 600;">1</h3>
                  <div class="text-muted mt-1" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="bi bi-people me-1"></i> Applications Received</div>
                </div>

                <p class="text-muted mb-0" style="font-size: 0.7rem; line-height: 1.5;">An Application Developer specializing in the Microsoft .NET Stack is responsible for designing, creating, and maintainin...</p>
              </div>
              <div class="card-footer bg-white border-0 p-4 pt-0 d-flex justify-content-between align-items-end">
                <div class="text-muted" style="font-size: 0.65rem;">
                  <i class="bi bi-calendar3 me-1"></i> Posted: May 04, 2026
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #00b894;"><i class="bi bi-eye"></i></button>
                  <button class="btn btn-sm text-white d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; background-color: #6c5ce7;"><i class="bi bi-pencil"></i></button>
                  <button class="btn btn-sm d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; border-radius: 0.4rem; color: white; background-color: #ff4757;"><i class="bi bi-trash"></i></button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-5 text-muted" style="font-size: 0.75rem;">
          <div>Showing 1 to 12 of 1231 entries</div>
          <nav>
            <ul class="pagination pagination-sm mb-0 align-items-center gap-1 border-0">
              <li class="page-item disabled border-0"><a class="page-link border-0 text-muted bg-transparent" href="#" tabindex="-1">«</a></li>
              <li class="page-item disabled border-0"><a class="page-link border-0 text-muted bg-transparent" href="#" tabindex="-1">‹</a></li>
              <li class="page-item active border-0"><a class="page-link rounded-circle d-flex align-items-center justify-content-center" href="#" style="background-color: #6c5ce7; border-color: #6c5ce7; width: 28px; height: 28px; padding: 0;">1</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent p-1" href="#">2</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent p-1" href="#">3</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent p-1" href="#">4</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent p-1" href="#">5</a></li>
              <li class="page-item border-0 text-muted bg-transparent px-2">...</li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent p-1" href="#">103</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent" href="#">›</a></li>
              <li class="page-item border-0"><a class="page-link border-0 text-muted bg-transparent" href="#">»</a></li>
            </ul>
          </nav>
        </div>
      </div>
    </div>

    

    
    <!-- APPLICATIONS VIEW -->
    <div id="view-applications" class="admin-view">
      <!-- Header Banner -->
      <div class="admin-card border-0 mb-4 shadow-sm" style="background-color: #6c5ce7; border-radius: 0.5rem; overflow: hidden;">
        <div class="d-flex justify-content-between align-items-center p-4 text-white">
          <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
              <i class="bi bi-people fs-4"></i>
            </div>
            <div>
              <h5 class="mb-1 fw-bold text-white">Job Applications</h5>
              <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Manage job applications and candidate information</p>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-light btn-sm text-muted fw-medium d-flex align-items-center gap-1 rounded-1 px-3">
              <i class="bi bi-list-check"></i> Bulk Actions <i class="bi bi-caret-down-fill" style="font-size: 0.6rem;"></i>
            </button>
            <button class="btn btn-light btn-sm text-muted fw-medium d-flex align-items-center gap-1 rounded-1 px-3">
              <i class="bi bi-file-earmark-excel"></i> Export All
            </button>
            <button class="btn btn-sm text-white fw-medium d-flex align-items-center gap-1 rounded-1 px-3" style="background-color: #8c7ae6; border: 1px solid #a29bfe;">
              <i class="bi bi-envelope"></i> Send Email
            </button>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius: 0.5rem;">
        
        <!-- Filters Section -->
        <h6 class="text-muted fw-bold mb-3 d-flex align-items-center gap-2" style="font-size: 0.9rem;">
          <i class="bi bi-funnel text-primary"></i> Applications Management
        </h6>
        
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <div class="position-relative">
              <input type="date" class="form-control form-control-sm ps-4 rounded-1 text-muted" style="border-color: #eee;">
              <i class="bi bi-calendar3 position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <div class="position-relative">
              <input type="date" class="form-control form-control-sm ps-4 rounded-1 text-muted" style="border-color: #eee;">
              <i class="bi bi-calendar3 position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Companies</option>
              <option value="kickstart">Kickstart Vision To Reality Private Limited</option>
              <option value="duit">DUIT Program Hyderabad</option>
              <option value="bhr">BHR Code</option>
              <option value="shaddi">Shaddi</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Jobs</option>
              <option value="software_intern">Software Developer Intern - AI</option>
              <option value="oracle_dev">Oracle Database Developer</option>
              <option value="hr_intern">HR Intern</option>
              <option value="video_assoc">AI Video Making Project Associate</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Recruiters</option>
              <option value="unassigned">No recruiter assigned</option>
              <option value="mahesh">Mahesh Khairnar</option>
              <option value="vishal">Vishal Saroch</option>
              <option value="vasantha">Vasantha Kumari Mynaru</option>
              <option value="kaishetty">KAISHETTY SAMYUKTHA</option>
              <option value="dijit">Dijit Program</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light" id="app-status-filter">
              <option value="all">All Status</option>
              <option value="feedback_awaited">Feedback Awaited</option>
              <option value="shortlisted">Shortlisted</option>
              <option value="selected">Selected</option>
              <option value="joined">Joined</option>
              <option value="offer_released">Offer Released</option>
              <option value="offer_extended">Offer Extended</option>
              <option value="screening_rejected">Screening Rejected</option>
              <option value="offer_dropout">Offer Dropout</option>
              <option value="interview_rejected">Interview Rejected</option>
              <option value="pending_client">Pending Client</option>
              <option value="position_hold">Position Hold</option>
            </select>
          </div>
          <div class="col-md-3">
            <div class="position-relative">
              <input type="text" class="form-control form-control-sm rounded-1 ps-4 border-light text-muted" placeholder="Search candidates, jobs">
              <i class="bi bi-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <button class="btn btn-sm btn-outline-secondary rounded-1 w-100 d-flex align-items-center justify-content-center gap-1 text-muted" style="border-color: #eee;" onclick="clearFilters(this)">
              <i class="bi bi-funnel"></i> Clear Filters
            </button>
          </div>
        </div>

        <!-- Status Summary Bar -->
        <div class="rounded-1 mb-4" style="background-color: #eef2f6; overflow-x: auto;">
          <div class="d-flex align-items-center py-2 px-3 min-vw-100" style="min-width: 800px;">
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-clock-history text-warning" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">1556</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">feedback_awaited</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-video2 text-info" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Interview</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-check-fill text-success" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Joined</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-file-earmark-text text-primary" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Offer Released</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-x-fill text-danger" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">10</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Rejected</div>
            </div>
            <div class="flex-grow-1 text-center px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-clock text-secondary" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Pending Client</div>
            </div>
          </div>
        </div>

        <!-- Table Header Controls -->
        <div class="d-flex justify-content-between align-items-center mb-3 text-muted" style="font-size: 0.85rem;">
          <div class="d-flex align-items-center gap-2">
            Show 
            <select class="form-select form-select-sm border-light rounded-1 text-muted" style="width: auto; padding-right: 2rem;">
              <option>25</option>
            </select>
            entries
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table align-middle table-hover">
            <thead style="background-color: #f1f5f9; border-bottom: none;">
              <tr>
                <th class="border-0 py-3 rounded-start" style="width: 40px;"><input type="checkbox" class="form-check-input" style="border-color: #ccc;"></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Candidate <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Recruiter <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Job <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Company <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Applied <i class="bi bi-arrow-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Status <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3 rounded-end" style="font-size: 0.8rem;">Actions</th>
              </tr>
            </thead>
            <tbody class="border-top-0">
              
              <!-- Row 1 -->
              <tr>
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #6c5ce7; font-size: 0.9rem; font-weight: 500;">VI</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Vikas P</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> vikasp274404@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 6127890676</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Lucknow</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>May 07,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">07:13 AM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-dark dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #ffc107; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-person-walking text-dark"></i> Feedback Awaited
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

              <!-- Row 2 -->
              <tr style="background-color: #fafbfa;">
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #a29bfe; font-size: 0.9rem; font-weight: 500;">AM</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Amit Kumar Sah</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> amitop7250@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 9162973062</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> DARBHANGA</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>May 06,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">03:26 PM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-dark dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #ffc107; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-person-walking text-dark"></i> Feedback Awaited
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>
              
              <!-- Row 3 -->
              <tr>
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #6c5ce7; font-size: 0.9rem; font-weight: 500;">AN</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Anand Mohan</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> mohananand078@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 07209630102</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Patna</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>May 06,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">02:42 PM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-dark dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #ffc107; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-person-walking text-dark"></i> Feedback Awaited
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

              <!-- Row 4 -->
              <tr style="background-color: #fafbfa;">
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #a29bfe; font-size: 0.9rem; font-weight: 500;">DO</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Dolly Mamatha</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> dollymamatha7@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 9741012594</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: NA | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>May 06,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">02:21 PM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-dark dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #ffc107; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-person-walking text-dark"></i> Feedback Awaited
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

              <!-- Row 5 -->
              <tr>
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #6c5ce7; font-size: 0.9rem; font-weight: 500;">ME</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Medha Sree Anand</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> kumarayushh23@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 7892864736</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Bengaluru</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>May 05,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">11:37 PM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-dark dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #ffc107; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-person-walking text-dark"></i> Feedback Awaited
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>
              
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-between align-items-center mt-4">
          <div class="text-muted" style="font-size: 0.8rem;">Showing 1 to 25 of 1,140 entries</div>
          <nav>
            <ul class="pagination pagination-sm mb-0">
              <li class="page-item disabled"><a class="page-link text-muted" href="#" tabindex="-1">Previous</a></li>
              <li class="page-item active"><a class="page-link" href="#" style="background-color: #6c5ce7; border-color: #6c5ce7;">1</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">2</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">3</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">4</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">5</a></li>
              <li class="page-item disabled"><a class="page-link text-muted" href="#">...</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">46</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">Next</a></li>
            </ul>
          </nav>
        </div>
        
      </div>
    </div>

    <!-- SHORTLISTED VIEW -->
    <div id="view-shortlisted" class="admin-view">
      <!-- Header Banner -->
      <div class="admin-card border-0 mb-4 shadow-sm" style="background-color: #6c5ce7; border-radius: 0.5rem; overflow: hidden;">
        <div class="d-flex justify-content-between align-items-center p-4 text-white">
          <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
              <i class="bi bi-people fs-4"></i>
            </div>
            <div>
              <h5 class="mb-1 fw-bold text-white">Job Applications</h5>
              <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Manage job applications and candidate information</p>
            </div>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-light btn-sm text-muted fw-medium d-flex align-items-center gap-1 rounded-1 px-3">
              <i class="bi bi-list-check"></i> Bulk Actions <i class="bi bi-caret-down-fill" style="font-size: 0.6rem;"></i>
            </button>
            <button class="btn btn-light btn-sm text-muted fw-medium d-flex align-items-center gap-1 rounded-1 px-3">
              <i class="bi bi-file-earmark-excel"></i> Export All
            </button>
            <button class="btn btn-sm text-white fw-medium d-flex align-items-center gap-1 rounded-1 px-3" style="background-color: #8c7ae6; border: 1px solid #a29bfe;">
              <i class="bi bi-envelope"></i> Send Email
            </button>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius: 0.5rem;">
        
        <!-- Filters Section -->
        <h6 class="text-muted fw-bold mb-3 d-flex align-items-center gap-2" style="font-size: 0.9rem;">
          <i class="bi bi-funnel text-primary"></i> Applications Management
        </h6>
        
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <div class="position-relative">
              <input type="date" class="form-control form-control-sm ps-4 rounded-1 text-muted" style="border-color: #eee;">
              <i class="bi bi-calendar3 position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <div class="position-relative">
              <input type="date" class="form-control form-control-sm ps-4 rounded-1 text-muted" style="border-color: #eee;">
              <i class="bi bi-calendar3 position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Companies</option>
              <option value="kickstart">Kickstart Vision To Reality Private Limited</option>
              <option value="duit">DUIT Program Hyderabad</option>
              <option value="bhr">BHR Code</option>
              <option value="shaddi">Shaddi</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Jobs</option>
              <option value="software_intern">Software Developer Intern - AI</option>
              <option value="oracle_dev">Oracle Database Developer</option>
              <option value="hr_intern">HR Intern</option>
              <option value="video_assoc">AI Video Making Project Associate</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Recruiters</option>
              <option value="unassigned">No recruiter assigned</option>
              <option value="mahesh">Mahesh Khairnar</option>
              <option value="vishal">Vishal Saroch</option>
              <option value="vasantha">Vasantha Kumari Mynaru</option>
              <option value="kaishetty">KAISHETTY SAMYUKTHA</option>
              <option value="dijit">Dijit Program</option>
            </select>
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm rounded-1 text-muted border-light">
              <option value="all">All Status</option>
              <option value="feedback_awaited">Feedback Awaited</option>
              <option value="shortlisted" selected>Shortlisted</option>
              <option value="selected">Selected</option>
              <option value="joined">Joined</option>
              <option value="offer_released">Offer Released</option>
              <option value="offer_extended">Offer Extended</option>
              <option value="screening_rejected">Screening Rejected</option>
              <option value="offer_dropout">Offer Dropout</option>
              <option value="interview_rejected">Interview Rejected</option>
              <option value="pending_client">Pending Client</option>
              <option value="position_hold">Position Hold</option>
            </select>
          </div>
          <div class="col-md-3">
            <div class="position-relative">
              <input type="text" class="form-control form-control-sm rounded-1 ps-4 border-light text-muted" placeholder="Search candidates, jobs">
              <i class="bi bi-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 0.8rem;"></i>
            </div>
          </div>
          <div class="col-md-3">
            <button class="btn btn-sm btn-outline-secondary rounded-1 w-100 d-flex align-items-center justify-content-center gap-1 text-muted" style="border-color: #eee;" onclick="clearFilters(this)">
              <i class="bi bi-funnel"></i> Clear Filters
            </button>
          </div>
        </div>

        <!-- Status Summary Bar -->
        <div class="rounded-1 mb-4" style="background-color: #eef2f6; overflow-x: auto;">
          <div class="d-flex align-items-center py-2 px-3 min-vw-100" style="min-width: 800px;">
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-clock-history text-warning" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">1556</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">feedback_awaited</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-video2 text-info" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Interview</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-check-fill text-success" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Joined</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-file-earmark-text text-primary" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Offer Released</div>
            </div>
            <div class="flex-grow-1 text-center border-end border-white px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-person-x-fill text-danger" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">10</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Rejected</div>
            </div>
            <div class="flex-grow-1 text-center px-2">
              <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi bi-clock text-secondary" style="font-size: 0.9rem;"></i>
                <span class="badge bg-white text-dark rounded-pill fw-normal shadow-sm" style="font-size: 0.7rem;">0</span>
              </div>
              <div class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.5px;">Pending Client</div>
            </div>
          </div>
        </div>

        <!-- Table Header Controls -->
        <div class="d-flex justify-content-between align-items-center mb-3 text-muted" style="font-size: 0.85rem;">
          <div class="d-flex align-items-center gap-2">
            Show 
            <select class="form-select form-select-sm border-light rounded-1 text-muted" style="width: auto; padding-right: 2rem;">
              <option>25</option>
            </select>
            entries
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table align-middle table-hover">
            <thead style="background-color: #f1f5f9; border-bottom: none;">
              <tr>
                <th class="border-0 py-3 rounded-start" style="width: 40px;"><input type="checkbox" class="form-check-input" style="border-color: #ccc;"></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Candidate <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Recruiter <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Job <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Company <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Applied <i class="bi bi-arrow-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size: 0.8rem;">Status <i class="bi bi-arrow-down-up ms-1" style="font-size:0.6rem;"></i></th>
                <th class="text-muted fw-medium border-0 py-3 rounded-end" style="font-size: 0.8rem;">Actions</th>
              </tr>
            </thead>
            <tbody class="border-top-0">
              
              <!-- Row 1 -->
              <tr>
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #6c5ce7; font-size: 0.9rem; font-weight: 500;">KH</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Khyati Tarunkumar Desai</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> kj048827@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 8799858011</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Kolhapur</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>Apr 29,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">10:42 AM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-white dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #0dcaf0; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-list-check"></i> Shortlisted
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

              <!-- Row 2 -->
              <tr style="background-color: #fafbfa;">
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #a29bfe; font-size: 0.9rem; font-weight: 500;">AB</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Abhishek</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> abhishek14@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 9887521381</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 120000 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Mumbai</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>Apr 29,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">10:35 AM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-white dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #0dcaf0; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-list-check"></i> Shortlisted
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>
              
              <!-- Row 3 -->
              <tr>
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #6c5ce7; font-size: 0.9rem; font-weight: 500;">AS</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Ashwini Rajmani Vishwakarma</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> ashwinivishwakarma900@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 07039744402</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: 0 | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Mumbai Sub Urban</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>Apr 29,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">10:30 AM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-white dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #0dcaf0; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-list-check"></i> Shortlisted
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

              <!-- Row 4 -->
              <tr style="background-color: #fafbfa;">
                <td><input type="checkbox" class="form-check-input border-light"></td>
                <td>
                  <div class="d-flex align-items-start gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background-color: #a29bfe; font-size: 0.9rem; font-weight: 500;">KH</div>
                    <div>
                      <div class="fw-medium" style="font-size: 0.85rem; color: #2d3436;">Khusboo Kumari Agarwal</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-envelope"></i> khusboo4413@gmail.com</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> 6290275108</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-calendar"></i> No date</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-person"></i> Fresher</div>
                      <div class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-currency-rupee"></i> Current: NA | Expected: 0</div>
                      <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> Kolkata</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.85rem;">No recruiter assigned</td>
                <td>
                  <div class="fw-medium text-dark" style="font-size: 0.85rem;">Software Developer Intern - AI</div>
                  <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-geo-alt"></i> HSR Layout, Bangalore</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="bg-light rounded p-1 d-flex align-items-center justify-content-center border" style="width: 24px; height: 24px;"><i class="bi bi-building text-secondary" style="font-size: 0.7rem;"></i></div>
                    <div>
                      <div class="text-muted" style="font-size: 0.8rem;">Kickstart Vision To Reality Private Limited</div>
                      <div class="text-muted" style="font-size: 0.7rem;">HSR Layout, Bangalore</div>
                    </div>
                  </div>
                </td>
                <td class="text-muted" style="font-size: 0.8rem;">
                  <div>Apr 29,</div>
                  <div>2026</div>
                  <div style="font-size: 0.7rem;">10:25 AM</div>
                </td>
                <td>
                  <div class="dropdown">
                    <button class="btn btn-sm text-white dropdown-toggle rounded-pill fw-medium border-0 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background-color: #0dcaf0; font-size: 0.75rem; padding: 0.25rem 0.75rem;">
                      <i class="bi bi-list-check"></i> Shortlisted
                    </button>
                    <ul class="dropdown-menu shadow-sm border-0" style="font-size: 0.8rem;">
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Feedback Awaited', '#ffc107', 'bi bi-person-walking', 'text-dark')">Feedback Awaited</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Shortlisted', '#0dcaf0', 'bi bi-list-check', 'text-white')">Shortlisted</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Selected', '#20c997', 'bi bi-check-circle', 'text-white')">Selected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Joined', '#198754', 'bi bi-person-check-fill', 'text-white')">Joined</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Released', '#0d6efd', 'bi bi-file-earmark-text', 'text-white')">Offer Released</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Extended', '#6f42c1', 'bi bi-envelope-paper', 'text-white')">Offer Extended</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Screening Rejected', '#dc3545', 'bi bi-x-circle', 'text-white')">Screening Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Offer Dropout', '#fd7e14', 'bi bi-person-dash', 'text-white')">Offer Dropout</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Interview Rejected', '#dc3545', 'bi bi-person-x', 'text-white')">Interview Rejected</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Pending Client', '#6c757d', 'bi bi-clock', 'text-white')">Pending Client</a></li>
                      <li><a class="dropdown-item" href="#" onclick="changeAppStatus(this, 'Position Hold', '#ffc107', 'bi bi-pause-circle', 'text-dark')">Position Hold</a></li>
                    </ul>
                  </div>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-info rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-success rounded-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; padding: 0;"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>

            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-between align-items-center mt-4">
          <div class="text-muted" style="font-size: 0.8rem;">Showing 1 to 25 of 727 entries</div>
          <nav>
            <ul class="pagination pagination-sm mb-0">
              <li class="page-item disabled"><a class="page-link text-muted" href="#" tabindex="-1">Previous</a></li>
              <li class="page-item active"><a class="page-link" href="#" style="background-color: #6c5ce7; border-color: #6c5ce7;">1</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">2</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">3</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">4</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">5</a></li>
              <li class="page-item disabled"><a class="page-link text-muted" href="#">...</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">30</a></li>
              <li class="page-item"><a class="page-link text-muted" href="#">Next</a></li>
            </ul>
          </nav>
        </div>
      </div><!-- closes main content admin-card inside view-shortlisted -->
    </div><!-- closes view-shortlisted -->

    <?php
    include_once __DIR__ . '/includes/jobs_module.php';
    include_once __DIR__ . '/includes/applications_module.php';
    ?>

    <!-- CANDIDATES VIEW -->
    <div id="view-candidates" class="admin-view">
      <?php 
        $role = 'recruiter';
        $userId = $_SESSION['user_id'] ?? null;
        // Ensure session role is set so the candidates API auth guard recognizes this user as a recruiter
        if ($userId && empty($_SESSION['role'])) {
            $_SESSION['role'] = 'recruiter';
        }
        // Determine manager's company_id
        $stmt = $conn->prepare("
            SELECT c.id 
            FROM companies c
            JOIN recruiter_profiles rp ON c.user_id = rp.manager_id
            WHERE rp.user_id = :uid LIMIT 1
        ");
        $stmt->execute(['uid' => $userId]);
        $compId = $stmt->fetchColumn() ?: 0;

        $canCreate = 1;
        $canEdit = 1;
        $canDelete = 0;
        $canExport = 0;
        $canAssign = 0;
        $canMoveStage = 1;
      ?>
      <script>
        window.CAND_CONFIG = {
          role: "<?= $role ?>",
          userId: <?= (int)$userId ?>,
          scopeId: <?= (int)$compId ?>,
          scopeType: "company",
          canCreate: <?= $canCreate ?>,
          canEdit: <?= $canEdit ?>,
          canDelete: <?= $canDelete ?>,
          canExport: <?= $canExport ?>,
          canAssign: <?= $canAssign ?>,
          canMoveStage: <?= $canMoveStage ?>
        };
      </script>
      <?php include 'includes/candidates_module.php'; ?>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- PROFILE VIEW                                                    -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div id="view-profile" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-person-fill-gear me-2"></i>My Profile Settings
        </h5>
      </div>

      <div class="row g-4">
        <!-- Profile Form -->
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <form id="recProfileUpdateForm" autocomplete="off">

                <!-- Personal Information -->
                <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-person me-2"></i>Personal Information</h6>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Full Name</label>
                    <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($recUserName) ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Email Address</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($recUserEmail) ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Phone Number</label>
                    <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($recPhone) ?>" placeholder="+91 99999 00000">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Location / City</label>
                    <input type="text" class="form-control" name="location" value="<?= htmlspecialchars($recLocation) ?>" placeholder="e.g. Hyderabad, Mumbai">
                  </div>
                  <div class="col-md-12">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">New Password <span class="text-muted fw-normal">(leave blank to keep current)</span></label>
                    <input type="password" class="form-control" name="password" placeholder="••••••••">
                  </div>
                </div>

                <hr class="my-4" style="border-color:#eee;">

                <!-- Recruiter-Specific Info -->
                <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-briefcase-fill me-2"></i>Recruiter Details</h6>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Specialization / Domain</label>
                    <input type="text" class="form-control" name="specialization" value="<?= htmlspecialchars($recSpec) ?>" placeholder="e.g. IT, Finance, Sales, Healthcare">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Years of Experience</label>
                    <select class="form-select" name="experience">
                      <option value="">Select Experience</option>
                      <option value="0-1" <?= $recExpYears == '0-1' ? 'selected' : '' ?>>0–1 year (Fresher)</option>
                      <option value="1-3" <?= $recExpYears == '1-3' ? 'selected' : '' ?>>1–3 years</option>
                      <option value="3-5" <?= $recExpYears == '3-5' ? 'selected' : '' ?>>3–5 years</option>
                      <option value="5-10" <?= $recExpYears == '5-10' ? 'selected' : '' ?>>5–10 years</option>
                      <option value="10+" <?= $recExpYears == '10+' ? 'selected' : '' ?>>10+ years</option>
                    </select>
                  </div>
                  <div class="col-md-12">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Professional Bio</label>
                    <textarea class="form-control" name="bio" rows="3" placeholder="Brief description about your recruiting background and expertise..."><?= htmlspecialchars($recBio) ?></textarea>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-save me-1"></i> Save Profile
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Profile Preview Card -->
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm text-center p-4" style="border-radius:1rem; background: linear-gradient(135deg, #ffffff 0%, #f1efff 100%);">
            <div class="card-body">
              <div class="avatar-placeholder rounded-circle bg-light text-secondary mx-auto mb-3 d-flex justify-content-center align-items-center"
                   style="width:80px;height:80px;box-shadow:0 8px 16px -2px rgba(108,92,231,0.2);">
                <i class="bi bi-person-fill fs-1" style="color:#6c5ce7;"></i>
              </div>
              <h5 class="fw-bold mb-1 text-dark" id="rec-preview-full-name"><?= htmlspecialchars($recUserName) ?></h5>
              <p class="text-muted small mb-1" id="rec-preview-email"><?= htmlspecialchars($recUserEmail) ?></p>
              <span class="badge text-white px-3 py-2 mb-3" style="background-color:#6c5ce7; border-radius:50rem; font-size:0.75rem;">
                Recruiter
              </span>
              <div class="border-top pt-3 text-start mt-1">
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted small">Specialization</span>
                  <span class="fw-medium text-dark small" id="rec-preview-spec"><?= htmlspecialchars($recSpec ?: 'Not Set') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted small">Experience</span>
                  <span class="fw-medium text-dark small" id="rec-preview-exp"><?= htmlspecialchars($recExpYears ?: 'Not Set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted small">Location</span>
                  <span class="fw-medium text-dark small" id="rec-preview-location"><?= htmlspecialchars($recLocation ?: 'Not Set') ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════ -->
    <!-- SETTINGS VIEW                                                  -->
    <!-- ═══════════════════════════════════════════════════════════════ -->
    <div id="view-settings" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-gear-fill me-2"></i>Personal &amp; Security Settings
        </h5>
      </div>

      <div class="row g-4">
        <!-- Settings Sub-Navigation Sidebar -->
        <div class="col-md-3">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-3">
              <div class="nav flex-column nav-pills" id="rec-settings-pills-tab" role="tablist">
                <button class="nav-link active text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="rec-settings-notifications-tab" data-bs-toggle="pill" data-bs-target="#rec-settings-notifications" type="button" role="tab" style="font-size:0.85rem;font-weight:500;border-radius:0.5rem;">
                  <i class="bi bi-bell-fill"></i> Notifications
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="rec-settings-preferences-tab" data-bs-toggle="pill" data-bs-target="#rec-settings-preferences" type="button" role="tab" style="font-size:0.85rem;font-weight:500;border-radius:0.5rem;">
                  <i class="bi bi-sliders"></i> Preferences
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="rec-settings-security-tab" data-bs-toggle="pill" data-bs-target="#rec-settings-security" type="button" role="tab" style="font-size:0.85rem;font-weight:500;border-radius:0.5rem;" onclick="recLoadLoginHistory()">
                  <i class="bi bi-shield-lock-fill"></i> Security
                </button>
                <button class="nav-link text-start py-2 px-3 d-flex align-items-center gap-2" id="rec-settings-support-tab" data-bs-toggle="pill" data-bs-target="#rec-settings-support" type="button" role="tab" style="font-size:0.85rem;font-weight:500;border-radius:0.5rem;">
                  <i class="bi bi-question-circle-fill"></i> Help &amp; Support
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Settings Content Panes -->
        <div class="col-md-9">
          <div class="tab-content" id="rec-settings-pills-tabContent">

            <!-- 1. NOTIFICATIONS TAB -->
            <div class="tab-pane fade show active" id="rec-settings-notifications" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-bell-fill me-2"></i>Notification Preferences</h6>
                  <p class="text-muted small mb-4">Choose how and when you want to receive notifications from Rikso.</p>

                  <form id="recSettingsNotificationsForm">
                    <div class="mb-4">
                      <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Notification Channels</h6>
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="notif_email" value="1" id="recNotifEmailSwitch" <?= ($recSettings['notif_email'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-dark" for="recNotifEmailSwitch" style="font-size:0.85rem;">Enable Email Notifications</label>
                        <div class="text-muted small">Receive alerts for interviews, assignments, and status updates via email.</div>
                      </div>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="notif_inapp" value="1" id="recNotifInAppSwitch" <?= ($recSettings['notif_inapp'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-dark" for="recNotifInAppSwitch" style="font-size:0.85rem;">Enable In-App Notifications</label>
                        <div class="text-muted small">See notification alerts inside the portal.</div>
                      </div>
                    </div>

                    <hr class="my-4" style="border-color:#eee;">

                    <div class="mb-4">
                      <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Recruiter Event Triggers</h6>
                      <div class="row g-3">
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_interview" value="1" id="recTriggerInterview" <?= ($recSettings['notif_interview'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerInterview" style="font-size:0.85rem;font-weight:500;">Interview Scheduled</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_job_assign" value="1" id="recTriggerJobAssign" <?= ($recSettings['notif_job_assign'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerJobAssign" style="font-size:0.85rem;font-weight:500;">New Job Assigned to Me</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_app_status" value="1" id="recTriggerAppStatus" <?= ($recSettings['notif_app_status'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerAppStatus" style="font-size:0.85rem;font-weight:500;">Application Status Changed</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_offer" value="1" id="recTriggerOffer" <?= ($recSettings['notif_offer'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerOffer" style="font-size:0.85rem;font-weight:500;">Offer Released / Extended</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_candidate_reject" value="1" id="recTriggerReject" <?= ($recSettings['notif_candidate_reject'] ?? '0') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerReject" style="font-size:0.85rem;font-weight:500;">Candidate Rejected Alert</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_daily_summary" value="1" id="recTriggerDaily" <?= ($recSettings['notif_daily_summary'] ?? '0') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="recTriggerDaily" style="font-size:0.85rem;font-weight:500;">Daily Activity Summary</label>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7;border-radius:0.5rem;font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Notifications
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 2. PREFERENCES TAB -->
            <div class="tab-pane fade" id="rec-settings-preferences" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-sliders me-2"></i>Dashboard Preferences</h6>
                  <p class="text-muted small mb-4">Customize your Rikso recruiter portal experience.</p>

                  <form id="recSettingsPreferencesForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Theme Mode</label>
                        <select class="form-select" name="pref_theme">
                          <option value="light" <?= ($recSettings['pref_theme'] ?? 'light') == 'light' ? 'selected' : '' ?>>Light Mode</option>
                          <option value="dark"  <?= ($recSettings['pref_theme'] ?? '') == 'dark'  ? 'selected' : '' ?>>Dark Mode</option>
                          <option value="system" <?= ($recSettings['pref_theme'] ?? '') == 'system' ? 'selected' : '' ?>>Use System Default</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Dashboard View</label>
                        <select class="form-select" name="pref_default_view">
                          <option value="overview"       <?= ($recSettings['pref_default_view'] ?? 'overview') == 'overview'       ? 'selected' : '' ?>>Overview / Stats</option>
                          <option value="apps-all"       <?= ($recSettings['pref_default_view'] ?? '') == 'apps-all'       ? 'selected' : '' ?>>All Applications</option>
                          <option value="apps-pipeline"  <?= ($recSettings['pref_default_view'] ?? '') == 'apps-pipeline'  ? 'selected' : '' ?>>ATS Pipeline</option>
                          <option value="candidates"     <?= ($recSettings['pref_default_view'] ?? '') == 'candidates'     ? 'selected' : '' ?>>Candidates</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Language</label>
                        <select class="form-select" name="pref_language">
                          <option value="en" <?= ($recSettings['pref_language'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                          <option value="hi" <?= ($recSettings['pref_language'] ?? '') == 'hi' ? 'selected' : '' ?>>Hindi</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Applications Per Page</label>
                        <select class="form-select" name="pref_page_size">
                          <option value="10"  <?= ($recSettings['pref_page_size'] ?? '25') == '10'  ? 'selected' : '' ?>>10</option>
                          <option value="25"  <?= ($recSettings['pref_page_size'] ?? '25') == '25'  ? 'selected' : '' ?>>25</option>
                          <option value="50"  <?= ($recSettings['pref_page_size'] ?? '') == '50'  ? 'selected' : '' ?>>50</option>
                          <option value="100" <?= ($recSettings['pref_page_size'] ?? '') == '100' ? 'selected' : '' ?>>100</option>
                        </select>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7;border-radius:0.5rem;font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Preferences
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 3. SECURITY TAB -->
            <div class="tab-pane fade" id="rec-settings-security" role="tabpanel">
              <!-- Change Password -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-shield-lock-fill me-2"></i>Security &amp; Credentials</h6>
                  <p class="text-muted small mb-4">Ensure your credentials are up to date and secure.</p>

                  <form id="recSettingsChangePasswordForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-12">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Current Password</label>
                        <input type="password" class="form-control" name="current_password" required placeholder="••••••••">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">New Password</label>
                        <input type="password" class="form-control" name="new_password" required placeholder="••••••••">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" required placeholder="••••••••">
                      </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                      <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" name="pref_2fa" value="1" id="recTwoFaSwitch" <?= ($recSettings['pref_2fa'] ?? '0') == '1' ? 'checked' : '' ?> onchange="recToggle2FA(this.checked)">
                        <label class="form-check-label fw-semibold text-dark m-0" for="recTwoFaSwitch" style="font-size:0.85rem;">Two-Factor Authentication (2FA)</label>
                      </div>
                      <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7;border-radius:0.5rem;font-weight:500;">
                        <i class="bi bi-key-fill me-1"></i> Update Password
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Active Session -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-laptop me-2"></i>Active Device Session</h6>
                  <div class="d-flex align-items-center gap-3 p-3 bg-light" style="border-radius:0.75rem;">
                    <i class="bi bi-pc-display-horizontal fs-3 text-secondary"></i>
                    <div>
                      <div class="fw-bold text-dark" style="font-size:0.85rem;">Current Device Session</div>
                      <div class="text-muted small">IP Address: <span><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></span> (This Device)</div>
                      <div class="text-muted small">Browser: <span style="font-size:0.75rem;"><?= htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 100)) ?>...</span></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Login History -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-clock-history me-2"></i>Recent Login History</h6>
                  <div class="table-responsive">
                    <table class="table table-sm mb-0">
                      <thead style="background:#f7f8fc;">
                        <tr>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Login Time</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">IP Address</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Status</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Device / Agent</th>
                        </tr>
                      </thead>
                      <tbody id="recLoginHistoryTableBody">
                        <tr><td colspan="4" class="text-center py-3 text-muted">Loading login history...</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <!-- 4. HELP & SUPPORT TAB -->
            <div class="tab-pane fade" id="rec-settings-support" role="tabpanel">
              <!-- FAQs -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-question-circle-fill me-2"></i>Recruiter Help &amp; FAQ</h6>
                  <p class="text-muted small mb-4">Quick answers to common recruiter portal questions.</p>

                  <div class="accordion accordion-flush" id="recSupportFaqAccordion">
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#rec-faq-1">
                          How do I submit a candidate profile for a job?
                        </button>
                      </h2>
                      <div id="rec-faq-1" class="accordion-collapse collapse" data-bs-parent="#recSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Navigate to <strong>Applications Management → All Applications</strong>, click <strong>+ Add Application</strong>, select the target job, and upload the candidate's resume. The profile will be submitted to the hiring pipeline automatically.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#rec-faq-2">
                          How do I move a candidate to the next stage?
                        </button>
                      </h2>
                      <div id="rec-faq-2" class="accordion-collapse collapse" data-bs-parent="#recSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Open the ATS Pipeline view, locate the candidate card, then drag it to the next pipeline stage or use the <strong>Change Status</strong> dropdown on the application row to update the hiring stage.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#rec-faq-3">
                          Where can I track my daily performance?
                        </button>
                      </h2>
                      <div id="rec-faq-3" class="accordion-collapse collapse" data-bs-parent="#recSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Your Dashboard overview shows all key metrics including applications submitted, shortlisted candidates, interviews scheduled, and offers released for your assigned jobs.
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Support Ticket Form -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-envelope-plus me-2"></i>Contact Support / Report Bug</h6>
                  <form id="recSettingsSupportTicketForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Request Type</label>
                        <select class="form-select" name="type" required>
                          <option value="support">General Support</option>
                          <option value="bug">Report a Bug / Glitch</option>
                          <option value="feedback">Product Feedback</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Subject</label>
                        <input type="text" class="form-control" name="subject" placeholder="e.g. Application status not updating" required>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Describe your request in detail</label>
                        <textarea class="form-control" name="message" rows="4" placeholder="Describe the issue or question in detail..." required></textarea>
                      </div>
                    </div>
                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7;border-radius:0.5rem;font-weight:500;">
                        <i class="bi bi-send me-1"></i> Submit Ticket
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Release Notes -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle me-2"></i>What's New in Rikso (v2.1)</h6>
                  <ul class="text-muted small ps-3">
                    <li class="mb-2"><strong>Recruiter Profile Settings</strong>: Personalize your specialization, experience, and bio for better team visibility.</li>
                    <li class="mb-2"><strong>Notification Triggers</strong>: Get notified for interview schedules, job assignments, and offer releases.</li>
                    <li class="mb-2"><strong>Security Auditing</strong>: Active login histories are now logged and displayed securely.</li>
                  </ul>
                </div>
              </div>
            </div>

          </div><!-- /tab-content -->
        </div><!-- /col-md-9 -->
      </div><!-- /row -->
    </div><!-- /view-settings -->

    <!-- =============================================================== -->
    <!-- VENDOR DASHBOARD OVERVIEW                                        -->
    <!-- =============================================================== -->
    <div id="view-vendors-overview" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-people-fill me-2"></i>Vendor Collaboration Dashboard
        </h5>
        <button class="btn btn-sm text-white" style="background-color:#6c5ce7; border-radius:0.5rem;" onclick="switchView('vendors-assignments', event)">
          <i class="bi bi-plus-circle me-1"></i> Assign Job to Vendor
        </button>
      </div>

      <!-- KPI Dashboard Cards -->
      <div class="row g-3 mb-4" id="rec-vms-kpi-cards">
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-purple p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #6c5ce7; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Assigned Vendors</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-assigned-vendors">0</h4>
              </div>
              <div class="text-purple fs-4"><i class="bi bi-people"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-success p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #2ecc71; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Active Vendors</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-active-vendors">0</h4>
              </div>
              <div class="text-success fs-4"><i class="bi bi-check-circle"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-info p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #3498db; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Jobs Shared</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-jobs-shared">0</h4>
              </div>
              <div class="text-info fs-4"><i class="bi bi-briefcase"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-warning p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #f1c40f; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Pending Responses</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-pending-responses">0</h4>
              </div>
              <div class="text-warning fs-4"><i class="bi bi-hourglass-split"></i></div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-primary p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #4a69bd; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Candidates Submitted</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-candidates-submitted">0</h4>
              </div>
              <div class="text-primary fs-4"><i class="bi bi-file-earmark-person"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-info p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #1dd1a1; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Vendor Interviews</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-vendor-interviews">0</h4>
              </div>
              <div class="text-info fs-4"><i class="bi bi-calendar3"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-secondary p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #8395a7; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Offers Extended</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-offers-extended">0</h4>
              </div>
              <div class="text-secondary fs-4"><i class="bi bi-award"></i></div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="stat-card border-danger p-3 bg-white shadow-sm h-100" style="border-left: 4px solid #ee5253; border-radius: 0.75rem;">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h6 class="text-muted fw-normal small mb-1">Placements Made</h6>
                <h4 class="fw-bold mb-0 text-dark" id="kpi-placements-made">0</h4>
              </div>
              <div class="text-danger fs-4"><i class="bi bi-briefcase-fill"></i></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Vendors Table -->
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-header bg-transparent border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-star-fill text-warning me-2"></i>My Top Active Vendors</h6>
          <a href="#" class="small text-decoration-none" onclick="switchView('vendors-all', event)">View All Vendors <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="card-body px-4 pb-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background:#f7f8fc;">
                <tr>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Agency Name</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Contact Person</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;text-align:center;">Active Jobs</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;text-align:center;">Submissions</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;text-align:center;">Placements</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;text-align:center;">Success Rate</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;text-align:center;">Status</th>
                </tr>
              </thead>
              <tbody id="recQuickVendorsTableBody">
                <tr><td colspan="7" class="text-center py-4 text-muted">Loading vendor overview data...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =============================================================== -->
    <!-- ALL VENDORS VIEW                                                -->
    <!-- =============================================================== -->
    <div id="view-vendors-all" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-building me-2"></i>All Mapped Vendors
        </h5>
      </div>

      <!-- Search & Filters -->
      <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
        <div class="card-body p-3">
          <div class="row g-3">
            <div class="col-md-5">
              <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control border-start-0" id="rec-vendor-search" placeholder="Search by vendor name or contact person..." onkeyup="loadAllVendorsList()">
              </div>
            </div>
            <div class="col-md-3">
              <select class="form-select" id="rec-vendor-filter-status" onchange="loadAllVendorsList()">
                <option value="">All Statuses</option>
                <option value="Approved">Approved / Active</option>
                <option value="Pending">Pending Approval</option>
                <option value="Suspended">Suspended</option>
              </select>
            </div>
            <div class="col-md-4 d-flex justify-content-end align-items-center">
              <span class="small text-muted" id="rec-vendors-count">Showing 0 vendors</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Vendors Table -->
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background:#f7f8fc;">
                <tr>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Code</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Vendor / Agency</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Contact Person</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Email &amp; Phone</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Active Jobs</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Submissions</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Success Rate</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Status</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody id="recAllVendorsTableBody">
                <tr><td colspan="9" class="text-center py-5 text-muted">Loading vendors list...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =============================================================== -->
    <!-- VENDOR JOB ASSIGNMENTS VIEW                                     -->
    <!-- =============================================================== -->
    <div id="view-vendors-assignments" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-link-45deg me-2"></i>Vendor Job Assignments
        </h5>
        <button class="btn btn-sm text-white" style="background-color:#6c5ce7; border-radius:0.5rem;" onclick="openAssignVendorModal()">
          <i class="bi bi-plus-circle me-1"></i> New Job Assignment
        </button>
      </div>

      <!-- Assignments Table -->
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background:#f7f8fc;">
                <tr>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Job Title</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Vendor Agency</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Priority</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Assigned At</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Deadline</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Limit / Subs</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Status</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody id="recAssignmentsTableBody">
                <tr><td colspan="8" class="text-center py-5 text-muted">Loading job assignments...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =============================================================== -->
    <!-- VENDOR CANDIDATE SUBMISSIONS VIEW                               -->
    <!-- =============================================================== -->
    <div id="view-vendors-submissions" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-file-earmark-person me-2"></i>Vendor Candidate Submissions
        </h5>
      </div>

      <!-- Submissions Table -->
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background:#f7f8fc;">
                <tr>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Candidate Name</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Job Assigned</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Submitted By</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Submitted Date</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Pipeline Stage</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Resume</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody id="recSubmissionsTableBody">
                <tr><td colspan="7" class="text-center py-5 text-muted">Loading candidate submissions...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =============================================================== -->
    <!-- VENDOR PERFORMANCE & ANALYTICS VIEW                             -->
    <!-- =============================================================== -->
    <div id="view-vendors-performance" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:#6c5ce7; font-size:1.1rem;">
          <i class="bi bi-graph-up-arrow me-2"></i>Vendor Performance Analytics
        </h5>
      </div>

      <div class="row g-4 mb-4">
        <!-- Monthly Submission Trend Chart -->
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm h-100" style="border-radius:1rem;">
            <div class="card-header bg-transparent border-0 pt-4 px-4">
              <h6 class="fw-bold text-dark mb-0">Monthly Submissions &amp; Conversion Trend</h6>
            </div>
            <div class="card-body px-4 pb-4">
              <div style="height: 300px; position: relative;">
                <canvas id="recVendorMonthlyTrendChart"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Leaderboard / Donut Chart -->
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm h-100" style="border-radius:1rem;">
            <div class="card-header bg-transparent border-0 pt-4 px-4">
              <h6 class="fw-bold text-dark mb-0">Vendor Placements Share</h6>
            </div>
            <div class="card-body px-4 pb-4 d-flex align-items-center justify-content-center">
              <div style="width: 100%; max-width: 250px; position: relative;">
                <canvas id="recVendorPlacementsShareChart"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Performance Leaderboard Grid -->
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-header bg-transparent border-0 pt-4 px-4">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Detailed Vendor Performance Metrics</h6>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background:#f7f8fc;">
                <tr>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;">Vendor Agency</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Jobs Assigned</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Submissions</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Shortlisted</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Interviews</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Offers</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Placements</th>
                  <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:1rem;text-align:center;">Success Rate</th>
                </tr>
              </thead>
              <tbody id="recPerformanceLeaderboardTableBody">
                <tr><td colspan="8" class="text-center py-5 text-muted">Loading performance data...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- =============================================================== -->
    <!-- VMS MODALS                                                      -->
    <!-- =============================================================== -->

    <!-- Modal: Assign Vendor -->
    <div class="modal fade" id="recAssignVendorModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <form id="recAssignVendorForm">
            <input type="hidden" name="action" value="assign">
            <div class="modal-header border-0 pt-4 px-4 pb-0">
              <h5 class="fw-bold mb-0"><i class="bi bi-link-45deg me-2 text-indigo"></i>Assign Vendor to Job</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label small fw-bold">Select Active Job</label>
                <select class="form-select" name="job_id" id="assign-modal-job-select" required>
                  <option value="">Select a job...</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold">Select Approved Vendor</label>
                <select class="form-select" name="vendor_id" id="assign-modal-vendor-select" required>
                  <option value="">Select a vendor...</option>
                </select>
              </div>
              <div class="row mb-3">
                <div class="col-6">
                  <label class="form-label small fw-bold">Priority</label>
                  <select class="form-select" name="priority">
                    <option value="Low">Low</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="High">High</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label small fw-bold">Candidate Limit</label>
                  <input type="number" class="form-control" name="candidate_limit" value="10" min="1" max="100" required>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold">Submission Deadline</label>
                <input type="date" class="form-control" name="deadline">
              </div>
              <div class="mb-0">
                <label class="form-label small fw-bold">Internal Assignment Notes</label>
                <textarea class="form-control" name="notes" rows="3" placeholder="Add custom criteria, special commission, or instructions..."></textarea>
              </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0 d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:0.5rem;">Cancel</button>
              <button type="submit" class="btn text-white px-4" style="background-color:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                Create Assignment
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Vendor Profile Details & Collaboration -->
    <div class="modal fade" id="recVendorDetailsModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <div class="modal-header border-0 pt-4 px-4 pb-0">
            <h5 class="fw-bold mb-0"><i class="bi bi-info-circle-fill me-2 text-indigo"></i>Vendor Agency Profile</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-4">
              <!-- Left side Profile Details -->
              <div class="col-md-6 border-end">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <div class="avatar-placeholder rounded-circle bg-light text-secondary d-flex justify-content-center align-items-center" style="width:54px;height:54px;">
                    <i class="bi bi-building fs-3 text-indigo"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold text-dark mb-0" id="det-agency-name">-</h5>
                    <span class="badge bg-light text-indigo" id="det-vendor-code">-</span>
                  </div>
                </div>
                <div class="mb-4">
                  <table class="table table-sm table-borderless small mb-0">
                    <tr><td class="text-muted" style="width:110px;">Contact Person:</td><td class="fw-semibold" id="det-contact-person">-</td></tr>
                    <tr><td class="text-muted">Email ID:</td><td id="det-email">-</td></tr>
                    <tr><td class="text-muted">Mobile / Phone:</td><td id="det-phone">-</td></tr>
                    <tr><td class="text-muted">City served:</td><td id="det-city">-</td></tr>
                    <tr><td class="text-muted">Industries:</td><td id="det-industries" style="font-size:0.75rem;">-</td></tr>
                    <tr><td class="text-muted">GST Number:</td><td id="det-gst">-</td></tr>
                    <tr><td class="text-muted">PAN Number:</td><td id="det-pan">-</td></tr>
                  </table>
                </div>

                <!-- Vendor Documents Card -->
                <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-file-earmark-lock-fill me-1"></i>Compliance &amp; Documents</h6>
                <div id="det-docs-container" class="list-group list-group-flush mb-0 small">
                  <!-- Loaded dynamically -->
                </div>
              </div>

              <!-- Right side Notes & Audit Timeline -->
              <div class="col-md-6">
                <!-- Add Note Form -->
                <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-sticky-fill text-warning me-1"></i>Recruiter Internal Notes</h6>
                <form id="recAddVendorNoteForm" class="mb-3">
                  <input type="hidden" name="vendor_id" id="note-modal-vendor-id">
                  <div class="input-group">
                    <input type="text" class="form-control form-control-sm" name="note_text" id="note-modal-text-input" placeholder="e.g. Excellent candidate quality, preferred partner..." required>
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
                  </div>
                </form>
                <div id="det-notes-container" style="max-height: 150px; overflow-y: auto;" class="border p-2 bg-light rounded mb-3 small">
                  <!-- Loaded dynamically -->
                </div>

                <!-- Chat history message button -->
                <button type="button" class="btn btn-sm w-100 text-white" style="background-color:#6c5ce7;" onclick="openVendorChatModal()">
                  <i class="bi bi-chat-dots-fill me-1"></i> Open Direct Chat with Vendor
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Chat Window -->
    <div class="modal fade" id="recVendorChatModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <div class="modal-header border-0 pt-4 px-4 pb-0">
            <h5 class="fw-bold mb-0"><i class="bi bi-chat-fill me-2 text-indigo"></i>Chat with <span id="chat-vendor-title">Vendor</span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4">
            <!-- Messages container -->
            <div id="chat-messages-box" class="border rounded p-3 mb-3 bg-light" style="height:250px; overflow-y:auto; display:flex; flex-direction:column; gap:0.75rem;">
              <!-- Loaded dynamically -->
            </div>

            <!-- Send message form -->
            <form id="recSendVendorMessageForm">
              <input type="hidden" name="action" value="send">
              <input type="hidden" name="vendor_id" id="chat-modal-vendor-id">
              <div class="row g-2">
                <div class="col-8">
                  <input type="text" class="form-control" name="message" id="chat-input-message" placeholder="Type a message..." required autocomplete="off">
                </div>
                <div class="col-4">
                  <select class="form-select form-select-sm" name="message_type" id="chat-input-type" style="height:38px;">
                    <option value="general">General</option>
                    <option value="job_update">Job Update</option>
                    <option value="feedback">Feedback</option>
                    <option value="interview_details">Interview</option>
                  </select>
                </div>
                <div class="col-12 d-flex justify-content-end">
                  <button type="submit" class="btn text-white w-100 mt-1" style="background-color:#6c5ce7; font-weight:500;">
                    <i class="bi bi-send-fill me-1"></i> Send Message
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Extend Deadline -->
    <div class="modal fade" id="recExtendDeadlineModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <form id="recExtendDeadlineForm">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" id="extend-assignment-id">
            <div class="modal-header border-0 pt-4 px-4 pb-0">
              <h5 class="fw-bold mb-0">Modify Assignment</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
              <div class="mb-3">
                <label class="form-label small fw-bold">Extend Deadline Date</label>
                <input type="date" class="form-control" name="deadline" id="extend-deadline-input" required>
              </div>
              <div class="mb-0">
                <label class="form-label small fw-bold">Assignment Status</label>
                <select class="form-select" name="status" id="extend-status-input">
                  <option value="Open">Open</option>
                  <option value="Closed">Closed</option>
                </select>
              </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0 d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:0.5rem;">Cancel</button>
              <button type="submit" class="btn text-white px-3" style="background-color:#6c5ce7; border-radius:0.5rem;">Save</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Reject Submission Reason -->
    <div class="modal fade" id="recRejectSubmissionModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <form id="recRejectSubmissionForm">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id" id="reject-submission-id">
            <div class="modal-header border-0 pt-4 px-4 pb-0">
              <h5 class="fw-bold mb-0">Rejection Reason</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
              <div class="mb-0">
                <label class="form-label small fw-bold">Reason for Rejection</label>
                <textarea class="form-control" name="reason" rows="3" placeholder="e.g. Budget mismatch, insufficient experience..." required></textarea>
              </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0 d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:0.5rem;">Cancel</button>
              <button type="submit" class="btn btn-danger px-3" style="border-radius:0.5rem;">Reject Submission</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Submission Notes/Feedback -->
    <div class="modal fade" id="recSubmissionNotesModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:1rem;">
          <form id="recSubmissionNotesForm">
            <input type="hidden" name="action" value="add_notes">
            <input type="hidden" name="id" id="notes-submission-id">
            <div class="modal-header border-0 pt-4 px-4 pb-0">
              <h5 class="fw-bold mb-0">Recruiter Feedback / Notes</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
              <div class="mb-0">
                <label class="form-label small fw-bold">Internal Candidate Notes</label>
                <textarea class="form-control" name="notes" id="notes-submission-feedback" rows="4" placeholder="Enter notes or feedback regarding candidate quality, response, interview status..."></textarea>
              </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0 d-flex justify-content-end gap-2">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:0.5rem;">Cancel</button>
              <button type="submit" class="btn text-white px-3" style="background-color:#6c5ce7; border-radius:0.5rem;">Save Notes</button>
            </div>
          </form>
        </div>
      </div>
    </div>


  </div><!-- /admin-main -->
</div><!-- /admin-layout -->

<script>
  function filterAppStatus(status) {
    var select = document.getElementById('app-status-filter');
    if (select) {
      select.value = status;
    }
  }

  function changeAppStatus(element, statusName, bgColor, iconClass, textColorClass) {
    if(event) event.preventDefault();
    var dropdown = element.closest('.dropdown');
    if(dropdown) {
      var btn = dropdown.querySelector('button.dropdown-toggle');
      if(btn) {
        btn.innerHTML = '<i class="' + iconClass + '"></i> ' + statusName;
        btn.style.backgroundColor = bgColor;
        btn.classList.remove('text-dark', 'text-white');
        btn.classList.add(textColorClass);
      }
    }
  }

  function clearFilters(btn) {
    var filterRow = btn.closest('.row');
    if(filterRow) {
      filterRow.querySelectorAll('input, select').forEach(function(el) {
        if(el.tagName === 'SELECT') {
          // Reset to first option
          el.selectedIndex = 0;
        } else {
          el.value = '';
        }
      });
    }
  }

  function switchView(viewId) {
    // Hide all views
    document.querySelectorAll('.admin-view').forEach(view => {
      view.classList.remove('active');
    });
    // Show selected view
    var view = document.getElementById('view-' + viewId);
    if(view) view.classList.add('active');

    // Update active nav links
    document.querySelectorAll('.admin-nav-link, .admin-subnav-link').forEach(link => {
      link.classList.remove('active');
    });
    
    // Quick hack to highlight clicked nav
    if(event && event.currentTarget) event.currentTarget.classList.add('active');

    if (viewId === 'candidates' && typeof fetchAndRenderCandidates === 'function') {
      fetchAndRenderCandidates();
      fetchAnalytics();
    }

    // VMS Initializations
    if (viewId === 'vendors-overview') {
      loadRecruiterVendorStats();
      loadQuickVendorsTable();
    } else if (viewId === 'vendors-all') {
      loadAllVendorsList();
    } else if (viewId === 'vendors-assignments') {
      loadVendorJobAssignments();
    } else if (viewId === 'vendors-submissions') {
      loadVendorSubmissions();
    } else if (viewId === 'vendors-performance') {
      loadVendorPerformance();
    }
  }

  // Sidebar dropdown toggle
  function bindSidebarToggles() {
    document.querySelectorAll('.admin-nav-has-sub').forEach(function(link) {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var parentLi = this.closest('.admin-nav-item');
        if (parentLi) {
          parentLi.classList.toggle('open');
        }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindSidebarToggles);
  } else {
    bindSidebarToggles();
  }

  // ── Shared Helper: Toast Notifications ──────────────────────────
  function showToast(message, type = 'success') {
    let container = document.getElementById('recruiterToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'recruiterToastContainer';
      container.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:99999;display:flex;flex-direction:column;gap:0.5rem;';
      document.body.appendChild(container);
    }
    const colors = { success: '#00b894', error: '#d63031', info: '#0984e3', warning: '#fdcb6e' };
    const icons  = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill', warning: 'bi-exclamation-triangle-fill' };
    const toast = document.createElement('div');
    toast.style.cssText = `background:#fff;border-left:4px solid ${colors[type]||colors.info};border-radius:0.5rem;padding:0.75rem 1rem;box-shadow:0 4px 20px rgba(0,0,0,0.15);display:flex;align-items:center;gap:0.75rem;min-width:280px;font-size:0.85rem;opacity:0;transition:opacity 0.3s;`;
    toast.innerHTML = `<i class="bi ${icons[type]||icons.info}" style="color:${colors[type]||colors.info}; font-size:1.1rem;"></i><span>${message}</span>`;
    container.appendChild(toast);
    setTimeout(() => toast.style.opacity = '1', 10);
    setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3500);
  }

  // ── Shared Helper: Escape HTML to prevent XSS ───────────────────
  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // ══════════════════════════════════════════════════════════════════
  // PROFILE – Form Handler
  // ══════════════════════════════════════════════════════════════════
  document.getElementById('recProfileUpdateForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/update_profile.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');

        // Update preview card
        const newName  = formData.get('full_name');
        const newEmail = formData.get('email');
        const newSpec  = formData.get('specialization') || 'Not Set';
        const newExp   = formData.get('experience') || 'Not Set';
        const newLoc   = formData.get('location') || 'Not Set';

        const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = val; };
        setEl('rec-preview-full-name', newName);
        setEl('rec-preview-email', newEmail);
        setEl('rec-preview-spec', newSpec);
        setEl('rec-preview-exp', newExp);
        setEl('rec-preview-location', newLoc);

        // Update topbar + sidebar name
        setEl('rec-nav-profile-name', newName);
        setEl('rec-sidebar-profile-name', newName);

        // Clear password field
        const pwdField = this.querySelector('input[name="password"]');
        if (pwdField) pwdField.value = '';
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to save profile details.', 'error');
    }
  });

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Notifications Form Handler
  // ══════════════════════════════════════════════════════════════════
  document.getElementById('recSettingsNotificationsForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const settingsObj = {};
    settingsObj['notif_email']            = document.getElementById('recNotifEmailSwitch').checked    ? '1' : '0';
    settingsObj['notif_inapp']            = document.getElementById('recNotifInAppSwitch').checked    ? '1' : '0';
    settingsObj['notif_interview']        = document.getElementById('recTriggerInterview').checked    ? '1' : '0';
    settingsObj['notif_job_assign']       = document.getElementById('recTriggerJobAssign').checked    ? '1' : '0';
    settingsObj['notif_app_status']       = document.getElementById('recTriggerAppStatus').checked    ? '1' : '0';
    settingsObj['notif_offer']            = document.getElementById('recTriggerOffer').checked        ? '1' : '0';
    settingsObj['notif_candidate_reject'] = document.getElementById('recTriggerReject').checked       ? '1' : '0';
    settingsObj['notif_daily_summary']    = document.getElementById('recTriggerDaily').checked        ? '1' : '0';

    try {
      const response = await fetch('api/recruiter/settings/update_settings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ settings: settingsObj })
      });
      const res = await response.json();
      showToast(res.message, res.success ? 'success' : 'error');
    } catch (error) {
      showToast('Failed to save notification preferences.', 'error');
    }
  });

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Preferences Form Handler
  // ══════════════════════════════════════════════════════════════════
  document.getElementById('recSettingsPreferencesForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData    = new FormData(this);
    const settingsObj = {};
    for (let [key, val] of formData.entries()) {
      settingsObj[key] = val;
    }
    try {
      const response = await fetch('api/recruiter/settings/update_settings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ settings: settingsObj })
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        // Instantly apply dark/light theme
        if (settingsObj['pref_theme'] === 'dark') {
          document.body.classList.add('dark-mode');
        } else {
          document.body.classList.remove('dark-mode');
        }
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to save preferences.', 'error');
    }
  });

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Change Password Form Handler
  // ══════════════════════════════════════════════════════════════════
  document.getElementById('recSettingsChangePasswordForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/settings/change_password.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        this.reset();
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to change password.', 'error');
    }
  });

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Support Ticket Form Handler
  // ══════════════════════════════════════════════════════════════════
  document.getElementById('recSettingsSupportTicketForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/settings/submit_support.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        this.reset();
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to submit support ticket.', 'error');
    }
  });

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Load Login History
  // ══════════════════════════════════════════════════════════════════
  async function recLoadLoginHistory() {
    const container = document.getElementById('recLoginHistoryTableBody');
    if (!container) return;
    try {
      const response = await fetch('api/recruiter/settings/login_history.php');
      const res = await response.json();
      if (res.success && res.history.length) {
        container.innerHTML = res.history.map(row => {
          const statusBadge = row.status === 'success'
            ? '<span class="badge bg-success" style="font-size:0.75rem;">Success</span>'
            : '<span class="badge bg-danger" style="font-size:0.75rem;">Failed</span>';
          return `
            <tr>
              <td style="font-size:0.8rem;padding:0.6rem 0.75rem;">${escapeHtml(row.login_time)}</td>
              <td style="font-size:0.8rem;padding:0.6rem 0.75rem;font-family:monospace;">${escapeHtml(row.ip_address)}</td>
              <td style="font-size:0.8rem;padding:0.6rem 0.75rem;">${statusBadge}</td>
              <td style="font-size:0.75rem;padding:0.6rem 0.75rem;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${escapeHtml(row.user_agent)}">${escapeHtml(row.user_agent)}</td>
            </tr>
          `;
        }).join('');
      } else {
        container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">No login history recorded.</td></tr>';
      }
    } catch (error) {
      container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-danger">Failed to load login history.</td></tr>';
    }
  }

  // ══════════════════════════════════════════════════════════════════
  // SETTINGS – Toggle 2FA
  // ══════════════════════════════════════════════════════════════════
  async function recToggle2FA(isChecked) {
    const val = isChecked ? '1' : '0';
    try {
      await fetch('api/recruiter/settings/update_settings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ settings: { 'pref_2fa': val } })
      });
      showToast('Two-Factor Authentication configuration saved.', 'info');
    } catch (e) {
      showToast('Failed to update 2FA configuration.', 'error');
    }
  }

  // ══════════════════════════════════════════════════════════════════
  // VENDOR MANAGEMENT SYSTEM (VMS) HANDLERS
  // ══════════════════════════════════════════════════════════════════

  // 1. KPI Cards Loader
  async function loadRecruiterVendorStats() {
    try {
      const response = await fetch('api/recruiter/vendor_dashboard_stats.php');
      const res = await response.json();
      if (res.success && res.data) {
        document.getElementById('kpi-assigned-vendors').innerText = res.data.assigned_vendors;
        document.getElementById('kpi-active-vendors').innerText = res.data.active_vendors;
        document.getElementById('kpi-jobs-shared').innerText = res.data.jobs_shared_vendors;
        document.getElementById('kpi-candidates-submitted').innerText = res.data.candidates_submitted;
        document.getElementById('kpi-vendor-interviews').innerText = res.data.interviews_from_vendors;
        document.getElementById('kpi-offers-extended').innerText = res.data.offers_from_vendors;
        document.getElementById('kpi-placements-made').innerText = res.data.placements_through_vendors;
        document.getElementById('kpi-pending-responses').innerText = res.data.pending_responses;
      }
    } catch (error) {
      console.error('Failed to load VMS dashboard stats', error);
    }
  }

  // 2. Top Active Vendors Table (Overview Tab)
  async function loadQuickVendorsTable() {
    const tbody = document.getElementById('recQuickVendorsTableBody');
    if (!tbody) return;
    try {
      const response = await fetch('api/recruiter/vendors.php');
      const res = await response.json();
      if (res.success && res.data && res.data.length > 0) {
        // Sort by placements, then success_rate descending, take top 5
        const sorted = res.data.sort((a,b) => b.placements - a.placements).slice(0, 5);
        tbody.innerHTML = sorted.map(v => `
          <tr>
            <td class="fw-semibold text-dark">${escapeHtml(v.agency_name)}</td>
            <td>${escapeHtml(v.contact_person)}</td>
            <td class="text-center"><span class="badge bg-light text-dark">${v.active_jobs}</span></td>
            <td class="text-center">${v.candidates_submitted}</td>
            <td class="text-center font-bold text-success">${v.placements}</td>
            <td class="text-center">${v.success_rate}%</td>
            <td class="text-center">
              <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">${v.status}</span>
            </td>
          </tr>
        `).join('');
      } else {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">No active vendors mapped yet.</td></tr>';
      }
    } catch (error) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-danger">Failed to load quick stats table.</td></tr>';
    }
  }

  // 3. All Vendors Page Loader
  async function loadAllVendorsList() {
    const tbody = document.getElementById('recAllVendorsTableBody');
    if (!tbody) return;
    const searchVal = document.getElementById('rec-vendor-search')?.value || '';
    const statusVal = document.getElementById('rec-vendor-filter-status')?.value || '';

    try {
      const response = await fetch(`api/recruiter/vendors.php?search=${encodeURIComponent(searchVal)}&status=${encodeURIComponent(statusVal)}`);
      const res = await response.json();
      if (res.success && res.data) {
        document.getElementById('rec-vendors-count').innerText = `Showing ${res.data.length} vendors`;
        if (res.data.length > 0) {
          tbody.innerHTML = res.data.map(v => {
            let badgeClass = 'bg-secondary';
            if (v.status === 'Approved') badgeClass = 'bg-success';
            if (v.status === 'Pending') badgeClass = 'bg-warning text-dark';
            if (v.status === 'Suspended') badgeClass = 'bg-danger';

            return `
              <tr>
                <td><code class="small text-indigo fw-bold">${escapeHtml(v.vendor_code || 'VND-XXXX')}</code></td>
                <td>
                  <div class="fw-bold text-dark">${escapeHtml(v.agency_name)}</div>
                  <div class="text-muted small">${escapeHtml(v.city || 'National')}</div>
                </td>
                <td class="fw-semibold text-secondary">${escapeHtml(v.contact_person)}</td>
                <td>
                  <div class="small text-dark"><i class="bi bi-envelope me-1"></i>${escapeHtml(v.email)}</div>
                  <div class="small text-muted"><i class="bi bi-telephone me-1"></i>${escapeHtml(v.mobile || 'No Phone')}</div>
                </td>
                <td class="text-center"><span class="badge bg-light text-dark">${v.active_jobs}</span></td>
                <td class="text-center">${v.candidates_submitted}</td>
                <td class="text-center fw-bold text-indigo">${v.success_rate}%</td>
                <td class="text-center"><span class="badge ${badgeClass}">${v.status}</span></td>
                <td class="text-end">
                  <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                      Manage
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:0.5rem;">
                      <li><a class="dropdown-item" href="#" onclick="openVendorDetailsModal(${v.id}, event)"><i class="bi bi-info-circle me-2"></i>View Profile &amp; Notes</a></li>
                      <li><a class="dropdown-item" href="#" onclick="openAssignVendorModalWithSelected(${v.id}, '${escapeHtml(v.agency_name)}', event)"><i class="bi bi-link-45deg me-2"></i>Assign Job</a></li>
                      <li><a class="dropdown-item" href="#" onclick="switchView('vendors-performance', event)"><i class="bi bi-graph-up me-2"></i>Performance</a></li>
                    </ul>
                  </div>
                </td>
              </tr>
            `;
          }).join('');
        } else {
          tbody.innerHTML = '<tr><td colspan="9" class="text-center py-5 text-muted">No vendors matching search/filters.</td></tr>';
        }
      }
    } catch (error) {
      tbody.innerHTML = '<tr><td colspan="9" class="text-center py-5 text-danger">Failed to load vendors.</td></tr>';
    }
  }

  // 4. Vendor details modal & Notes management
  let currentVendorIdForChat = 0;
  let currentVendorNameForChat = '';

  async function openVendorDetailsModal(vendorId, event) {
    if (event) event.preventDefault();
    const modalEl = document.getElementById('recVendorDetailsModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);

    try {
      const response = await fetch(`api/vendors.php?id=${vendorId}`);
      const res = await response.json();
      if (res.success && res.data) {
        const v = res.data;
        currentVendorIdForChat = v.id;
        currentVendorNameForChat = v.agency_name;

        document.getElementById('det-agency-name').innerText = v.agency_name;
        document.getElementById('det-vendor-code').innerText = v.vendor_code || 'VND-XXXX';
        document.getElementById('det-contact-person').innerText = v.contact_person || 'Not set';
        document.getElementById('det-email').innerText = v.email;
        document.getElementById('det-phone').innerText = v.mobile || 'Not set';
        document.getElementById('det-city').innerText = v.city || 'Not set';
        document.getElementById('det-industries').innerText = v.industries || 'Not set';
        document.getElementById('det-gst').innerText = v.gst_number || 'Not set';
        document.getElementById('det-pan').innerText = v.pan_number || 'Not set';
        document.getElementById('note-modal-vendor-id').value = v.id;

        // Render documents list
        const docsContainer = document.getElementById('det-docs-container');
        if (v.documents && v.documents.length > 0) {
          docsContainer.innerHTML = v.documents.map(d => `
            <a href="${escapeHtml(d.file_path)}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 border-0 border-bottom">
              <div><i class="bi bi-file-earmark-pdf-fill text-danger me-2"></i>${escapeHtml(d.doc_type)}</div>
              <span class="badge rounded-pill bg-success-subtle text-success">${d.verification_status}</span>
            </a>
          `).join('');
        } else {
          docsContainer.innerHTML = '<div class="text-muted text-center py-2">No documents uploaded.</div>';
        }

        // Render notes list
        renderNotesList(v.notes);

        modal.show();
      }
    } catch (e) {
      showToast('Failed to load vendor profile.', 'error');
    }
  }

  function renderNotesList(notes) {
    const notesContainer = document.getElementById('det-notes-container');
    if (notes && notes.length > 0) {
      notesContainer.innerHTML = notes.map(n => `
        <div class="mb-2 p-2 border-bottom">
          <div class="d-flex justify-content-between mb-1">
            <span class="fw-bold text-dark" style="font-size:0.75rem;">${escapeHtml(n.author_name)}</span>
            <span class="text-muted" style="font-size:0.65rem;">${n.created_at}</span>
          </div>
          <p class="mb-0 text-secondary" style="font-size:0.75rem;">${escapeHtml(n.note_text)}</p>
        </div>
      `).join('');
    } else {
      notesContainer.innerHTML = '<div class="text-muted text-center py-2">No internal notes added.</div>';
    }
  }

  // Submit Note Form
  document.getElementById('recAddVendorNoteForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/vendor_notes.php?action=add', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        document.getElementById('note-modal-text-input').value = '';
        // Reload notes list inside modal
        const vendorId = document.getElementById('note-modal-vendor-id').value;
        const noteRes = await fetch(`api/vendor_notes.php?vendor_id=${vendorId}`);
        const noteData = await noteRes.json();
        if (noteData.success) renderNotesList(noteData.data);
      } else {
        showToast(res.message, 'error');
      }
    } catch (err) {
      showToast('Failed to add note.', 'error');
    }
  });

  // 5. Direct Message direct chat window
  function openVendorChatModal() {
    const detailsModal = bootstrap.Modal.getInstance(document.getElementById('recVendorDetailsModal'));
    if (detailsModal) detailsModal.hide();

    const chatModalEl = document.getElementById('recVendorChatModal');
    if (!chatModalEl) return;
    const chatModal = new bootstrap.Modal(chatModalEl);

    document.getElementById('chat-vendor-title').innerText = currentVendorNameForChat;
    document.getElementById('chat-modal-vendor-id').value = currentVendorIdForChat;

    loadChatThread(currentVendorIdForChat);
    chatModal.show();
  }

  async function loadChatThread(vendorId) {
    const chatBox = document.getElementById('chat-messages-box');
    if (!chatBox) return;
    try {
      const response = await fetch(`api/recruiter/vendor_messages.php?vendor_id=${vendorId}`);
      const res = await response.json();
      if (res.success && res.data) {
        chatBox.innerHTML = res.data.map(m => {
          // Check if sender is this recruiter
          const isMe = m.sender_id != vendorId;
          const bgClass = isMe ? 'bg-indigo-subtle text-dark ms-auto' : 'bg-light text-dark';
          const alignClass = isMe ? 'text-end' : 'text-start';
          return `
            <div class="p-2 rounded ${bgClass}" style="max-width:80%; align-self: ${isMe ? 'flex-end' : 'flex-start'};">
              <div class="small fw-bold" style="font-size:0.7rem;">${escapeHtml(m.sender_name)}</div>
              <p class="mb-0 small">${escapeHtml(m.message)}</p>
              <div class="text-muted small" style="font-size:0.6rem;">${m.created_at}</div>
            </div>
          `;
        }).join('');
        // Scroll to bottom
        chatBox.scrollTop = chatBox.scrollHeight;
      }
    } catch (e) {
      chatBox.innerHTML = '<div class="text-danger small text-center py-2">Failed to load chat history.</div>';
    }
  }

  // Send Chat message
  document.getElementById('recSendVendorMessageForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/vendor_messages.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        document.getElementById('chat-input-message').value = '';
        loadChatThread(currentVendorIdForChat);
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Message delivery failed.', 'error');
    }
  });

  // 6. Vendor Job Assignments List
  async function loadVendorJobAssignments() {
    const tbody = document.getElementById('recAssignmentsTableBody');
    if (!tbody) return;
    try {
      const response = await fetch('api/recruiter/vendor_assign_job.php');
      const res = await response.json();
      if (res.success && res.data) {
        if (res.data.length > 0) {
          tbody.innerHTML = res.data.map(a => {
            const deadlineDate = a.deadline ? a.deadline : 'No Deadline';
            let badgeClass = 'bg-secondary';
            if (a.status === 'Open') badgeClass = 'bg-success';
            if (a.status === 'Closed') badgeClass = 'bg-danger';

            return `
              <tr>
                <td class="fw-bold text-dark">${escapeHtml(a.job_title)}</td>
                <td>${escapeHtml(a.agency_name)}</td>
                <td class="text-center"><span class="badge bg-light text-dark">${a.priority}</span></td>
                <td class="text-center small">${escapeHtml(a.assigned_at)}</td>
                <td class="text-center small fw-semibold text-danger">${deadlineDate}</td>
                <td class="text-center">
                  <span class="badge bg-indigo-subtle text-indigo">${a.submissions_count} / ${a.candidate_limit}</span>
                </td>
                <td class="text-center"><span class="badge ${badgeClass}">${a.status}</span></td>
                <td class="text-end">
                  <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                      Actions
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                      <li><a class="dropdown-item" href="#" onclick="openExtendDeadlineModal(${a.id}, '${a.deadline}', '${a.status}', event)"><i class="bi bi-clock-history me-2"></i>Modify / Extend</a></li>
                      <li><a class="dropdown-item text-danger" href="#" onclick="removeVendorAssignment(${a.id}, event)"><i class="bi bi-trash me-2"></i>Remove Assignment</a></li>
                    </ul>
                  </div>
                </td>
              </tr>
            `;
          }).join('');
        } else {
          tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-muted">No vendor job assignments found.</td></tr>';
        }
      }
    } catch (e) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-danger">Failed to load job assignments.</td></tr>';
    }
  }

  // Open Extend / Modify Deadline Modal
  function openExtendDeadlineModal(id, deadline, status, event) {
    if (event) event.preventDefault();
    const modalEl = document.getElementById('recExtendDeadlineModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);
    document.getElementById('extend-assignment-id').value = id;
    document.getElementById('extend-deadline-input').value = deadline || '';
    document.getElementById('extend-status-input').value = status || 'Open';
    modal.show();
  }

  document.getElementById('recExtendDeadlineForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/vendor_assign_job.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        bootstrap.Modal.getInstance(document.getElementById('recExtendDeadlineModal'))?.hide();
        loadVendorJobAssignments();
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to modify assignment.', 'error');
    }
  });

  // Remove Assignment
  async function removeVendorAssignment(assignmentId, event) {
    if (event) event.preventDefault();
    if (!confirm('Are you sure you want to remove this vendor assignment?')) return;
    try {
      const fd = new FormData();
      fd.append('action', 'remove');
      fd.append('id', assignmentId);

      const response = await fetch('api/recruiter/vendor_assign_job.php', {
        method: 'POST',
        body: fd
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        loadVendorJobAssignments();
      } else {
        showToast(res.message, 'error');
      }
    } catch (e) {
      showToast('Failed to remove assignment.', 'error');
    }
  }

  // Open Assign Vendor Modal
  async function openAssignVendorModal() {
    const modalEl = document.getElementById('recAssignVendorModal');
    if (!modalEl) return;
    const modal = new bootstrap.Modal(modalEl);

    // Fetch jobs
    const jobSel = document.getElementById('assign-modal-job-select');
    const venSel = document.getElementById('assign-modal-vendor-select');

    jobSel.innerHTML = '<option value="">Loading jobs...</option>';
    venSel.innerHTML = '<option value="">Loading vendors...</option>';

    try {
      const fdJ = new FormData(); fdJ.append('action', 'get_jobs');
      const jRes = await fetch('api/recruiter/vendor_assign_job.php', { method: 'POST', body: fdJ });
      const jData = await jRes.json();
      if (jData.success) {
        jobSel.innerHTML = '<option value="">Select a job...</option>' + jData.data.map(j => `
          <option value="${j.id}">${escapeHtml(j.job_title)} (${escapeHtml(j.company_name)})</option>
        `).join('');
      }

      const fdV = new FormData(); fdV.append('action', 'get_vendors');
      const vRes = await fetch('api/recruiter/vendor_assign_job.php', { method: 'POST', body: fdV });
      const vData = await vRes.json();
      if (vData.success) {
        venSel.innerHTML = '<option value="">Select a vendor...</option>' + vData.data.map(v => `
          <option value="${v.id}">${escapeHtml(v.agency_name)}</option>
        `).join('');
      }

      modal.show();
    } catch (e) {
      showToast('Failed to load assign selections.', 'error');
    }
  }

  function openAssignVendorModalWithSelected(vendorId, vendorName, event) {
    if (event) event.preventDefault();
    openAssignVendorModal().then(() => {
      const select = document.getElementById('assign-modal-vendor-select');
      if (select) select.value = vendorId;
    });
  }

  // Submit Assignment
  document.getElementById('recAssignVendorForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/vendor_assign_job.php', {
        method: 'POST',
        body: formData
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        this.reset();
        bootstrap.Modal.getInstance(document.getElementById('recAssignVendorModal'))?.hide();
        loadVendorJobAssignments();
      } else {
        showToast(res.message, 'error');
      }
    } catch (e) {
      showToast('Failed to assign job.', 'error');
    }
  });

  // 7. Vendor Candidate Submissions List
  async function loadVendorSubmissions() {
    const tbody = document.getElementById('recSubmissionsTableBody');
    if (!tbody) return;
    try {
      const response = await fetch('api/recruiter/vendor_submissions.php');
      const res = await response.json();
      if (res.success && res.data) {
        if (res.data.length > 0) {
          tbody.innerHTML = res.data.map(s => {
            let stageBadge = 'bg-secondary';
            if (s.current_stage === 'Shortlisted' || s.current_stage === 'Joined' || s.current_stage === 'Offered') stageBadge = 'bg-success';
            if (s.current_stage === 'Interview Scheduled' || s.current_stage === 'Under Review') stageBadge = 'bg-info text-dark';
            if (s.current_stage === 'Rejected') stageBadge = 'bg-danger';

            return `
              <tr>
                <td>
                  <div class="fw-bold text-dark">${escapeHtml(s.candidate_name)}</div>
                  <div class="small text-muted">${escapeHtml(s.email)} | ${escapeHtml(s.phone || 'No phone')}</div>
                </td>
                <td class="fw-semibold text-dark">${escapeHtml(s.job_title)}</td>
                <td>
                  <div class="fw-semibold text-indigo">${escapeHtml(s.agency_name)}</div>
                  <div class="small text-muted">${escapeHtml(s.contact_person)}</div>
                </td>
                <td class="text-center small">${escapeHtml(s.created_at)}</td>
                <td class="text-center"><span class="badge ${stageBadge}">${escapeHtml(s.current_stage)}</span></td>
                <td class="text-center">
                  <a href="${escapeHtml(s.resume_path)}" target="_blank" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-file-earmark-pdf"></i> PDF
                  </a>
                </td>
                <td class="text-end">
                  <div class="d-flex justify-content-end gap-1">
                    <button class="btn btn-sm btn-success" title="Accept &amp; Shortlist" onclick="acceptVendorSubmission(${s.id})" ${s.current_stage === 'Shortlisted' ? 'disabled' : ''}>
                      <i class="bi bi-check-lg"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" title="Reject Submission" onclick="openRejectSubmissionModal(${s.id})">
                      <i class="bi bi-x-lg"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-primary" title="Push to ATS" onclick="moveSubmissionToAts(${s.id})" ${!s.candidate_id ? 'disabled' : ''}>
                      <i class="bi bi-box-arrow-right"></i>
                    </button>
                    <button class="btn btn-sm btn-light" title="Recruiter Notes" onclick="openSubmissionNotesModal(${s.id}, '${escapeHtml(s.recruiter_feedback || '')}')">
                      <i class="bi bi-sticky"></i>
                    </button>
                  </div>
                </td>
              </tr>
            `;
          }).join('');
        } else {
          tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted">No candidate submissions from vendors yet.</td></tr>';
        }
      }
    } catch (error) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-danger">Failed to load candidate submissions.</td></tr>';
    }
  }

  // Accept/Shortlist
  async function acceptVendorSubmission(subId) {
    try {
      const fd = new FormData();
      fd.append('action', 'accept');
      fd.append('id', subId);

      const response = await fetch('api/recruiter/vendor_submissions.php', { method: 'POST', body: fd });
      const res = await response.json();
      showToast(res.message, res.success ? 'success' : 'error');
      loadVendorSubmissions();
    } catch (e) {
      showToast('Error shortlisting candidate.', 'error');
    }
  }

  // Reject Modal
  function openRejectSubmissionModal(subId) {
    const modalEl = document.getElementById('recRejectSubmissionModal');
    if (!modalEl) return;
    document.getElementById('reject-submission-id').value = subId;
    new bootstrap.Modal(modalEl).show();
  }

  document.getElementById('recRejectSubmissionForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/vendor_submissions.php', { method: 'POST', body: formData });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        bootstrap.Modal.getInstance(document.getElementById('recRejectSubmissionModal'))?.hide();
        loadVendorSubmissions();
      } else {
        showToast(res.message, 'error');
      }
    } catch (err) {
      showToast('Error rejecting submission.', 'error');
    }
  });

  // Move submission to ATS
  async function moveSubmissionToAts(subId) {
    try {
      const fd = new FormData();
      fd.append('action', 'move_ats');
      fd.append('id', subId);

      const response = await fetch('api/recruiter/vendor_submissions.php', { method: 'POST', body: fd });
      const res = await response.json();
      showToast(res.message, res.success ? 'success' : 'error');
      loadVendorSubmissions();
    } catch (e) {
      showToast('Error pushing candidate to ATS.', 'error');
    }
  }

  // Feedback Notes Modal
  function openSubmissionNotesModal(subId, notes) {
    const modalEl = document.getElementById('recSubmissionNotesModal');
    if (!modalEl) return;
    document.getElementById('notes-submission-id').value = subId;
    document.getElementById('notes-submission-feedback').value = notes;
    new bootstrap.Modal(modalEl).show();
  }

  document.getElementById('recSubmissionNotesForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/recruiter/vendor_submissions.php', { method: 'POST', body: formData });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
        bootstrap.Modal.getInstance(document.getElementById('recSubmissionNotesModal'))?.hide();
        loadVendorSubmissions();
      } else {
        showToast(res.message, 'error');
      }
    } catch (e) {
      showToast('Error saving notes.', 'error');
    }
  });

  // 8. Performance & Charting loader
  let trendChartInstance = null;
  let donutChartInstance = null;

  async function loadVendorPerformance() {
    const tbody = document.getElementById('recPerformanceLeaderboardTableBody');
    if (!tbody) return;

    try {
      // Fetch performance statistics
      const response = await fetch('api/recruiter/vendor_performance.php');
      const res = await response.json();
      if (res.success && res.data) {
        if (res.data.length > 0) {
          tbody.innerHTML = res.data.map(p => `
            <tr>
              <td>
                <div class="fw-bold text-dark">${escapeHtml(p.agency_name)}</div>
                <div class="small text-muted">${escapeHtml(p.contact_person)}</div>
              </td>
              <td class="text-center font-semibold text-secondary">${p.jobs_assigned}</td>
              <td class="text-center">${p.submissions}</td>
              <td class="text-center">${p.shortlisted}</td>
              <td class="text-center">${p.interviews}</td>
              <td class="text-center">${p.offers}</td>
              <td class="text-center font-bold text-success">${p.placements}</td>
              <td class="text-center fw-bold text-indigo">${p.success_rate}%</td>
            </tr>
          `).join('');

          // Render Placements Share Chart
          renderPlacementsShareChart(res.data);
        } else {
          tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-muted">No VMS performance metrics recorded.</td></tr>';
        }
      }

      // Fetch Trend Chart data
      const trendResponse = await fetch('api/recruiter/vendor_performance.php?chart=monthly_submissions');
      const trendRes = await trendResponse.json();
      if (trendRes.success && trendRes.data) {
        renderMonthlyTrendChart(trendRes.data);
      }
    } catch (error) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-danger">Failed to load performance metrics.</td></tr>';
    }
  }

  // Draw Line Chart for submissions trend
  function renderMonthlyTrendChart(data) {
    const ctx = document.getElementById('recVendorMonthlyTrendChart')?.getContext('2d');
    if (!ctx) return;

    if (trendChartInstance) trendChartInstance.destroy();

    const labels = data.map(d => d.month_label);
    const submissions = data.map(d => d.total_submissions);
    const placements = data.map(d => d.placements);

    trendChartInstance = new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [
          {
            label: 'Total Submissions',
            data: submissions,
            borderColor: '#6c5ce7',
            backgroundColor: 'rgba(108, 92, 231, 0.1)',
            fill: true,
            tension: 0.3
          },
          {
            label: 'Placements Made',
            data: placements,
            borderColor: '#2ecc71',
            backgroundColor: 'rgba(46, 204, 113, 0.1)',
            fill: true,
            tension: 0.3
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true, grid: { color: '#f3f3f3' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // Draw Donut Chart for placements distribution
  function renderPlacementsShareChart(vendorsList) {
    const ctx = document.getElementById('recVendorPlacementsShareChart')?.getContext('2d');
    if (!ctx) return;

    if (donutChartInstance) donutChartInstance.destroy();

    // Filter vendors with at least 1 placement
    const activeVendors = vendorsList.filter(v => v.placements > 0);
    const labels = activeVendors.map(v => v.agency_name);
    const placements = activeVendors.map(v => v.placements);

    if (placements.length === 0) {
      // Fallback empty view
      donutChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
          labels: ['No Placements Yet'],
          datasets: [{ data: [1], backgroundColor: ['#dfe6e9'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
      });
      return;
    }

    const colors = ['#6c5ce7', '#00cec9', '#ff7675', '#fdcb6e', '#0984e3', '#e84393', '#2ecc71'];

    donutChartInstance = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: placements,
          backgroundColor: colors.slice(0, labels.length)
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
        }
      }
    });
  }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
