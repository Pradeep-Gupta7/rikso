<?php
// =====================================================
// RIKSO — Vendor Dashboard
// Session + DB Initialization + Live KPI Queries
// =====================================================
session_start();
require_once __DIR__ . '/includes/db.php';

// --- Auth Guard: use session vendor_id if set, otherwise demo mode (first vendor) ---
$vendorId   = $_SESSION['vendor_id'] ?? null;
$vendorUser = null;
$vendor     = null;

if ($vendorId) {
    $stmtV = $conn->prepare("SELECT v.*, u.full_name, u.email FROM vendors v JOIN users u ON v.user_id = u.id WHERE v.id = :id");
    $stmtV->execute(['id' => $vendorId]);
    $vendor = $stmtV->fetch(PDO::FETCH_ASSOC);
}

// Demo mode: load (or seed) first vendor if no session
if (!$vendor) {
    $stmtFirst = $conn->query("SELECT v.*, u.full_name, u.email FROM vendors v JOIN users u ON v.user_id = u.id LIMIT 1");
    $vendor = $stmtFirst->fetch(PDO::FETCH_ASSOC);

    // Auto-seed a demo vendor if DB is empty
    if (!$vendor) {
        $demoPass = password_hash('Vendor@Rikso2026', PASSWORD_BCRYPT);
        $conn->exec("INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES ('Demo Vendor', 'vendor@rikso.com', '$demoPass', 'vendor')");
        $demoUserId = $conn->lastInsertId();
        if ($demoUserId) {
            $conn->exec("INSERT INTO vendors (user_id, agency_name, contact_person, mobile, status, rating) VALUES ($demoUserId, 'Demo Staffing Pvt Ltd', 'Demo Vendor', '9999999999', 'Approved', 5.00)");
            $vendorDbId = $conn->lastInsertId();
            $stmtFirst2 = $conn->prepare("SELECT v.*, u.full_name, u.email FROM vendors v JOIN users u ON v.user_id = u.id WHERE v.id = :id");
            $stmtFirst2->execute(['id' => $vendorDbId]);
            $vendor = $stmtFirst2->fetch(PDO::FETCH_ASSOC);
        }
    }
    $vendorId = $vendor['id'] ?? 0;
}

// Ensure session reflects the active vendor profile
if ($vendor) {
    $_SESSION['vendor_id'] = $vendor['id'];
    $_SESSION['role'] = 'vendor';
    $_SESSION['user_id'] = $vendor['user_id'];
}

$vendorName    = $vendor['full_name'] ?? 'Vendor';
$vendorAgency  = $vendor['agency_name'] ?? 'Your Agency';
$vendorEmail   = $vendor['email'] ?? '';
$vendorStatus  = $vendor['status'] ?? 'Pending';

// Fetch vendor settings
$vendorSettings = [];
if ($vendor && isset($vendor['user_id'])) {
    try {
        $stmtS = $conn->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :uid");
        $stmtS->execute(['uid' => $vendor['user_id']]);
        $vendorSettings = $stmtS->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (\Exception $e) { /* table might not exist yet */ }
}

// =====================================================
// LIVE KPI QUERIES — All scoped to this vendor's ID
// =====================================================

// Assigned companies (via vendor_client_mapping)
$stmtComp = $conn->prepare("SELECT COUNT(DISTINCT company_id) as cnt FROM vendor_client_mapping WHERE vendor_id = :vid AND company_id IS NOT NULL");
$stmtComp->execute(['vid' => $vendorId]);
$kpiCompanies = (int)($stmtComp->fetchColumn() ?: 0);

// Assigned Jobs
$stmtJobs = $conn->prepare("SELECT COUNT(*) as cnt FROM vendor_job_assignments WHERE vendor_id = :vid");
$stmtJobs->execute(['vid' => $vendorId]);
$kpiAssignedJobs = (int)($stmtJobs->fetchColumn() ?: 0);

// Open Jobs assigned
$stmtOpenJobs = $conn->prepare("SELECT COUNT(*) FROM vendor_job_assignments WHERE vendor_id = :vid AND status = 'Open'");
$stmtOpenJobs->execute(['vid' => $vendorId]);
$kpiOpenJobs = (int)($stmtOpenJobs->fetchColumn() ?: 0);

// Total Submissions
$stmtSubs = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid");
$stmtSubs->execute(['vid' => $vendorId]);
$kpiTotalSubmissions = (int)($stmtSubs->fetchColumn() ?: 0);

// Today Submissions
$stmtSubsToday = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND DATE(submission_date) = CURDATE()");
$stmtSubsToday->execute(['vid' => $vendorId]);
$kpiTodaySubmissions = (int)($stmtSubsToday->fetchColumn() ?: 0);

// Shortlisted
$stmtShort = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Shortlisted'");
$stmtShort->execute(['vid' => $vendorId]);
$kpiShortlisted = (int)($stmtShort->fetchColumn() ?: 0);

// Interview Scheduled
$stmtInterv = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Interview Scheduled'");
$stmtInterv->execute(['vid' => $vendorId]);
$kpiInterviews = (int)($stmtInterv->fetchColumn() ?: 0);

// --- Recruiter Assignments Module KPIs ---
$stmtRecs = $conn->prepare("SELECT COUNT(DISTINCT assigned_by) FROM vendor_job_assignments WHERE vendor_id = :vid AND assigned_by IS NOT NULL");
$stmtRecs->execute(['vid' => $vendorId]);
$kpiAssignedRecruiters = (int)($stmtRecs->fetchColumn() ?: 0);

$stmtActAsg = $conn->prepare("SELECT COUNT(*) FROM vendor_job_assignments WHERE vendor_id = :vid AND status IN ('Open', 'In Progress')");
$stmtActAsg->execute(['vid' => $vendorId]);
$kpiActiveAssignments = (int)($stmtActAsg->fetchColumn() ?: 0);

$stmtPendDead = $conn->prepare("SELECT COUNT(*) FROM vendor_job_assignments WHERE vendor_id = :vid AND status != 'Closed' AND deadline IS NOT NULL AND deadline >= CURDATE()");
$stmtPendDead->execute(['vid' => $vendorId]);
$kpiPendingDeadlines = (int)($stmtPendDead->fetchColumn() ?: 0);

// Offered
$stmtOffered = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Offered'");
$stmtOffered->execute(['vid' => $vendorId]);
$kpiOffered = (int)($stmtOffered->fetchColumn() ?: 0);

// Joined / Placements
$stmtJoined = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Joined'");
$stmtJoined->execute(['vid' => $vendorId]);
$kpiJoined = (int)($stmtJoined->fetchColumn() ?: 0);

// Monthly placements
$stmtMonthly = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Joined' AND MONTH(submission_date) = MONTH(CURDATE()) AND YEAR(submission_date) = YEAR(CURDATE())");
$stmtMonthly->execute(['vid' => $vendorId]);
$kpiMonthlyJoined = (int)($stmtMonthly->fetchColumn() ?: 0);

// Rejected
$stmtRej = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Rejected'");
$stmtRej->execute(['vid' => $vendorId]);
$kpiRejected = (int)($stmtRej->fetchColumn() ?: 0);

// Feedback Awaited (Under Review)
$stmtFB = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Under Review'");
$stmtFB->execute(['vid' => $vendorId]);
$kpiFeedbackAwaited = (int)($stmtFB->fetchColumn() ?: 0);

// Under Review (Submitted)
$stmtSubmitted = $conn->prepare("SELECT COUNT(*) FROM vendor_submissions WHERE vendor_id = :vid AND current_stage = 'Submitted'");
$stmtSubmitted->execute(['vid' => $vendorId]);
$kpiSubmitted = (int)($stmtSubmitted->fetchColumn() ?: 0);

// Pending payments
$stmtPendPay = $conn->prepare("SELECT COALESCE(SUM(amount + gst_amount), 0) FROM vendor_payments WHERE vendor_id = :vid AND status = 'Pending'");
$stmtPendPay->execute(['vid' => $vendorId]);
$kpiPendingRevenue = number_format((float)($stmtPendPay->fetchColumn() ?: 0), 2);

// Total earned (Paid)
$stmtEarned = $conn->prepare("SELECT COALESCE(SUM(amount + gst_amount), 0) FROM vendor_payments WHERE vendor_id = :vid AND status = 'Paid'");
$stmtEarned->execute(['vid' => $vendorId]);
$kpiTotalEarned = number_format((float)($stmtEarned->fetchColumn() ?: 0), 2);

// Unread notifications
$stmtNotif = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
$stmtNotif->execute(['uid' => $vendor['user_id'] ?? 0]);
$kpiUnreadNotifications = (int)($stmtNotif->fetchColumn() ?: 0);

// =====================================================
// FETCH DATA FOR VIEWS
// =====================================================

// Recent Submissions (for dashboard table)
$stmtRecentSubs = $conn->prepare("
    SELECT s.*, j.job_title, j.company_name
    FROM vendor_submissions s
    LEFT JOIN jobs j ON s.job_id = j.id
    WHERE s.vendor_id = :vid
    ORDER BY s.submission_date DESC
    LIMIT 10
");
$stmtRecentSubs->execute(['vid' => $vendorId]);
$recentSubmissions = $stmtRecentSubs->fetchAll(PDO::FETCH_ASSOC);

// All Submissions (for submissions view)
$stmtAllSubs = $conn->prepare("
    SELECT s.*, j.job_title, j.company_name
    FROM vendor_submissions s
    LEFT JOIN jobs j ON s.job_id = j.id
    WHERE s.vendor_id = :vid
    ORDER BY s.submission_date DESC
");
$stmtAllSubs->execute(['vid' => $vendorId]);
$allSubmissions = $stmtAllSubs->fetchAll(PDO::FETCH_ASSOC);

// Assigned Jobs
$stmtAssignedJobs = $conn->prepare("
    SELECT vja.*, j.job_title, j.job_locations, j.min_salary, j.max_salary, j.status AS job_status, j.created_at AS job_posted,
           c.company_name AS client_company
    FROM vendor_job_assignments vja
    LEFT JOIN jobs j ON vja.job_id = j.id
    LEFT JOIN companies c ON vja.company_id = c.id
    WHERE vja.vendor_id = :vid
    ORDER BY vja.assigned_at DESC
");
$stmtAssignedJobs->execute(['vid' => $vendorId]);
$assignedJobs = $stmtAssignedJobs->fetchAll(PDO::FETCH_ASSOC);

// Interviews (submissions that are Interview Scheduled)
$stmtInterviews = $conn->prepare("
    SELECT s.*, j.job_title, j.company_name
    FROM vendor_submissions s
    LEFT JOIN jobs j ON s.job_id = j.id
    WHERE s.vendor_id = :vid AND s.current_stage = 'Interview Scheduled'
    ORDER BY s.submission_date DESC
");
$stmtInterviews->execute(['vid' => $vendorId]);
$interviews = $stmtInterviews->fetchAll(PDO::FETCH_ASSOC);

// Offers (submissions with stage = Offered)
$stmtOffers = $conn->prepare("
    SELECT s.*, j.job_title, j.company_name
    FROM vendor_submissions s
    LEFT JOIN jobs j ON s.job_id = j.id
    WHERE s.vendor_id = :vid AND s.current_stage = 'Offered'
    ORDER BY s.submission_date DESC
");
$stmtOffers->execute(['vid' => $vendorId]);
$offers = $stmtOffers->fetchAll(PDO::FETCH_ASSOC);

// Placements (submissions with stage = Joined)
$stmtPlacements = $conn->prepare("
    SELECT s.*, j.job_title, j.company_name
    FROM vendor_submissions s
    LEFT JOIN jobs j ON s.job_id = j.id
    WHERE s.vendor_id = :vid AND s.current_stage = 'Joined'
    ORDER BY s.submission_date DESC
");
$stmtPlacements->execute(['vid' => $vendorId]);
$placements = $stmtPlacements->fetchAll(PDO::FETCH_ASSOC);

// Payments
$stmtPayments = $conn->prepare("
    SELECT * FROM vendor_payments
    WHERE vendor_id = :vid
    ORDER BY created_at DESC
");
$stmtPayments->execute(['vid' => $vendorId]);
$payments = $stmtPayments->fetchAll(PDO::FETCH_ASSOC);

// Notifications
$stmtNotifications = $conn->prepare("
    SELECT * FROM notifications
    WHERE user_id = :uid
    ORDER BY created_at DESC
    LIMIT 20
");
$stmtNotifications->execute(['uid' => $vendor['user_id'] ?? 0]);
$notifications = $stmtNotifications->fetchAll(PDO::FETCH_ASSOC);

// All jobs for submit-candidate dropdown
$stmtJobsDropdown = $conn->prepare("
    SELECT j.id, j.job_title, j.company_name
    FROM vendor_job_assignments vja
    JOIN jobs j ON vja.job_id = j.id
    WHERE vja.vendor_id = :vid AND vja.status != 'Closed'
    ORDER BY j.job_title
");
$stmtJobsDropdown->execute(['vid' => $vendorId]);
$jobsDropdown = $stmtJobsDropdown->fetchAll(PDO::FETCH_ASSOC);

// Monthly placement chart data (last 6 months)
$stmtMonthlyChart = $conn->prepare("
    SELECT DATE_FORMAT(submission_date, '%b %Y') as month_label, COUNT(*) as cnt
    FROM vendor_submissions
    WHERE vendor_id = :vid AND current_stage = 'Joined'
      AND submission_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(submission_date), MONTH(submission_date)
    ORDER BY submission_date ASC
");
$stmtMonthlyChart->execute(['vid' => $vendorId]);
$monthlyChartData = $stmtMonthlyChart->fetchAll(PDO::FETCH_ASSOC);
$chartLabels = json_encode(array_column($monthlyChartData, 'month_label'));
$chartValues = json_encode(array_column($monthlyChartData, 'cnt'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vendor Dashboard - Rikso | <?php echo htmlspecialchars($vendorAgency); ?></title>
  <meta name="description" content="Rikso Vendor Dashboard — manage job assignments, candidate submissions, interviews, offers, and payments.">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

  <!-- Admin CSS -->
  <link href="assets/css/admin.css" rel="stylesheet">

  <style>
    .notif-bell { position: relative; cursor: pointer; }
    .notif-badge {
      position: absolute; top: -6px; right: -6px;
      background: #ff4757; color: #fff;
      border-radius: 50%; font-size: 0.65rem;
      width: 18px; height: 18px;
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; line-height: 1;
    }
    .notif-dropdown {
      display: none; position: absolute; right: 0; top: calc(100% + 8px);
      width: 340px; background: #fff; border-radius: 0.75rem;
      box-shadow: 0 8px 32px rgba(0,0,0,0.15);
      z-index: 9999; overflow: hidden;
    }
    .notif-dropdown.open { display: block; }
    .notif-header { padding: 0.75rem 1rem; background: #6c5ce7; color: #fff; font-weight: 600; font-size: 0.9rem; }
    .notif-item { padding: 0.75rem 1rem; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: background 0.15s; }
    .notif-item:hover { background: #f8f9fa; }
    .notif-item.unread { border-left: 3px solid #6c5ce7; }
    .notif-item h6 { font-size: 0.82rem; margin: 0 0 0.2rem; }
    .notif-item p { font-size: 0.75rem; color: #636e72; margin: 0; }
    .notif-empty { padding: 2rem; text-align: center; color: #b2bec3; font-size: 0.85rem; }

    /* Stage badge colors */
    .stage-Submitted { background: #dfe6e9; color: #2d3436; }
    .stage-Under-Review { background: #ffeaa7; color: #2d3436; }
    .stage-Shortlisted { background: #81ecec; color: #00cec9; }
    .stage-Interview-Scheduled { background: #a29bfe; color: #6c5ce7; }
    .stage-Rejected { background: #fab1a0; color: #d63031; }
    .stage-Offered { background: #55efc4; color: #00b894; }
    .stage-Joined { background: #00b894; color: #fff; }

    .stage-badge {
      display: inline-block; padding: 0.2rem 0.6rem;
      border-radius: 1rem; font-size: 0.72rem; font-weight: 600;
    }

    /* Vendor profile form */
    .profile-section-label {
      font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px;
      color: #a0a0a0; font-weight: 700; margin-bottom: 0.75rem;
    }

    #quickSubmitForm .form-label { font-size: 0.8rem; font-weight: 600; color: #636e72; }
    .submit-stage-btn { font-size: 0.72rem; padding: 0.2rem 0.5rem; border-radius: 0.25rem; border: none; cursor: pointer; }

    .payment-status-Pending { color: #e17055; background: #ffeaa7; }
    .payment-status-Paid    { color: #00b894; background: #55efc4; }
    .payment-status-Overdue { color: #d63031; background: #fab1a0; }

    .revenue-summary { background: linear-gradient(135deg, #6c5ce7, #a29bfe); border-radius: 0.75rem; padding: 1.5rem; color: #fff; }
  </style>
</head>
<body>

<div class="admin-layout">

  <!-- Topbar -->
  <div class="admin-topbar">
    <div class="admin-logo">
      <img src="assets/img/logo.png" alt="Rikso Logo" height="40">
    </div>
    <div class="d-flex align-items-center gap-3">
      <!-- Notification Bell -->
      <div class="notif-bell" id="notifBellWrapper" onclick="toggleNotifPanel()">
        <i class="bi bi-bell-fill" style="font-size:1.2rem; color:#636e72;"></i>
        <?php if ($kpiUnreadNotifications > 0): ?>
          <span class="notif-badge"><?php echo $kpiUnreadNotifications > 9 ? '9+' : $kpiUnreadNotifications; ?></span>
        <?php endif; ?>
        <div class="notif-dropdown" id="notifDropdown">
          <div class="notif-header"><i class="bi bi-bell me-2"></i>Notifications (<?php echo $kpiUnreadNotifications; ?> unread)</div>
          <?php if (empty($notifications)): ?>
            <div class="notif-empty"><i class="bi bi-bell-slash" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No notifications yet.</div>
          <?php else: foreach ($notifications as $notif): ?>
            <div class="notif-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>" onclick="markNotifRead(<?php echo $notif['id']; ?>, this)">
              <h6><?php echo htmlspecialchars($notif['title']); ?></h6>
              <p><?php echo htmlspecialchars($notif['message']); ?></p>
              <span style="font-size:0.7rem; color:#b2bec3;"><?php echo date('M d, g:i A', strtotime($notif['created_at'])); ?></span>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <div class="d-flex align-items-center gap-3">
        <div class="admin-profile-menu" onclick="switchView('profile', event)" style="cursor:pointer;">
          <div class="avatar-placeholder">
            <?php if (!empty($vendor['logo_path'])): ?>
              <img src="<?php echo htmlspecialchars($vendor['logo_path']); ?>" alt="Logo" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
            <?php else: ?>
              <i class="bi bi-person-fill"></i>
            <?php endif; ?>
          </div>
          <div class="admin-profile-info">
            <span class="admin-profile-name"><?php echo htmlspecialchars($vendorName); ?></span>
            <span class="admin-profile-role"><?php echo htmlspecialchars($vendorAgency); ?></span>
          </div>
        </div>
        <a href="logout.php" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1" style="font-size: 0.8rem; border-radius: 50rem; padding: 0.4rem 1rem; font-weight: 500;">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>
  </div>

  <!-- Sidebar -->
  <div class="admin-sidebar">
    <div class="admin-sidebar-user">
      <div class="avatar"><i class="bi bi-building"></i></div>
      <h6 class="mb-0 fw-bold" style="font-size:0.85rem;"><?php echo htmlspecialchars($vendorName); ?></h6>
      <small class="text-muted" style="font-size:0.7rem;"><?php echo htmlspecialchars($vendorAgency); ?></small>
      <span class="badge mt-1 <?php echo $vendorStatus === 'Approved' ? 'bg-success' : 'bg-warning text-dark'; ?>" style="font-size:0.65rem;"><?php echo $vendorStatus; ?></span>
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
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-closed')">Closed Jobs</a></li>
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
        <a href="#" class="admin-nav-link" onclick="switchView('recruiter-assignments')"><i class="bi bi-person-badge-fill"></i> Recruiter Assignments</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('candidates')"><i class="bi bi-person-workspace"></i> Candidates</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('payments')"><i class="bi bi-wallet2"></i> Payments</a>
      </li>
      <li class="admin-nav-item border-top mt-2 pt-2">
        <a href="#" class="admin-nav-link" onclick="switchView('settings', event)"><i class="bi bi-gear-fill"></i> Settings</a>
      </li>

    </ul>
  </div>

  <!-- Main Content -->
  <div class="admin-main">

    <!-- ====================================================
         VIEW 1: OVERVIEW DASHBOARD
    ==================================================== -->
    <div id="view-overview" class="admin-view active">
      <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-command me-2"></i> Dashboard</h5>
        <small class="text-muted"><?php echo htmlspecialchars($vendorAgency); ?> &mdash; <?php echo date('D, d M Y'); ?></small>
      </div>

      <!-- Recruiter Assignment Stats -->
      <div class="row g-3 mb-4">
        <div class="col-md-4 col-xl-2 col-sm-6" style="flex: 0 0 20%; max-width: 20%;">
          <div class="stat-card" style="border-left: 4px solid #6c5ce7;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Assigned Recruiters</h6>
              <div style="color:#6c5ce7;"><i class="bi bi-people-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold"><?php echo $kpiAssignedRecruiters; ?></h4>
          </div>
        </div>

        <div class="col-md-4 col-xl-2 col-sm-6" style="flex: 0 0 20%; max-width: 20%;">
          <div class="stat-card" style="border-left: 4px solid #00b894;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Active Assignments</h6>
              <div class="text-success"><i class="bi bi-journal-check fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold"><?php echo $kpiActiveAssignments; ?></h4>
          </div>
        </div>

        <div class="col-md-4 col-xl-2 col-sm-6" style="flex: 0 0 20%; max-width: 20%;">
          <div class="stat-card" style="border-left: 4px solid #0984e3;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Open Jobs</h6>
              <div class="text-primary"><i class="bi bi-briefcase-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold"><?php echo $kpiOpenJobs; ?></h4>
          </div>
        </div>

        <div class="col-md-4 col-xl-2 col-sm-6" style="flex: 0 0 20%; max-width: 20%;">
          <div class="stat-card" style="border-left: 4px solid #d63031;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Pending Deadlines</h6>
              <div class="text-danger"><i class="bi bi-calendar2-x-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold"><?php echo $kpiPendingDeadlines; ?></h4>
          </div>
        </div>

        <div class="col-md-4 col-xl-2 col-sm-6" style="flex: 0 0 20%; max-width: 20%;">
          <div class="stat-card" style="border-left: 4px solid #fdcb6e;">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="text-muted fw-normal mb-0" style="font-size: 0.8rem;">Candidates Submitted</h6>
              <div class="text-warning"><i class="bi bi-file-earmark-person-fill fs-5"></i></div>
            </div>
            <h4 class="mb-0 fw-bold"><?php echo $kpiTotalSubmissions; ?></h4>
          </div>
        </div>
      </div>


      <!-- Earnings Summary Bar -->
      <div class="revenue-summary mt-4 d-flex flex-wrap gap-4 align-items-center justify-content-between">
        <div>
          <div style="font-size:0.8rem; opacity:0.85;">Total Earned</div>
          <div style="font-size:1.5rem; font-weight:700;">₹<?php echo $kpiTotalEarned; ?></div>
        </div>
        <div>
          <div style="font-size:0.8rem; opacity:0.85;">Pending Amount</div>
          <div style="font-size:1.5rem; font-weight:700;">₹<?php echo $kpiPendingRevenue; ?></div>
        </div>
        <div>
          <div style="font-size:0.8rem; opacity:0.85;">Total Submissions</div>
          <div style="font-size:1.5rem; font-weight:700;"><?php echo $kpiTotalSubmissions; ?></div>
        </div>
        <div>
          <div style="font-size:0.8rem; opacity:0.85;">Conversion Rate</div>
          <div style="font-size:1.5rem; font-weight:700;"><?php echo $kpiTotalSubmissions > 0 ? round(($kpiJoined / $kpiTotalSubmissions) * 100, 1) : 0; ?>%</div>
        </div>
        <div class="ms-auto">
          <button class="btn btn-light btn-sm fw-bold me-2" onclick="switchView('payments')"><i class="bi bi-wallet2 me-1"></i>View Payments</button>
          <button class="btn btn-outline-light btn-sm fw-bold" onclick="switchView('submissions')"><i class="bi bi-plus me-1"></i>Submit Candidate</button>
        </div>
      </div>

      <div class="row mt-4 g-4">
        <!-- Recent Submissions Table -->
        <div class="col-xl-8">
          <div class="admin-card h-100 shadow-sm border-0 rounded-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h5 class="admin-card-title fw-bold mb-0" style="color:var(--admin-primary);">Recent Submissions</h5>
              <button class="btn btn-sm" style="background:#6c5ce7; color:#fff; border:none; font-size:0.8rem;" onclick="switchView('submissions')">View All</button>
            </div>
            <div class="table-responsive">
              <table class="table align-middle table-hover">
                <thead style="background-color: #f8f9fa;">
                  <tr>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">#</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Candidate</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Job Title</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Company</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Stage</th>
                    <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Date</th>
                  </tr>
                </thead>
                <tbody class="border-top-0">
                  <?php if (empty($recentSubmissions)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-inbox" style="font-size:1.5rem; display:block; margin-bottom:0.5rem;"></i>No submissions yet. <a href="#" onclick="switchView('submissions')">Submit a candidate</a></td></tr>
                  <?php else: foreach ($recentSubmissions as $idx => $sub): ?>
                    <tr>
                      <td class="text-muted" style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                      <td>
                        <div class="fw-medium" style="font-size:0.85rem;"><?php echo htmlspecialchars($sub['candidate_name']); ?></div>
                        <div class="text-muted" style="font-size:0.72rem;"><?php echo htmlspecialchars($sub['email']); ?></div>
                      </td>
                      <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($sub['job_title'] ?? '-'); ?></td>
                      <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($sub['company_name'] ?? '-'); ?></td>
                      <td>
                        <?php $stageKey = str_replace(' ', '-', $sub['current_stage']); ?>
                        <span class="stage-badge stage-<?php echo $stageKey; ?>"><?php echo htmlspecialchars($sub['current_stage']); ?></span>
                      </td>
                      <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($sub['submission_date'])); ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Placement Pipeline -->
        <div class="col-xl-4">
          <div class="admin-card h-100 shadow-sm border-0 rounded-3">
            <h5 class="admin-card-title fw-bold mb-3" style="font-size:1rem; color:#6c5ce7;">Submission Pipeline</h5>
            <?php
              $pipeline = [
                ['label' => 'Submitted', 'count' => $kpiSubmitted, 'color' => '#dfe6e9', 'textcolor' => '#636e72'],
                ['label' => 'Under Review', 'count' => $kpiFeedbackAwaited, 'color' => '#ffeaa7', 'textcolor' => '#636e72'],
                ['label' => 'Shortlisted', 'count' => $kpiShortlisted, 'color' => '#81ecec', 'textcolor' => '#00b894'],
                ['label' => 'Interviews', 'count' => $kpiInterviews, 'color' => '#a29bfe', 'textcolor' => '#6c5ce7'],
                ['label' => 'Offered', 'count' => $kpiOffered, 'color' => '#55efc4', 'textcolor' => '#00b894'],
                ['label' => 'Placed', 'count' => $kpiJoined, 'color' => '#00b894', 'textcolor' => '#fff'],
                ['label' => 'Rejected', 'count' => $kpiRejected, 'color' => '#fab1a0', 'textcolor' => '#d63031'],
              ];
            ?>
            <?php foreach ($pipeline as $p): ?>
              <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:0.82rem;">
                <span><?php echo $p['label']; ?></span>
                <span class="fw-bold px-2 py-1 rounded-pill" style="background:<?php echo $p['color']; ?>; color:<?php echo $p['textcolor']; ?>; min-width:32px; text-align:center;"><?php echo $p['count']; ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Monthly Placements Chart -->
      <div class="admin-card shadow-sm border-0 rounded-3 mt-4">
        <h5 class="admin-card-title fw-bold mb-3" style="color:#6c5ce7;">Monthly Placements (Last 6 Months)</h5>
        <?php if (empty($monthlyChartData)): ?>
          <p class="text-muted text-center py-4">No placement data yet to chart.</p>
        <?php else: ?>
          <canvas id="placementsChart" height="100"></canvas>
        <?php endif; ?>
      </div>
    </div>

    <!-- ====================================================
         VIEW 2: ASSIGNED JOBS
    ==================================================== -->
    <div id="view-jobs" class="admin-view">

      <div class="admin-card border-0 shadow-sm p-3 mb-4" style="border-radius: 1rem;">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="mb-0 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-briefcase me-2"></i> Assigned Jobs</h5>
          <div class="d-flex gap-2 align-items-center">
            <select id="jobStatusFilter" class="form-select form-select-sm" style="width:130px;" onchange="filterJobStatus(this.value)">
              <option value="">All Status</option>
              <option value="Open">Open</option>
              <option value="In Progress">In Progress</option>
              <option value="Closed">Closed</option>
            </select>
            <input type="text" id="jobSearchInput" class="form-control form-control-sm" placeholder="Search jobs..." style="width:200px;" oninput="filterJobsTable()">
          </div>
        </div>
      </div>

      <div class="row g-3 mb-4 text-center">
        <div class="col-md-3"><div class="p-3" style="background:#fff; border-radius:0.85rem;"><h4 class="mb-1" style="color:#6c5ce7; font-weight:600;"><?php echo $kpiAssignedJobs; ?></h4><div class="text-muted" style="font-size:0.75rem;">Total Assigned</div></div></div>
        <div class="col-md-3"><div class="p-3" style="background:#fff; border-radius:0.85rem;"><h4 class="mb-1" style="color:#00b894; font-weight:600;"><?php echo $kpiOpenJobs; ?></h4><div class="text-muted" style="font-size:0.75rem;">Open</div></div></div>
        <div class="col-md-3"><div class="p-3" style="background:#fff; border-radius:0.85rem;"><h4 class="mb-1" style="color:#0984e3; font-weight:600;"><?php echo $kpiTotalSubmissions; ?></h4><div class="text-muted" style="font-size:0.75rem;">Total Submissions</div></div></div>
        <div class="col-md-3"><div class="p-3" style="background:#fff; border-radius:0.85rem;"><h4 class="mb-1" style="color:#e17055; font-weight:600;"><?php echo $kpiJoined; ?></h4><div class="text-muted" style="font-size:0.75rem;">Placed</div></div></div>
      </div>

      <?php if (empty($assignedJobs)): ?>
        <div class="admin-card border-0 shadow-sm p-5 text-center" style="border-radius:1rem;">
          <i class="bi bi-briefcase" style="font-size:3rem; color:#a29bfe; display:block; margin-bottom:1rem;"></i>
          <h6 class="text-muted">No jobs assigned yet</h6>
          <p class="text-muted" style="font-size:0.85rem;">The admin hasn't assigned any jobs to your vendor account yet. Please check back later.</p>
        </div>
      <?php else: ?>
        <div class="row g-4" id="jobCardsContainer">
          <?php foreach ($assignedJobs as $job): ?>
            <?php
              $prBadge = ['High' => '#ff4757', 'Medium' => '#ffa502', 'Low' => '#2ed573'][$job['priority']] ?? '#aaa';
              $stBadge = ['Open' => '#00b894', 'In Progress' => '#0984e3', 'Closed' => '#b2bec3'][$job['status']] ?? '#aaa';
            ?>
            <div class="col-md-4 job-card-wrapper" data-status="<?php echo htmlspecialchars($job['status']); ?>" data-title="<?php echo strtolower(htmlspecialchars($job['job_title'])); ?>">
              <div class="card border-0 shadow-sm h-100" style="border-radius: 1rem; overflow: hidden;">
                <div class="p-4" style="background: linear-gradient(135deg, #8176e9 0%, #6c5ce7 100%); color: white;">
                  <div class="d-flex align-items-start gap-2 mb-2">
                    <div class="bg-white bg-opacity-25 rounded d-flex align-items-center justify-content-center" style="width:32px; height:32px;"><i class="bi bi-building"></i></div>
                    <div>
                      <div style="font-size:0.7rem; font-weight:500;"><?php echo htmlspecialchars($job['client_company'] ?? $job['job_title'] ?? ''); ?></div>
                    </div>
                  </div>
                  <h6 class="fw-bold mb-0 lh-base" style="font-size:1rem;"><?php echo htmlspecialchars($job['job_title']); ?></h6>
                </div>
                <div class="card-body p-4 pb-2">
                  <div class="d-flex gap-2 mb-3">
                    <span class="badge" style="background:<?php echo $stBadge; ?>; border-radius:1rem; padding:0.35rem 0.6rem; font-size:0.72rem;"><?php echo htmlspecialchars($job['status']); ?></span>
                    <span class="badge" style="background:<?php echo $prBadge; ?>; border-radius:1rem; padding:0.35rem 0.6rem; font-size:0.72rem;"><?php echo htmlspecialchars($job['priority']); ?> Priority</span>
                  </div>
                  <?php if (!empty($job['job_locations'])): ?>
                    <div class="mb-1" style="font-size:0.75rem;"><i class="bi bi-geo-alt-fill text-primary me-1"></i><span class="text-muted"><?php echo htmlspecialchars($job['job_locations']); ?></span></div>
                  <?php endif; ?>
                  <?php if (!empty($job['min_salary']) || !empty($job['max_salary'])): ?>
                    <div class="mb-2" style="font-size:0.75rem;"><span class="text-primary fw-bold me-1">₹</span><span class="text-muted"><?php echo $job['min_salary']; ?>–<?php echo $job['max_salary']; ?> LPA</span></div>
                  <?php endif; ?>
                  <div class="text-muted mt-1" style="font-size:0.7rem;"><i class="bi bi-calendar3 me-1"></i>Assigned: <?php echo date('M d, Y', strtotime($job['assigned_at'])); ?></div>
                </div>
                <div class="card-footer bg-white border-0 p-4 pt-0 d-flex justify-content-between align-items-center">
                  <button class="btn btn-sm text-white" style="background:#6c5ce7; border:none; font-size:0.8rem; padding:0.3rem 0.8rem;" onclick="openQuickSubmit(<?php echo $job['job_id']; ?>, '<?php echo htmlspecialchars(addslashes($job['job_title'])); ?>')"><i class="bi bi-person-plus me-1"></i>Submit Candidate</button>
                  <button class="btn btn-sm btn-outline-secondary" style="font-size:0.75rem;" onclick="switchView('submissions')"><i class="bi bi-eye me-1"></i>Submissions</button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ====================================================
         VIEW 3: CANDIDATE SUBMISSIONS
    ==================================================== -->
    <div id="view-submissions" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:#6c5ce7; border-radius:0.5rem;">
        <div class="d-flex justify-content-between align-items-center p-4 text-white">
          <div class="d-flex align-items-center gap-3">
            <div class="bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;"><i class="bi bi-file-earmark-person fs-4"></i></div>
            <div>
              <h5 class="mb-1 fw-bold text-white">Candidate Submissions</h5>
              <p class="mb-0 text-white-50" style="font-size:0.85rem;">Submit & track all candidates across assigned jobs</p>
            </div>
          </div>
          <button class="btn btn-light btn-sm fw-bold" onclick="document.getElementById('submitCandidateModal').style.display='flex'"><i class="bi bi-plus-lg me-1"></i>Submit Candidate</button>
        </div>
      </div>

      <!-- Filters -->
      <div class="admin-card border-0 shadow-sm p-4 mb-4">
        <div class="row g-3">
          <div class="col-md-3">
            <input type="text" class="form-control form-control-sm" id="subSearchInput" placeholder="Search candidate, job, email..." oninput="filterSubmissionsTable()">
          </div>
          <div class="col-md-3">
            <select class="form-select form-select-sm" id="subStageFilter" onchange="filterSubmissionsTable()">
              <option value="">All Stages</option>
              <option value="Submitted">Submitted</option>
              <option value="Under Review">Under Review</option>
              <option value="Shortlisted">Shortlisted</option>
              <option value="Interview Scheduled">Interview Scheduled</option>
              <option value="Offered">Offered</option>
              <option value="Joined">Joined</option>
              <option value="Rejected">Rejected</option>
            </select>
          </div>
          <div class="col-md-3">
            <input type="date" class="form-control form-control-sm" id="subDateFilter" onchange="filterSubmissionsTable()">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary flex-grow-1" onclick="resetSubFilters()"><i class="bi bi-funnel me-1"></i>Clear</button>
            <button class="btn btn-sm text-white flex-grow-1" style="background:#6c5ce7; border:none;" onclick="exportTableCSV('submissionsTable', 'submissions')"><i class="bi bi-download me-1"></i>CSV</button>
          </div>
        </div>
      </div>

      <div class="admin-card border-0 shadow-sm p-4">
        <div class="table-responsive">
          <table class="table align-middle table-hover" id="submissionsTable">
            <thead style="background:#f1f5f9;">
              <tr>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">#</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Candidate</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Job</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Company</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Stage</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Feedback</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Resume</th>
                <th class="text-muted fw-medium border-0 py-3" style="font-size:0.8rem;">Date</th>
              </tr>
            </thead>
            <tbody class="border-top-0">
              <?php if (empty($allSubmissions)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-inbox" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No submissions yet. Click "Submit Candidate" to get started.</td></tr>
              <?php else: foreach ($allSubmissions as $idx => $sub): ?>
                <?php $stageKey = str_replace(' ', '-', $sub['current_stage']); ?>
                <tr data-stage="<?php echo htmlspecialchars($sub['current_stage']); ?>" data-search="<?php echo strtolower(htmlspecialchars($sub['candidate_name'] . ' ' . ($sub['job_title'] ?? '') . ' ' . $sub['email'])); ?>" data-date="<?php echo date('Y-m-d', strtotime($sub['submission_date'])); ?>">
                  <td style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                  <td>
                    <div class="fw-medium" style="font-size:0.85rem;"><?php echo htmlspecialchars($sub['candidate_name']); ?></div>
                    <div class="text-muted" style="font-size:0.72rem;"><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($sub['email']); ?></div>
                    <?php if (!empty($sub['phone'])): ?><div class="text-muted" style="font-size:0.72rem;"><i class="bi bi-telephone me-1"></i><?php echo htmlspecialchars($sub['phone']); ?></div><?php endif; ?>
                  </td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($sub['job_title'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($sub['company_name'] ?? '-'); ?></td>
                  <td><span class="stage-badge stage-<?php echo $stageKey; ?>"><?php echo htmlspecialchars($sub['current_stage']); ?></span></td>
                  <td class="text-muted" style="font-size:0.75rem; max-width:150px;"><?php echo htmlspecialchars($sub['recruiter_feedback'] ?? '-'); ?></td>
                  <td>
                    <?php if (!empty($sub['resume_path'])): ?>
                      <a href="<?php echo htmlspecialchars($sub['resume_path']); ?>" target="_blank" class="btn btn-sm btn-outline-info" style="padding:0.2rem 0.5rem; font-size:0.75rem;"><i class="bi bi-download"></i></a>
                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                  </td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($sub['submission_date'])); ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 4: INTERVIEW TRACKING
    ==================================================== -->
    <div id="view-interviews" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#0984e3,#74b9ff); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-camera-video fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Interview Tracking</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;"><?php echo $kpiInterviews; ?> candidate(s) at Interview Scheduled stage</p>
          </div>
        </div>
      </div>

      <div class="admin-card border-0 shadow-sm p-4">
        <div class="mb-3 d-flex justify-content-between align-items-center">
          <h6 class="mb-0 text-muted fw-bold"><i class="bi bi-list-ul me-2"></i>Interview Schedule</h6>
          <button class="btn btn-sm text-white" style="background:#0984e3; border:none;" onclick="exportTableCSV('interviewsTable', 'interviews')"><i class="bi bi-download me-1"></i>Export CSV</button>
        </div>
        <div class="table-responsive">
          <table class="table align-middle table-hover" id="interviewsTable">
            <thead style="background:#f1f5f9;">
              <tr>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">#</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Candidate</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Job Title</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Company</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Email</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Phone</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Recruiter Notes</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Submission Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($interviews)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-camera-video" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No candidates at Interview Scheduled stage.</td></tr>
              <?php else: foreach ($interviews as $idx => $iv): ?>
                <tr>
                  <td style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                  <td><div class="fw-medium" style="font-size:0.85rem;"><?php echo htmlspecialchars($iv['candidate_name']); ?></div></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($iv['job_title'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($iv['company_name'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($iv['email']); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($iv['phone'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($iv['recruiter_feedback'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($iv['submission_date'])); ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 5: OFFER TRACKING
    ==================================================== -->
    <div id="view-offers" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#00b894,#55efc4); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-award fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Offer Tracking</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;"><?php echo $kpiOffered; ?> offer(s) generated from your submissions</p>
          </div>
        </div>
      </div>

      <div class="admin-card border-0 shadow-sm p-4">
        <div class="mb-3 d-flex justify-content-between align-items-center">
          <h6 class="mb-0 text-muted fw-bold"><i class="bi bi-list-ul me-2"></i>Offered Candidates</h6>
          <button class="btn btn-sm text-white" style="background:#00b894; border:none;" onclick="exportTableCSV('offersTable', 'offers')"><i class="bi bi-download me-1"></i>Export CSV</button>
        </div>
        <div class="table-responsive">
          <table class="table align-middle table-hover" id="offersTable">
            <thead style="background:#f1f5f9;">
              <tr>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">#</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Candidate</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Job Title</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Company</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Email</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Phone</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Resume</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Offer Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($offers)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-award" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No offers generated yet.</td></tr>
              <?php else: foreach ($offers as $idx => $o): ?>
                <tr>
                  <td style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                  <td><div class="fw-medium" style="font-size:0.85rem;"><?php echo htmlspecialchars($o['candidate_name']); ?></div></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($o['job_title'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($o['company_name'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($o['email']); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($o['phone'] ?? '-'); ?></td>
                  <td>
                    <?php if (!empty($o['resume_path'])): ?>
                      <a href="<?php echo htmlspecialchars($o['resume_path']); ?>" target="_blank" class="btn btn-sm btn-outline-info" style="padding:0.2rem 0.5rem; font-size:0.75rem;"><i class="bi bi-download"></i></a>
                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                  </td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($o['submission_date'])); ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 6: PLACEMENT TRACKING
    ==================================================== -->
    <div id="view-placements" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#6c5ce7,#a29bfe); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex justify-content-between align-items-center text-white">
          <div class="d-flex align-items-center gap-3">
            <i class="bi bi-trophy fs-3"></i>
            <div>
              <h5 class="mb-0 fw-bold text-white">Placements</h5>
              <p class="mb-0 text-white-50" style="font-size:0.85rem;"><?php echo $kpiJoined; ?> successful placement(s) | <?php echo $kpiMonthlyJoined; ?> this month</p>
            </div>
          </div>
          <button class="btn btn-light btn-sm fw-bold" onclick="exportTableCSV('placementsTable','placements')"><i class="bi bi-download me-1"></i>Export CSV</button>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="admin-card border-0 shadow-sm text-center p-3"><h3 class="fw-bold" style="color:#6c5ce7;"><?php echo $kpiJoined; ?></h3><div class="text-muted" style="font-size:0.82rem;">Total Placements</div></div></div>
        <div class="col-md-4"><div class="admin-card border-0 shadow-sm text-center p-3"><h3 class="fw-bold" style="color:#00b894;"><?php echo $kpiMonthlyJoined; ?></h3><div class="text-muted" style="font-size:0.82rem;">This Month</div></div></div>
        <div class="col-md-4"><div class="admin-card border-0 shadow-sm text-center p-3"><h3 class="fw-bold" style="color:#0984e3;"><?php echo $kpiTotalSubmissions > 0 ? round(($kpiJoined / $kpiTotalSubmissions) * 100, 1) : 0; ?>%</h3><div class="text-muted" style="font-size:0.82rem;">Success Rate</div></div></div>
      </div>

      <div class="admin-card border-0 shadow-sm p-4">
        <div class="table-responsive">
          <table class="table align-middle table-hover" id="placementsTable">
            <thead style="background:#f1f5f9;">
              <tr>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">#</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Candidate</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Job Title</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Company</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Email</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Phone</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Joined Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($placements)): ?>
                <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-trophy" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No placements yet. Keep submitting candidates!</td></tr>
              <?php else: foreach ($placements as $idx => $pl): ?>
                <tr>
                  <td style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                  <td>
                    <div class="fw-medium" style="font-size:0.85rem;"><?php echo htmlspecialchars($pl['candidate_name']); ?></div>
                    <div class="text-muted" style="font-size:0.72rem;"><?php echo htmlspecialchars($pl['email']); ?></div>
                  </td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($pl['job_title'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.82rem;"><?php echo htmlspecialchars($pl['company_name'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($pl['email']); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($pl['phone'] ?? '-'); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($pl['submission_date'])); ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 7: PAYMENT TRACKING / EARNINGS
    ==================================================== -->
    <div id="view-payments" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#e17055,#fab1a0); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-wallet2 fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Payments & Earnings</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;">Track invoices, earnings, and pending payouts</p>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="admin-card border-0 shadow-sm p-4 text-center" style="border-top:4px solid #00b894;">
            <div class="text-muted" style="font-size:0.82rem;">Total Earned (Paid)</div>
            <div class="fw-bold mt-1" style="font-size:1.75rem; color:#00b894;">₹<?php echo $kpiTotalEarned; ?></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="admin-card border-0 shadow-sm p-4 text-center" style="border-top:4px solid #e17055;">
            <div class="text-muted" style="font-size:0.82rem;">Pending Amount</div>
            <div class="fw-bold mt-1" style="font-size:1.75rem; color:#e17055;">₹<?php echo $kpiPendingRevenue; ?></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="admin-card border-0 shadow-sm p-4 text-center" style="border-top:4px solid #6c5ce7;">
            <div class="text-muted" style="font-size:0.82rem;">Total Invoices</div>
            <div class="fw-bold mt-1" style="font-size:1.75rem; color:#6c5ce7;"><?php echo count($payments); ?></div>
          </div>
        </div>
      </div>

      <div class="admin-card border-0 shadow-sm p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0 text-muted fw-bold"><i class="bi bi-receipt me-2"></i>Invoice History</h6>
          <button class="btn btn-sm text-white" style="background:#e17055; border:none;" onclick="exportTableCSV('paymentsTable','payments')"><i class="bi bi-download me-1"></i>Export CSV</button>
        </div>
        <div class="table-responsive">
          <table class="table align-middle table-hover" id="paymentsTable">
            <thead style="background:#f1f5f9;">
              <tr>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">#</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Invoice #</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Amount</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">GST</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Total</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Status</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Due Date</th>
                <th class="border-0 text-muted fw-medium py-3" style="font-size:0.8rem;">Paid At</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($payments)): ?>
                <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-receipt" style="font-size:2rem; display:block; margin-bottom:0.5rem;"></i>No payment invoices logged yet. The admin will add invoices when placements are confirmed.</td></tr>
              <?php else: foreach ($payments as $idx => $pay): ?>
                <tr>
                  <td style="font-size:0.8rem;"><?php echo $idx + 1; ?></td>
                  <td><strong style="font-size:0.85rem;"><?php echo htmlspecialchars($pay['invoice_number']); ?></strong></td>
                  <td class="text-muted" style="font-size:0.82rem;">₹<?php echo number_format($pay['amount'], 2); ?></td>
                  <td class="text-muted" style="font-size:0.82rem;">₹<?php echo number_format($pay['gst_amount'], 2); ?></td>
                  <td><strong style="font-size:0.85rem;">₹<?php echo number_format($pay['amount'] + $pay['gst_amount'], 2); ?></strong></td>
                  <td>
                    <span class="stage-badge payment-status-<?php echo $pay['status']; ?>"><?php echo htmlspecialchars($pay['status']); ?></span>
                  </td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($pay['due_date'])); ?></td>
                  <td class="text-muted" style="font-size:0.75rem;"><?php echo !empty($pay['paid_at']) ? date('M d, Y', strtotime($pay['paid_at'])) : '—'; ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 8: REPORTS
    ==================================================== -->
    <div id="view-reports" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#2d3436,#636e72); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-bar-chart-line fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Reports & Analytics</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;">Export your performance data as CSV</p>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <?php
          $reportCards = [
            ['title' => 'Submission Report', 'desc' => 'All candidate submissions with stage, job, company, and date.', 'icon' => 'bi-file-earmark-person', 'color' => '#6c5ce7', 'table' => 'submissionsTable', 'file' => 'submissions'],
            ['title' => 'Interview Report', 'desc' => 'Candidates at Interview Scheduled stage with contact details.', 'icon' => 'bi-camera-video', 'color' => '#0984e3', 'table' => 'interviewsTable', 'file' => 'interviews'],
            ['title' => 'Offer Report', 'desc' => 'All offered candidates with job and company information.', 'icon' => 'bi-award', 'color' => '#00b894', 'table' => 'offersTable', 'file' => 'offers'],
            ['title' => 'Placement Report', 'desc' => 'All joined candidates — your successful placements.', 'icon' => 'bi-trophy', 'color' => '#e17055', 'table' => 'placementsTable', 'file' => 'placements'],
            ['title' => 'Payment Report', 'desc' => 'Invoice history with amounts, GST, status, and dates.', 'icon' => 'bi-receipt', 'color' => '#d63031', 'table' => 'paymentsTable', 'file' => 'payments'],
          ];
        ?>
        <?php foreach ($reportCards as $r): ?>
          <div class="col-md-4">
            <div class="admin-card border-0 shadow-sm p-4 text-center" style="border-top:4px solid <?php echo $r['color']; ?>;">
              <i class="bi <?php echo $r['icon']; ?> mb-3" style="font-size:2.5rem; color:<?php echo $r['color']; ?>; display:block;"></i>
              <h6 class="fw-bold mb-2"><?php echo $r['title']; ?></h6>
              <p class="text-muted mb-3" style="font-size:0.82rem;"><?php echo $r['desc']; ?></p>
              <button class="btn btn-sm w-100 text-white" style="background:<?php echo $r['color']; ?>; border:none;" onclick="switchView('<?php echo explode('_', $r['file'])[0]; ?>'); setTimeout(()=>exportTableCSV('<?php echo $r['table']; ?>','<?php echo $r['file']; ?>'),300)">
                <i class="bi bi-download me-1"></i>Download CSV
              </button>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- Summary Stats Card -->
        <div class="col-md-4">
          <div class="admin-card border-0 shadow-sm p-4" style="border-top:4px solid #6c5ce7;">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Performance Summary</h6>
            <?php
              $summaryStats = [
                ['label' => 'Assigned Jobs', 'value' => $kpiAssignedJobs],
                ['label' => 'Total Submissions', 'value' => $kpiTotalSubmissions],
                ['label' => 'Shortlisted', 'value' => $kpiShortlisted],
                ['label' => 'Interviews', 'value' => $kpiInterviews],
                ['label' => 'Offers', 'value' => $kpiOffered],
                ['label' => 'Placements', 'value' => $kpiJoined],
                ['label' => 'Rejected', 'value' => $kpiRejected],
                ['label' => 'Success Rate', 'value' => ($kpiTotalSubmissions > 0 ? round(($kpiJoined / $kpiTotalSubmissions) * 100, 1) : 0) . '%'],
              ];
            ?>
            <?php foreach ($summaryStats as $s): ?>
              <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:0.82rem;">
                <span class="text-muted"><?php echo $s['label']; ?></span>
                <strong><?php echo $s['value']; ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 9: VENDOR PROFILE MANAGEMENT
    ==================================================== -->
    <div id="view-profile" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#6c5ce7,#a29bfe); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-person-gear fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Vendor Profile</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;">Update your contact, company, compliance, and financial details</p>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Profile Update Form -->
        <div class="col-lg-8">
          <div class="admin-card border-0 shadow-sm p-4 bg-white" style="border-radius:1rem;">
            <form id="vendorProfileForm" enctype="multipart/form-data">
              <input type="hidden" name="vendor_id" value="<?php echo $vendorId; ?>">

              <!-- Section 1: Agency & General Info -->
              <div class="profile-section-label"><i class="bi bi-building me-1"></i>Agency Information</div>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Agency Name *</label>
                  <input type="text" class="form-control form-control-sm" name="agency_name" value="<?php echo htmlspecialchars($vendor['agency_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Contact Person Name *</label>
                  <input type="text" class="form-control form-control-sm" name="contact_person" value="<?php echo htmlspecialchars($vendorName); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Email Address <span class="text-muted small">(Read-Only)</span></label>
                  <input type="email" class="form-control form-control-sm bg-light" value="<?php echo htmlspecialchars($vendorEmail); ?>" readonly>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Primary Mobile *</label>
                  <input type="text" class="form-control form-control-sm" name="mobile" value="<?php echo htmlspecialchars($vendor['mobile'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Alternate Mobile / Phone</label>
                  <input type="text" class="form-control form-control-sm" name="alternate_phone" value="<?php echo htmlspecialchars($vendor['alternate_phone'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Official Website</label>
                  <input type="url" class="form-control form-control-sm" name="website" value="<?php echo htmlspecialchars($vendor['website'] ?? ''); ?>" placeholder="https://...">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary">Office Address</label>
                  <input type="text" class="form-control form-control-sm" name="address" value="<?php echo htmlspecialchars($vendor['address'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">City</label>
                  <input type="text" class="form-control form-control-sm" name="city" value="<?php echo htmlspecialchars($vendor['city'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">State</label>
                  <input type="text" class="form-control form-control-sm" name="state" value="<?php echo htmlspecialchars($vendor['state'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Country</label>
                  <input type="text" class="form-control form-control-sm" name="country" value="<?php echo htmlspecialchars($vendor['country'] ?? 'India'); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Postal / ZIP Code</label>
                  <input type="text" class="form-control form-control-sm" name="postal_code" value="<?php echo htmlspecialchars($vendor['postal_code'] ?? ''); ?>">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary">Upload Agency Logo</label>
                  <input type="file" class="form-control form-control-sm" name="logo" accept="image/*">
                  <small class="text-muted" style="font-size:0.7rem;">Allowed formats: PNG, JPG, JPEG, WEBP. Max size 2MB.</small>
                </div>
              </div>

              <!-- Section 2: Agency Stats & Services -->
              <div class="profile-section-label"><i class="bi bi-sliders me-1"></i>Agency Stats &amp; Specialties</div>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Vendor Category</label>
                  <select class="form-select form-select-sm" name="vendor_category">
                    <option value="">Select Category</option>
                    <option value="Staffing Agency" <?php echo ($vendor['vendor_category'] ?? '') === 'Staffing Agency' ? 'selected' : ''; ?>>Staffing Agency</option>
                    <option value="Headhunter" <?php echo ($vendor['vendor_category'] ?? '') === 'Headhunter' ? 'selected' : ''; ?>>Headhunter</option>
                    <option value="Executive Search" <?php echo ($vendor['vendor_category'] ?? '') === 'Executive Search' ? 'selected' : ''; ?>>Executive Search</option>
                    <option value="Freelance Recruiter" <?php echo ($vendor['vendor_category'] ?? '') === 'Freelance Recruiter' ? 'selected' : ''; ?>>Freelance Recruiter</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Team Size (Recruiters)</label>
                  <input type="number" class="form-control form-control-sm" name="team_size" value="<?php echo htmlspecialchars($vendor['team_size'] ?? ''); ?>" min="1">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Years of Experience</label>
                  <input type="number" class="form-control form-control-sm" name="years_of_experience" value="<?php echo htmlspecialchars($vendor['years_of_experience'] ?? ''); ?>" min="0">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Service Categories (Comma separated)</label>
                  <input type="text" class="form-control form-control-sm" name="service_categories" value="<?php echo htmlspecialchars($vendor['service_categories'] ?? ''); ?>" placeholder="IT, Non-IT, Contract, Permanent">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Target Industries (Comma separated)</label>
                  <input type="text" class="form-control form-control-sm" name="industries" value="<?php echo htmlspecialchars($vendor['industries'] ?? ''); ?>" placeholder="Tech, Banking, Retail, Healthcare">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Locations Served (Comma separated)</label>
                  <input type="text" class="form-control form-control-sm" name="locations_served" value="<?php echo htmlspecialchars($vendor['locations_served'] ?? ''); ?>" placeholder="Mumbai, Bengaluru, Remote">
                </div>
              </div>

              <!-- Section 3: Compliance & Tax -->
              <div class="profile-section-label"><i class="bi bi-file-earmark-text me-1"></i>Compliance &amp; Tax Information</div>
              <div class="row g-3 mb-4">
                <div class="col-md-4">
                  <label class="form-label small fw-semibold text-secondary">GST Number</label>
                  <input type="text" class="form-control form-control-sm" name="gst_number" value="<?php echo htmlspecialchars($vendor['gst_number'] ?? ''); ?>" placeholder="22AAAAA0000A1Z5">
                </div>
                <div class="col-md-4">
                  <label class="form-label small fw-semibold text-secondary">PAN Number</label>
                  <input type="text" class="form-control form-control-sm" name="pan_number" value="<?php echo htmlspecialchars($vendor['pan_number'] ?? ''); ?>" placeholder="ABCDE1234F">
                </div>
                <div class="col-md-4">
                  <label class="form-label small fw-semibold text-secondary">CIN (Corp Identification Number)</label>
                  <input type="text" class="form-control form-control-sm" name="cin" value="<?php echo htmlspecialchars($vendor['cin'] ?? ''); ?>" placeholder="U12345MH2026PTC123456">
                </div>
              </div>

              <!-- Section 4: Bank & Payout Preferences -->
              <div class="profile-section-label"><i class="bi bi-bank me-1"></i>Bank &amp; Payout Details</div>
              <div class="row g-3 mb-4">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">UPI ID (For Quick Payouts)</label>
                  <input type="text" class="form-control form-control-sm" name="upi" value="<?php echo htmlspecialchars($vendor['upi'] ?? ''); ?>" placeholder="agencyname@upi">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold text-secondary">Payment Terms / Net Cycle</label>
                  <input type="text" class="form-control form-control-sm" name="payment_terms" value="<?php echo htmlspecialchars($vendor['payment_terms'] ?? ''); ?>" placeholder="e.g. Net 30, Net 45">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold text-secondary">Bank Account Specifications (Bank Name, A/c Number, IFSC)</label>
                  <textarea class="form-control form-control-sm" name="bank_details" rows="2" placeholder="Bank Name: HDFC Bank&#10;Account No: 501000XXXXXXXX&#10;IFSC: HDFC000XXXX"><?php echo htmlspecialchars($vendor['bank_details'] ?? ''); ?></textarea>
                </div>
              </div>

              <!-- Save / Reset Buttons -->
              <div class="d-flex gap-2 border-top pt-3">
                <button type="submit" class="btn text-white px-4" style="background:#6c5ce7; border:none; border-radius:0.5rem; font-weight:500;">
                  <i class="bi bi-save me-1"></i> Save Profile Details
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="location.reload()" style="border-radius:0.5rem;">
                  <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Fields
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Floating Profile Preview Card -->
        <div class="col-lg-4">
          <div class="admin-card border-0 shadow-sm p-4 text-center bg-white" style="border-radius:1rem;">
            <div class="d-flex justify-content-center mb-3">
              <?php if (!empty($vendor['logo_path'])): ?>
                <img src="<?php echo htmlspecialchars($vendor['logo_path']); ?>" alt="Agency Logo" style="width:80px; height:80px; border-radius:50%; object-fit:cover; border:3px solid #6c5ce7;">
              <?php else: ?>
                <div style="width:80px; height:80px; background:linear-gradient(135deg,#6c5ce7,#a29bfe); border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:2rem; font-weight:700;">
                  <?php echo strtoupper(substr($vendorName, 0, 1)); ?>
                </div>
              <?php endif; ?>
            </div>
            <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($vendorName); ?></h5>
            <p class="text-indigo fw-medium mb-1" style="font-size:0.85rem;"><?php echo htmlspecialchars($vendorAgency); ?></p>
            <p class="text-muted mb-3" style="font-size:0.75rem;"><i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($vendorEmail); ?></p>
            <span class="badge <?php echo $vendorStatus === 'Approved' ? 'bg-success' : 'bg-warning text-dark'; ?> px-3 py-2 rounded-pill" style="font-size: 0.7rem;"><?php echo $vendorStatus; ?></span>

            <hr class="my-3">
            <div class="text-start">
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">GST:</span><span class="fw-semibold"><?php echo htmlspecialchars($vendor['gst_number'] ?: 'Not set'); ?></span></div>
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">PAN:</span><span class="fw-semibold"><?php echo htmlspecialchars($vendor['pan_number'] ?: 'Not set'); ?></span></div>
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">Mobile:</span><span class="fw-semibold"><?php echo htmlspecialchars($vendor['mobile'] ?: 'Not set'); ?></span></div>
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">Team size:</span><span class="fw-semibold"><?php echo htmlspecialchars($vendor['team_size'] ?: 'Not set'); ?> recruiters</span></div>
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">Commission:</span><span class="fw-bold text-success"><?php echo number_format((float)($vendor['commission_rate'] ?? 10), 1); ?>%</span></div>
              <div class="d-flex justify-content-between py-1" style="font-size:0.8rem;"><span class="text-muted">Rating:</span><span><i class="bi bi-star-fill text-warning"></i> <?php echo number_format((float)($vendor['rating'] ?? 5), 1); ?> / 5.0</span></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ====================================================
         VIEW 10: VENDOR SETTINGS MANAGEMENT
    ==================================================== -->
    <div id="view-settings" class="admin-view">
      <div class="admin-card border-0 mb-4 shadow-sm" style="background:linear-gradient(135deg,#6c5ce7,#a29bfe); border-radius:0.5rem; padding:1.5rem 2rem;">
        <div class="d-flex align-items-center gap-3 text-white">
          <i class="bi bi-gear-fill fs-3"></i>
          <div>
            <h5 class="mb-0 fw-bold text-white">Personal &amp; Security Settings</h5>
            <p class="mb-0 text-white-50" style="font-size:0.85rem;">Manage your system notifications, login preferences, and account security</p>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Settings Sub-Navigation -->
        <div class="col-md-3">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-3 bg-white">
              <div class="nav flex-column nav-pills" id="v-settings-pills-tab" role="tablist">
                <button class="nav-link active text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="v-settings-notifications-tab" data-bs-toggle="pill" data-bs-target="#v-settings-notifications" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-bell-fill"></i> Notifications
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="v-settings-preferences-tab" data-bs-toggle="pill" data-bs-target="#v-settings-preferences" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-sliders"></i> Preferences
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="v-settings-security-tab" data-bs-toggle="pill" data-bs-target="#v-settings-security" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;" onclick="vLoadLoginHistory()">
                  <i class="bi bi-shield-lock-fill"></i> Security
                </button>
                <button class="nav-link text-start py-2 px-3 d-flex align-items-center gap-2" id="v-settings-support-tab" data-bs-toggle="pill" data-bs-target="#v-settings-support" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-question-circle-fill"></i> Help &amp; Support
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Settings Content Panes -->
        <div class="col-md-9">
          <div class="tab-content" id="v-settings-pills-tabContent">

            <!-- 1. NOTIFICATIONS TAB -->
            <div class="tab-pane fade show active" id="v-settings-notifications" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-bell-fill me-2"></i>Notification Channels</h6>
                  <p class="text-muted small mb-4">Choose how you want to be notified of submission approvals, payments, and assigned work.</p>

                  <form id="vSettingsNotificationsForm">
                    <div class="mb-4">
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="notif_email" value="1" id="vNotifEmailSwitch" <?= ($vendorSettings['notif_email'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark" for="vNotifEmailSwitch" style="font-size:0.85rem;">Email Notifications</label>
                        <div class="text-muted small">Receive new assignment emails and payment receipt alerts via email.</div>
                      </div>
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="notif_inapp" value="1" id="vNotifInAppSwitch" <?= ($vendorSettings['notif_inapp'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark" for="vNotifInAppSwitch" style="font-size:0.85rem;">In-App Alert Center</label>
                        <div class="text-muted small">Receive dashboard notifications in the top bar alert center.</div>
                      </div>
                    </div>

                    <hr class="my-4">

                    <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-sliders me-2"></i>Vendor Specific Alert Triggers</h6>
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="notif_new_job" value="1" id="vTriggerNewJob" <?= ($vendorSettings['notif_new_job'] ?? '1') == '1' ? 'checked' : '' ?>>
                          <label class="form-check-label text-dark small" for="vTriggerNewJob">New Job Assigned to Agency</label>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="notif_candidate_shortlist" value="1" id="vTriggerShortlist" <?= ($vendorSettings['notif_candidate_shortlist'] ?? '1') == '1' ? 'checked' : '' ?>>
                          <label class="form-check-label text-dark small" for="vTriggerShortlist">Candidate Shortlisted / Accepted</label>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="notif_candidate_reject" value="1" id="vTriggerReject" <?= ($vendorSettings['notif_candidate_reject'] ?? '1') == '1' ? 'checked' : '' ?>>
                          <label class="form-check-label text-dark small" for="vTriggerReject">Candidate Rejected By Client</label>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-check">
                          <input class="form-check-input" type="checkbox" name="notif_payment_receive" value="1" id="vTriggerPayment" <?= ($vendorSettings['notif_payment_receive'] ?? '1') == '1' ? 'checked' : '' ?>>
                          <label class="form-check-label text-dark small" for="vTriggerPayment">Payout / Payment Invoiced or Settled</label>
                        </div>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end pt-3 border-top">
                      <button type="submit" class="btn text-white px-4" style="background:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Notification Setup
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 2. PREFERENCES TAB -->
            <div class="tab-pane fade" id="v-settings-preferences" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-sliders me-2"></i>Dashboard Layout Customization</h6>
                  <p class="text-muted small mb-4">Set your default dashboard configurations.</p>

                  <form id="vSettingsPreferencesForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Visual Theme</label>
                        <select class="form-select form-select-sm" name="pref_theme">
                          <option value="light" <?= ($vendorSettings['pref_theme'] ?? 'light') == 'light' ? 'selected' : '' ?>>Light Mode</option>
                          <option value="dark"  <?= ($vendorSettings['pref_theme'] ?? '') == 'dark'  ? 'selected' : '' ?>>Dark Mode</option>
                          <option value="system" <?= ($vendorSettings['pref_theme'] ?? '') == 'system' ? 'selected' : '' ?>>Sync with System</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Default Landing Tab</label>
                        <select class="form-select form-select-sm" name="pref_default_view">
                          <option value="overview" <?= ($vendorSettings['pref_default_view'] ?? 'overview') == 'overview' ? 'selected' : '' ?>>Overview / KPI Stats</option>
                          <option value="jobs-all" <?= ($vendorSettings['pref_default_view'] ?? '') == 'jobs-all' ? 'selected' : '' ?>>All Assigned Jobs</option>
                          <option value="apps-all" <?= ($vendorSettings['pref_default_view'] ?? '') == 'apps-all' ? 'selected' : '' ?>>Submission Log</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Language</label>
                        <select class="form-select form-select-sm" name="pref_language">
                          <option value="en" <?= ($vendorSettings['pref_language'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                          <option value="hi" <?= ($vendorSettings['pref_language'] ?? '') == 'hi' ? 'selected' : '' ?>>Hindi</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Items Per Table Page</label>
                        <select class="form-select form-select-sm" name="pref_page_size">
                          <option value="10" <?= ($vendorSettings['pref_page_size'] ?? '10') == '10' ? 'selected' : '' ?>>10</option>
                          <option value="25" <?= ($vendorSettings['pref_page_size'] ?? '') == '25' ? 'selected' : '' ?>>25</option>
                          <option value="50" <?= ($vendorSettings['pref_page_size'] ?? '') == '50' ? 'selected' : '' ?>>50</option>
                        </select>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end pt-3 border-top">
                      <button type="submit" class="btn text-white px-4" style="background:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Preferences
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 3. SECURITY TAB -->
            <div class="tab-pane fade" id="v-settings-security" role="tabpanel">
              <!-- Change Password Form -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-shield-lock-fill me-2"></i>Change Security Password</h6>
                  <p class="text-muted small mb-4">It is recommended to update passwords periodically to ensure credential security.</p>

                  <form id="vSettingsChangePasswordForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-12">
                        <label class="form-label small fw-semibold text-secondary">Current Credentials Password</label>
                        <input type="password" class="form-control form-control-sm" name="current_password" required placeholder="••••••••">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">New Security Password</label>
                        <input type="password" class="form-control form-control-sm" name="new_password" required placeholder="••••••••">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Confirm New Password</label>
                        <input type="password" class="form-control form-control-sm" name="confirm_password" required placeholder="••••••••">
                      </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                      <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" name="pref_2fa" value="1" id="vTwoFaSwitch" <?= ($vendorSettings['pref_2fa'] ?? '0') == '1' ? 'checked' : '' ?> onchange="vToggle2FA(this.checked)">
                        <label class="form-check-label fw-semibold text-dark m-0" for="vTwoFaSwitch" style="font-size:0.85rem;">Two-Factor 2FA Login Verification</label>
                      </div>
                      <button type="submit" class="btn text-white px-4" style="background:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-key-fill me-1"></i> Update Security Credentials
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Active Session Details -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-laptop me-2"></i>Active Device Session</h6>
                  <div class="d-flex align-items-center gap-3 p-3 bg-light" style="border-radius:0.75rem;">
                    <i class="bi bi-pc-display-horizontal fs-3 text-indigo"></i>
                    <div>
                      <div class="fw-bold text-dark small">Current Device Session</div>
                      <div class="text-muted small">IP Address: <span><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></span></div>
                      <div class="text-muted small" style="font-size: 0.72rem;">User Agent: <span><?= htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 100)) ?>...</span></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Login History Table -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-clock-history me-2"></i>Recent Login Sessions Audit</h6>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                      <thead style="background:#f7f8fc;">
                        <tr>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Login Time</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">IP Address</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Status</th>
                          <th style="font-size:0.75rem;font-weight:600;color:#636e72;border:none;padding:0.75rem;">Browser / Agent</th>
                        </tr>
                      </thead>
                      <tbody id="vLoginHistoryTableBody">
                        <tr><td colspan="4" class="text-center py-3 text-muted">Loading login audit history...</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <!-- 4. HELP & SUPPORT TAB -->
            <div class="tab-pane fade" id="v-settings-support" role="tabpanel">
              <!-- FAQ Accordion -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-question-circle-fill me-2"></i>Vendor Help Guidelines &amp; FAQs</h6>
                  <p class="text-muted small mb-4">Important details on submitting profiles and payout rates.</p>

                  <div class="accordion accordion-flush" id="vSupportFaqAccordion">
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#v-faq-1">
                          How do I submit candidates for assigned jobs?
                        </button>
                      </h2>
                      <div id="v-faq-1" class="accordion-collapse collapse" data-bs-parent="#vSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Navigate to the **Dashboard** or **Jobs Management**, find your target job, click **Submit Candidate**, fill in the candidate credentials, and upload a valid PDF/DOC resume.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#v-faq-2">
                          Where can I track my billing invoices and commissions?
                        </button>
                      </h2>
                      <div id="v-faq-2" class="accordion-collapse collapse" data-bs-parent="#vSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          All payouts, earnings, pending invoices, and commissions mapped per client company are stored and tracked under the **Payments** tab on your main dashboard overview screen.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#v-faq-3">
                          Why is my candidate status Under Review?
                        </h2>
                      </h2>
                      <div id="v-faq-3" class="accordion-collapse collapse" data-bs-parent="#vSupportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          After submission, the assigned client recruiter reviews the profile. You will receive email/in-app updates as soon as the recruiter moves them to 'Shortlisted' or schedules interviews.
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Support Ticket Submission Form -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-envelope-plus me-2"></i>Contact Vendor Support / Submit Ticket</h6>

                  <form id="vSettingsSupportTicketForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Issue Classification</label>
                        <select class="form-select form-select-sm" name="type" required>
                          <option value="support">General Portal Support</option>
                          <option value="bug">Report Technical Bug</option>
                          <option value="feedback">Product Feedback / Suggestion</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small fw-semibold text-secondary">Subject Summary</label>
                        <input type="text" class="form-control form-control-sm" name="subject" placeholder="e.g., Payout invoice mismatch" required>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label small fw-semibold text-secondary">Describe your concern in detail</label>
                        <textarea class="form-control form-control-sm" name="message" rows="4" placeholder="Include details such as job ID, candidate name, or invoice numbers..." required></textarea>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background:#6c5ce7; border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-send me-1"></i> Submit Ticket
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Release Notes -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4 bg-white">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle me-2"></i>Platform Release Notes (v2.1)</h6>
                  <ul class="text-muted small ps-3">
                    <li class="mb-2"><strong>Expanded Profile Fields</strong>: Mapped target industries, payment terms, and agency logo upload to vendor settings.</li>
                    <li class="mb-2"><strong>Vendor Event Notifications</strong>: Configured customized toggles for job assignments and shortlist alerts.</li>
                    <li class="mb-2"><strong>Audited Logging</strong>: IP address and browser session records now track successful/failed authentication.</li>
                  </ul>
                </div>
              </div>
            </div>

          </div><!-- /tab-content -->
        </div><!-- /col-md-9 -->
      </div><!-- /row -->
    </div><!-- /view-settings -->

    <script>
      var currentSessionUserId = <?php echo (int)($vendor['user_id'] ?? 0); ?>;
      var currentSessionRole = 'vendor';
    </script>
    <?php
    include_once __DIR__ . '/includes/jobs_module.php';
    include_once __DIR__ . '/includes/applications_module.php';
    ?>

    <!-- ====================================================
         VIEW: RECRUITER ASSIGNMENTS
    ==================================================== -->
    <div id="view-recruiter-assignments" class="admin-view">
      <div class="admin-card mb-4 border-0 shadow-sm py-3 px-4 d-flex align-items-center justify-content-between" style="border-radius: 1rem; background: #fff;">
        <h5 class="mb-0 fw-bold" style="color:var(--admin-primary); font-size: 1.1rem;"><i class="bi bi-person-badge-fill me-2"></i> Recruiter Assignments</h5>
        <small class="text-muted">Manage assignments, track submission deadlines & slots</small>
      </div>

      <!-- Filters & Search -->
      <div class="admin-card border-0 shadow-sm p-4 mb-4" style="border-radius:1rem; background:#fff;">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label fw-semibold text-secondary small">Search</label>
            <input type="text" class="form-control form-control-sm" id="rec-asg-search" placeholder="Search by Job, Recruiter, Company..." oninput="filterRecruiterAssignments()">
          </div>
          <div class="col-md-3">
            <label class="form-label fw-semibold text-secondary small">Assignment Status</label>
            <select class="form-select form-select-sm" id="rec-asg-status-filter" onchange="filterRecruiterAssignments()">
              <option value="">All Statuses</option>
              <option value="Open">Open</option>
              <option value="In Progress">In Progress</option>
              <option value="Closed">Closed</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold text-secondary small">Sort By</label>
            <select class="form-select form-select-sm" id="rec-asg-sort" onchange="filterRecruiterAssignments()">
              <option value="date-desc">Assigned Date (Newest First)</option>
              <option value="date-asc">Assigned Date (Oldest First)</option>
              <option value="deadline-asc">Deadline (Nearest First)</option>
              <option value="deadline-desc">Deadline (Farthest First)</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Assignments Table -->
      <div class="admin-card border-0 shadow-sm p-4" style="border-radius:1rem; background:#fff;">
        <div class="table-responsive">
          <table class="table table-hover align-middle" style="font-size: 0.88rem;">
            <thead class="table-light">
              <tr>
                <th width="80">ID</th>
                <th>Recruiter Info</th>
                <th>Company</th>
                <th>Assigned Job</th>
                <th>Department</th>
                <th>Assignment Date</th>
                <th>Deadline</th>
                <th>Max Candidates</th>
                <th>Submitted</th>
                <th>Status</th>
                <th width="120" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="rec-assignments-table-body">
              <tr>
                <td colspan="11" class="text-center py-4 text-muted">Loading assignments...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- CANDIDATES VIEW -->
    <div id="view-candidates" class="admin-view">
      <?php 
        $role = 'vendor';
        $userId = $_SESSION['user_id'] ?? null;
        // Find vendor_id
        $stmt = $conn->prepare("SELECT id FROM vendors WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $vId = $stmt->fetchColumn() ?: 0;

        $canCreate = 0;
        $canEdit = 0;
        $canDelete = 0;
        $canExport = 0;
        $canAssign = 0;
        $canMoveStage = 0;
      ?>
      <script>
        window.CAND_CONFIG = {
          role: "<?= $role ?>",
          userId: <?= (int)$userId ?>,
          scopeId: <?= (int)$vId ?>,
          scopeType: "vendor",
          canCreate: <?= $canCreate ?>,
          canEdit: <?= $canEdit ?>,
          canDelete: <?= $canDelete ?>,
          canExport: <?= $canExport ?>,
          canAssign: <?= $canAssign ?>,
          canMoveStage: <?= $canMoveStage ?>
        };
        window.VENDOR_ASSIGNED_JOBS = <?php echo json_encode($jobsDropdown ?: []); ?>;
      </script>
      <?php include 'includes/candidates_module.php'; ?>
    </div>

  </div><!-- /admin-main -->
</div><!-- /admin-layout -->

<!-- ====================================================
     MODAL: Quick Submit Candidate
==================================================== -->
<div id="submitCandidateModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
  <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:560px; box-shadow:0 20px 60px rgba(0,0,0,0.2); overflow:hidden;">
    <div style="background:linear-gradient(135deg,#6c5ce7,#a29bfe); padding:1.25rem 1.5rem; color:#fff;">
      <div class="d-flex justify-content-between align-items-center">
        <h5 style="margin:0; color:#fff;"><i class="bi bi-person-plus me-2"></i>Submit Candidate</h5>
        <button onclick="document.getElementById('submitCandidateModal').style.display='none'" style="background:none; border:none; color:#fff; font-size:1.2rem; cursor:pointer;"><i class="bi bi-x-lg"></i></button>
      </div>
    </div>
    <form id="quickSubmitForm" style="padding:1.5rem;" enctype="multipart/form-data">
      <input type="hidden" name="vendor_id" value="<?php echo $vendorId; ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Job *</label>
          <select class="form-select form-select-sm" name="job_id" id="modalJobSelect" required>
            <option value="">Select Job</option>
            <?php foreach ($jobsDropdown as $jd): ?>
              <option value="<?php echo $jd['id']; ?>"><?php echo htmlspecialchars($jd['job_title']); ?> (<?php echo htmlspecialchars($jd['company_name']); ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Candidate Name *</label>
          <input type="text" class="form-control form-control-sm" name="candidate_name" required placeholder="Full name">
        </div>
        <div class="col-md-6">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Email *</label>
          <input type="email" class="form-control form-control-sm" name="email" required placeholder="candidate@email.com">
        </div>
        <div class="col-md-6">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Phone</label>
          <input type="text" class="form-control form-control-sm" name="phone" placeholder="+91-XXXXXXXXXX">
        </div>
        <div class="col-12">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Resume (PDF/DOC) *</label>
          <input type="file" class="form-control form-control-sm" name="resume" accept=".pdf,.doc,.docx" required>
        </div>
        <div class="col-12">
          <label class="form-label" style="font-size:0.8rem; font-weight:600;">Notes / Feedback</label>
          <input type="text" class="form-control form-control-sm" name="feedback" placeholder="Any notes for the recruiter...">
        </div>
      </div>
      <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('submitCandidateModal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm" style="background:#6c5ce7; border:none;"><i class="bi bi-send me-1"></i>Submit Candidate</button>
      </div>
    </form>
  </div>
</div>
<!-- ====================================================
     MODAL: Recruiter Assignment Details
==================================================== -->
<div class="modal fade" id="recruiterAssignmentDetailsModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
      <div class="modal-header text-white" style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%); border-radius: 1rem 1rem 0 0;">
        <h6 class="modal-title fw-bold text-white"><i class="bi bi-info-circle-fill me-2"></i>Assignment Details</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4" style="background: #f8f9fa;">
        <div class="row g-4">
          <!-- Recruiter Card -->
          <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.75rem;">
              <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom">
                  <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-person-badge fs-4"></i>
                  </div>
                  <div>
                    <h6 class="fw-bold mb-0 text-dark" id="det-recruiter-name">-</h6>
                    <small class="text-muted" id="det-recruiter-spec">-</small>
                  </div>
                </div>
                <div class="d-flex flex-column gap-2" style="font-size: 0.85rem;">
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-envelope text-muted"></i>
                    <span id="det-recruiter-email">-</span>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-telephone text-muted"></i>
                    <span id="det-recruiter-phone">-</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Assignment Settings Card -->
          <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 0.75rem;">
              <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom">
                  <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                    <i class="bi bi-sliders fs-4"></i>
                  </div>
                  <div>
                    <h6 class="fw-bold mb-0 text-dark">Assignment Progress</h6>
                    <small class="text-muted">Tracking limits & deadlines</small>
                  </div>
                </div>
                <div class="row g-2 text-dark" style="font-size: 0.85rem;">
                  <div class="col-6"><strong>Assigned On:</strong></div>
                  <div class="col-6 text-end" id="det-assigned-date">-</div>
                  <div class="col-6"><strong>Deadline:</strong></div>
                  <div class="col-6 text-end" id="det-assignment-deadline">-</div>
                  <div class="col-6"><strong>Max Candidates:</strong></div>
                  <div class="col-6 text-end"><span class="badge bg-secondary" id="det-candidate-limit">0</span></div>
                  <div class="col-6"><strong>Submitted:</strong></div>
                  <div class="col-6 text-end"><span class="badge bg-success" id="det-submitted-count">0</span></div>
                  <div class="col-6"><strong>Remaining Slots:</strong></div>
                  <div class="col-6 text-end"><span class="badge bg-info" id="det-remaining-slots">0</span></div>
                  <div class="col-6"><strong>Status:</strong></div>
                  <div class="col-6 text-end" id="det-assignment-status-badge">-</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Job Information Card -->
          <div class="col-12">
            <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
              <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-briefcase me-2 text-primary"></i>Job & Requirement Specifications</h6>
                <div class="row g-3" style="font-size: 0.88rem;">
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Job Title</p>
                    <p class="fw-bold text-dark mb-0" id="det-job-title">-</p>
                  </div>
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Client / Company</p>
                    <p class="text-dark mb-0" id="det-job-company">-</p>
                  </div>
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Experience Required</p>
                    <p class="text-dark mb-0" id="det-job-experience">-</p>
                  </div>
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Locations</p>
                    <p class="text-dark mb-0" id="det-job-locations">-</p>
                  </div>
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Salary Range</p>
                    <p class="text-dark mb-0" id="det-job-salary">-</p>
                  </div>
                  <div class="col-md-6">
                    <p class="mb-1 text-muted small fw-semibold">Required Skills</p>
                    <div id="det-job-skills-container" class="d-flex flex-wrap gap-1 mt-1"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Assignment Notes -->
          <div class="col-12" id="det-notes-container">
            <div class="card border-0 shadow-sm" style="border-radius: 0.75rem;">
              <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-chat-text me-2 text-warning"></i>Assignment Notes from Recruiter</h6>
                <p class="text-muted mb-0 small" id="det-assignment-notes" style="white-space: pre-wrap; font-style: italic;">No notes provided.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light" style="border-radius: 0 0 1rem 1rem;">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary btn-sm" id="det-btn-submit-cand" style="background: #6c5ce7; border: none;"><i class="bi bi-plus-lg me-1"></i>Submit Candidate</button>
      </div>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// =====================================================
// CORE: switchView
// =====================================================
function switchView(viewId, event) {
  if (event) {
    event.preventDefault();
  }
  document.querySelectorAll('.admin-view').forEach(v => v.classList.remove('active'));
  const target = document.getElementById('view-' + viewId);
  if (target) target.classList.add('active');
  document.querySelectorAll('.admin-nav-link, .admin-subnav-link').forEach(l => l.classList.remove('active'));
  if (event && event.currentTarget) event.currentTarget.classList.add('active');

  if (viewId === 'candidates' && typeof fetchAndRenderCandidates === 'function') {
    fetchAndRenderCandidates();
    fetchAnalytics();
  }
  if (viewId === 'recruiter-assignments' && typeof fetchAndRenderRecruiterAssignments === 'function') {
    fetchAndRenderRecruiterAssignments();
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

document.addEventListener('DOMContentLoaded', function() {

  // Chart
  const ctx = document.getElementById('placementsChart');
  if (ctx) {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?php echo $chartLabels ?: '[]'; ?>,
        datasets: [{
          label: 'Placements',
          data: <?php echo $chartValues ?: '[]'; ?>,
          backgroundColor: 'rgba(108, 92, 231, 0.7)',
          borderColor: '#6c5ce7',
          borderWidth: 2,
          borderRadius: 6,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f0f0f0' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // Quick Submit Form
  const submitForm = document.getElementById('quickSubmitForm');
  if (submitForm) {
    submitForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const btn = this.querySelector('[type=submit]');
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
      btn.disabled = true;

      fetch('api/vendor_submissions.php', { method: 'POST', body: new FormData(this) })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            document.getElementById('submitCandidateModal').style.display = 'none';
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1500);
          } else {
            showToast(data.message || 'Error submitting.', 'error');
            btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Candidate';
            btn.disabled = false;
          }
        })
        .catch(() => { showToast('Server error. Please retry.', 'error'); btn.disabled = false; });
    });
  }

  // Profile form
  const profileForm = document.getElementById('vendorProfileForm');
  if (profileForm) {
    profileForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const fd = new FormData(this);

      fetch('api/vendor/profile.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
          showToast(data.message || (data.success ? 'Profile saved!' : 'Error saving.'), data.success ? 'success' : 'error');
          if (data.success) setTimeout(() => location.reload(), 1500);
        })
        .catch(() => showToast('Server error.', 'error'));
    });
  }

  // Settings – Notifications Form Handler
  document.getElementById('vSettingsNotificationsForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    // Include unchecked switches
    const settings = {
      notif_email: formData.has('notif_email') ? '1' : '0',
      notif_inapp: formData.has('notif_inapp') ? '1' : '0',
      notif_new_job: formData.has('notif_new_job') ? '1' : '0',
      notif_candidate_shortlist: formData.has('notif_candidate_shortlist') ? '1' : '0',
      notif_candidate_reject: formData.has('notif_candidate_reject') ? '1' : '0',
      notif_payment_receive: formData.has('notif_payment_receive') ? '1' : '0'
    };

    try {
      const response = await fetch('api/vendor/settings/update_settings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ settings })
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to save notifications configuration.', 'error');
    }
  });

  // Settings – Preferences Form Handler
  document.getElementById('vSettingsPreferencesForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const settings = {
      pref_theme: formData.get('pref_theme'),
      pref_default_view: formData.get('pref_default_view'),
      pref_language: formData.get('pref_language'),
      pref_page_size: formData.get('pref_page_size')
    };

    try {
      const response = await fetch('api/vendor/settings/update_settings.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ settings })
      });
      const res = await response.json();
      if (res.success) {
        showToast(res.message, 'success');
      } else {
        showToast(res.message, 'error');
      }
    } catch (error) {
      showToast('Failed to save preferences.', 'error');
    }
  });

  // Settings – Change Password Handler
  document.getElementById('vSettingsChangePasswordForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const pw = formData.get('new_password');
    const cpw = formData.get('confirm_password');
    if (pw !== cpw) {
      showToast('New passwords do not match.', 'error');
      return;
    }

    try {
      const response = await fetch('api/vendor/settings/change_password.php', {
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

  // Settings – Support Ticket Form Handler
  document.getElementById('vSettingsSupportTicketForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
      const response = await fetch('api/vendor/settings/submit_support.php', {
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
});

// =====================================================
// Settings Helpers
// =====================================================
async function vLoadLoginHistory() {
  const container = document.getElementById('vLoginHistoryTableBody');
  if (!container) return;
  try {
    const response = await fetch('api/vendor/settings/login_history.php');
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

async function vToggle2FA(isChecked) {
  const val = isChecked ? '1' : '0';
  try {
    await fetch('api/vendor/settings/update_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ settings: { 'pref_2fa': val } })
    });
    showToast('Two-Factor Authentication configuration saved.', 'info');
  } catch (e) {
    showToast('Failed to update 2FA configuration.', 'error');
  }
}

// =====================================================
// Notification Bell
// =====================================================
function toggleNotifPanel() {
  document.getElementById('notifDropdown').classList.toggle('open');
}
document.addEventListener('click', function(e) {
  const wrapper = document.getElementById('notifBellWrapper');
  if (wrapper && !wrapper.contains(e.target)) {
    document.getElementById('notifDropdown')?.classList.remove('open');
  }
});
function markNotifRead(id, el) {
  el.classList.remove('unread');
  fetch('api/vendor/notifications.php', {
    method: 'POST',
    body: new FormData(Object.assign(document.createElement('form'), {innerHTML: `<input name="action" value="mark_read"><input name="id" value="${id}">`}))
  });
}

// =====================================================
// Filters: Jobs
// =====================================================
function filterJobStatus(status) {
  document.querySelectorAll('.job-card-wrapper').forEach(card => {
    const matches = !status || card.dataset.status === status;
    card.style.display = matches ? '' : 'none';
  });
  const sel = document.getElementById('jobStatusFilter');
  if (sel) sel.value = status;
}
function filterJobsTable() {
  const q = document.getElementById('jobSearchInput')?.value.toLowerCase() || '';
  document.querySelectorAll('.job-card-wrapper').forEach(card => {
    card.style.display = card.dataset.title.includes(q) ? '' : 'none';
  });
}

// =====================================================
// Filters: Submissions
// =====================================================
function filterSubmissionsTable() {
  const q = (document.getElementById('subSearchInput')?.value || '').toLowerCase();
  const stage = document.getElementById('subStageFilter')?.value || '';
  const date = document.getElementById('subDateFilter')?.value || '';

  document.querySelectorAll('#submissionsTable tbody tr').forEach(row => {
    const matchQ = !q || row.dataset.search?.includes(q);
    const matchS = !stage || row.dataset.stage === stage;
    const matchD = !date || row.dataset.date === date;
    row.style.display = (matchQ && matchS && matchD) ? '' : 'none';
  });
}
function filterStage(stage) {
  const sel = document.getElementById('subStageFilter');
  if (sel) { sel.value = stage; filterSubmissionsTable(); }
}
function resetSubFilters() {
  ['subSearchInput', 'subStageFilter', 'subDateFilter'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });
  filterSubmissionsTable();
}

// =====================================================
// Quick Submit from Job Card
// =====================================================
function openQuickSubmit(jobId, jobTitle) {
  const modal = document.getElementById('submitCandidateModal');
  const sel = document.getElementById('modalJobSelect');
  if (sel) sel.value = jobId;
  if (modal) modal.style.display = 'flex';
}

// =====================================================
// CSV Export
// =====================================================
function exportTableCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  if (!table) { showToast('Navigate to the relevant view first.', 'info'); return; }
  let csv = '';
  table.querySelectorAll('tr').forEach(row => {
    const cells = row.querySelectorAll('th,td');
    const rowData = [];
    cells.forEach(cell => {
      const text = cell.innerText.replace(/"/g, '""').trim();
      rowData.push(`"${text}"`);
    });
    csv += rowData.join(',') + '\n';
  });
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = `rikso_vendor_${filename}_${new Date().toISOString().slice(0,10)}.csv`;
  link.click();
  showToast('CSV exported successfully!', 'success');
}

// =====================================================
// RECRUITER ASSIGNMENTS MODULE
// =====================================================
let recruiterAssignmentsData = [];

function fetchAndRenderRecruiterAssignments() {
  fetch('api/vendor/recruiter_assignments.php')
    .then(res => res.json())
    .then(res => {
      if (res.success) {
        recruiterAssignmentsData = res.data || [];
        filterRecruiterAssignments();
      } else {
        showToast('Failed to load assignments: ' + res.message, 'error');
      }
    })
    .catch(() => {
      showToast('Network error loading recruiter assignments.', 'error');
    });
}

function filterRecruiterAssignments() {
  const searchVal = document.getElementById('rec-asg-search').value.toLowerCase().trim();
  const statusFilter = document.getElementById('rec-asg-status-filter').value;
  const sortBy = document.getElementById('rec-asg-sort').value;

  let filtered = [...recruiterAssignmentsData];

  // 1. Search filter
  if (searchVal) {
    filtered = filtered.filter(a => {
      const jobTitle = (a.job_title || '').toLowerCase();
      const recruiterName = (a.recruiter_name || '').toLowerCase();
      const companyName = (a.company_name || '').toLowerCase();
      const department = (a.job_department || '').toLowerCase();
      const idStr = String(a.assignment_id);

      return jobTitle.includes(searchVal) || 
             recruiterName.includes(searchVal) || 
             companyName.includes(searchVal) || 
             department.includes(searchVal) ||
             idStr.includes(searchVal);
    });
  }

  // 2. Status filter
  if (statusFilter) {
    filtered = filtered.filter(a => a.assignment_status === statusFilter);
  }

  // 3. Sort
  filtered.sort((a, b) => {
    if (sortBy === 'date-desc') {
      return new Date(b.assigned_at) - new Date(a.assigned_at);
    }
    if (sortBy === 'date-asc') {
      return new Date(a.assigned_at) - new Date(b.assigned_at);
    }
    if (sortBy === 'deadline-asc') {
      if (!a.deadline) return 1;
      if (!b.deadline) return -1;
      return new Date(a.deadline) - new Date(b.deadline);
    }
    if (sortBy === 'deadline-desc') {
      if (!a.deadline) return 1;
      if (!b.deadline) return -1;
      return new Date(b.deadline) - new Date(a.deadline);
    }
    return 0;
  });

  renderRecruiterAssignmentsTable(filtered);
}

function renderRecruiterAssignmentsTable(data) {
  const tbody = document.getElementById('rec-assignments-table-body');
  if (!tbody) return;
  tbody.innerHTML = '';

  if (data.length === 0) {
    tbody.innerHTML = `<tr><td colspan="11" class="text-center py-4 text-muted">No assignments found matching the criteria.</td></tr>`;
    return;
  }

  data.forEach(a => {
    const statusBadges = {
      'Open': 'bg-primary-subtle text-primary',
      'In Progress': 'bg-warning-subtle text-warning',
      'Closed': 'bg-light text-secondary'
    };
    const statusBadge = `<span class="badge ${statusBadges[a.assignment_status] || 'bg-light text-secondary'}" style="font-size:0.75rem;">${a.assignment_status}</span>`;
    
    const maxCand = a.candidate_limit || 10;
    const submitted = a.submissions_count || 0;
    const dateFormatted = a.assigned_at ? new Date(a.assigned_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : 'N/A';
    const deadlineFormatted = a.deadline ? new Date(a.deadline).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : 'No Deadline';

    // Highlight critical deadlines
    let deadlineHtml = deadlineFormatted;
    if (a.deadline && a.assignment_status !== 'Closed') {
      const diff = new Date(a.deadline) - new Date();
      const days = Math.ceil(diff / (1000 * 60 * 60 * 24));
      if (days >= 0 && days <= 2) {
        deadlineHtml = `<span class="text-danger fw-bold"><i class="bi bi-clock-history me-1"></i>${deadlineFormatted} (Due soon)</span>`;
      }
    }

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="fw-bold">#${a.assignment_id}</td>
      <td>
        <div class="d-flex flex-column">
          <span class="fw-semibold text-dark">${escapeHtml(a.recruiter_name || 'N/A')}</span>
          <small class="text-muted" style="font-size:0.75rem;">${escapeHtml(a.recruiter_email || '')}</small>
        </div>
      </td>
      <td>${escapeHtml(a.company_name)}</td>
      <td class="fw-bold">${escapeHtml(a.job_title)}</td>
      <td>${escapeHtml(a.job_department || 'N/A')}</td>
      <td>${dateFormatted}</td>
      <td>${deadlineHtml}</td>
      <td><span class="badge bg-secondary" style="font-size:0.75rem;">${maxCand}</span></td>
      <td><span class="badge bg-success" style="font-size:0.75rem;">${submitted}</span></td>
      <td>${statusBadge}</td>
      <td class="text-end">
        <div class="dropdown">
          <button class="btn btn-light btn-sm rounded-circle p-1" type="button" data-bs-toggle="dropdown" style="width:28px; height:28px; line-height:1;"><i class="bi bi-three-dots-vertical"></i></button>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size:0.85rem; border-radius:0.5rem;">
            <li><a class="dropdown-item" href="#" onclick="viewRecruiterAssignmentDetails(${a.assignment_id}); return false;"><i class="bi bi-eye me-2"></i>View Assignment</a></li>
            <li><a class="dropdown-item" href="#" onclick="openVendorSubmitExistingModal(${a.job_id}, '${escapeHtml(a.job_title)}'); return false;"><i class="bi bi-send-fill me-2"></i>Submit Candidate</a></li>
          </ul>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function viewRecruiterAssignmentDetails(id) {
  fetch(`api/vendor/recruiter_assignments.php?id=${id}`)
    .then(res => res.json())
    .then(res => {
      if (res.success) {
        const a = res.data;
        document.getElementById('det-recruiter-name').textContent = a.recruiter_name || 'N/A';
        document.getElementById('det-recruiter-spec').textContent = a.recruiter_specialization || 'General Recruiter';
        document.getElementById('det-recruiter-email').textContent = a.recruiter_email || 'N/A';
        document.getElementById('det-recruiter-phone').textContent = a.recruiter_phone || 'N/A';
        
        document.getElementById('det-assigned-date').textContent = a.assigned_at ? new Date(a.assigned_at).toLocaleDateString('en-GB') : 'N/A';
        document.getElementById('det-assignment-deadline').textContent = a.deadline ? new Date(a.deadline).toLocaleDateString('en-GB') : 'No Deadline';
        document.getElementById('det-candidate-limit').textContent = a.candidate_limit || 10;
        document.getElementById('det-submitted-count').textContent = a.submissions_count || 0;
        
        const limit = a.candidate_limit || 10;
        const sub = a.submissions_count || 0;
        document.getElementById('det-remaining-slots').textContent = Math.max(0, limit - sub);

        const statusBadges = {
          'Open': 'bg-primary-subtle text-primary',
          'In Progress': 'bg-warning-subtle text-warning',
          'Closed': 'bg-light text-secondary'
        };
        const statusBadge = `<span class="badge ${statusBadges[a.assignment_status] || 'bg-light text-secondary'}" style="font-size:0.75rem;">${a.assignment_status}</span>`;
        document.getElementById('det-assignment-status-badge').innerHTML = statusBadge;

        document.getElementById('det-job-title').textContent = a.job_title || 'N/A';
        document.getElementById('det-job-company').textContent = a.company_name || 'N/A';
        
        let expText = 'N/A';
        if (a.min_experience !== null && a.max_experience !== null) {
          expText = `${a.min_experience} - ${a.max_experience} Years`;
        } else if (a.min_experience !== null) {
          expText = `Min ${a.min_experience} Years`;
        }
        document.getElementById('det-job-experience').textContent = expText;
        document.getElementById('det-job-locations').textContent = a.job_locations || 'N/A';
        
        let salaryText = 'N/A';
        if (a.min_salary !== null && a.max_salary !== null) {
          salaryText = `₹${parseFloat(a.min_salary).toLocaleString('en-IN')} - ₹${parseFloat(a.max_salary).toLocaleString('en-IN')}`;
        }
        document.getElementById('det-job-salary').textContent = salaryText;

        const skillsContainer = document.getElementById('det-job-skills-container');
        skillsContainer.innerHTML = '';
        if (a.job_skills) {
          a.job_skills.split(',').forEach(s => {
            skillsContainer.innerHTML += `<span class="badge bg-light text-dark border small" style="font-size:0.75rem;">${escapeHtml(s.trim())}</span>`;
          });
        } else {
          skillsContainer.innerHTML = '-';
        }

        document.getElementById('det-assignment-notes').textContent = a.assignment_notes || 'No notes provided by recruiter.';

        // Configure submission button inside modal
        const submitBtn = document.getElementById('det-btn-submit-cand');
        submitBtn.onclick = function() {
          bootstrap.Modal.getInstance(document.getElementById('recruiterAssignmentDetailsModal')).hide();
          openVendorSubmitExistingModal(a.job_id, a.job_title);
        };

        new bootstrap.Modal(document.getElementById('recruiterAssignmentDetailsModal')).show();
      } else {
        showToast('Failed to load assignment details: ' + res.message, 'error');
      }
    })
    .catch(() => {
      showToast('Network error fetching assignment details.', 'error');
    });
}


// =====================================================
// Toast Notification
// =====================================================
function showToast(message, type = 'success') {
  let container = document.getElementById('vendorToastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'vendorToastContainer';
    container.style.cssText = 'position:fixed;top:1rem;right:1rem;z-index:99999;display:flex;flex-direction:column;gap:0.5rem;';
    document.body.appendChild(container);
  }
  const colors = { success: '#00b894', error: '#d63031', info: '#0984e3' };
  const icons  = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
  const toast = document.createElement('div');
  toast.style.cssText = `background:#fff;border-left:4px solid ${colors[type]||colors.info};border-radius:0.5rem;padding:0.75rem 1rem;box-shadow:0 4px 20px rgba(0,0,0,0.15);display:flex;align-items:center;gap:0.75rem;min-width:280px;font-size:0.85rem;opacity:0;transition:opacity 0.3s;`;
  toast.innerHTML = `<i class="bi ${icons[type]||icons.info}" style="color:${colors[type]||colors.info}; font-size:1.1rem;"></i><span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => toast.style.opacity = '1', 10);
  setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 3500);
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
</script>

</body>
</html>
