<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Prevent browser caching of this dynamic page
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Include shared database connection
require_once 'includes/db.php';
require_once 'models/Company.php';
require_once 'repositories/CompanyRepository.php';
require_once 'repositories/VmsRepository.php';
require_once 'models/Consultancy.php';
require_once 'repositories/ConsultancyRepository.php';

// Load settings from config
$settingsFile = __DIR__ . '/includes/settings.json';
$sysSettings = [];
if (file_exists($settingsFile)) {
    $sysSettings = json_decode(file_get_contents($settingsFile), true) ?? [];
}

$pageTitle = 'Superadmin Dashboard';
$activeView = $_GET['view'] ?? 'overview';
$selectedTable = $_GET['table'] ?? '';

// Initialize default values for dashboard metrics
$stats = [
    'total_users' => 0,
    'total_candidates' => 0,
    'total_recruiters' => 0,
    'total_companies' => 0,
    'total_consultancies' => 0,
    'total_vendors' => 0,
    'active_jobs' => 0,
    'total_applications' => 0,
    'total_interviews' => 0,
    'total_placements' => 0,
    'active_ats_clients' => 0,
    'active_vms_clients' => 0,
    'talent_cloud_subscribers' => 0,
    'revenue_generated' => 0.00,
    'pending_payments' => 0.00,
    'trial_users' => 0,
    'conversion_rate' => 0.0
];

$managers = [];
$recruiters = [];
$companiesList = [];

// VMS Data variables
$vmsStats = [
    'total_vendors' => 0,
    'approved_vendors' => 0,
    'active_vendors' => 0,
    'jobs_assigned' => 0,
    'submissions' => 0,
    'interviews_generated' => 0,
    'offers_generated' => 0,
    'placements_made' => 0
];
$vmsPerformance = [];
$vmsVendors = [];
$vmsMappings = [];
$vmsAssignments = [];
$vmsSubmissions = [];
$vmsPayments = [];
$vmsJobs = [];
$vmsConsultancies = [];
$vmsApprovedVendors = [];
$vmsCandidates = [];

// Consultancy Data variables
$consultancyStats = [
    'total_consultancies' => 0,
    'active_consultancies' => 0,
    'total_recruiters' => 0,
    'total_clients' => 0,
    'total_jobs' => 0,
    'total_candidates' => 0,
    'total_placements' => 0,
    'revenue_generated' => 0.00
];
$consultancyTrends = [
    'recruiters' => [],
    'jobs' => [],
    'submissions' => [],
    'placements' => [],
    'revenue' => []
];
$consultanciesList = [];

// Company Module variables
$companyStats = [
    'total_companies' => 0,
    'active_companies' => 0,
    'total_jobs' => 0,
    'active_jobs' => 0,
    'total_submissions' => 0,
    'placements_made' => 0,
    'revenue_generated' => 0.00,
    'total_allocated_credits' => 0
];
$companyTrends = [
    'signups' => [],
    'jobs' => [],
    'submissions' => [],
    'placements' => [],
    'revenue' => []
];

if ($conn) {
    try {
        $sql = "SELECT
            (SELECT COUNT(*) FROM `users`) AS total_users,
            (SELECT COUNT(*) FROM `users` WHERE `role` = 'candidate') AS total_candidates,
            (SELECT COUNT(*) FROM `users` WHERE `role` = 'recruiter') AS total_recruiters,
            (SELECT COUNT(*) FROM `users` WHERE `role` = 'employer') AS total_companies,
            (SELECT COUNT(*) FROM `consultancies`) AS total_consultancies,
            (SELECT COUNT(*) FROM `users` WHERE `role` = 'vendor') AS total_vendors,
            (SELECT COUNT(*) FROM `jobs` WHERE `status` = 'active') AS active_jobs,
            (SELECT COUNT(*) FROM `job_applications`) AS total_applications,
            (SELECT COUNT(*) FROM `interviews`) AS total_interviews,
            (SELECT COUNT(*) FROM `offers` WHERE `status` = 'accepted') AS total_placements,
            (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'ats') AS active_ats_clients,
            (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'vms') AS active_vms_clients,
            (SELECT COUNT(DISTINCT company_id) FROM `subscriptions` s JOIN `subscription_plans` p ON s.plan_id = p.id WHERE s.status = 'active' AND p.product_type = 'talent_cloud') AS talent_cloud_subscribers,
            (SELECT COALESCE(SUM(`amount`), 0.00) FROM `payments` WHERE `status` = 'completed') AS revenue_generated,
            (SELECT COALESCE(SUM(`total_amount`), 0.00) FROM `invoices` WHERE `status` = 'unpaid') AS pending_payments,
            (SELECT COUNT(*) FROM `subscriptions` WHERE `status` = 'trial') AS trial_users,
            (SELECT (COUNT(CASE WHEN o.status = 'accepted' THEN 1 END) / NULLIF(COUNT(a.id), 0)) * 100 FROM `job_applications` a LEFT JOIN `offers` o ON a.id = o.application_id) AS conversion_rate";
        $stmt = $conn->query($sql);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($res) {
            foreach ($stats as $key => $val) {
                if (isset($res[$key])) {
                    $stats[$key] = $res[$key];
                }
            }
        }

        // Fetch managers (admins and special roles)
        $stmtM = $conn->query("SELECT id, full_name FROM users WHERE role IN ('admin', 'super_admin', 'sales_admin', 'finance_admin', 'delivery_admin') ORDER BY full_name ASC");
        $managers = $stmtM->fetchAll();

        // Fetch recruiters
        $stmtR = $conn->query("SELECT id, full_name FROM users WHERE role = 'recruiter' ORDER BY full_name ASC");
        $recruiters = $stmtR->fetchAll();

        // Fetch companies list, stats and trends
        $companyRepo = new CompanyRepository($conn);
        $companiesList = $companyRepo->getAll();
        $compDbStats = $companyRepo->getDashboardStats();
        if ($compDbStats) {
            $companyStats = array_merge($companyStats, $compDbStats);
        }
        $compTrends = $companyRepo->getAnalyticsTrends();
        if ($compTrends) {
            $companyTrends = array_merge($companyTrends, $compTrends);
        }

        // Instantiate VMS Repository
        $vmsRepo = new VmsRepository($conn);
        $dbStats = $vmsRepo->getDashboardStats();
        if ($dbStats) {
            $vmsStats = array_merge($vmsStats, $dbStats);
        }
        $vmsPerformance = $vmsRepo->getVendorPerformance();
        $vmsVendors = $vmsRepo->getVendorsList();
        $vmsMappings = $vmsRepo->getClientMappings();
        $vmsAssignments = $vmsRepo->getJobAssignments();
        $vmsSubmissions = $vmsRepo->getSubmissions();
        $vmsPayments = $vmsRepo->getPayments();

        // Fetch VMS setup data
        $stmtJ = $conn->query("SELECT id, job_title, company_name FROM jobs WHERE status = 'active' ORDER BY job_title ASC");
        $vmsJobs = $stmtJ->fetchAll();

        $stmtCns = $conn->query("SELECT id, name FROM consultancies ORDER BY name ASC");
        $vmsConsultancies = $stmtCns->fetchAll();

        $stmtVnd = $conn->query("SELECT id, agency_name FROM vendors WHERE status = 'Approved' ORDER BY agency_name ASC");
        $vmsApprovedVendors = $stmtVnd->fetchAll();

        $stmtCand = $conn->query("SELECT c.id, u.full_name FROM candidates c JOIN users u ON c.user_id = u.id ORDER BY u.full_name ASC");
        $vmsCandidates = $stmtCand->fetchAll();

        // Instantiate Consultancy Repository
        $consRepo = new ConsultancyRepository($conn);
        $consultanciesList = $consRepo->getAll();
        $cStats = $consRepo->getDashboardStats();
        if ($cStats) {
            $consultancyStats = array_merge($consultancyStats, $cStats);
        }
        $cTrends = $consRepo->getAnalyticsTrends();
        if ($cTrends) {
            $consultancyTrends = array_merge($consultancyTrends, $cTrends);
        }

    } catch (\Exception $e) {
        error_log("Dashboard Stats Query Failure: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Super Admin Dashboard - Rikso</title>
  
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Bootstrap CSS (Grid & Utils only) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Admin CSS -->
  <link href="assets/css/admin.css" rel="stylesheet">
  
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Custom styles for Phase 2 elements -->
  <style>
    .quick-actions-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .quick-action-btn {
      background: #ffffff;
      border: 1px solid var(--admin-border);
      border-radius: 0.85rem;
      padding: 1.25rem 1rem;
      text-align: center;
      color: var(--admin-text);
      text-decoration: none;
      transition: all 0.2s ease;
      box-shadow: 0 4px 15px rgba(0,0,0,0.02);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      cursor: pointer;
    }
    .quick-action-btn:hover {
      background: var(--admin-primary);
      color: #ffffff !important;
      transform: translateY(-3px);
      box-shadow: 0 6px 20px rgba(108, 92, 231, 0.15);
    }
    .quick-action-btn i {
      font-size: 1.5rem;
      color: var(--admin-primary);
    }
    .quick-action-btn:hover i {
      color: #ffffff;
    }

    .activity-feed {
      list-style: none;
      padding: 0;
      margin: 0;
      position: relative;
    }
    .activity-feed::before {
      content: '';
      position: absolute;
      left: 20px;
      top: 5px;
      bottom: 5px;
      width: 2px;
      background: var(--admin-border);
    }
    .activity-item {
      position: relative;
      padding-left: 50px;
      margin-bottom: 1.5rem;
    }
    .activity-item:last-child {
      margin-bottom: 0;
    }
    .activity-icon {
      position: absolute;
      left: 8px;
      top: 0;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
      color: var(--admin-muted);
      border: 2px solid #ffffff;
      z-index: 1;
    }
    .activity-icon.bg-success-light { background: #d4edda; color: #28a745; }
    .activity-icon.bg-info-light { background: #d1ecf1; color: #17a2b8; }
    .activity-icon.bg-warning-light { background: #fff3cd; color: #ffc107; }
    .activity-icon.bg-danger-light { background: #f8d7da; color: #dc3545; }
    .activity-icon.bg-purple-light { background: #e8e6fb; color: #6c5ce7; }
    
    .activity-details {
      font-size: 0.85rem;
      color: var(--admin-text);
    }
    .activity-time {
      font-size: 0.75rem;
      color: var(--admin-muted);
      margin-top: 0.25rem;
    }

    .sortable-header {
      cursor: pointer;
      user-select: none;
      position: relative;
    }
    .sortable-header:hover {
      color: var(--admin-primary) !important;
    }
    .sortable-header i {
      font-size: 0.75rem;
      margin-left: 0.25rem;
    }

    .revenue-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 1rem;
    }
    @media (max-width: 576px) {
      .revenue-grid {
        grid-template-columns: 1fr;
      }
    }

    .revenue-item {
      background: #f8f9fa;
      padding: 1.25rem;
      border-radius: 0.5rem;
      border: 1px solid var(--admin-border);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .revenue-item-title {
      font-size: 0.8rem;
      color: var(--admin-muted);
      margin-bottom: 0.5rem;
      font-weight: 500;
    }
    .revenue-item-value {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--admin-text);
    }
    .revenue-item-trend {
      font-size: 0.75rem;
      margin-top: 0.5rem;
    }

    .table-controls {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1.25rem;
    }
    .table-filters {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      align-items: center;
    }
    .table-pagination-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 1.25rem;
      flex-wrap: wrap;
      gap: 1rem;
    }
    .pagination-btns {
      display: flex;
      gap: 0.25rem;
    }
    .pagination-btn {
      padding: 0.35rem 0.75rem;
      font-size: 0.8rem;
      background: #ffffff;
      border: 1px solid var(--admin-border);
      border-radius: 0.25rem;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .pagination-btn:hover:not(:disabled) {
      background: var(--admin-primary);
      color: #ffffff;
      border-color: var(--admin-primary);
    }
    .pagination-btn.active {
      background: var(--admin-primary);
      color: #ffffff;
      border-color: var(--admin-primary);
      font-weight: 600;
    }
    .pagination-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    /* Premium Toast Notification */
    .rikso-toast-container {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 9999;
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    .rikso-toast {
      background: #2d3436;
      color: #ffffff;
      padding: 0.85rem 1.25rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      font-size: 0.85rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      min-width: 280px;
      transform: translateY(100px);
      opacity: 0;
      transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
    }
    .rikso-toast.show {
      transform: translateY(0);
      opacity: 1;
    }
    .rikso-toast-success { border-left: 4px solid var(--admin-primary); }
    .rikso-toast-info { border-left: 4px solid #00cec9; }

    /* Premium Form Styling */
    .form-label-premium {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--admin-text) !important;
      display: flex;
      align-items: center;
      margin-bottom: 0.5rem;
    }
    
    .border-dashed {
      border-style: dashed !important;
      border-width: 1px !important;
      border-color: #0984e3 !important;
      background: rgba(9, 132, 227, 0.02) !important;
    }
    .border-dashed:hover {
      background: rgba(9, 132, 227, 0.06) !important;
    }
    
    /* Upload Logo Zone */
    .logo-upload-zone {
      border: 1px dashed var(--admin-border);
      border-radius: 0.5rem;
      padding: 1.5rem;
      text-align: center;
      background: #f8f9fa;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 1rem;
      transition: all 0.2s ease;
    }
    .logo-upload-zone:hover {
      border-color: var(--admin-primary);
      background: #f1f3f9;
    }
    .logo-upload-placeholder-box {
      width: 100%;
      max-width: 320px;
      height: 80px;
      background: #dcdde1;
      border-radius: 0.25rem;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #ccc;
    }
    .logo-placeholder-dimensions {
      color: #7f8c8d;
      font-size: 0.85rem;
      font-weight: bold;
    }
    .logo-upload-btn {
      color: #0984e3 !important;
      border-color: #0984e3 !important;
      font-weight: 600 !important;
      background: #ffffff !important;
    }
    .logo-upload-btn:hover {
      background: #0984e3 !important;
      color: #ffffff !important;
    }

    /* WYSIWYG overrides */
    .wysiwyg-editor {
      background: #ffffff;
      outline: none;
      font-family: 'Nunito', 'Inter', sans-serif;
      font-size: 0.95rem;
      line-height: 1.5;
    }
    .wysiwyg-editor[data-placeholder]:empty:before {
      content: attr(data-placeholder);
      color: var(--admin-muted);
      opacity: 0.7;
    }
    .highlight-button {
      font-weight: 700;
      background: yellow;
      padding: 0 4px;
      border-radius: 2px;
      color: #000;
    }

    /* VMS Layout Custom Styling */
    .vms-tabs {
      display: flex;
      flex-wrap: wrap;
      background: #ffffff;
      border: 1px solid var(--admin-border);
      border-radius: 0.5rem;
      margin-bottom: 1.5rem;
      padding: 0.35rem;
      gap: 0.25rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.01);
    }
    .vms-tab-btn {
      padding: 0.6rem 1.15rem;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--admin-muted);
      background: transparent;
      border: none;
      border-radius: 0.375rem;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .vms-tab-btn:hover {
      color: var(--admin-primary);
      background: rgba(108, 92, 231, 0.03);
    }
    .vms-tab-btn.active {
      color: #ffffff;
      background: var(--admin-primary);
      box-shadow: 0 4px 12px rgba(108, 92, 231, 0.15);
    }
    
    .vms-view {
      display: none;
    }
    .vms-view.active {
      display: block;
    }

    /* Consultancy Layout Styling */
    .cons-tabs {
      display: flex;
      flex-wrap: wrap;
      background: #ffffff;
      border: 1px solid var(--admin-border);
      border-radius: 0.5rem;
      margin-bottom: 1.5rem;
      padding: 0.35rem;
      gap: 0.25rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.01);
    }
    .cons-tab-btn {
      padding: 0.6rem 1.15rem;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--admin-muted);
      background: transparent;
      border: none;
      border-radius: 0.375rem;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .cons-tab-btn:hover {
      color: var(--admin-primary);
      background: rgba(108, 92, 231, 0.03);
    }
    .cons-tab-btn.active {
      color: #ffffff;
      background: var(--admin-primary);
      box-shadow: 0 4px 12px rgba(108, 92, 231, 0.15);
    }
    .cons-view {
      display: none;
    }
    .cons-view.active {
      display: block;
    }

    /* Company Layout Styling */
    .comp-tabs {
      display: flex;
      flex-wrap: wrap;
      background: #ffffff;
      border: 1px solid var(--admin-border);
      border-radius: 0.5rem;
      margin-bottom: 1.5rem;
      padding: 0.35rem;
      gap: 0.25rem;
      box-shadow: 0 4px 15px rgba(0,0,0,0.01);
    }
    .comp-tab-btn {
      padding: 0.6rem 1.15rem;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--admin-muted);
      background: transparent;
      border: none;
      border-radius: 0.375rem;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .comp-tab-btn:hover {
      color: var(--admin-primary);
      background: rgba(108, 92, 231, 0.03);
    }
    .comp-tab-btn.active {
      color: #ffffff;
      background: var(--admin-primary);
      box-shadow: 0 4px 12px rgba(108, 92, 231, 0.15);
    }
    .comp-view {
      display: none;
    }
    .comp-view.active {
      display: block;
    }

    .rating-badge {
      background: #f1c40f;
      color: #000;
      padding: 0.2rem 0.4rem;
      border-radius: 0.25rem;
      font-size: 0.75rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
    }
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
      <div class="admin-profile-menu">
        <div class="avatar-placeholder"><i class="bi bi-person-fill"></i></div>
        <div class="admin-profile-info">
          <span class="admin-profile-name">Super Admin</span>
          <span class="admin-profile-role">Admin</span>
        </div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1" style="font-size: 0.8rem; border-radius: 50rem; padding: 0.4rem 1rem; font-weight: 500;">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>

  <!-- Sidebar -->
  <div class="admin-sidebar">
    <div class="admin-sidebar-user">
      <div class="avatar"><i class="bi bi-person-fill"></i></div>
      <h6 class="mb-0 fw-bold">Super Admin</h6>
    </div>

    <div class="admin-nav-label">Navigation</div>
    <ul class="admin-nav">
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('overview')"><i class="bi bi-house-door"></i> Dashboard</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('companies')"><i class="bi bi-building"></i> Companies</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('vendors')"><i class="bi bi-shop"></i> Vendors</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('consultancies')"><i class="bi bi-briefcase-fill"></i> Consultancies</a>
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
          <li><a href="#" class="admin-subnav-link" onclick="switchView('offer-released')">Offer Released</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-placements')">Placements</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-analytics')">Hiring Analytics</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('apps-reports')">Application Reports</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('recruiters')"><i class="bi bi-people"></i> Recruiters</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('managers')"><i class="bi bi-person-badge"></i> Managers</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('candidates')"><i class="bi bi-person-workspace"></i> Candidates</a>
      </li>

      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-people-fill"></i> Users</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-nav-link" onclick="switchView('users-list')">Manage Users</a></li>
          <li><a href="#" class="admin-subnav-link ps-3" onclick="switchView('users-list')">View All Users</a></li>
          <li><a href="#" class="admin-subnav-link ps-3" onclick="switchView('users-add')">Add New User</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-sliders"></i> Settings</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-subnav-link" onclick="switchView('system-settings')">System Settings</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('website-settings')">Website Settings</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('profile')"><i class="bi bi-person-circle"></i> Manage Profile</a>
      </li>
      <li class="admin-nav-item border-top mt-2 pt-2">
        <a href="logout.php" class="admin-nav-link text-danger"><i class="bi bi-box-arrow-right text-danger"></i> Logout</a>
      </li>
    </ul>
  </div>

  <!-- Main Content -->
  <div class="admin-main">

    <!-- OVERVIEW VIEW (Super Admin Dashboard) -->
    <div id="view-overview" class="admin-view active">
      <div class="admin-page-header">
        <h2 style="color:var(--admin-primary);"><i class="bi bi-speedometer2"></i> Super Admin Dashboard Overview</h2>
      </div>

      <!-- Quick Actions and Revenue Summary Row -->
      <div class="row g-4 mb-4">
        <!-- Quick Actions -->
        <div class="col-lg-6 col-12">
          <div class="admin-card h-100">
            <h5 class="admin-card-title mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Quick Actions</h5>
            <div class="quick-actions-grid">
              <div class="quick-action-btn" onclick="handleQuickAction('add-company')">
                <i class="bi bi-building-fill-add"></i>
                <span style="font-size: 0.8rem; font-weight: 600;">Add Company</span>
              </div>
              <div class="quick-action-btn" onclick="handleQuickAction('add-recruiter')">
                <i class="bi bi-person-plus-fill"></i>
                <span style="font-size: 0.8rem; font-weight: 600;">Add Recruiter</span>
              </div>
              <div class="quick-action-btn" onclick="handleQuickAction('create-subscription')">
                <i class="bi bi-wallet2"></i>
                <span style="font-size: 0.8rem; font-weight: 600;">Create Subscription</span>
              </div>
              <div class="quick-action-btn" onclick="handleQuickAction('generate-invoice')">
                <i class="bi bi-receipt"></i>
                <span style="font-size: 0.8rem; font-weight: 600;">Generate Invoice</span>
              </div>
              <div class="quick-action-btn" onclick="handleQuickAction('view-reports')">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                <span style="font-size: 0.8rem; font-weight: 600;">View Reports</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Revenue Summary -->
        <div class="col-lg-6 col-12">
          <div class="admin-card h-100">
            <h5 class="admin-card-title mb-3"><i class="bi bi-cash-coin text-success me-2"></i>Revenue Summary</h5>
            <div class="revenue-grid">
              <div class="revenue-item">
                <span class="revenue-item-title">Today's Revenue</span>
                <span class="revenue-item-value">$1,240</span>
                <span class="revenue-item-trend text-success"><i class="bi bi-arrow-up-right"></i> +12% vs yesterday</span>
              </div>
              <div class="revenue-item">
                <span class="revenue-item-title">Monthly Revenue</span>
                <span class="revenue-item-value">$34,890</span>
                <span class="revenue-item-trend text-success"><i class="bi bi-arrow-up-right"></i> +8.4% vs last month</span>
              </div>
              <div class="revenue-item">
                <span class="revenue-item-title">Total Revenue</span>
                <span class="revenue-item-value">$<?php echo number_format($stats['revenue_generated'], 2); ?></span>
                <span class="revenue-item-trend text-success"><i class="bi bi-graph-up"></i> Live calculation</span>
              </div>
              <div class="revenue-item">
                <span class="revenue-item-title">Pending Payments</span>
                <span class="revenue-item-value">$<?php echo number_format($stats['pending_payments'], 2); ?></span>
                <span class="revenue-item-trend text-danger"><i class="bi bi-exclamation-triangle"></i> Requires collection</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- System Statistics Title -->
      <div class="d-flex align-items-center mb-3">
        <h5 class="mb-0 fw-bold" style="color:var(--admin-text);"><i class="bi bi-sliders2-vertical me-2"></i>System KPI Metrics</h5>
        <hr class="flex-grow-1 ms-3 my-0" style="opacity: 0.1;">
      </div>

      <!-- KPI Statistics Grid -->
      <div class="row g-3 mb-4">
        <!-- Card 1: Total Registered Users -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-blue">
            <h5 class="stat-card-title">Total Registered Users</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_users']); ?></div>
            <p class="stat-card-subtitle">+ 124 this week</p>
            <div class="stat-card-icon icon-blue"><i class="bi bi-people-fill"></i></div>
          </div>
        </div>
        <!-- Card 2: Total Candidates -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-teal">
            <h5 class="stat-card-title">Total Candidates</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_candidates']); ?></div>
            <p class="stat-card-subtitle">+ 89 active applicants</p>
            <div class="stat-card-icon icon-teal"><i class="bi bi-person-badge-fill"></i></div>
          </div>
        </div>
        <!-- Card 3: Total Recruiters -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-orange">
            <h5 class="stat-card-title">Total Recruiters</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_recruiters']); ?></div>
            <p class="stat-card-subtitle" style="color:#00b894;">+ 312 active</p>
            <div class="stat-card-icon icon-orange"><i class="bi bi-person-workspace"></i></div>
          </div>
        </div>
        <!-- Card 4: Total Companies -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-blue">
            <h5 class="stat-card-title">Total Companies</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_companies']); ?></div>
            <p class="stat-card-subtitle">+ 5 onboarding today</p>
            <div class="stat-card-icon icon-blue"><i class="bi bi-building-fill"></i></div>
          </div>
        </div>
        <!-- Card 5: Total Consultancies -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-purple">
            <h5 class="stat-card-title">Total Consultancies</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_consultancies']); ?></div>
            <p class="stat-card-subtitle">+ 2 new partners</p>
            <div class="stat-card-icon icon-purple"><i class="bi bi-briefcase-fill"></i></div>
          </div>
        </div>
        <!-- Card 6: Total Vendors -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-green">
            <h5 class="stat-card-title">Total Vendors</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_vendors']); ?></div>
            <p class="stat-card-subtitle" style="color:#00b894;">+ 24 active agencies</p>
            <div class="stat-card-icon icon-green"><i class="bi bi-shop"></i></div>
          </div>
        </div>
        <!-- Card 7: Active Jobs -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-teal">
            <h5 class="stat-card-title">Active Jobs</h5>
            <div class="stat-card-value"><?php echo number_format($stats['active_jobs']); ?></div>
            <p class="stat-card-subtitle">+ 57 new postings</p>
            <div class="stat-card-icon icon-teal"><i class="bi bi-check-circle-fill"></i></div>
          </div>
        </div>
        <!-- Card 8: Total Applications -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-blue">
            <h5 class="stat-card-title">Total Applications</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_applications']); ?></div>
            <p class="stat-card-subtitle">+ 34 received today</p>
            <div class="stat-card-icon icon-blue"><i class="bi bi-file-earmark-text-fill"></i></div>
          </div>
        </div>
        <!-- Card 9: Total Interviews -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-purple">
            <h5 class="stat-card-title">Total Interviews</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_interviews']); ?></div>
            <p class="stat-card-subtitle">+ 12 scheduled today</p>
            <div class="stat-card-icon icon-purple"><i class="bi bi-calendar2-check-fill"></i></div>
          </div>
        </div>
        <!-- Card 10: Total Placements -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-green">
            <h5 class="stat-card-title">Total Placements</h5>
            <div class="stat-card-value"><?php echo number_format($stats['total_placements']); ?></div>
            <p class="stat-card-subtitle">+ 8 successful closures</p>
            <div class="stat-card-icon icon-green"><i class="bi bi-award-fill"></i></div>
          </div>
        </div>
        <!-- Card 11: Active ATS Clients -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-blue">
            <h5 class="stat-card-title">Active ATS Clients</h5>
            <div class="stat-card-value"><?php echo number_format($stats['active_ats_clients']); ?></div>
            <p class="stat-card-subtitle">+ 4 subscription renewals</p>
            <div class="stat-card-icon icon-blue"><i class="bi bi-cpu-fill"></i></div>
          </div>
        </div>
        <!-- Card 12: Active VMS Clients -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-teal">
            <h5 class="stat-card-title">Active VMS Clients</h5>
            <div class="stat-card-value"><?php echo number_format($stats['active_vms_clients']); ?></div>
            <p class="stat-card-subtitle">+ 2 onboarded this month</p>
            <div class="stat-card-icon icon-teal"><i class="bi bi-diagram-3-fill"></i></div>
          </div>
        </div>
        <!-- Card 13: Talent Cloud Subscribers -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-purple">
            <h5 class="stat-card-title">Talent Cloud Subscribers</h5>
            <div class="stat-card-value"><?php echo number_format($stats['talent_cloud_subscribers']); ?></div>
            <p class="stat-card-subtitle">+ 15 premium members</p>
            <div class="stat-card-icon icon-purple"><i class="bi bi-cloud-check-fill"></i></div>
          </div>
        </div>
        <!-- Card 14: Total Revenue -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-green">
            <h5 class="stat-card-title">Total Revenue</h5>
            <div class="stat-card-value">$<?php echo number_format($stats['revenue_generated'], 2); ?></div>
            <p class="stat-card-subtitle" style="color:#00b894;">+ 15.2% YoY growth</p>
            <div class="stat-card-icon icon-green"><i class="bi bi-currency-dollar"></i></div>
          </div>
        </div>
        <!-- Card 15: Pending Payments -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-red">
            <h5 class="stat-card-title">Pending Payments</h5>
            <div class="stat-card-value">$<?php echo number_format($stats['pending_payments'], 2); ?></div>
            <p class="stat-card-subtitle danger">Requires review</p>
            <div class="stat-card-icon icon-red"><i class="bi bi-hourglass-split"></i></div>
          </div>
        </div>
        <!-- Card 16: Trial Users -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-yellow">
            <h5 class="stat-card-title">Trial Users</h5>
            <div class="stat-card-value"><?php echo number_format($stats['trial_users']); ?></div>
            <p class="stat-card-subtitle">+ 28 demo requests</p>
            <div class="stat-card-icon icon-yellow"><i class="bi bi-play-circle-fill"></i></div>
          </div>
        </div>
        <!-- Card 17: Conversion Rate -->
        <div class="col-xl-3 col-lg-4 col-sm-6">
          <div class="stat-card border-teal">
            <h5 class="stat-card-title">Conversion Rate</h5>
            <div class="stat-card-value"><?php echo number_format($stats['conversion_rate'], 1); ?>%</div>
            <p class="stat-card-subtitle">+ 0.8% increase</p>
            <div class="stat-card-icon icon-teal"><i class="bi bi-graph-up-arrow"></i></div>
          </div>
        </div>
      </div>

      <!-- Charts Section (Daily Signups, Monthly Revenue, Hiring Trends, Candidate Application Trends) -->
      <div class="row g-4 mb-4">
        <!-- Daily Signups -->
        <div class="col-lg-6 col-12">
          <div class="admin-card">
            <h5 class="admin-card-title"><i class="bi bi-person-plus-fill me-2" style="color:#6c5ce7;"></i>Daily Signups</h5>
            <div style="height: 250px; position: relative;">
              <canvas id="chartDailySignups"></canvas>
            </div>
          </div>
        </div>
        <!-- Monthly Revenue -->
        <div class="col-lg-6 col-12">
          <div class="admin-card">
            <h5 class="admin-card-title"><i class="bi bi-bar-chart-fill me-2" style="color:#00b894;"></i>Monthly Revenue</h5>
            <div style="height: 250px; position: relative;">
              <canvas id="chartMonthlyRevenue"></canvas>
            </div>
          </div>
        </div>
        <!-- Hiring Trends -->
        <div class="col-lg-6 col-12">
          <div class="admin-card">
            <h5 class="admin-card-title"><i class="bi bi-bezier2 me-2" style="color:#00cec9;"></i>Hiring Trends (Placements)</h5>
            <div style="height: 250px; position: relative;">
              <canvas id="chartHiringTrends"></canvas>
            </div>
          </div>
        </div>
        <!-- Candidate Application Trends -->
        <div class="col-lg-6 col-12">
          <div class="admin-card">
            <h5 class="admin-card-title"><i class="bi bi-file-earmark-bar-graph me-2" style="color:#0984e3;"></i>Candidate Application Trends</h5>
            <div style="height: 250px; position: relative;">
              <canvas id="chartApplicationTrends"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Activity Feed and Product Usage Distribution Row -->
      <div class="row g-4 mb-4">
        <!-- Recent Activity Feed -->
        <div class="col-lg-7 col-12">
          <div class="admin-card h-100">
            <h5 class="admin-card-title mb-4"><i class="bi bi-activity text-danger me-2"></i>Recent Activity Feed</h5>
            <ul class="activity-feed">
              <li class="activity-item">
                <div class="activity-icon bg-success-light"><i class="bi bi-person-fill-add"></i></div>
                <div class="activity-details">
                  <strong>New candidate registered:</strong> Gregorybum (Malaysia) has completed registration.
                  <div class="activity-time">2 mins ago</div>
                </div>
              </li>
              <li class="activity-item">
                <div class="activity-icon bg-purple-light"><i class="bi bi-building"></i></div>
                <div class="activity-details">
                  <strong>Company onboarded:</strong> Orangebits Digital Solutions Pvt. Ltd. was successfully verified.
                  <div class="activity-time">15 mins ago</div>
                </div>
              </li>
              <li class="activity-item">
                <div class="activity-icon bg-info-light"><i class="bi bi-card-checklist"></i></div>
                <div class="activity-details">
                  <strong>Subscription purchased:</strong> Tekwissen LLC purchased the <em>Talent Cloud Premium</em> package.
                  <div class="activity-time">1 hour ago</div>
                </div>
              </li>
              <li class="activity-item">
                <div class="activity-icon bg-success-light"><i class="bi bi-cash"></i></div>
                <div class="activity-details">
                  <strong>Invoice payment received:</strong> Invoice #RIK-2026-092 for $1,240 was paid by extedgeecommerce.
                  <div class="activity-time">3 hours ago</div>
                </div>
              </li>
              <li class="activity-item">
                <div class="activity-icon bg-purple-light"><i class="bi bi-briefcase"></i></div>
                <div class="activity-details">
                  <strong>Candidate placement:</strong> Akanksha Nanaware was successfully hired at Aatmanirbhar Facility Management.
                  <div class="activity-time">5 hours ago</div>
                </div>
              </li>
              <li class="activity-item">
                <div class="activity-icon bg-warning-light"><i class="bi bi-patch-check"></i></div>
                <div class="activity-details">
                  <strong>Vendor approval:</strong> Rajesh Kumar (Freelance Agency) was approved by Super Admin.
                  <div class="activity-time">1 day ago</div>
                </div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Product Usage Distribution -->
        <div class="col-lg-5 col-12">
          <div class="admin-card h-100">
            <h5 class="admin-card-title"><i class="bi bi-pie-chart-fill text-info me-2"></i>Product Usage Distribution</h5>
            <div style="height: 250px; position: relative;" class="d-flex align-items-center justify-content-center">
              <canvas id="chartProductUsage"></canvas>
            </div>
            <div class="mt-3 text-center text-muted" style="font-size: 0.8rem;">
              Breakdown of system feature engagement by active clients.
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Users Table Card -->
      <div class="admin-card">
        <h5 class="admin-card-title"><i class="bi bi-people-fill text-primary me-2"></i>Recent Users Management</h5>

        <!-- Table controls for search, filters and sorting -->
        <div class="table-controls">
          <div class="table-filters">
            <select class="form-select form-select-sm w-auto" id="filterRole" onchange="applyTableFilters()">
              <option value="">All Roles</option>
              <option value="Admin">Admin</option>
              <option value="Candidate">Candidate</option>
              <option value="Employer">Employer</option>
              <option value="Recruiter">Recruiter</option>
              <option value="Vendor">Vendor</option>
            </select>
            <select class="form-select form-select-sm w-auto" id="filterPlan" onchange="applyTableFilters()">
              <option value="">All Plans</option>
              <option value="Free">Free</option>
              <option value="Basic">Basic</option>
              <option value="Premium">Premium</option>
              <option value="Enterprise">Enterprise</option>
            </select>
            <select class="form-select form-select-sm w-auto" id="filterStatus" onchange="applyTableFilters()">
              <option value="">All Statuses</option>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
              <option value="Pending">Pending</option>
            </select>
            <button class="btn btn-sm btn-outline-secondary" onclick="clearTableFilters()"><i class="bi bi-funnel"></i> Clear</button>
          </div>
          <div>
            <input type="text" class="admin-search-input" id="searchTableInput" placeholder="Search name/email..." onkeyup="handleTableSearch()">
          </div>
        </div>

        <!-- Responsive Table -->
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th class="sortable-header" onclick="sortTable('name')">Name <i class="bi bi-arrow-down-up" id="sort-name"></i></th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Plan</th>
                <th class="sortable-header" onclick="sortTable('date')">Registration Date <i class="bi bi-arrow-down-up" id="sort-date"></i></th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="usersTableBody">
              <!-- Rendered via JS -->
            </tbody>
          </table>
        </div>

        <!-- Table pagination controls -->
        <div class="table-pagination-controls">
          <div id="tablePaginationInfo" style="font-size: 0.85rem; color: var(--admin-muted);">
            Showing 1 to 5 of 20 entries
          </div>
          <div class="pagination-btns">
            <button class="pagination-btn" id="prevPageBtn" onclick="changePage(-1)"><i class="bi bi-chevron-left"></i> Prev</button>
            <span id="pageNumbers" class="d-flex gap-1"></span>
            <button class="pagination-btn" id="nextPageBtn" onclick="changePage(1)">Next <i class="bi bi-chevron-right"></i></button>
          </div>
        </div>
      </div>
    </div>

    <!-- COMPANIES VIEW -->
    <div id="view-companies" class="admin-view">
      <div class="admin-page-header" style="background: linear-gradient(135deg, #0984e3 0%, #00cec9 100%); color: #fff; border-radius: 0.75rem; padding: 1.5rem 2rem; margin-bottom: 1.5rem; border: none;">
        <div>
          <h2 style="color:#fff;" class="m-0"><i class="bi bi-building"></i> Company Management Module</h2>
          <p style="color:rgba(255,255,255,0.85); margin:0; font-size:0.9rem;" class="mt-1">Manage employer companies, recruiter teams, subscriptions, payouts, account managers, and candidate activities.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-light btn-sm fw-bold" onclick="switchView('add-company')" style="background:#fff; color:#0984e3;"><i class="bi bi-plus-lg me-1"></i>Add Company</button>
          <button class="btn btn-outline-light btn-sm fw-bold" onclick="exportCompCSV('company')"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export CSV</button>
        </div>
      </div>

      <!-- Company Sub-Tab Navigation -->
      <div class="comp-tabs">
        <button class="comp-tab-btn active" onclick="switchCompTab('comp-dashboard')"><i class="bi bi-speedometer2"></i> Dashboard</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-list')"><i class="bi bi-list-task"></i> Companies</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-team')"><i class="bi bi-people"></i> Team Management</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-clients')"><i class="bi bi-diagram-3"></i> Client Mapping</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-jobs')"><i class="bi bi-briefcase"></i> Job Management</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-candidates')"><i class="bi bi-file-earmark-person"></i> Candidates</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-billing')"><i class="bi bi-receipt"></i> Billing & Subscriptions</button>
        <button class="comp-tab-btn" onclick="switchCompTab('comp-reports')"><i class="bi bi-bar-chart-line"></i> Reports</button>
      </div>

      <!-- ===== SUB-TAB 1: PERFORMANCE DASHBOARD & ANALYTICS ===== -->
      <div id="comp-dashboard" class="comp-view active">
        <!-- KPI Cards Grid -->
        <div class="row g-3 mb-4">
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-blue" style="border-left:4px solid #0984e3;">
              <h5 class="stat-card-title">Total Companies</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['total_companies']); ?></div>
              <p class="stat-card-subtitle">Registered clients</p>
              <div class="stat-card-icon icon-blue"><i class="bi bi-building-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-green" style="border-left:4px solid #00b894;">
              <h5 class="stat-card-title">Active Clients</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['active_companies']); ?></div>
              <p class="stat-card-subtitle">Currently verified active</p>
              <div class="stat-card-icon icon-green"><i class="bi bi-check-circle-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-teal" style="border-left:4px solid #00cec9;">
              <h5 class="stat-card-title">Total Jobs Posted</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['total_jobs']); ?></div>
              <p class="stat-card-subtitle"><?php echo number_format($companyStats['active_jobs']); ?> active listings</p>
              <div class="stat-card-icon icon-teal"><i class="bi bi-briefcase-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-purple" style="border-left:4px solid #6c5ce7;">
              <h5 class="stat-card-title">Total Submissions</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['total_submissions']); ?></div>
              <p class="stat-card-subtitle">Applications received</p>
              <div class="stat-card-icon icon-purple"><i class="bi bi-file-earmark-person-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-orange" style="border-left:4px solid #e17055;">
              <h5 class="stat-card-title">Placements Made</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['placements_made']); ?></div>
              <p class="stat-card-subtitle">Successful hires</p>
              <div class="stat-card-icon icon-orange"><i class="bi bi-trophy-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-green" style="border-left:4px solid #10ac84;">
              <h5 class="stat-card-title">Revenue Generated</h5>
              <div class="stat-card-value">₹<?php echo number_format($companyStats['revenue_generated'], 2); ?></div>
              <p class="stat-card-subtitle">Paid subscription invoices</p>
              <div class="stat-card-icon icon-green"><i class="bi bi-wallet2"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-blue" style="border-left:4px solid #2e86de;">
              <h5 class="stat-card-title">Allocated Credits</h5>
              <div class="stat-card-value"><?php echo number_format($companyStats['total_allocated_credits']); ?></div>
              <p class="stat-card-subtitle">Resume & post limits</p>
              <div class="stat-card-icon icon-blue"><i class="bi bi-cpu-fill"></i></div>
            </div>
          </div>
        </div>

        <!-- Dashboard Charts Row -->
        <div class="row g-4 mb-4">
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-graph-up text-primary me-2"></i>Company Registration Trends</h5>
              <div style="height: 250px; position: relative;">
                <canvas id="chartCompSignups"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-briefcase text-success me-2"></i>Job Postings Trend</h5>
              <div style="height: 250px; position: relative;">
                <canvas id="chartCompJobs"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-file-earmark-person text-info me-2"></i>Submissions Pipeline</h5>
              <div style="height: 250px; position: relative;">
                <canvas id="chartCompSubmissions"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-award-fill text-warning me-2"></i>Placement Trend</h5>
              <div style="height: 250px; position: relative;">
                <canvas id="chartCompPlacements"></canvas>
              </div>
            </div>
          </div>
          <div class="col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-cash-coin text-success me-2"></i>Monthly Subscription Revenue</h5>
              <div style="height: 280px; position: relative;">
                <canvas id="chartCompRevenue"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 2: COMPANIES DIRECTORY ===== -->
      <div id="comp-list" class="comp-view">
        <div class="admin-card mb-4">
          <div class="row g-3">
            <div class="col-md-5">
              <div class="admin-form-group mb-0">
                <input type="text" class="admin-form-control" id="compSearchInput" oninput="filterCompCards()" placeholder="Search companies by name or email...">
              </div>
            </div>
            <div class="col-md-3">
              <select class="form-select admin-form-control" id="compFilterStatus" onchange="filterCompCards()">
                <option value="">All Statuses</option>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Suspended">Suspended</option>
              </select>
            </div>
            <div class="col-md-4">
              <select class="form-select admin-form-control" id="compFilterCycle" onchange="filterCompCards()">
                <option value="">All Payment Cycles</option>
                <option value="Immediate">Immediate</option>
                <option value="15 Days">15 Days</option>
                <option value="30 Days">30 Days</option>
                <option value="45 Days">45 Days</option>
                <option value="60 Days">60 Days</option>
              </select>
            </div>
          </div>
        </div>

        <div class="row g-4" id="compCardsContainer">
          <?php if (empty($companiesList)): ?>
            <div class="col-12">
              <div class="alert alert-info text-center py-5">
                <i class="bi bi-building-fill-dash text-muted mb-3" style="font-size: 3rem; display: block;"></i>
                <h5>No companies found in database</h5>
                <p class="text-muted mb-0">Click "Add Company" in the header to register your first company profile.</p>
              </div>
            </div>
          <?php else: ?>
            <?php foreach ($companiesList as $company): ?>
              <?php
                $statusVal = htmlspecialchars($company->status);
                $cycleVal = htmlspecialchars($company->paymentCycle);
                $searchText = strtolower(htmlspecialchars($company->companyName . ' ' . $company->email));
              ?>
              <div class="col-md-4 comp-card-wrapper" data-status="<?php echo $statusVal; ?>" data-cycle="<?php echo $cycleVal; ?>" data-search="<?php echo $searchText; ?>" id="comp-wrapper-<?php echo $company->id; ?>">
                <div class="company-card h-100 d-flex flex-column justify-content-between">
                  <div>
                    <div class="company-card-header">
                      <?php if (!empty($company->logoPath)): ?>
                        <img src="<?php echo htmlspecialchars($company->logoPath); ?>" alt="Logo" class="company-logo" style="width:48px; height:48px; object-fit:cover; border-radius:0.5rem; border:1px solid var(--admin-border);">
                      <?php else: ?>
                        <?php
                          $initials = strtoupper(substr($company->companyName, 0, 2));
                          $colors = ['#e67e22', '#6c5ce7', '#00b894', '#0984e3', '#e17055', '#3498db', '#9b59b6'];
                          $bg = $colors[abs(crc32($company->companyName)) % count($colors)];
                        ?>
                        <div class="company-logo" style="background:<?php echo $bg; ?>; width:48px; height:48px; line-height:48px; font-size:1.1rem; color:#fff; text-align:center; border-radius:0.5rem; font-weight:700;"><?php echo $initials; ?></div>
                      <?php endif; ?>
                      <div class="flex-grow-1 ms-3">
                        <div class="d-flex justify-content-between align-items-start gap-1">
                          <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($company->companyName); ?></h6>
                          <?php
                            $statusClass = 'status-inactive';
                            if (strtolower($company->status) === 'active') $statusClass = 'status-active';
                            if (strtolower($company->status) === 'pending') $statusClass = 'status-pending';
                            if (strtolower($company->status) === 'suspended') $statusClass = 'status-inactive';
                          ?>
                          <span class="status-badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($company->status); ?></span>
                        </div>
                        <span class="badge bg-success" style="font-size:0.65rem;"><?php echo htmlspecialchars($company->industry ?? 'Software'); ?></span>
                      </div>
                    </div>
                    <div class="company-stats my-3">
                      <div class="company-stat-box">
                        <p>Total Jobs</p>
                        <h4><?php echo $company->totalJobsCount; ?></h4>
                        <p style="color:#00b894; font-size: 0.65rem;">
                          <?php echo $company->activeJobsCount; ?> Active • 
                          <span style="color:#ff7675;"><?php echo $company->closedJobsCount; ?> Closed</span>
                        </p>
                      </div>
                      <div class="company-stat-box border-start ps-3">
                        <p>Applications</p>
                        <h4><?php echo $company->applicationsCount; ?></h4>
                        <p style="font-size: 0.65rem;"><?php echo $company->totalJobsCount > 0 ? round($company->applicationsCount / $company->totalJobsCount, 1) : 0; ?> per job</p>
                      </div>
                    </div>
                    <div class="company-info">
                      <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($company->email ?? 'Not Provided'); ?></p>
                      <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($company->phone ?? 'Not Provided'); ?></p>
                      <p>Payout Cycle: <span class="fw-bold"><?php echo htmlspecialchars($company->paymentCycle); ?></span></p>
                      <p>Payout Rate: <span class="fw-bold"><?php echo htmlspecialchars($company->payoutRate); ?>%</span></p>
                      <p>Account Manager: <span class="fw-bold"><?php echo htmlspecialchars($company->managerName ?? 'Not Assigned'); ?></span></p>
                      <p><i class="bi bi-person"></i> Recruiter: <span class="fw-bold"><?php echo htmlspecialchars($company->recruiterName ?? 'Not Assigned'); ?></span></p>
                    </div>
                  </div>
                  <div class="company-actions d-flex gap-2 justify-content-end border-top pt-3 mt-3">
                    <button class="btn btn-sm btn-outline-secondary" onclick="viewCompDetails(<?php echo $company->id; ?>)" title="View Details"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-primary" onclick="editCompProfile(<?php echo $company->id; ?>)" title="Edit Profile"><i class="bi bi-pencil"></i></button>
                    <?php
                      $act = (strtolower($company->status) === 'active') ? 'Suspended' : 'Active';
                      $btnColor = (strtolower($company->status) === 'active') ? 'text-warning' : 'text-success';
                      $btnIcon = (strtolower($company->status) === 'active') ? 'bi-pause-circle' : 'bi-play-circle';
                    ?>
                    <button class="btn btn-sm btn-outline-warning" onclick="updateCompStatus(<?php echo $company->id; ?>, '<?php echo $act; ?>')" title="Toggle Status"><i class="bi <?php echo $btnIcon; ?> <?php echo $btnColor; ?>"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteComp(<?php echo $company->id; ?>)" title="Delete Company"><i class="bi bi-trash"></i></button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- ===== SUB-TAB 3: TEAM MANAGEMENT ===== -->
      <div id="comp-team" class="comp-view">
        <div class="admin-card mb-4">
          <div class="row g-3 align-items-center">
            <div class="col-md-6">
              <div class="admin-form-group mb-0">
                <label class="form-label fw-bold">Select Company</label>
                <select class="form-select admin-form-control" id="compTeamCompanySelect" onchange="loadCompTeam(this.value)">
                  <option value="">Select a company to load team recruiters</option>
                  <?php foreach ($companiesList as $c): ?>
                    <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->companyName); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6 text-end">
              <button class="btn btn-admin-primary mt-4" style="background:#0984e3;" onclick="openAddCompRecruiterModal()"><i class="bi bi-plus-lg me-1"></i>Add Recruiter</button>
            </div>
          </div>
        </div>

        <div class="admin-card">
          <div class="table-responsive">
            <table class="admin-table" id="compTeamTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Base Salary</th>
                  <th>Commission %</th>
                  <th>Active Jobs</th>
                  <th>Candidates</th>
                  <th>Placements</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="compTeamBody">
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">Please select a company above to view its recruiters.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 4: CLIENT MAPPING ===== -->
      <div id="comp-clients" class="comp-view">
        <div class="admin-card">
          <div class="table-responsive">
            <table class="admin-table" id="compClientsTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Company Name</th>
                  <th>Email ID</th>
                  <th>Industry</th>
                  <th>Assigned Manager</th>
                  <th>Assigned Recruiter</th>
                  <th>Commission Payout</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($companiesList as $c): ?>
                  <tr id="comp-client-row-<?php echo $c->id; ?>">
                    <td><?php echo $c->id; ?></td>
                    <td><strong><?php echo htmlspecialchars($c->companyName); ?></strong></td>
                    <td><?php echo htmlspecialchars($c->email); ?></td>
                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($c->industry ?? 'Software'); ?></span></td>
                    <td id="comp-mgr-td-<?php echo $c->id; ?>"><strong><?php echo htmlspecialchars($c->managerName ?? 'Unassigned'); ?></strong></td>
                    <td id="comp-rec-td-<?php echo $c->id; ?>"><strong><?php echo htmlspecialchars($c->recruiterName ?? 'Unassigned'); ?></strong></td>
                    <td><?php echo htmlspecialchars($c->paymentType); ?> (<?php echo htmlspecialchars($c->payoutRate); ?>%)</td>
                    <td>
                      <?php
                        $badge = 'bg-secondary';
                        if (strtolower($c->status) === 'active') $badge = 'bg-success';
                        if (strtolower($c->status) === 'suspended') $badge = 'bg-danger';
                      ?>
                      <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($c->status); ?></span>
                    </td>
                    <td>
                      <button class="btn btn-sm btn-outline-primary" onclick="openClientMappingModal(<?php echo $c->id; ?>, <?php echo $c->assignedManagerId ?? 'null'; ?>, <?php echo $c->assignedRecruiterId ?? 'null'; ?>)"><i class="bi bi-link-45deg me-1"></i>Assign Admins</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 5: JOB MANAGEMENT ===== -->
      <div id="comp-jobs" class="comp-view">
        <div class="admin-card mb-4">
          <div class="admin-form-group mb-0">
            <label class="form-label fw-bold">Select Company</label>
            <select class="form-select admin-form-control" id="compJobsCompanySelect" onchange="loadCompJobs(this.value)">
              <option value="">Select a company to load jobs list</option>
              <?php foreach ($companiesList as $c): ?>
                <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->companyName); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="admin-card">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Job ID</th>
                  <th>Title</th>
                  <th>Recruiter / Owner</th>
                  <th>Department</th>
                  <th>Total Submissions</th>
                  <th>Status</th>
                  <th>Posted On</th>
                </tr>
              </thead>
              <tbody id="compJobsBody">
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">Please select a company to view jobs.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 6: CANDIDATES ===== -->
      <div id="comp-candidates" class="comp-view">
        <div class="admin-card mb-4">
          <div class="admin-form-group mb-0">
            <label class="form-label fw-bold">Select Company</label>
            <select class="form-select admin-form-control" id="compCandidatesCompanySelect" onchange="loadCompCandidates(this.value)">
              <option value="">Select a company to load candidate pipelines</option>
              <?php foreach ($companiesList as $c): ?>
                <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->companyName); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="admin-card">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>App ID</th>
                  <th>Candidate</th>
                  <th>Email ID</th>
                  <th>Recruiter</th>
                  <th>Applied For Job</th>
                  <th>Status</th>
                  <th>Last Updated</th>
                </tr>
              </thead>
              <tbody id="compCandidatesBody">
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">Please select a company to view candidate activities.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 7: BILLING & SUBSCRIPTIONS ===== -->
      <div id="comp-billing" class="comp-view">
        <div class="admin-card mb-4">
          <div class="row g-3 align-items-center">
            <div class="col-md-6">
              <div class="admin-form-group mb-0">
                <label class="form-label fw-bold">Select Company</label>
                <select class="form-select admin-form-control" id="compBillingCompanySelect" onchange="loadCompBilling(this.value)">
                  <option value="">Select a company to load billing history</option>
                  <?php foreach ($companiesList as $c): ?>
                    <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->companyName); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6 text-end">
              <button class="btn btn-admin-primary mt-4" style="background:#0984e3;" onclick="openCompInvoiceModal()"><i class="bi bi-file-earmark-plus me-1"></i>Create Invoice</button>
            </div>
          </div>
        </div>

        <!-- Subscription Limits Summary Row -->
        <div class="row g-3 mb-4" id="compSubSummaryRow" style="display:none;">
          <div class="col-md-3">
            <div class="admin-card h-100 text-center py-3 bg-light">
              <p class="text-muted mb-1">Seats Purchased</p>
              <h4 id="compSubSeats" class="mb-0 fw-bold">1</h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="admin-card h-100 text-center py-3 bg-light">
              <p class="text-muted mb-1">Resume Credits</p>
              <h4 id="compSubResumeCredits" class="mb-0 fw-bold">0</h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="admin-card h-100 text-center py-3 bg-light">
              <p class="text-muted mb-1">Job Post Credits</p>
              <h4 id="compSubJobCredits" class="mb-0 fw-bold">0</h4>
            </div>
          </div>
          <div class="col-md-3">
            <div class="admin-card h-100 text-center py-3 bg-light">
              <p class="text-muted mb-1">Unlock Credits</p>
              <h4 id="compSubUnlockCredits" class="mb-0 fw-bold">0</h4>
            </div>
          </div>
        </div>

        <div class="admin-card">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Invoice #</th>
                  <th>Subscription Detail</th>
                  <th>Amount</th>
                  <th>GST Amount</th>
                  <th>Total Amount</th>
                  <th>Status</th>
                  <th>Due Date</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="compBillingBody">
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">Please select a company above to view invoice records.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 8: REPORTS ===== -->
      <div id="comp-reports" class="comp-view">
        <div class="admin-card mb-4">
          <div class="row g-3 align-items-end">
            <div class="col-md-3">
              <div class="admin-form-group mb-0">
                <label class="form-label fw-bold">Report Type</label>
                <select class="form-select admin-form-control" id="compReportType">
                  <option value="company" selected>Companies Directory</option>
                  <option value="recruiter">Recruiter Lists</option>
                  <option value="job">Job Postings List</option>
                  <option value="candidate">Candidate Pipeline</option>
                  <option value="revenue">Invoices Collections</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="admin-form-group mb-0">
                <label class="form-label fw-bold">Select Client Company</label>
                <select class="form-select admin-form-control" id="compReportCompanyId">
                  <option value="">All Companies</option>
                  <?php foreach ($companiesList as $c): ?>
                    <option value="<?php echo $c->id; ?>"><?php echo htmlspecialchars($c->companyName); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <div class="admin-form-group mb-0">
                <label class="form-label fw-bold">Joined / Posted From</label>
                <input type="date" class="admin-form-control" id="compReportFrom">
              </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
              <button class="btn btn-admin-primary flex-grow-1" onclick="generateCompReport()" style="background:#0984e3; padding:0.6rem;"><i class="bi bi-bar-chart-line me-1"></i>Generate</button>
              <button class="btn btn-outline-secondary" onclick="exportCompCSV('report')" title="Export CSV" style="padding:0.6rem;"><i class="bi bi-file-earmark-arrow-down"></i></button>
            </div>
          </div>
        </div>

        <div class="admin-card" id="compReportOutput">
          <div class="text-center py-4 text-muted">
            <i class="bi bi-file-earmark-bar-graph" style="font-size:2rem;"></i><br>
            Choose your criteria and click "Generate" to preview the report records here.
          </div>
        </div>
      </div>
    </div>

    <!-- ADD COMPANY VIEW -->
    <div id="view-add-company" class="admin-view">
      <div class="admin-page-header" style="background: #0984e3; color: #fff; border-radius: 0.5rem; padding: 1.5rem; margin-bottom: 2rem; border: none;">
        <div class="text-white">
          <h2 class="text-white m-0" style="font-size: 1.5rem; font-weight: 600;"><i class="bi bi-building-fill-add me-2"></i>Add company</h2>
          <p class="m-0 mt-1" style="font-size: 0.85rem; opacity: 0.9;">Create a new company profile with detailed information.</p>
        </div>
      </div>

      <div class="admin-card">
        <form id="addCompanyForm" method="POST" enctype="multipart/form-data">
          <div class="row g-4">
            <!-- Company Name -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-building text-primary me-2"></i>Company Name <span class="text-danger">*</span></label>
                <input type="text" class="admin-form-control" name="company_name" placeholder="Enter Company Name" required>
              </div>
            </div>

            <!-- Address -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-geo-alt text-primary me-2"></i>Address</label>
                <input type="text" class="admin-form-control" name="address" placeholder="Enter Company Address">
                <small class="text-muted mt-1 d-block"><i class="bi bi-info-circle me-1"></i>click the enter button after writing your Address.</small>
              </div>
            </div>

            <!-- Email Id -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-envelope text-primary me-2"></i>Email Id <span class="text-danger">*</span></label>
                <input type="email" class="admin-form-control" name="email" placeholder="Enter Company Email Id" required>
              </div>
            </div>

            <!-- Phone -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-telephone text-primary me-2"></i>Phone</label>
                <input type="text" class="admin-form-control" name="phone" placeholder="Enter Company Phone No">
              </div>
            </div>

            <!-- Website -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-globe text-primary me-2"></i>Company Website</label>
                <input type="url" class="admin-form-control" name="website" placeholder="Enter Company Website">
              </div>
            </div>

            <!-- Location -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-geo text-primary me-2"></i>Location</label>
                <input type="text" class="admin-form-control" name="location" placeholder="Enter Company Location">
                <small class="text-muted mt-1 d-block"><i class="bi bi-info-circle me-1"></i>click the enter button after writing your location.</small>
              </div>
            </div>

            <!-- Company Description -->
            <div class="col-12">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-justify-left text-primary me-2"></i>Company Description</label>
                <div class="admin-wysiwyg-toolbar font-inter">
                  <button type="button" onclick="formatDoc('bold')"><i class="bi bi-type-bold"></i></button>
                  <button type="button" onclick="formatDoc('italic')"><i class="bi bi-type-italic"></i></button>
                  <button type="button" onclick="formatDoc('underline')"><i class="bi bi-type-underline"></i></button>
                  <button type="button" onclick="formatDoc('insertUnorderedList')"><i class="bi bi-list-ul"></i></button>
                  <button type="button" onclick="formatDoc('insertOrderedList')"><i class="bi bi-list-ol"></i></button>
                  <button type="button" onclick="formatDoc('justifyLeft')"><i class="bi bi-justify-left"></i></button>
                  <button type="button" onclick="formatDoc('justifyCenter')"><i class="bi bi-justify-center"></i></button>
                  <button type="button" onclick="formatDoc('justifyRight')"><i class="bi bi-justify-right"></i></button>
                  <button type="button" onclick="insertTable()"><i class="bi bi-grid-3x3"></i></button>
                  <button type="button" onclick="createLink()"><i class="bi bi-link"></i></button>
                  <button type="button" onclick="insertImage()"><i class="bi bi-image"></i></button>
                  <button type="button" onclick="insertVideo()"><i class="bi bi-play-btn"></i></button>
                  <button type="button" onclick="clearFormatting()"><i class="bi bi-eraser"></i></button>
                </div>
                <div id="companyDescEditor" class="admin-wysiwyg-content wysiwyg-editor" contenteditable="true" data-placeholder="Write something..."></div>
                <input type="hidden" name="company_description" id="company_description">
              </div>
            </div>

            <!-- Recruiter Description -->
            <div class="col-12">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-justify-left text-primary me-2"></i>Recruiter Description</label>
                <div class="admin-wysiwyg-toolbar font-inter">
                  <button type="button" onclick="formatDoc('bold')"><i class="bi bi-type-bold"></i></button>
                  <button type="button" onclick="formatDoc('italic')"><i class="bi bi-type-italic"></i></button>
                  <button type="button" onclick="formatDoc('underline')"><i class="bi bi-type-underline"></i></button>
                  <button type="button" onclick="formatDoc('strikeThrough')"><i class="bi bi-type-strikethrough"></i></button>
                  <button type="button" onclick="formatDoc('subscript')"><i class="bi bi-type-subscript"></i></button>
                  <button type="button" onclick="formatDoc('superscript')"><i class="bi bi-type-superscript"></i></button>
                  <button type="button" onclick="formatDoc('insertUnorderedList')"><i class="bi bi-list-ul"></i></button>
                  <button type="button" onclick="formatDoc('insertOrderedList')"><i class="bi bi-list-ol"></i></button>
                  <button type="button" onclick="formatDoc('outdent')"><i class="bi bi-text-left"></i></button>
                  <button type="button" onclick="formatDoc('indent')"><i class="bi bi-text-right"></i></button>
                  <button type="button" onclick="formatDoc('justifyLeft')"><i class="bi bi-justify-left"></i></button>
                  <button type="button" onclick="formatDoc('justifyCenter')"><i class="bi bi-justify-center"></i></button>
                  <button type="button" onclick="formatDoc('justifyRight')"><i class="bi bi-justify-right"></i></button>
                </div>
                <div id="recruiterDescEditor" class="admin-wysiwyg-content wysiwyg-editor" contenteditable="true" data-placeholder="Write recruiter notes or description here..."></div>
                <input type="hidden" name="recruiter_description" id="recruiter_description">
              </div>
            </div>

            <!-- Company Logo Upload -->
            <div class="col-12">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-image text-primary me-2"></i>Company Logo</label>
                <div class="logo-upload-zone" onclick="document.getElementById('logoInput').click()">
                  <div class="logo-upload-placeholder-box">
                    <span class="logo-placeholder-dimensions">2000 x 500</span>
                  </div>
                  <button type="button" class="btn btn-outline-primary btn-sm logo-upload-btn">
                    <i class="bi bi-image me-1"></i>CHOOSE A LOGO <small class="text-muted">(2000 x 500)</small>
                  </button>
                  <input type="file" id="logoInput" name="logo" style="display: none;" accept="image/*" onchange="previewLogo(this)">
                  <div id="logoPreviewContainer" class="mt-2" style="display:none;">
                    <img id="logoPreview" src="#" alt="Logo Preview" style="max-height: 80px; border-radius: 0.25rem;">
                    <span id="logoFileName" class="text-muted ms-2" style="font-size:0.8rem;"></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- GST No -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-file-earmark-text text-primary me-2"></i>GST No</label>
                <input type="text" class="admin-form-control" name="gst_no" placeholder="Enter GST Number">
              </div>
            </div>

            <!-- GST Certificate -->
            <div class="col-md-6">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-file-earmark-arrow-up text-primary me-2"></i>GST Certificate</label>
                <div class="cert-upload-zone">
                  <button type="button" class="btn btn-outline-primary btn-sm w-100 py-3 d-flex align-items-center justify-content-center gap-2 border-dashed" onclick="document.getElementById('certInput').click()">
                    <i class="bi bi-file-earmark-arrow-up text-primary" style="font-size: 1.25rem;"></i>
                    <span class="text-primary fw-medium" style="font-size: 0.85rem;">CHOOSE A CERTIFICATE</span>
                  </button>
                  <input type="file" id="certInput" name="gst_certificate" style="display: none;" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" onchange="displayCertName(this)">
                  <div id="certNameContainer" class="mt-2" style="display:none; font-size:0.85rem;">
                    <i class="bi bi-file-earmark-check text-success me-1"></i>
                    <span id="certFileName" class="text-success fw-bold"></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Assign to Manager -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-people text-primary me-2"></i>Assign to Manager</label>
                <select class="form-select admin-form-control" name="assigned_manager_id">
                  <option value="">Select manager</option>
                  <?php foreach ($managers as $mgr): ?>
                    <option value="<?php echo $mgr['id']; ?>"><?php echo htmlspecialchars($mgr['full_name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Assign to Recruiter -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-person-workspace text-primary me-2"></i>Assign to Recruiter</label>
                <select class="form-select admin-form-control" name="assigned_recruiter_id">
                  <option value="">Select recruiter</option>
                  <?php foreach ($recruiters as $rec): ?>
                    <option value="<?php echo $rec['id']; ?>"><?php echo htmlspecialchars($rec['full_name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Status -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-toggle-on text-primary me-2"></i>Status</label>
                <select class="form-select admin-form-control" name="status">
                  <option value="Inactive" selected>Inactive</option>
                  <option value="Active">Active</option>
                </select>
              </div>
            </div>

            <!-- Industry -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-tags text-primary me-2"></i>Industry</label>
                <select class="form-select admin-form-control" name="industry">
                  <option value="">Select industry</option>
                  <option value="Software">Software</option>
                  <option value="Finance">Finance</option>
                  <option value="Healthcare">Healthcare</option>
                  <option value="Education">Education</option>
                  <option value="Consultancy">Consultancy</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>

            <!-- Payment Type -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-credit-card text-primary me-2"></i>Payment Type</label>
                <select class="form-select admin-form-control" name="payment_type">
                  <option value="Percentage" selected>Percentage</option>
                  <option value="Flat Fee">Flat Fee</option>
                </select>
              </div>
            </div>

            <!-- Payout Rate -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-percent text-primary me-2"></i>Payout Rate</label>
                <input type="number" step="0.01" class="admin-form-control" name="payout_rate" placeholder="Enter company commission rate">
              </div>
            </div>

            <!-- Payment Cycle -->
            <div class="col-md-4">
              <div class="admin-form-group">
                <label class="form-label-premium"><i class="bi bi-calendar-event text-primary me-2"></i>Payment Cycle</label>
                <select class="form-select admin-form-control" name="payment_cycle">
                  <option value="30 Days" selected>30 Days</option>
                  <option value="15 Days">15 Days</option>
                  <option value="45 Days">45 Days</option>
                  <option value="60 Days">60 Days</option>
                  <option value="Immediate">Immediate</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Cancel / Save Buttons -->
          <div class="d-flex align-items-center gap-3 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary px-4 py-2 border-grey" onclick="switchView('companies')" style="border-radius: 0.375rem; font-weight: 600;">
              <i class="bi bi-x me-1"></i>CANCEL
            </button>
            <button type="submit" class="btn btn-primary px-4 py-2" style="background:#0984e3; border: none; border-radius: 0.375rem; font-weight: 600;">
              <i class="bi bi-check-lg me-1"></i>SAVE
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- VMS: VENDOR MANAGEMENT SYSTEM VIEW -->
    <div id="view-vendors" class="admin-view">
      <script>
        window.VEND_CONFIG = {
          role: "super_admin",
          companyId: 0,
          canDelete: 1,
          canManagePermissions: 1
        };
      </script>
      <?php include 'includes/vendors_module.php'; ?>
    </div>

    <!-- ====================================================
         VIEW: CONSULTANCY MANAGEMENT MODULE (Phase 5)
    ==================================================== -->
    <div id="view-consultancies" class="admin-view">
      <div class="admin-page-header" style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%); color: #fff; border-radius: 0.75rem; padding: 1.5rem 2rem; margin-bottom: 1.5rem; border: none;">
        <div>
          <h2 style="color:#fff;" class="m-0"><i class="bi bi-briefcase-fill"></i> Consultancy Management System</h2>
          <p style="color:rgba(255,255,255,0.85); margin:0; font-size:0.9rem;" class="mt-1">Manage recruitment agencies, their recruiter teams, subscriptions, billing payouts, mapped clients, and analytics.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-light btn-sm fw-bold" onclick="document.getElementById('consAddModal').style.display='flex'"><i class="bi bi-plus-lg me-1"></i>Add Consultancy</button>
          <button class="btn btn-outline-light btn-sm fw-bold" onclick="exportConsCSV('consultancy')"><i class="bi bi-file-earmark-arrow-down me-1"></i>Export CSV</button>
        </div>
      </div>

      <!-- Consultancy Sub-Tab Navigation -->
      <div class="cons-tabs">
        <button class="cons-tab-btn active" onclick="switchConsTab('cons-dashboard')"><i class="bi bi-speedometer2"></i> Dashboard</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-list')"><i class="bi bi-list-task"></i> Consultancies</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-team')"><i class="bi bi-people"></i> Team Management</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-clients')"><i class="bi bi-diagram-3"></i> Client Mappings</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-jobs')"><i class="bi bi-briefcase"></i> Job Management</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-candidates')"><i class="bi bi-file-earmark-person"></i> Candidates</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-billing')"><i class="bi bi-receipt"></i> Billing & Subscriptions</button>
        <button class="cons-tab-btn" onclick="switchConsTab('cons-reports')"><i class="bi bi-bar-chart-line"></i> Reports</button>
      </div>

      <!-- ===== SUB-TAB 1: PERFORMANCE DASHBOARD & ANALYTICS ===== -->
      <div id="cons-dashboard" class="cons-view active">
        <!-- KPI Cards Grid -->
        <div class="row g-3 mb-4">
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-blue" style="border-left:4px solid #0984e3;">
              <h5 class="stat-card-title">Total Consultancies</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_consultancies']); ?></div>
              <p class="stat-card-subtitle">Registered agencies</p>
              <div class="stat-card-icon icon-blue"><i class="bi bi-briefcase-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-green" style="border-left:4px solid #00b894;">
              <h5 class="stat-card-title">Active Agencies</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['active_consultancies']); ?></div>
              <p class="stat-card-subtitle">Currently active</p>
              <div class="stat-card-icon icon-green"><i class="bi bi-play-circle-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-orange" style="border-left:4px solid #e17055;">
              <h5 class="stat-card-title">Agency Recruiters</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_recruiters']); ?></div>
              <p class="stat-card-subtitle">Seats occupied</p>
              <div class="stat-card-icon icon-orange"><i class="bi bi-people-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-purple" style="border-left:4px solid #6c5ce7;">
              <h5 class="stat-card-title">Total Clients</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_clients']); ?></div>
              <p class="stat-card-subtitle">Corporate relationships</p>
              <div class="stat-card-icon icon-purple"><i class="bi bi-diagram-3-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-teal" style="border-left:4px solid #00cec9;">
              <h5 class="stat-card-title">Consultancy Jobs</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_jobs']); ?></div>
              <p class="stat-card-subtitle">Job postings managed</p>
              <div class="stat-card-icon icon-teal"><i class="bi bi-briefcase"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-blue" style="border-left:4px solid #0984e3;">
              <h5 class="stat-card-title">Candidates Submitted</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_candidates']); ?></div>
              <p class="stat-card-subtitle">Profiles in pipeline</p>
              <div class="stat-card-icon icon-blue"><i class="bi bi-file-earmark-person"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-green" style="border-left:4px solid #00b894;">
              <h5 class="stat-card-title">Total Placements</h5>
              <div class="stat-card-value"><?php echo number_format($consultancyStats['total_placements']); ?></div>
              <p class="stat-card-subtitle">Hired candidate profiles</p>
              <div class="stat-card-icon icon-green"><i class="bi bi-trophy-fill"></i></div>
            </div>
          </div>
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card border-purple" style="border-left:4px solid #6c5ce7;">
              <h5 class="stat-card-title">Revenue Generated</h5>
              <div class="stat-card-value">₹<?php echo number_format($consultancyStats['revenue_generated'], 2); ?></div>
              <p class="stat-card-subtitle">Paid subscription invoices</p>
              <div class="stat-card-icon icon-purple"><i class="bi bi-wallet2"></i></div>
            </div>
          </div>
        </div>

        <!-- Charts Grid -->
        <div class="row g-4 mb-4">
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-people-fill me-2 text-primary"></i>Monthly Recruiter Growth</h5>
              <div style="height: 220px; position: relative;">
                <canvas id="chartConsRecruiters"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-briefcase-fill me-2 text-info"></i>Monthly Job Creation</h5>
              <div style="height: 220px; position: relative;">
                <canvas id="chartConsJobs"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-file-earmark-person-fill me-2 text-success"></i>Candidate Submission Trend</h5>
              <div style="height: 220px; position: relative;">
                <canvas id="chartConsSubmissions"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-trophy-fill me-2 text-warning"></i>Placement Trend</h5>
              <div style="height: 220px; position: relative;">
                <canvas id="chartConsPlacements"></canvas>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-12">
            <div class="admin-card">
              <h5 class="admin-card-title"><i class="bi bi-wallet2 me-2 text-danger"></i>Revenue Trend</h5>
              <div style="height: 220px; position: relative;">
                <canvas id="chartConsRevenue"></canvas>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 2: CONSULTANCIES DIRECTORY LIST ===== -->
      <div id="cons-list" class="cons-view">
        <div class="admin-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="admin-card-title mb-0"><i class="bi bi-building text-primary me-2"></i>Consultancy Directory</h5>
            <div class="d-flex gap-2">
              <select class="form-select form-select-sm w-auto" id="consFilterStatus" onchange="filterConsTable()">
                <option value="">All Status</option>
                <option value="Active">Active</option>
                <option value="Suspended">Suspended</option>
              </select>
              <select class="form-select form-select-sm w-auto" id="consFilterPlan" onchange="filterConsTable()">
                <option value="">All Plans</option>
                <option value="ATS Starter">ATS Starter</option>
                <option value="ATS Growth">ATS Growth</option>
                <option value="VMS Premium">VMS Premium</option>
                <option value="Trial / Free">Trial / Free</option>
              </select>
              <input type="text" class="form-control form-control-sm" id="consSearchInput" placeholder="Search name, email, mobile..." style="width:220px;" onkeyup="filterConsTable()">
            </div>
          </div>

          <div class="table-responsive">
            <table class="admin-table" id="consDirectoryTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Agency Name</th>
                  <th>Owner Name</th>
                  <th>Email</th>
                  <th>Mobile</th>
                  <th>Team Size</th>
                  <th>Active Recruiters</th>
                  <th>Active Jobs</th>
                  <th>Clients</th>
                  <th>Plan</th>
                  <th>Expiry</th>
                  <th>Status</th>
                  <th>Registered</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($consultanciesList)): ?>
                  <tr><td colspan="14" class="text-center text-muted py-4"><i class="bi bi-inbox" style="font-size:1.5rem;"></i><br>No consultancies registered yet. Click "Add Consultancy" to get started.</td></tr>
                <?php else: foreach ($consultanciesList as $c): ?>
                  <tr id="cons-row-<?php echo $c->id; ?>" data-status="<?php echo htmlspecialchars($c->status); ?>" data-plan="<?php echo htmlspecialchars($c->planName); ?>" data-search="<?php echo strtolower(htmlspecialchars($c->name . ' ' . $c->ownerName . ' ' . $c->email . ' ' . $c->mobile)); ?>">
                    <td><?php echo $c->id; ?></td>
                    <td><strong><?php echo htmlspecialchars($c->name); ?></strong></td>
                    <td><?php echo htmlspecialchars($c->ownerName ?? '-'); ?></td>
                    <td><small><?php echo htmlspecialchars($c->email ?? '-'); ?></small></td>
                    <td><small><?php echo htmlspecialchars($c->mobile ?? '-'); ?></small></td>
                    <td><?php echo htmlspecialchars($c->companySize ?? '-'); ?></td>
                    <td><span class="badge bg-secondary"><?php echo $c->recruitersCount; ?> / <?php echo $c->seatsPurchased; ?></span></td>
                    <td><span class="badge bg-info text-dark"><?php echo $c->activeJobsCount; ?></span></td>
                    <td><span class="badge bg-primary"><?php echo $c->clientsCount; ?></span></td>
                    <td><span class="badge bg-success"><?php echo htmlspecialchars($c->planName); ?></span></td>
                    <td><small class="text-muted"><?php echo $c->subscriptionExpiry ? date('M d, Y', strtotime($c->subscriptionExpiry)) : 'No Expiry'; ?></small></td>
                    <td>
                      <?php
                        $cBadge = 'bg-secondary';
                        if ($c->status === 'Active') $cBadge = 'bg-success';
                        elseif ($c->status === 'Suspended') $cBadge = 'bg-dark';
                      ?>
                      <span class="badge <?php echo $cBadge; ?>"><?php echo htmlspecialchars($c->status); ?></span>
                    </td>
                    <td><small class="text-muted"><?php echo date('M d, Y', strtotime($c->createdAt)); ?></small></td>
                    <td>
                      <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" title="View Details" type="button" onclick="viewConsDetails(<?php echo $c->id; ?>)"><i class="bi bi-eye"></i></button>
                        <button class="btn btn-outline-primary" title="Edit Profile" type="button" onclick="editConsProfile(<?php echo $c->id; ?>)"><i class="bi bi-pencil"></i></button>
                        <?php if ($c->status === 'Active'): ?>
                          <button class="btn btn-outline-warning" title="Suspend" type="button" onclick="updateConsStatus(<?php echo $c->id; ?>, 'Suspended')"><i class="bi bi-pause-circle"></i></button>
                        <?php else: ?>
                          <button class="btn btn-outline-success" title="Activate" type="button" onclick="updateConsStatus(<?php echo $c->id; ?>, 'Active')"><i class="bi bi-play-circle"></i></button>
                        <?php endif; ?>
                        <button class="btn btn-outline-danger" title="Delete" type="button" onclick="deleteCons(<?php echo $c->id; ?>)"><i class="bi bi-trash"></i></button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 3: TEAM MANAGEMENT ===== -->
      <div id="cons-team" class="cons-view">
        <div class="admin-card mb-4">
          <h5 class="admin-card-title mb-3"><i class="bi bi-people-fill text-primary me-2"></i>Select Consultancy Agency</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <select class="form-select admin-form-control" id="consTeamAgencySelect" onchange="loadConsTeam(this.value)">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 d-flex justify-content-end align-items-end">
              <button class="btn btn-primary" type="button" onclick="openAddRecruiterModal()"><i class="bi bi-plus-lg me-1"></i>Add Recruiter</button>
            </div>
          </div>
        </div>

        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-people text-success me-2"></i>Recruiter Team Members</h5>
          <div class="table-responsive">
            <table class="admin-table" id="consTeamTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Designation</th>
                  <th>Active Jobs</th>
                  <th>Candidates Managed</th>
                  <th>Placements</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="consTeamBody">
                <tr><td colspan="9" class="text-center text-muted py-4">Please select an agency to view team members.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 4: CLIENT MAPPINGS ===== -->
      <div id="cons-clients" class="cons-view">
        <div class="admin-card mb-4">
          <h5 class="admin-card-title mb-3"><i class="bi bi-link-45deg text-primary me-2"></i>Map Client Company to Agency</h5>
          <form id="consClientMappingForm" class="row g-3">
            <div class="col-md-4">
              <label class="form-label-premium">Consultancy Agency</label>
              <select class="form-select admin-form-control" name="consultancy_id" id="consClientAgencySelect" required onchange="loadConsClients(this.value)">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label-premium">Registered Client Company</label>
              <select class="form-select admin-form-control" name="company_id">
                <option value="">Select Client Company</option>
                <?php foreach ($companiesList as $comp): ?>
                  <option value="<?php echo $comp->id; ?>"><?php echo htmlspecialchars($comp->companyName); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label-premium">Or Enter Client Name (Text)</label>
              <input type="text" class="admin-form-control" name="client_name" placeholder="Custom client name">
            </div>
            <div class="col-md-1 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100" style="background:#6c5ce7; border:none;"><i class="bi bi-link"></i></button>
            </div>
          </form>
        </div>

        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-diagram-3-fill text-success me-2"></i>Active Client Mappings</h5>
          <div class="table-responsive">
            <table class="admin-table" id="consClientsTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Client Name</th>
                  <th>Industry</th>
                  <th>Active Jobs</th>
                  <th>Contract Status</th>
                  <th>Mapped On</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="consClientsBody">
                <tr><td colspan="7" class="text-center text-muted py-4">Please select an agency to view client mappings.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 5: JOB MANAGEMENT ===== -->
      <div id="cons-jobs" class="cons-view">
        <div class="admin-card mb-4">
          <h5 class="admin-card-title mb-3"><i class="bi bi-briefcase text-primary me-2"></i>Select Consultancy Agency</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <select class="form-select admin-form-control" id="consJobsAgencySelect" onchange="loadConsJobs(this.value)">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <!-- Jobs Metrics Pills -->
        <div class="stats-row mb-4" id="consJobsMetrics" style="display:none;">
          <div class="stat-pill"><i class="bi bi-briefcase text-primary"></i> <span class="num" id="consJobsTotal">0</span> Total Jobs</div>
          <div class="stat-pill"><i class="bi bi-check-circle text-success"></i> <span class="num" id="consJobsActive">0</span> Active</div>
          <div class="stat-pill"><i class="bi bi-x-circle text-danger"></i> <span class="num" id="consJobsClosed">0</span> Closed</div>
          <div class="stat-pill"><i class="bi bi-hourglass text-warning"></i> <span class="num" id="consJobsDraft">0</span> Draft</div>
        </div>

        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-list-task text-success me-2"></i>Job Listings</h5>
          <div class="table-responsive">
            <table class="admin-table" id="consJobsTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Job Title</th>
                  <th>Company</th>
                  <th>Recruiter Name</th>
                  <th>Department</th>
                  <th>Applications</th>
                  <th>Status</th>
                  <th>Posted Date</th>
                </tr>
              </thead>
              <tbody id="consJobsBody">
                <tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view jobs.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 6: CANDIDATE TRACKING ===== -->
      <div id="cons-candidates" class="cons-view">
        <div class="admin-card mb-4">
          <h5 class="admin-card-title mb-3"><i class="bi bi-file-earmark-person text-primary me-2"></i>Select Consultancy Agency</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <select class="form-select admin-form-control" id="consCandidatesAgencySelect" onchange="loadConsCandidates(this.value)">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <!-- Candidate Stats Pills -->
        <div class="stats-row mb-4" id="consCandidatesMetrics" style="display:none;">
          <div class="stat-pill"><i class="bi bi-people text-primary"></i> <span class="num" id="consCandidatesTotal">0</span> Candidates</div>
          <div class="stat-pill"><i class="bi bi-calendar-event text-info"></i> <span class="num" id="consCandidatesInterviews">0</span> Interviews</div>
          <div class="stat-pill"><i class="bi bi-award text-success"></i> <span class="num" id="consCandidatesOffers">0</span> Offers</div>
          <div class="stat-pill"><i class="bi bi-check2-circle text-primary"></i> <span class="num" id="consCandidatesPlacements">0</span> Placements</div>
        </div>

        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-activity text-success me-2"></i>Candidate Pipelines</h5>
          <div class="table-responsive">
            <table class="admin-table" id="consCandidatesTable">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Candidate</th>
                  <th>Email</th>
                  <th>Recruiter</th>
                  <th>Job Title</th>
                  <th>Company</th>
                  <th>Stage</th>
                  <th>Last Updated</th>
                </tr>
              </thead>
              <tbody id="consCandidatesBody">
                <tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view candidates activity.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 7: SUBSCRIPTION & BILLING ===== -->
      <div id="cons-billing" class="cons-view">
        <div class="admin-card mb-4">
          <h5 class="admin-card-title mb-3"><i class="bi bi-receipt text-primary me-2"></i>Select Consultancy Agency</h5>
          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <select class="form-select admin-form-control" id="consBillingAgencySelect" onchange="loadConsBilling(this.value)">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 d-flex justify-content-end align-items-end gap-2">
              <button class="btn btn-outline-primary" id="btnConsAddCredits" type="button" onclick="openCreditsModal()"><i class="bi bi-plus-circle me-1"></i>Add Credits/Seats</button>
              <button class="btn btn-primary" id="btnConsAddInvoice" type="button" onclick="openInvoiceModal()"><i class="bi bi-plus-lg me-1"></i>Log Invoice</button>
            </div>
          </div>

          <!-- Subscription Summary Row -->
          <div class="row g-3 mb-4" id="consSubSummaryRow" style="display:none;">
            <div class="col-md-3">
              <div class="p-3" style="background:#f8f9fa; border-radius:0.5rem; border:1px solid #e9ecef;">
                <div class="text-muted" style="font-size:0.75rem;">Plan Name</div>
                <h5 class="fw-bold m-0 mt-1" id="consSubPlan">Trial / Free</h5>
              </div>
            </div>
            <div class="col-md-3">
              <div class="p-3" style="background:#f8f9fa; border-radius:0.5rem; border:1px solid #e9ecef;">
                <div class="text-muted" style="font-size:0.75rem;">Seats Purchased (Used)</div>
                <h5 class="fw-bold m-0 mt-1" id="consSubSeats">1 (1)</h5>
              </div>
            </div>
            <div class="col-md-3">
              <div class="p-3" style="background:#f8f9fa; border-radius:0.5rem; border:1px solid #e9ecef;">
                <div class="text-muted" style="font-size:0.75rem;">Resume Credits</div>
                <h5 class="fw-bold m-0 mt-1" id="consSubResumeCredits">0</h5>
              </div>
            </div>
            <div class="col-md-3">
              <div class="p-3" style="background:#f8f9fa; border-radius:0.5rem; border:1px solid #e9ecef;">
                <div class="text-muted" style="font-size:0.75rem;">Unlock Credits</div>
                <h5 class="fw-bold m-0 mt-1" id="consSubUnlockCredits">0</h5>
              </div>
            </div>
          </div>
        </div>

        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-receipt-cutoff text-success me-2"></i>Invoice History</h5>
          <div class="table-responsive">
            <table class="admin-table" id="consBillingTable">
              <thead>
                <tr>
                  <th>Invoice #</th>
                  <th>Plan Type</th>
                  <th>Amount</th>
                  <th>GST Amount</th>
                  <th>Total Amount</th>
                  <th>Status</th>
                  <th>Due Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="consBillingBody">
                <tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view invoices.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ===== SUB-TAB 8: REPORTS ===== -->
      <div id="cons-reports" class="cons-view">
        <div class="admin-card">
          <h5 class="admin-card-title mb-3"><i class="bi bi-bar-chart-line text-primary me-2"></i>Generate Reports</h5>
          <div class="row g-3 mb-4">
            <div class="col-md-3">
              <label class="form-label-premium">Report Type</label>
              <select class="form-select admin-form-control" id="consReportType">
                <option value="consultancy">All Consultancies Directory</option>
                <option value="recruiter">Agency Recruiters Team</option>
                <option value="job">Jobs Summary Report</option>
                <option value="candidate">Candidate Submission Pipeline</option>
                <option value="placement">Successful Placements</option>
                <option value="revenue">Invoices & Billings</option>
              </select>
            </div>
            <div class="col-md-3" id="consReportAgencyContainer" style="display:none;">
              <label class="form-label-premium">Recruitment Agency</label>
              <select class="form-select admin-form-control" id="consReportAgencyId">
                <option value="">Select Agency</option>
                <?php foreach ($consultanciesList as $ac): ?>
                  <option value="<?php echo $ac->id; ?>"><?php echo htmlspecialchars($ac->name); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label-premium">Date From</label>
              <input type="date" class="admin-form-control" id="consReportFrom">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
              <button class="btn btn-primary flex-grow-1" style="background:#6c5ce7; border:none;" type="button" onclick="generateConsReport()"><i class="bi bi-file-earmark-bar-graph me-1"></i>Generate</button>
              <button class="btn btn-outline-secondary" type="button" onclick="exportConsCSV('report')"><i class="bi bi-file-earmark-arrow-down me-1"></i>CSV</button>
            </div>
          </div>
          <div id="consReportOutput" class="p-4 text-center text-muted" style="background:#f8f9fa; border-radius:0.5rem; border:1px dashed var(--admin-border); min-height:220px;">
            <i class="bi bi-clipboard2-data" style="font-size:3rem; display:block; margin-bottom:1rem;"></i>
            <h6>Select report type parameters and click "Generate".</h6>
            <p class="mb-0">Reports can be filtered by agency and exported to CSV files.</p>
          </div>
        </div>
      </div>
    </div><!-- /view-consultancies -->

    <!-- ====================================================
         MODALS FOR CONSULTANCY MANAGEMENT MODULE
    ==================================================== -->

    <!-- 1. Add Consultancy Modal -->
    <div id="consAddModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:680px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-briefcase-fill me-2"></i>Add New Consultancy Agency</h5>
        </div>
        <form id="consAddForm" style="padding:1.5rem;" enctype="multipart/form-data">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label-premium">Agency Name *</label>
              <input type="text" class="admin-form-control" name="name" required placeholder="Recruitment company name">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Owner Full Name *</label>
              <input type="text" class="admin-form-control" name="owner_name" required placeholder="Owner or primary user name">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Owner Email ID *</label>
              <input type="email" class="admin-form-control" name="email" required placeholder="owner@agency.com">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Mobile Contact</label>
              <input type="text" class="admin-form-control" name="mobile" placeholder="Mobile phone no.">
            </div>
            <div class="col-12">
              <label class="form-label-premium">Office Address</label>
              <input type="text" class="admin-form-control" name="address" placeholder="Physical office details">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">GST Identification No.</label>
              <input type="text" class="admin-form-control" name="gst_number" placeholder="Tax registration GSTIN">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Agency Website</label>
              <input type="url" class="admin-form-control" name="website" placeholder="https://...">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">GST Rate/Cycle Commission Setup</label>
              <select class="form-select admin-form-control" name="payment_type">
                <option value="Percentage">Percentage Commission</option>
                <option value="Flat Fee">Flat Fee</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Payout Rate / Fee</label>
              <input type="number" step="0.01" class="admin-form-control" name="payout_rate" placeholder="0.00">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Logo Upload</label>
              <input type="file" class="form-control admin-form-control" name="logo" accept="image/*">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Assign Account Manager</label>
              <select class="form-select admin-form-control" name="assigned_manager_id">
                <option value="">Select Manager</option>
                <?php foreach ($managers as $mgr): ?>
                  <option value="<?php echo $mgr['id']; ?>"><?php echo htmlspecialchars($mgr['full_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('consAddModal').style.display='none'">Cancel</button>
            <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border:none;"><i class="bi bi-check-lg me-1"></i>Save Agency</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 2. Edit Consultancy Modal -->
    <div id="consEditModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:680px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-pencil-fill me-2"></i>Edit Consultancy Agency</h5>
        </div>
        <form id="consEditForm" style="padding:1.5rem;" enctype="multipart/form-data">
          <input type="hidden" name="id" id="editConsId">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label-premium">Agency Name *</label>
              <input type="text" class="admin-form-control" name="name" id="editConsName" required>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Owner Name *</label>
              <input type="text" class="admin-form-control" name="owner_name" id="editConsOwner" required>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Mobile Contact</label>
              <input type="text" class="admin-form-control" name="mobile" id="editConsMobile">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Office Address</label>
              <input type="text" class="admin-form-control" name="address" id="editConsAddress">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">GST Identification No.</label>
              <input type="text" class="admin-form-control" name="gst_number" id="editConsGst">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Agency Website</label>
              <input type="url" class="admin-form-control" name="website" id="editConsWebsite">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Payment Type</label>
              <select class="form-select admin-form-control" name="payment_type" id="editConsPaymentType">
                <option value="Percentage">Percentage</option>
                <option value="Flat Fee">Flat Fee</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Payout Rate</label>
              <input type="number" step="0.01" class="admin-form-control" name="payout_rate" id="editConsPayoutRate">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Account Manager</label>
              <select class="form-select admin-form-control" name="assigned_manager_id" id="editConsManager">
                <option value="">Select Manager</option>
                <?php foreach ($managers as $mgr): ?>
                  <option value="<?php echo $mgr['id']; ?>"><?php echo htmlspecialchars($mgr['full_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Logo File</label>
              <input type="file" class="form-control admin-form-control" name="logo" accept="image/*">
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('consEditModal').style.display='none'">Cancel</button>
            <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border:none;"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 3. Add Recruiter Modal -->
    <div id="consAddRecruiterModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:520px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Add Recruiter to Team</h5>
        </div>
        <form id="consAddRecruiterForm" style="padding:1.5rem;">
          <input type="hidden" name="consultancy_id" id="recruiterConsId">
          <input type="hidden" name="action" value="add">
          <div class="row g-3">
            <div class="col-md-12">
              <label class="form-label-premium">Recruiter Full Name *</label>
              <input type="text" class="admin-form-control" name="name" required placeholder="Enter name">
            </div>
            <div class="col-md-12">
              <label class="form-label-premium">Email Address *</label>
              <input type="email" class="admin-form-control" name="email" required placeholder="Enter email">
            </div>
            <div class="col-md-12">
              <label class="form-label-premium">Mobile Contact</label>
              <input type="text" class="admin-form-control" name="mobile" placeholder="Enter mobile no.">
            </div>
            <div class="col-md-12">
              <label class="form-label-premium">Designation / Role</label>
              <input type="text" class="admin-form-control" name="designation" placeholder="e.g. Lead Recruiter" value="Recruiter">
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('consAddRecruiterModal').style.display='none'">Cancel</button>
            <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border:none;"><i class="bi bi-check-lg me-1"></i>Add Member</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 4. Upgrade Plan / Seats Credits Modal -->
    <div id="consCreditsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:520px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-wallet2 me-2"></i>Upgrade Subscription Plan & Credits</h5>
        </div>
        <form id="consCreditsForm" style="padding:1.5rem;">
          <input type="hidden" name="id" id="creditsConsId">
          <div class="row g-3">
            <div class="col-md-12">
              <label class="form-label-premium">Upgrade Subscription Plan</label>
              <select class="form-select admin-form-control" name="plan_id" id="creditsPlanId">
                <option value="">Keep Current Plan</option>
                <option value="1">ATS Starter ($49/mo)</option>
                <option value="2">ATS Growth ($149/mo)</option>
                <option value="3">VMS Premium ($299/mo)</option>
                <option value="4">Talent Cloud Pro ($199/mo)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Add Purchased Seats</label>
              <input type="number" class="admin-form-control" name="seats_purchased" id="creditsSeats" value="1">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Resume Credits</label>
              <input type="number" class="admin-form-control" name="resume_credits" id="creditsResume" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Job Post Credits</label>
              <input type="number" class="admin-form-control" name="job_credits" id="creditsJobs" value="0">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Unlock Contact Credits</label>
              <input type="number" class="admin-form-control" name="unlock_credits" id="creditsUnlock" value="0">
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('consCreditsModal').style.display='none'">Cancel</button>
            <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border:none;"><i class="bi bi-check-lg me-1"></i>Apply Upgrades</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 5. Log Invoice Modal -->
    <div id="consInvoiceModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:520px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-receipt me-2"></i>Log Consultancy Invoice</h5>
        </div>
        <form id="consInvoiceForm" style="padding:1.5rem;">
          <input type="hidden" name="action" value="create">
          <input type="hidden" name="consultancy_id" id="invoiceConsId">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label-premium">Invoice Number *</label>
              <input type="text" class="admin-form-control" name="invoice_number" required placeholder="e.g. INV-CONS-101">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Due Date *</label>
              <input type="date" class="admin-form-control" name="due_date" required>
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">Base Amount (₹) *</label>
              <input type="number" step="0.01" class="admin-form-control" name="amount" required placeholder="0.00">
            </div>
            <div class="col-md-6">
              <label class="form-label-premium">GST Tax Amount (₹)</label>
              <input type="number" step="0.01" class="admin-form-control" name="gst_amount" value="0.00">
            </div>
            <div class="col-md-12">
              <label class="form-label-premium">Payment Status</label>
              <select class="form-select admin-form-control" name="status">
                <option value="unpaid">Unpaid</option>
                <option value="paid">Paid</option>
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('consInvoiceModal').style.display='none'">Cancel</button>
            <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border:none;"><i class="bi bi-check-lg me-1"></i>Log Invoice</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 6. Consultancy Details Modal -->
    <div id="consDetailsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:720px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold" id="detailConsHeader"><i class="bi bi-building me-2"></i>Agency Profile Details</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('consDetailsModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <div style="padding:1.5rem; max-height: 520px; overflow-y: auto;">
          <div class="row g-3">
            <div class="col-md-6 border-end">
              <h6 class="fw-bold text-primary mb-2">Basic Info</h6>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Agency Name:</span> <strong id="detConsName"></strong></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Owner/Contact:</span> <strong id="detConsOwner"></strong></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Email:</span> <span id="detConsEmail"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Mobile:</span> <span id="detConsMobile"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">GSTIN:</span> <span id="detConsGst"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Address:</span> <span id="detConsAddress"></span></p>
            </div>
            <div class="col-md-6">
              <h6 class="fw-bold text-success mb-2">Platform Engagement</h6>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Active Recruiters:</span> <span id="detConsRecs"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Active Jobs:</span> <span id="detConsJobs"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Mapped Clients:</span> <span id="detConsClients"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Candidates Submitted:</span> <span id="detConsCandidates"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Total Placements:</span> <span id="detConsPlacements" class="badge bg-success"></span></p>
            </div>
            <div class="col-12 border-top pt-3">
              <h6 class="fw-bold text-warning mb-2">Subscription Details</h6>
              <div class="row g-2">
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Plan Type:</span> <strong id="detConsPlan"></strong></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Seat Limits:</span> <span id="detConsSeats"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Expiry Date:</span> <span id="detConsExpiry"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Resume Credits:</span> <span id="detConsResume"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Job Post Credits:</span> <span id="detConsJobCredits"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Unlock Credits:</span> <span id="detConsUnlock"></span></p></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- ====================================================
         COMPANY MANAGEMENT MODALS
    ==================================================== -->
    <!-- 1. Company Details Modal -->
    <div id="compDetailsModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:720px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #0984e3, #00cec9); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:space-between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold" id="detailCompHeader"><i class="bi bi-building me-2"></i>Company Profile Details</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('compDetailsModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <div style="padding:1.5rem; max-height: 520px; overflow-y: auto;">
          <div class="row g-3">
            <div class="col-md-6 border-end">
              <h6 class="fw-bold text-primary mb-2">Basic Info</h6>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Company Name:</span> <strong id="detCompName"></strong></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Website:</span> <span id="detCompWebsite"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Industry:</span> <span id="detCompIndustry"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">GST No:</span> <span id="detCompGst"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Address:</span> <span id="detCompAddress"></span></p>
            </div>
            <div class="col-md-6">
              <h6 class="fw-bold text-success mb-2">Contact & Engagement</h6>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Email ID:</span> <span id="detCompEmail"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Phone No:</span> <span id="detCompPhone"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Location:</span> <span id="detCompLocation"></span></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Total Jobs Posted:</span> <strong id="detCompTotalJobs"></strong></p>
              <p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Total Applications:</span> <strong id="detCompApps"></strong></p>
            </div>
            <div class="col-12 border-top pt-3">
              <h6 class="fw-bold text-warning mb-2">Subscription & Credits</h6>
              <div class="row g-2">
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Seats Limit:</span> <strong id="detCompSeats"></strong></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Resume Credits:</span> <span id="detCompResumeCredits"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Job Post Credits:</span> <span id="detCompJobCredits"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Unlock Credits:</span> <span id="detCompUnlockCredits"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Payment Type:</span> <span id="detCompPaymentType"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Payout Rate:</span> <span id="detCompPayoutRate"></span></p></div>
                <div class="col-md-4"><p class="mb-1" style="font-size:0.85rem;"><span class="text-muted">Payment Cycle:</span> <span id="detCompPaymentCycle"></span></p></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 2. Edit Company Modal -->
    <div id="compEditModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:760px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #0984e3, #00cec9); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:space-between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Company Profile</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('compEditModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="compEditForm" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="id" id="editCompId">
          <div style="padding:1.5rem; max-height: 480px; overflow-y: auto;">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">Company Name</label>
                  <input type="text" class="admin-form-control" name="company_name" id="editCompName" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">Website</label>
                  <input type="url" class="admin-form-control" name="website" id="editCompWebsite">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">Industry</label>
                  <input type="text" class="admin-form-control" name="industry" id="editCompIndustry">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">Phone</label>
                  <input type="text" class="admin-form-control" name="phone" id="editCompPhone">
                </div>
              </div>
              <div class="col-md-12">
                <div class="admin-form-group">
                  <label class="form-label-premium">Address</label>
                  <input type="text" class="admin-form-control" name="address" id="editCompAddress">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">Location</label>
                  <input type="text" class="admin-form-control" name="location" id="editCompLocation">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">GST No</label>
                  <input type="text" class="admin-form-control" name="gst_no" id="editCompGst">
                </div>
              </div>
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label class="form-label-premium">Payment Type</label>
                  <select class="form-select admin-form-control" name="payment_type" id="editCompPaymentType">
                    <option value="Percentage">Percentage</option>
                    <option value="Flat Fee">Flat Fee</option>
                  </select>
                </div>
              </div>
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label class="form-label-premium">Payout Rate</label>
                  <input type="number" step="0.01" class="admin-form-control" name="payout_rate" id="editCompPayoutRate">
                </div>
              </div>
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label class="form-label-premium">Payment Cycle</label>
                  <select class="form-select admin-form-control" name="payment_cycle" id="editCompPaymentCycle">
                    <option value="30 Days">30 Days</option>
                    <option value="15 Days">15 Days</option>
                    <option value="45 Days">45 Days</option>
                    <option value="60 Days">60 Days</option>
                    <option value="Immediate">Immediate</option>
                  </select>
                </div>
              </div>
              <div class="col-md-3">
                <div class="admin-form-group">
                  <label class="form-label-premium">Seats Purchased</label>
                  <input type="number" class="admin-form-control" name="seats_purchased" id="editCompSeatsPurchased">
                </div>
              </div>
              <div class="col-md-3">
                <div class="admin-form-group">
                  <label class="form-label-premium">Resume Credits</label>
                  <input type="number" class="admin-form-control" name="resume_credits" id="editCompResumeCredits">
                </div>
              </div>
              <div class="col-md-3">
                <div class="admin-form-group">
                  <label class="form-label-premium">Job Post Credits</label>
                  <input type="number" class="admin-form-control" name="job_credits" id="editCompJobCredits">
                </div>
              </div>
              <div class="col-md-3">
                <div class="admin-form-group">
                  <label class="form-label-premium">Unlock Credits</label>
                  <input type="number" class="admin-form-control" name="unlock_credits" id="editCompUnlockCredits">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">New Logo File</label>
                  <input type="file" class="form-control" name="logo" accept="image/*">
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label class="form-label-premium">New GST Cert File</label>
                  <input type="file" class="form-control" name="gst_certificate" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx">
                </div>
              </div>
            </div>
          </div>
          <div style="background:#f8f9fa; padding:1rem 1.5rem; display:flex; justify-content:end; gap:0.5rem; border-top:1px solid #eee;">
            <button class="btn btn-secondary btn-sm" type="button" onclick="document.getElementById('compEditModal').style.display='none'">Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit" style="background:#0984e3;">Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 3. Add Recruiter Modal -->
    <div id="compAddRecruiterModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:500px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #0984e3, #00cec9); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:space-between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Add Recruiter to Team</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('compAddRecruiterModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="compAddRecruiterForm" method="POST">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="company_id" id="recruiterCompId">
          <div style="padding:1.5rem;">
            <div class="admin-form-group">
              <label class="form-label-premium">Recruiter Full Name</label>
              <input type="text" class="admin-form-control" name="name" required placeholder="Enter recruiter name">
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">Email Address</label>
              <input type="email" class="admin-form-control" name="email" required placeholder="recruiter@company.com">
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">Mobile Number</label>
              <input type="text" class="admin-form-control" name="mobile" placeholder="Phone/Mobile Number">
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">Designation / Role</label>
              <input type="text" class="admin-form-control" name="designation" value="Recruiter">
            </div>
          </div>
          <div style="background:#f8f9fa; padding:1rem 1.5rem; display:flex; justify-content:end; gap:0.5rem; border-top:1px solid #eee;">
            <button class="btn btn-secondary btn-sm" type="button" onclick="document.getElementById('compAddRecruiterModal').style.display='none'">Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit" style="background:#0984e3;">Add Recruiter</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 4. Client Mapping Modal -->
    <div id="compClientMappingModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:500px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #0984e3, #00cec9); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:space-between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-link-45deg me-2"></i>Map Admins to Client</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('compClientMappingModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="compClientMappingForm" method="POST">
          <input type="hidden" name="id" id="mapCompId">
          <div style="padding:1.5rem;">
            <div class="admin-form-group">
              <label class="form-label-premium">Assign Account Manager</label>
              <select class="form-select admin-form-control" name="assigned_manager_id" id="mapCompManager">
                <option value="">Select manager</option>
                <?php foreach ($managers as $mgr): ?>
                  <option value="<?php echo $mgr['id']; ?>"><?php echo htmlspecialchars($mgr['full_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">Assign Platform Recruiter</label>
              <select class="form-select admin-form-control" name="assigned_recruiter_id" id="mapCompRecruiter">
                <option value="">Select recruiter</option>
                <?php foreach ($recruiters as $rec): ?>
                  <option value="<?php echo $rec['id']; ?>"><?php echo htmlspecialchars($rec['full_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div style="background:#f8f9fa; padding:1rem 1.5rem; display:flex; justify-content:end; gap:0.5rem; border-top:1px solid #eee;">
            <button class="btn btn-secondary btn-sm" type="button" onclick="document.getElementById('compClientMappingModal').style.display='none'">Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit" style="background:#0984e3;">Save Mapping</button>
          </div>
        </form>
      </div>
    </div>

    <!-- 5. Log Invoice Modal -->
    <div id="compInvoiceModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9998; align-items:center; justify-content:center;">
      <div style="background:#fff; border-radius:0.75rem; width:100%; max-width:480px; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden;">
        <div style="background:linear-gradient(135deg, #0984e3, #00cec9); padding:1.25rem 1.5rem; color:#fff; display:flex; justify-content:space-between; align-items:center;">
          <h5 style="margin:0; color:#fff;" class="fw-bold"><i class="bi bi-file-earmark-plus me-2"></i>Log Company Invoice</h5>
          <button class="btn btn-sm btn-light" type="button" onclick="document.getElementById('compInvoiceModal').style.display='none'"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="compInvoiceForm" method="POST">
          <input type="hidden" name="company_id" id="invoiceCompId">
          <div style="padding:1.5rem;">
            <div class="admin-form-group">
              <label class="form-label-premium">Base Amount (INR)</label>
              <input type="number" step="0.01" class="admin-form-control" name="amount" required placeholder="0.00" oninput="calculateCompGst(this.value)">
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">GST Amount (18%)</label>
              <input type="number" step="0.01" class="admin-form-control" name="gst_amount" id="invoiceCompGst" required placeholder="0.00">
            </div>
            <div class="admin-form-group">
              <label class="form-label-premium">Payment Due Date</label>
              <input type="date" class="admin-form-control" name="due_date" required>
            </div>
          </div>
          <div style="background:#f8f9fa; padding:1rem 1.5rem; display:flex; justify-content:end; gap:0.5rem; border-top:1px solid #eee;">
            <button class="btn btn-secondary btn-sm" type="button" onclick="document.getElementById('compInvoiceModal').style.display='none'">Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit" style="background:#0984e3;">Generate & Log</button>
          </div>
        </form>
      </div>
    </div>

    <!-- JOB APPLICATIONS VIEW -->
    <div id="view-applications" class="admin-view">
      <div class="admin-page-header admin-page-header-purple">
        <div>
          <h2><i class="bi bi-people-fill"></i> Job Applications</h2>
          <p>Manage job applications and candidate information.</p>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-light btn-sm"><i class="bi bi-grid"></i> Bulk Actions</button>
          <button class="btn btn-light btn-sm"><i class="bi bi-file-earmark-excel"></i> Export All</button>
          <button class="btn btn-light btn-sm"><i class="bi bi-envelope"></i> Send Email</button>
        </div>
      </div>

      <div class="admin-card">
        <h6 class="mb-3 text-muted"><i class="bi bi-funnel"></i> Applications Management</h6>
        
        <div class="filter-row">
          <input type="date" class="form-control" style="width:160px;">
          <input type="date" class="form-control" style="width:160px;">
          <select class="form-select" style="width:180px;"><option>All Companies</option></select>
          <select class="form-select" style="width:180px;"><option>All Jobs</option></select>
          <select class="form-select" style="width:180px;"><option>All Recruiters</option></select>
          <select class="form-select" style="width:180px;"><option>All Status</option></select>
          <input type="text" class="form-control flex-grow-1" placeholder="Search candidates, job">
          <button class="btn btn-outline-secondary"><i class="bi bi-funnel"></i> Clear Filters</button>
        </div>

        <div class="stats-row">
          <div class="stat-pill"><i class="bi bi-clock text-warning"></i> <span class="num">24</span> Feedback Awaited</div>
          <div class="stat-pill"><i class="bi bi-person text-info"></i> <span class="num">0</span> Interview</div>
          <div class="stat-pill"><i class="bi bi-person-check text-success"></i> <span class="num">0</span> Joined</div>
          <div class="stat-pill"><i class="bi bi-award text-primary"></i> <span class="num">0</span> Offer Released</div>
          <div class="stat-pill"><i class="bi bi-x-circle text-danger"></i> <span class="num">1</span> Rejected</div>
          <div class="stat-pill"><i class="bi bi-hourglass text-secondary"></i> <span class="num">0</span> Pending Client</div>
        </div>

        <div class="d-flex justify-content-between mb-3 align-items-center">
          <div>Show <select class="form-select form-select-sm d-inline-block w-auto"><option>25</option></select> entries</div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th><input type="checkbox" class="form-check-input"></th>
                <th>Candidate</th>
                <th>Recruiter</th>
                <th>Job</th>
                <th>Company</th>
                <th>Applied</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><input type="checkbox" class="form-check-input"></td>
                <td>
                  <div class="cell-candidate">
                    <div class="cell-avatar">GR</div>
                    <div class="cell-details">
                      <h6>Gregorybum</h6>
                      <p><i class="bi bi-envelope"></i> edfgbgfre@gmail.com</p>
                      <p><i class="bi bi-telephone"></i> 81134761176</p>
                      <p><i class="bi bi-calendar"></i> No date</p>
                      <p><i class="bi bi-person"></i> Fresher</p>
                      <p><i class="bi bi-currency-rupee"></i> Current: | Expected: N/A</p>
                      <p><i class="bi bi-geo-alt"></i> Malaysia</p>
                    </div>
                  </div>
                </td>
                <td><span class="text-muted">No recruiter assigned</span></td>
                <td>
                  <div class="cell-details">
                    <h6>Java Full Stack Developer</h6>
                    <p><i class="bi bi-geo-alt"></i> Bangalore</p>
                    <p><i class="bi bi-currency-rupee"></i> 22</p>
                    <p><i class="bi bi-briefcase"></i> 1</p>
                  </div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="width:30px;height:30px;background:#f8f9fa;border-radius:4px;"></div>
                    <div>
                      <h6 class="mb-0" style="font-size:0.875rem;">prwtyin</h6>
                      <small class="text-muted">Pune - India</small>
                    </div>
                  </div>
                </td>
                <td>Mar 29, 2026<br><small class="text-muted">12:02 PM</small></td>
                <td><button class="btn btn-sm btn-warning dropdown-toggle" style="font-size:0.75rem;"><i class="bi bi-clock"></i> Feedback Awaited</button></td>
                <td>
                  <div class="btn-group">
                    <button class="btn btn-sm btn-outline-info"><i class="bi bi-link"></i></button>
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-files"></i></button>
                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-download"></i></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- OFFER RELEASED VIEW -->
    <div id="view-offer-released" class="admin-view">
      <div class="admin-page-header admin-page-header-purple">
        <div>
          <h2><i class="bi bi-award"></i> Offer Released</h2>
          <p>Manage job applications and candidate information.</p>
        </div>
      </div>

      <div class="admin-card">
        <h6 class="mb-3 text-muted"><i class="bi bi-funnel"></i> Offer Released Management</h6>
        
        <div class="d-flex justify-content-between mb-3 align-items-center">
          <div>Show <select class="form-select form-select-sm d-inline-block w-auto"><option>25</option></select> entries</div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr style="background:#f8f9fa;">
                <th>#</th>
                <th>Candidate</th>
                <th>Recruiter</th>
                <th>Job Details</th>
                <th>Company</th>
                <th>Application Date</th>
                <th>Offer Detail</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><input type="checkbox" class="form-check-input"></td>
                <td>
                  <div class="cell-candidate">
                    <div class="cell-avatar">AK</div>
                    <div class="cell-details">
                      <h6>Akanksha nanaware</h6>
                      <p><i class="bi bi-envelope"></i> akankshananaware27@gmail.com</p>
                      <p><i class="bi bi-telephone"></i> 8678360919</p>
                      <p><i class="bi bi-calendar"></i> No date</p>
                      <p><i class="bi bi-person"></i> Fresher</p>
                      <p><i class="bi bi-currency-rupee"></i> Current: 22,000 | Expected: N/A</p>
                      <p><i class="bi bi-geo-alt"></i> Pune</p>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-candidate">
                    <div class="cell-avatar cell-avatar-dark">NI</div>
                    <div class="cell-details">
                      <h6>Nisha Gurav</h6>
                      <p><i class="bi bi-envelope"></i> hmshagurav18@gmail.com</p>
                      <p><i class="bi bi-telephone"></i> 7350316974</p>
                    </div>
                  </div>
                </td>
                <td>
                  <div class="cell-details">
                    <h6>Customer Success Associate</h6>
                    <p><i class="bi bi-geo-alt"></i> Pune</p>
                    <p><i class="bi bi-currency-rupee"></i> 3 - 4.2 LPA</p>
                    <p><i class="bi bi-briefcase"></i> 1</p>
                  </div>
                </td>
                <td>
                  <div class="d-flex align-items-start gap-2">
                    <div style="width:30px;height:30px;background:#f8f9fa;border-radius:4px;display:flex;align-items:center;justify-content:center;"><i class="bi bi-building"></i></div>
                    <div class="cell-details">
                      <h6>Aatmanirbhar Facility Management Pvt. Ltd</h6>
                      <p>First Floor 91 Krishan Kunj, Laxmi Nagar, New Delhi-110092</p>
                    </div>
                  </div>
                </td>
                <td>Nov 21, 2025<br><small class="text-muted">08:54 AM</small></td>
                <td>
                  <div class="cell-details">
                    <p>Joining Date:</p>
                    <p>Offer Date:</p>
                    <p>Offer Salary:</p>
                  </div>
                </td>
                <td>
                  <button class="btn btn-sm btn-primary" style="background:var(--admin-primary); border:none;"><i class="bi bi-eye"></i></button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div id="view-recruiters" class="admin-view">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="admin-page-header mb-0" style="flex:1; margin-right: 2rem;">
          <h2>Manage Recruiters</h2>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-admin-primary" style="background:#6c5ce7;" onclick="openAssignManagerModal()"><i class="bi bi-person-plus-fill"></i> Assign To Manager</button>
          <button class="btn btn-admin-primary" style="background:#00b894;" onclick="openAddRecruiterModal()"><i class="bi bi-plus"></i> Add Recruiter</button>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-table-toolbar">
          <div class="admin-btn-group">
            <button class="btn">Copy</button>
            <button class="btn">CSV</button>
            <button class="btn">Print</button>
          </div>
          <div>
            <input type="text" class="admin-search-input" id="recruitersSearchInput" placeholder="Search recruiters" oninput="filterRecruitersTable()">
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width: 40px;"><input type="checkbox" id="checkAllRecruiters" onclick="toggleSelectAllRecruiters(this)"></th>
                <th>ID</th>
                <th>Recruiter</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Applications</th>
                <th>Manager</th>
                <th>Status</th>
                <th>Joined</th>
              </tr>
            </thead>
            <tbody id="recruitersTableBody">
              <!-- Loaded dynamically via JS -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal: Add Recruiter -->
      <div class="modal fade" id="adminAddRecruiterModal" tabindex="-1" aria-labelledby="adminAddRecruiterModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #00b894, #55efc4); color: white;">
              <h5 class="modal-title fw-bold" id="adminAddRecruiterModalLabel" style="color:white;"><i class="bi bi-person-plus-fill me-2"></i> Add New Recruiter</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adminAddRecruiterForm" onsubmit="submitAdminAddRecruiterForm(event)">
              <input type="hidden" name="action" value="add">
              <div class="modal-body">
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Full Name <span class="text-danger">*</span></label>
                  <input type="text" class="admin-form-control" name="full_name" placeholder="Enter full name" required>
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Email Address <span class="text-danger">*</span></label>
                  <input type="email" class="admin-form-control" name="email" placeholder="Enter email address" required>
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Phone Number</label>
                  <input type="text" class="admin-form-control" name="phone" placeholder="Enter phone number">
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Password <span class="text-danger">*</span></label>
                  <input type="password" class="admin-form-control" name="password" placeholder="Enter password (min 6 characters)" minlength="6" required>
                </div>
                <div class="admin-form-group mb-0">
                  <label class="form-label-premium">Assign to Manager (Optional)</label>
                  <select class="form-select admin-form-control" name="manager_id" id="addRecruiterManager">
                    <option value="">Select Manager</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" style="background:#00b894; border-color:#00b894; color:#fff;">Add Recruiter</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal: Assign Manager -->
      <div class="modal fade" id="adminAssignManagerModal" tabindex="-1" aria-labelledby="adminAssignManagerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #6c5ce7, #a29bfe); color: white;">
              <h5 class="modal-title fw-bold" id="adminAssignManagerModalLabel" style="color:white;"><i class="bi bi-person-plus-fill me-2"></i> Assign Recruiter(s) to Manager</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adminAssignManagerForm" onsubmit="submitAdminAssignManagerForm(event)">
              <input type="hidden" name="action" value="assign">
              <input type="hidden" name="recruiter_ids" id="assignRecruiterIds">
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label-premium text-muted">Selected Recruiters</label>
                  <div id="selectedRecruitersList" class="p-2 border rounded bg-light" style="max-height:120px; overflow-y:auto; font-size:0.9rem;">
                    <!-- Selected recruiters list -->
                  </div>
                </div>
                <div class="admin-form-group mb-0">
                  <label class="form-label-premium">Select Manager <span class="text-danger">*</span></label>
                  <select class="form-select admin-form-control" name="manager_id" id="assignRecruiterManager" required>
                    <option value="">Select Manager</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border-color:#6c5ce7; color:#fff;">Assign Manager</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- VENDORS VIEW -->
    <div id="view-vendors" class="admin-view">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="admin-page-header mb-0" style="flex:1; margin-right: 2rem;">
          <h2>Manage Vendors</h2>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-admin-primary" style="background:#6c5ce7;"><i class="bi bi-building-fill-add"></i> Assign To Company</button>
          <button class="btn btn-admin-primary" style="background:#00b894;"><i class="bi bi-plus"></i> Add Vendor</button>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-table-toolbar">
          <div class="admin-btn-group">
            <button class="btn">Copy</button>
            <button class="btn">CSV</button>
            <button class="btn">Print</button>
          </div>
          <div>
            <input type="text" class="admin-search-input" placeholder="Search vendors">
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>#</th>
                <th>ID</th>
                <th>Vendor</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Assigned Companies</th>
                <th>Payout Rate</th>
                <th>Status</th>
                <th>Joined</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><i class="bi bi-plus-circle text-success"></i></td>
                <td>301</td>
                <td>
                  <div class="user-cell">
                    <div class="user-avatar" style="background:#0984e3; color: white;"><i class="bi bi-shop"></i></div>
                    <div class="user-info"><strong>Pradeep Gupta</strong><span>Vendor Partner</span></div>
                  </div>
                </td>
                <td>vendor@rikso.com</td>
                <td>9876543210</td>
                <td>
                  <span class="badge bg-primary" style="font-size:0.7rem; font-weight:normal;">IBM</span>
                  <span class="badge bg-secondary" style="font-size:0.7rem; font-weight:normal;">mymoneymantra</span>
                </td>
                <td><span class="fw-bold">12%</span></td>
                <td><span class="status-badge status-active">Active ▾</span></td>
                <td>Dec 01, 2025</td>
              </tr>
              <tr>
                <td><i class="bi bi-plus-circle text-success"></i></td>
                <td>302</td>
                <td>
                  <div class="user-cell">
                    <div class="user-avatar" style="background:#e17055; color: white;"><i class="bi bi-shop"></i></div>
                    <div class="user-info"><strong>Rajesh Kumar</strong><span>Freelance Agency</span></div>
                  </div>
                </td>
                <td>rajesh.kumar@agency.com</td>
                <td>9123456789</td>
                <td>
                  <span class="badge bg-success" style="font-size:0.7rem; font-weight:normal;">extedgeecommerce</span>
                </td>
                <td><span class="fw-bold">8%</span></td>
                <td><span class="status-badge status-active">Active ▾</span></td>
                <td>Jan 15, 2026</td>
              </tr>
              <tr>
                <td><i class="bi bi-plus-circle text-success"></i></td>
                <td>303</td>
                <td>
                  <div class="user-cell">
                    <div class="user-avatar" style="background:#00b894; color: white;"><i class="bi bi-shop"></i></div>
                    <div class="user-info"><strong>Anjali Sharma</strong><span>Hiring Vendor</span></div>
                  </div>
                </td>
                <td>anjali@talentcloud.in</td>
                <td>9898989898</td>
                <td>
                  <span class="badge bg-warning text-dark" style="font-size:0.7rem; font-weight:normal;">Orangebits</span>
                </td>
                <td><span class="fw-bold">10%</span></td>
                <td><span class="status-badge status-inactive">Inactive ▾</span></td>
                <td>Feb 20, 2026</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MANAGERS VIEW -->
    <div id="view-managers" class="admin-view">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="admin-page-header mb-0" style="flex:1; margin-right: 2rem;">
          <h2>Manage Account Managers</h2>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-admin-primary" style="background:#6c5ce7;" onclick="openAssignRecruitersModal()"><i class="bi bi-people-fill"></i> Assign Recruiters</button>
          <button class="btn btn-admin-primary" style="background:#00b894;" onclick="openAddManagerModal()"><i class="bi bi-person-plus-fill"></i> Add Manager</button>
        </div>
      </div>

      <div class="admin-card">
        <div class="admin-table-toolbar">
          <div class="admin-btn-group">
            <button class="btn">Copy</button>
            <button class="btn">CSV</button>
            <button class="btn">Print</button>
          </div>
          <div>
            <input type="text" class="admin-search-input" id="managersSearchInput" placeholder="Search managers" oninput="filterManagersTable()">
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width: 40px;"><input type="checkbox" id="checkAllManagers" onclick="toggleSelectAllManagers(this)"></th>
                <th>ID</th>
                <th>Account Manager</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Assigned Companies</th>
                <th>Assigned Recruiters</th>
                <th>Status</th>
                <th>Joined</th>
              </tr>
            </thead>
            <tbody id="managersTableBody">
              <!-- Loaded dynamically via JS -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal: Add Manager -->
      <div class="modal fade" id="adminAddManagerModal" tabindex="-1" aria-labelledby="adminAddManagerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #00b894, #55efc4); color: white;">
              <h5 class="modal-title fw-bold" id="adminAddManagerModalLabel" style="color:white;"><i class="bi bi-person-plus-fill me-2"></i> Add Account Manager</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adminAddManagerForm" onsubmit="submitAdminAddManagerForm(event)">
              <input type="hidden" name="action" value="add">
              <div class="modal-body">
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Full Name <span class="text-danger">*</span></label>
                  <input type="text" class="admin-form-control" name="full_name" placeholder="Enter full name" required>
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Email Address <span class="text-danger">*</span></label>
                  <input type="email" class="admin-form-control" name="email" placeholder="Enter email address" required>
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Phone Number</label>
                  <input type="text" class="admin-form-control" name="phone" placeholder="Enter phone number">
                </div>
                <div class="admin-form-group mb-3">
                  <label class="form-label-premium">Password <span class="text-danger">*</span></label>
                  <input type="password" class="admin-form-control" name="password" placeholder="Enter password (min 6 characters)" minlength="6" required>
                </div>
                <div class="admin-form-group mb-0">
                  <label class="form-label-premium">Manager Role / System Role <span class="text-danger">*</span></label>
                  <select class="form-select admin-form-control" name="role" required>
                    <option value="admin">System Admin</option>
                    <option value="sales_admin">Sales Admin</option>
                    <option value="finance_admin">Finance Admin</option>
                    <option value="delivery_admin">Delivery Admin</option>
                    <option value="employer">Employer / Client Manager</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" style="background:#00b894; border-color:#00b894; color:#fff;">Add Manager</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <!-- Modal: Assign Recruiters -->
      <div class="modal fade" id="adminAssignRecruitersModal" tabindex="-1" aria-labelledby="adminAssignRecruitersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #6c5ce7, #a29bfe); color: white;">
              <h5 class="modal-title fw-bold" id="adminAssignRecruitersModalLabel" style="color:white;"><i class="bi bi-people-fill me-2"></i> Assign Recruiters to Manager</h5>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="adminAssignRecruitersForm" onsubmit="submitAdminAssignRecruitersForm(event)">
              <input type="hidden" name="action" value="assign_recruiters">
              <input type="hidden" name="manager_id" id="assignManagerId">
              <div class="modal-body">
                <div class="mb-3">
                  <h6 class="fw-bold" id="assignRecruitersManagerName">Manager: -</h6>
                </div>
                <div class="admin-form-group mb-0">
                  <label class="form-label-premium">Select Recruiters</label>
                  <div id="recruitersCheckboxList" class="p-3 border rounded bg-light" style="max-height: 200px; overflow-y: auto;">
                    <!-- Recruiters list with checkboxes -->
                  </div>
                  <small class="text-muted mt-1 d-block">Uncheck any recruiter to remove association.</small>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" style="background:#6c5ce7; border-color:#6c5ce7; color:#fff;">Save Assignments</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <!-- CANDIDATES VIEW -->
    <div id="view-candidates" class="admin-view">
      <?php 
        $role = $_SESSION['role'] ?? 'super_admin';
        $userId = $_SESSION['user_id'] ?? 10;
        $scopeId = 0;
        $scopeType = 'all';
        $canCreate = 1;
        $canEdit = 1;
        $canDelete = 1;
        $canExport = 1;
        $canAssign = 1;
        $canMoveStage = 1;
      ?>
      <script>
        window.CAND_CONFIG = {
          role: "<?= $role ?>",
          userId: <?= (int)$userId ?>,
          scopeId: <?= (int)$scopeId ?>,
          scopeType: "<?= $scopeType ?>",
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



    <!-- SYSTEM SETTINGS VIEW -->
    <div id="view-system-settings" class="admin-view">
      <div class="admin-page-header">
        <h2><i class="bi bi-sliders"></i> System Settings</h2>
      </div>

      <div class="admin-card">
        <h4 class="admin-card-title">System Settings</h4>
        <form id="form-system-settings" onsubmit="saveSystemSettings(event)">
          <input type="hidden" name="settings_type" value="system">
          <div class="admin-form-group">
            <label>Website Name <span class="text-danger">*</span></label>
            <input type="text" class="admin-form-control" name="website_name" value="<?php echo htmlspecialchars($sysSettings['website_name'] ?? ''); ?>" required>
          </div>
          <div class="admin-form-group">
            <label>Website Title <span class="text-danger">*</span></label>
            <input type="text" class="admin-form-control" name="website_title" value="<?php echo htmlspecialchars($sysSettings['website_title'] ?? ''); ?>" required>
          </div>
          <div class="admin-form-group">
            <label>Website Keywords <small class="text-muted">(Comma-separated)</small></label>
            <input type="text" class="admin-form-control" name="website_keywords" value="<?php echo htmlspecialchars($sysSettings['website_keywords'] ?? ''); ?>" placeholder="e.g. DIJIT, ATS, hiring">
          </div>
          <div class="admin-form-group">
            <label>Website Description</label>
            <textarea class="admin-form-control" name="website_description" rows="3"><?php echo htmlspecialchars($sysSettings['website_description'] ?? ''); ?></textarea>
          </div>
          <div class="admin-form-group">
            <label>Author</label>
            <input type="text" class="admin-form-control" name="author" value="<?php echo htmlspecialchars($sysSettings['author'] ?? ''); ?>">
          </div>
          <div class="admin-form-group">
            <label>Slogan <span class="text-danger">*</span></label>
            <input type="text" class="admin-form-control" name="slogan" value="<?php echo htmlspecialchars($sysSettings['slogan'] ?? ''); ?>" required>
          </div>
          <button type="submit" class="btn-admin-primary mt-3">Save Settings</button>
        </form>
      </div>
    </div>

    <!-- WEBSITE SETTINGS VIEW -->
    <div id="view-website-settings" class="admin-view">
      <div class="admin-page-header">
        <h2><i class="bi bi-layout-text-window"></i> Website Settings</h2>
      </div>

      <div class="admin-tabs">
        <div class="admin-tab active" onclick="switchWebsiteTab(this, 'frontend')"><i class="bi bi-arrow-left float-start"></i> Frontend Settings</div>
        <div class="admin-tab" onclick="switchWebsiteTab(this, 'faqs')">Website FAQS</div>
        <div class="admin-tab" onclick="switchWebsiteTab(this, 'contact')">Contact Information</div>
        <div class="admin-tab" onclick="switchWebsiteTab(this, 'recaptcha')">Recaptcha</div>
        <div class="admin-tab" onclick="switchWebsiteTab(this, 'logo')">Logo & Images <i class="bi bi-arrow-right float-end"></i></div>
      </div>

      <!-- SUB-TAB 1: FRONTEND SETTINGS -->
      <div id="web-tab-frontend" class="web-tab-content">
        <div class="admin-card">
          <h4 class="admin-card-title">Frontend Website Settings</h4>
          <form id="form-website-settings" onsubmit="saveWebsiteSettings(event)">
            <input type="hidden" name="settings_type" value="website">
            <div class="row g-4">
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label>Banner Title <span class="text-danger">*</span></label>
                  <input type="text" class="admin-form-control" name="banner_title" value="<?php echo htmlspecialchars($sysSettings['banner_title'] ?? ''); ?>" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="admin-form-group">
                  <label>Banner Sub Title <span class="text-danger">*</span></label>
                  <input type="text" class="admin-form-control" name="banner_subtitle" value="<?php echo htmlspecialchars($sysSettings['banner_subtitle'] ?? ''); ?>" required>
                </div>
              </div>
              
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label>Facebook</label>
                  <input type="text" class="admin-form-control" name="facebook" value="<?php echo htmlspecialchars($sysSettings['facebook'] ?? ''); ?>">
                </div>
              </div>
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label>Twitter</label>
                  <input type="text" class="admin-form-control" name="twitter" value="<?php echo htmlspecialchars($sysSettings['twitter'] ?? ''); ?>">
                </div>
              </div>
              <div class="col-md-4">
                <div class="admin-form-group">
                  <label>Linkedin</label>
                  <input type="text" class="admin-form-control" name="linkedin" value="<?php echo htmlspecialchars($sysSettings['linkedin'] ?? ''); ?>">
                </div>
              </div>
            </div>
            
            <div class="admin-form-group mt-3">
              <label>Cookie Note</label>
              <textarea class="admin-form-control" name="cookie_note"><?php echo htmlspecialchars($sysSettings['cookie_note'] ?? ''); ?></textarea>
            </div>
            
            <div class="admin-form-group">
              <label>Cookie Status <span class="text-danger">*</span></label>
              <div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="cookie_status" id="cookieActive" value="active" <?php echo ($sysSettings['cookie_status'] ?? 'active') === 'active' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="cookieActive" style="color:var(--admin-primary);font-weight:600;">Active</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="cookie_status" id="cookieInactive" value="inactive" <?php echo ($sysSettings['cookie_status'] ?? 'active') === 'inactive' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="cookieInactive">Inactive</label>
                </div>
              </div>
            </div>

            <div class="admin-form-group">
              <label>Cookie Policy</label>
              <div class="admin-wysiwyg-toolbar">
                <button type="button" onclick="document.execCommand('bold',false,null)"><i class="bi bi-type-bold"></i></button>
                <button type="button" onclick="document.execCommand('italic',false,null)"><i class="bi bi-type-italic"></i></button>
                <button type="button" onclick="document.execCommand('underline',false,null)"><i class="bi bi-type-underline"></i></button>
                <button type="button">Nunito ▾</button>
                <button type="button"><i class="bi bi-fonts"></i> ▾</button>
                <button type="button" onclick="document.execCommand('insertUnorderedList',false,null)"><i class="bi bi-list-ul"></i></button>
                <button type="button" onclick="document.execCommand('insertOrderedList',false,null)"><i class="bi bi-list-ol"></i></button>
                <button type="button" onclick="const url=prompt('Enter URL:'); if(url) document.execCommand('createLink',false,url)"><i class="bi bi-link"></i></button>
              </div>
              <input type="hidden" name="cookie_policy" id="cookiePolicyInput">
              <div class="admin-wysiwyg-content" id="cookiePolicyEditor" contenteditable="true" style="min-height: 120px; border: 1px solid var(--admin-border); padding: 10px; border-radius: 0.25rem; background: #fff;">
                <?php echo $sysSettings['cookie_policy'] ?? '<h2>Cookie policy</h2>'; ?>
              </div>
            </div>
            <button type="submit" class="btn-admin-primary mt-3">Save Settings</button>
          </form>
        </div>
      </div>

      <!-- SUB-TAB 2: WEBSITE FAQS -->
      <div id="web-tab-faqs" class="web-tab-content" style="display:none;">
        <div class="admin-card">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="admin-card-title mb-0">Manage Website FAQs</h4>
            <button class="btn btn-sm btn-admin-primary" onclick="showAddFaqForm()"><i class="bi bi-plus"></i> Add FAQ</button>
          </div>

          <!-- Add/Edit FAQ form (collapsible/hidden by default) -->
          <div id="faqFormContainer" class="p-3 border rounded mb-4" style="display:none; background:#f8f9fa;">
            <h5 id="faqFormTitle" class="fw-bold mb-3">Add FAQ</h5>
            <input type="hidden" id="faqEditIndex" value="-1">
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Question <span class="text-danger">*</span></label>
              <input type="text" class="admin-form-control" id="faqQuestion" placeholder="e.g. How does subscription billing work?">
            </div>
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Answer <span class="text-danger">*</span></label>
              <textarea class="admin-form-control" id="faqAnswer" rows="3" placeholder="Enter answer details..."></textarea>
            </div>
            <div class="text-end">
              <button class="btn btn-sm btn-outline-secondary me-2" onclick="hideFaqForm()">Cancel</button>
              <button class="btn btn-sm btn-primary" onclick="saveFaqEntry()">Save FAQ</button>
            </div>
          </div>

          <!-- FAQ items list -->
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th style="width: 35%;">Question</th>
                  <th style="width: 50%;">Answer</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="faqsTableBody">
                <!-- Rendered dynamically -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- SUB-TAB 3: CONTACT INFORMATION -->
      <div id="web-tab-contact" class="web-tab-content" style="display:none;">
        <div class="admin-card">
          <h4 class="admin-card-title">Contact Information Settings</h4>
          <form id="form-contact-settings" onsubmit="saveContactSettings(event)">
            <input type="hidden" name="settings_type" value="contact">
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Contact Email <span class="text-danger">*</span></label>
              <input type="email" class="admin-form-control" name="contact_email" value="<?php echo htmlspecialchars($sysSettings['contact_email'] ?? ''); ?>" required>
            </div>
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Contact Phone <span class="text-danger">*</span></label>
              <input type="text" class="admin-form-control" name="contact_phone" value="<?php echo htmlspecialchars($sysSettings['contact_phone'] ?? ''); ?>" required>
            </div>
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Physical Office Address</label>
              <textarea class="admin-form-control" name="contact_address" rows="3"><?php echo htmlspecialchars($sysSettings['contact_address'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn-admin-primary mt-3">Save Contact Details</button>
          </form>
        </div>
      </div>

      <!-- SUB-TAB 4: RECAPTCHA SETTINGS -->
      <div id="web-tab-recaptcha" class="web-tab-content" style="display:none;">
        <div class="admin-card">
          <h4 class="admin-card-title">Google Recaptcha Integrations</h4>
          <form id="form-recaptcha-settings" onsubmit="saveRecaptchaSettings(event)">
            <input type="hidden" name="settings_type" value="recaptcha">
            
            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Google Recaptcha Status</label>
              <div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="recaptcha_status" id="captchaActive" value="active" <?php echo ($sysSettings['recaptcha_status'] ?? 'inactive') === 'active' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="captchaActive" style="color:var(--admin-primary);font-weight:600;">Enabled</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="recaptcha_status" id="captchaInactive" value="inactive" <?php echo ($sysSettings['recaptcha_status'] ?? 'inactive') === 'inactive' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="captchaInactive">Disabled</label>
                </div>
              </div>
            </div>

            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Recaptcha Site Key</label>
              <input type="text" class="admin-form-control" name="recaptcha_site_key" value="<?php echo htmlspecialchars($sysSettings['recaptcha_site_key'] ?? ''); ?>">
            </div>

            <div class="admin-form-group mb-3">
              <label class="form-label-premium">Recaptcha Secret Key</label>
              <input type="text" class="admin-form-control" name="recaptcha_secret_key" value="<?php echo htmlspecialchars($sysSettings['recaptcha_secret_key'] ?? ''); ?>">
            </div>

            <button type="submit" class="btn-admin-primary mt-3">Save Keys</button>
          </form>
        </div>
      </div>

      <!-- SUB-TAB 5: LOGO & IMAGES -->
      <div id="web-tab-logo" class="web-tab-content" style="display:none;">
        <div class="admin-card">
          <h4 class="admin-card-title">Website Branding Images</h4>
          <form id="form-logo-settings" onsubmit="saveLogoSettings(event)" enctype="multipart/form-data">
            <input type="hidden" name="settings_type" value="logo_upload">
            
            <div class="row g-4">
              <!-- Logo Upload Section -->
              <div class="col-md-6">
                <div class="border rounded p-4 text-center bg-light">
                  <h5 class="fw-bold mb-3">Website Logo</h5>
                  <div class="mb-3 d-flex align-items-center justify-content-center" style="height: 80px; background: #fff; border: 1px solid #ddd; border-radius: 0.35rem;">
                    <img id="logoPreview" src="<?php echo htmlspecialchars($sysSettings['logo_url'] ?? 'assets/img/logo.png'); ?>" alt="Logo Preview" style="max-height: 60px; max-width: 90%;">
                  </div>
                  <div class="admin-form-group mb-0">
                    <input type="file" class="form-control" name="logo" id="logoFileInput" accept="image/*" onchange="previewBrandingImage(this, 'logoPreview')">
                    <small class="text-muted d-block mt-2">Recommended size: 200px x 60px (PNG/SVG preferred)</small>
                  </div>
                </div>
              </div>

              <!-- Favicon Upload Section -->
              <div class="col-md-6">
                <div class="border rounded p-4 text-center bg-light">
                  <h5 class="fw-bold mb-3">Site Favicon</h5>
                  <div class="mb-3 d-flex align-items-center justify-content-center" style="height: 80px; background: #fff; border: 1px solid #ddd; border-radius: 0.35rem;">
                    <img id="favPreview" src="<?php echo htmlspecialchars($sysSettings['favicon_url'] ?? 'assets/img/favicon3.ico'); ?>" alt="Favicon Preview" style="max-height: 32px; max-width: 32px;">
                  </div>
                  <div class="admin-form-group mb-0">
                    <input type="file" class="form-control" name="favicon" id="favFileInput" accept="image/x-icon,image/png" onchange="previewBrandingImage(this, 'favPreview')">
                    <small class="text-muted d-block mt-2">Recommended: 32px x 32px (ICO or PNG format)</small>
                  </div>
                </div>
              </div>
            </div>

            <button type="submit" class="btn-admin-primary mt-4">Upload Images</button>
          </form>
        </div>
      </div>

    <!-- MANAGE PROFILE VIEW -->
    <div id="view-profile" class="admin-view">
      <div class="admin-page-header">
        <h2><i class="bi bi-person-circle"></i> Manage Profile</h2>
      </div>

      <div class="admin-card">
        <h4 class="admin-card-title">Basic Information</h4>
        <form>
          <div class="row g-4">
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>First Name</label>
                <input type="text" class="admin-form-control" value="Super">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Last Name</label>
                <input type="text" class="admin-form-control" value="Admin">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Email</label>
                <input type="email" class="admin-form-control" value="superadmin@gmail.com">
              </div>
            </div>
            
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Facebook Link</label>
                <input type="text" class="admin-form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Twitter Link</label>
                <input type="text" class="admin-form-control">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Linkedin Link</label>
                <input type="text" class="admin-form-control">
              </div>
            </div>

            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Title About Yourself</label>
                <input type="text" class="admin-form-control" placeholder="A Short Title About Yourself">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Skills</label>
                <input type="text" class="admin-form-control" placeholder="Write your skill and click the enter button">
              </div>
            </div>
            <div class="col-md-4">
              <div class="admin-form-group">
                <label>Photo <small>(The image size should be any square image)</small></label>
                <div class="d-flex align-items-center gap-2">
                  <div class="user-avatar" style="width:40px;height:40px;"><i class="bi bi-person"></i></div>
                  <div class="input-group">
                    <input type="text" class="form-control" placeholder="Choose File" readonly>
                    <button class="btn btn-outline-secondary" type="button">Browse</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="admin-form-group mt-3">
            <label>Biography</label>
            <div class="admin-wysiwyg-toolbar">
              <button><i class="bi bi-type-bold"></i></button>
              <button><i class="bi bi-type-italic"></i></button>
              <button><i class="bi bi-type-underline"></i></button>
              <button>Nunito ▾</button>
              <button><i class="bi bi-fonts"></i> ▾</button>
              <button><i class="bi bi-list-ul"></i></button>
              <button><i class="bi bi-list-ol"></i></button>
              <button><i class="bi bi-link"></i></button>
            </div>
            <div class="admin-wysiwyg-content" contenteditable="true">
              
            </div>
          </div>

          <div class="text-center mt-5">
            <button type="button" class="btn-admin-primary">Update Profile</button>
          </div>
        </form>
      </div>
      </div>
    </div>
    <!-- END view-website-settings -->

    <!-- Global session variables for included modules -->
    <script>
      var currentSessionUserId = <?php echo (int)($_SESSION['user_id'] ?? 10); ?>;
      var currentSessionRole = "<?php echo htmlspecialchars($_SESSION['role'] ?? 'super_admin'); ?>";
    </script>

    <?php
    include_once __DIR__ . '/includes/jobs_module.php';
    include_once __DIR__ . '/includes/applications_module.php';
    include_once __DIR__ . '/includes/users_module.php';
    ?>

  </div>
</div>

<!-- Custom JavaScript for Phase 2 elements -->
<script>
// Mock data for Recent Users Table
const usersData = [
  { name: "Gregorybum", email: "edfgbgfre@gmail.com", role: "Candidate", status: "Active", plan: "Free", date: "2026-06-23" },
  { name: "NITTURI SHARADHA", email: "nitturisharadha2003@gmail.com", role: "Recruiter", status: "Inactive", plan: "Basic", date: "2025-10-16" },
  { name: "Sivaraju Madugonde", email: "sivarajumani647@gmail.com", role: "Recruiter", status: "Inactive", plan: "Basic", date: "2025-10-13" },
  { name: "tejaswini nethatla", email: "nethatlatajaswini@gmail.com", role: "Recruiter", status: "Inactive", plan: "Premium", date: "2025-09-27" },
  { name: "Pradeep Gupta", email: "vendor@rikso.com", role: "Vendor", status: "Active", plan: "Enterprise", date: "2025-12-01" },
  { name: "Rajesh Kumar", email: "rajesh.kumar@agency.com", role: "Vendor", status: "Active", plan: "Premium", date: "2026-01-15" },
  { name: "Anjali Sharma", email: "anjali@talentcloud.in", role: "Vendor", status: "Inactive", plan: "Free", date: "2026-02-20" },
  { name: "Reeti Chaudhary", email: "reeti@rikso.com", role: "Admin", status: "Active", plan: "Enterprise", date: "2025-08-10" },
  { name: "Vishal Saroch", email: "vishal@rikso.com", role: "Admin", status: "Active", plan: "Enterprise", date: "2025-08-12" },
  { name: "Michael Tekwissen", email: "michaelt@tekwissen.com", role: "Employer", status: "Active", plan: "Premium", date: "2025-11-05" },
  { name: "Sanjay Sahni", email: "sanjay.sahni@nextedge.com", role: "Employer", status: "Active", plan: "Enterprise", date: "2025-11-20" },
  { name: "Riche Dubey", email: "riche.dubey@mymoneymantra.com", role: "Employer", status: "Active", plan: "Premium", date: "2025-12-15" },
  { name: "Akanksha Nanaware", email: "akankshananaware27@gmail.com", role: "Candidate", status: "Active", plan: "Free", date: "2025-11-21" },
  { name: "Nisha Gurav", email: "hmshagurav18@gmail.com", role: "Recruiter", status: "Active", plan: "Basic", date: "2025-10-20" },
  { name: "John Doe", email: "john.doe@example.com", role: "Candidate", status: "Pending", plan: "Free", date: "2026-06-22" },
  { name: "Jane Smith", email: "jane.smith@example.com", role: "Employer", status: "Pending", plan: "Basic", date: "2026-06-21" },
  { name: "Robert Johnson", email: "robert.j@example.com", role: "Candidate", status: "Active", plan: "Free", date: "2026-06-19" },
  { name: "Emily Davis", email: "emily.d@example.com", role: "Candidate", status: "Inactive", plan: "Free", date: "2026-06-18" },
  { name: "William Brown", email: "william.b@example.com", role: "Recruiter", status: "Active", plan: "Premium", date: "2026-06-15" },
  { name: "Olivia Taylor", email: "olivia.t@example.com", role: "Vendor", status: "Pending", plan: "Basic", date: "2026-06-10" }
];

let filteredUsers = [...usersData];
let currentPage = 1;
const pageSize = 5;
let currentSortColumn = '';
let isAscending = true;

// Format Dates
function formatDateString(dateStr) {
  const options = { year: 'numeric', month: 'short', day: 'numeric' };
  return new Date(dateStr).toLocaleDateString('en-US', options);
}

// Function to render table
function renderTable() {
  const tbody = document.getElementById('usersTableBody');
  if (!tbody) return;

  tbody.innerHTML = '';
  
  const startIdx = (currentPage - 1) * pageSize;
  const endIdx = startIdx + pageSize;
  const pageUsers = filteredUsers.slice(startIdx, endIdx);

  if (pageUsers.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">No matching users found</td></tr>`;
    document.getElementById('tablePaginationInfo').textContent = 'Showing 0 to 0 of 0 entries';
    document.getElementById('prevPageBtn').disabled = true;
    document.getElementById('nextPageBtn').disabled = true;
    document.getElementById('pageNumbers').innerHTML = '';
    return;
  }

  pageUsers.forEach(user => {
    let statusClass = 'status-active';
    if (user.status === 'Inactive') statusClass = 'status-inactive';
    if (user.status === 'Pending') statusClass = 'status-pending';

    let roleBadge = 'bg-info text-dark';
    if (user.role === 'Admin') roleBadge = 'bg-danger text-white';
    if (user.role === 'Employer') roleBadge = 'bg-primary text-white';
    if (user.role === 'Vendor') roleBadge = 'bg-success text-white';
    if (user.role === 'Recruiter') roleBadge = 'bg-warning text-dark';

    let planBadge = 'bg-secondary';
    if (user.plan === 'Premium') planBadge = 'bg-purple-light text-primary';
    if (user.plan === 'Enterprise') planBadge = 'bg-success text-white';

    const avatarInitial = user.name.substring(0, 2).toUpperCase();

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <div class="user-cell">
          <div class="user-avatar">${avatarInitial}</div>
          <div class="user-info"><strong>${user.name}</strong><span>${user.role}</span></div>
        </div>
      </td>
      <td>${user.email}</td>
      <td><span class="badge ${roleBadge}" style="font-size:0.75rem;">${user.role}</span></td>
      <td><span class="status-badge ${statusClass}">${user.status}</span></td>
      <td><span class="badge ${planBadge}" style="font-size:0.75rem;">${user.plan}</span></td>
      <td>${formatDateString(user.date)}</td>
      <td>
        <div class="btn-group">
          <button class="btn btn-sm btn-outline-primary" onclick="handleUserAction('View', '${user.name}')"><i class="bi bi-eye"></i></button>
          <button class="btn btn-sm btn-outline-info" onclick="handleUserAction('Edit', '${user.name}')"><i class="bi bi-pencil"></i></button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });

  // Update Pagination Info
  const actualEnd = Math.min(endIdx, filteredUsers.length);
  document.getElementById('tablePaginationInfo').textContent = `Showing ${startIdx + 1} to ${actualEnd} of ${filteredUsers.length} entries`;

  // Update Pagination Buttons
  document.getElementById('prevPageBtn').disabled = currentPage === 1;
  document.getElementById('nextPageBtn').disabled = currentPage >= Math.ceil(filteredUsers.length / pageSize);

  // Render Page Numbers
  const totalPages = Math.ceil(filteredUsers.length / pageSize);
  const pageNumbersContainer = document.getElementById('pageNumbers');
  pageNumbersContainer.innerHTML = '';
  
  for (let i = 1; i <= totalPages; i++) {
    const btn = document.createElement('button');
    btn.className = `pagination-btn ${currentPage === i ? 'active' : ''}`;
    btn.textContent = i;
    btn.onclick = () => {
      currentPage = i;
      renderTable();
    };
    pageNumbersContainer.appendChild(btn);
  }
}

// Search and filter functions
function handleTableSearch() {
  const query = document.getElementById('searchTableInput').value.toLowerCase();
  applyFiltersAndSearch(query);
}

function applyTableFilters() {
  const query = document.getElementById('searchTableInput').value.toLowerCase();
  applyFiltersAndSearch(query);
}

function applyFiltersAndSearch(query) {
  const roleVal = document.getElementById('filterRole').value;
  const planVal = document.getElementById('filterPlan').value;
  const statusVal = document.getElementById('filterStatus').value;

  filteredUsers = usersData.filter(user => {
    const matchesSearch = user.name.toLowerCase().includes(query) || user.email.toLowerCase().includes(query);
    const matchesRole = roleVal === '' || user.role === roleVal;
    const matchesPlan = planVal === '' || user.plan === planVal;
    const matchesStatus = statusVal === '' || user.status === statusVal;
    return matchesSearch && matchesRole && matchesPlan && matchesStatus;
  });

  currentPage = 1;
  renderTable();
}

function clearTableFilters() {
  document.getElementById('searchTableInput').value = '';
  document.getElementById('filterRole').value = '';
  document.getElementById('filterPlan').value = '';
  document.getElementById('filterStatus').value = '';
  filteredUsers = [...usersData];
  currentPage = 1;
  renderTable();
}

// Sorting logic
function sortTable(column) {
  if (currentSortColumn === column) {
    isAscending = !isAscending;
  } else {
    currentSortColumn = column;
    isAscending = true;
  }

  // Update icons
  document.getElementById('sort-name').className = 'bi bi-arrow-down-up';
  document.getElementById('sort-date').className = 'bi bi-arrow-down-up';

  const iconId = `sort-${column}`;
  const icon = document.getElementById(iconId);
  if (icon) {
    icon.className = isAscending ? 'bi bi-sort-down-alt' : 'bi bi-sort-down';
  }

  filteredUsers.sort((a, b) => {
    let valA = (column === 'name') ? a.name.toLowerCase() : a.date;
    let valB = (column === 'name') ? b.name.toLowerCase() : b.date;

    if (valA < valB) return isAscending ? -1 : 1;
    if (valA > valB) return isAscending ? 1 : -1;
    return 0;
  });

  renderTable();
}

function changePage(offset) {
  const totalPages = Math.ceil(filteredUsers.length / pageSize);
  const newPage = currentPage + offset;
  if (newPage >= 1 && newPage <= totalPages) {
    currentPage = newPage;
    renderTable();
  }
}

// Premium DOM-based Toast Notification
function showToast(message, type = 'success') {
  let container = document.getElementById('riksoToastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'riksoToastContainer';
    container.className = 'rikso-toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = `rikso-toast rikso-toast-${type}`;
  
  let icon = '<i class="bi bi-check-circle-fill text-success" style="font-size:1.1rem;"></i>';
  if (type === 'info') icon = '<i class="bi bi-info-circle-fill text-info" style="font-size:1.1rem;"></i>';
  
  toast.innerHTML = `
    ${icon}
    <div class="flex-grow-1" style="font-weight: 500;">${message}</div>
  `;
  container.appendChild(toast);

  // Trigger browser animation reflow
  setTimeout(() => {
    toast.classList.add('show');
  }, 10);

  // Auto-remove toast after 3 seconds
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => {
      toast.remove();
    }, 300);
  }, 3500);
}

// Quick Actions Handler
function handleQuickAction(action) {
  if (action === 'add-company') {
    switchView('add-company');
    return;
  }
  const friendlyNames = {
    'add-company': 'Add Company Form',
    'add-recruiter': 'Add Recruiter Form',
    'create-subscription': 'Subscription Wizard',
    'generate-invoice': 'Invoice Generator',
    'view-reports': 'Analytics Reports Page'
  };
  showToast(`Redirecting to ${friendlyNames[action] || action}...`, 'info');
}

function handleUserAction(action, userName) {
  showToast(`${action} action triggered for ${userName}`, 'success');
}

// Initialize on DOM Load
window.addEventListener('DOMContentLoaded', () => {
  renderTable();

  // Color Palette colors for premium dashboard feel
  // Purple: #6c5ce7
  // Teal: #00cec9
  // Green: #00b894
  // Orange: #e17055
  // Blue: #0984e3

  // Chart 1: Daily Signups
  const ctxDaily = document.getElementById('chartDailySignups').getContext('2d');
  new Chart(ctxDaily, {
    type: 'line',
    data: {
      labels: ['Jun 17', 'Jun 18', 'Jun 19', 'Jun 20', 'Jun 21', 'Jun 22', 'Jun 23'],
      datasets: [{
        label: 'New Signups',
        data: [45, 52, 49, 62, 58, 75, 84],
        borderColor: '#6c5ce7',
        backgroundColor: 'rgba(108, 92, 231, 0.08)',
        borderWidth: 3,
        fill: true,
        tension: 0.4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          grid: { color: '#f1f1f1' },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        }
      }
    }
  });

  // Chart 2: Monthly Revenue
  const ctxRevenue = document.getElementById('chartMonthlyRevenue').getContext('2d');
  new Chart(ctxRevenue, {
    type: 'bar',
    data: {
      labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
      datasets: [{
        label: 'Revenue ($)',
        data: [18400, 22100, 25800, 29400, 31200, 34890],
        backgroundColor: '#00b894',
        borderRadius: 6,
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          grid: { color: '#f1f1f1' },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        }
      }
    }
  });

  // Chart 3: Hiring Trends
  const ctxHiring = document.getElementById('chartHiringTrends').getContext('2d');
  new Chart(ctxHiring, {
    type: 'line',
    data: {
      labels: ['Q1-25', 'Q2-25', 'Q3-25', 'Q4-25', 'Q1-26', 'Q2-26'],
      datasets: [{
        label: 'Placements',
        data: [120, 150, 190, 220, 250, 284],
        borderColor: '#00cec9',
        backgroundColor: 'rgba(0, 206, 201, 0.05)',
        borderWidth: 3,
        fill: true,
        tension: 0.3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          grid: { color: '#f1f1f1' },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        }
      }
    }
  });

  // Chart 4: Candidate Application Trends
  const ctxApps = document.getElementById('chartApplicationTrends').getContext('2d');
  new Chart(ctxApps, {
    type: 'bar',
    data: {
      labels: ['Engineering', 'Design', 'Marketing', 'Sales', 'Finance', 'HR'],
      datasets: [{
        label: 'Applications',
        data: [980, 420, 380, 520, 240, 323],
        backgroundColor: '#0984e3',
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          grid: { color: '#f1f1f1' },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        },
        x: {
          grid: { display: false },
          ticks: { color: '#636e72', font: { family: 'Inter' } }
        }
      }
    }
  });

  // Chart 5: Product Usage Distribution (Doughnut)
  const ctxProduct = document.getElementById('chartProductUsage').getContext('2d');
  new Chart(ctxProduct, {
    type: 'doughnut',
    data: {
      labels: ['ATS Core', 'Vendor Mgmt (VMS)', 'Talent Cloud', 'Invoicing/Billing'],
      datasets: [{
        data: [45, 25, 20, 10],
        backgroundColor: ['#6c5ce7', '#00cec9', '#00b894', '#fdcb6e'],
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            boxWidth: 12,
            font: { family: 'Inter', size: 11 },
            color: '#636e72'
          }
        }
      }
    }
  });
});

// WYSIWYG Editor Actions
function formatDoc(cmd, value = null) {
  if (value) {
    document.execCommand(cmd, false, value);
  } else {
    document.execCommand(cmd, false);
  }
}
function insertTable() {
  const rows = prompt("Enter number of rows:", "2");
  const cols = prompt("Enter number of columns:", "3");
  if (!rows || !cols) return;
  let html = '<table class="table table-bordered" style="width:100%; border-collapse:collapse; margin-top:10px;">';
  for (let i = 0; i < parseInt(rows); i++) {
    html += '<tr>';
    for (let j = 0; j < parseInt(cols); j++) {
      html += '<td style="border:1px solid #ccc; padding:8px;">Cell</td>';
    }
    html += '</tr>';
  }
  html += '</table><p></p>';
  document.execCommand('insertHTML', false, html);
}
function createLink() {
  const url = prompt("Enter URL:", "https://");
  if (url) document.execCommand('createLink', false, url);
}
function insertImage() {
  const url = prompt("Enter image URL:");
  if (url) document.execCommand('insertImage', false, url);
}
function insertVideo() {
  const url = prompt("Enter video embed URL (YouTube/Vimeo etc.):");
  if (url) {
    const embed = `<iframe src="${url}" width="560" height="315" frameborder="0" allowfullscreen style="max-width:100%;"></iframe><p></p>`;
    document.execCommand('insertHTML', false, embed);
  }
}
function clearFormatting() {
  document.execCommand('removeFormat', false);
}

// Logo preview and certification file upload handlers
function previewLogo(input) {
  const container = document.getElementById('logoPreviewContainer');
  const preview = document.getElementById('logoPreview');
  const nameLabel = document.getElementById('logoFileName');
  
  if (input.files && input.files[0]) {
    const file = input.files[0];
    const reader = new FileReader();
    
    reader.onload = function(e) {
      preview.src = e.target.result;
      container.style.display = 'block';
    }
    
    reader.readAsDataURL(file);
    nameLabel.textContent = file.name;
  } else {
    container.style.display = 'none';
  }
}

function displayCertName(input) {
  const container = document.getElementById('certNameContainer');
  const label = document.getElementById('certFileName');
  
  if (input.files && input.files[0]) {
    label.textContent = input.files[0].name;
    container.style.display = 'block';
  } else {
    container.style.display = 'none';
  }
}

// Submit handler for Add Company Form
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('addCompanyForm');
  if (form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      
      const compDesc = document.getElementById('companyDescEditor').innerHTML;
      const recDesc = document.getElementById('recruiterDescEditor').innerHTML;
      
      document.getElementById('company_description').value = compDesc;
      document.getElementById('recruiter_description').value = recDesc;
      
      const formData = new FormData(this);
      
      showToast('Submitting company details...', 'info');
      
      fetch('api/add_company.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showToast(data.message, 'success');
          setTimeout(() => {
            window.location.href = 'dashboard.php?view=companies';
          }, 1500);
        } else {
          showToast(data.message || 'Error saving company details.', 'error');
        }
      })
      .catch(err => {
        console.error(err);
        showToast('Server error. Please try again.', 'error');
      });
    });
  }
});



  // ============================================
  // Consultancy Chart.js and Form Handlers
  // ============================================
  
  // Chart.js Trends Data Injection
  const trends = <?php echo json_encode($consultancyTrends); ?>;

  // Chart 1: Recruiter Growth
  const ctxConsRecs = document.getElementById('chartConsRecruiters');
  if (ctxConsRecs) {
    const labels = (trends && trends.recruiters) ? trends.recruiters.map(t => t.label) : [];
    const data = (trends && trends.recruiters) ? trends.recruiters.map(t => t.val) : [];
    new Chart(ctxConsRecs.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Recruiters',
          data: data.length ? data : [0],
          borderColor: '#6c5ce7',
          backgroundColor: 'rgba(108, 92, 231, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 2: Job Creation
  const ctxConsJobs = document.getElementById('chartConsJobs');
  if (ctxConsJobs) {
    const labels = (trends && trends.jobs) ? trends.jobs.map(t => t.label) : [];
    const data = (trends && trends.jobs) ? trends.jobs.map(t => t.val) : [];
    new Chart(ctxConsJobs.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Jobs',
          data: data.length ? data : [0],
          backgroundColor: '#00cec9',
          borderRadius: 6,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 3: Submissions
  const ctxConsSubmissions = document.getElementById('chartConsSubmissions');
  if (ctxConsSubmissions) {
    const labels = (trends && trends.submissions) ? trends.submissions.map(t => t.label) : [];
    const data = (trends && trends.submissions) ? trends.submissions.map(t => t.val) : [];
    new Chart(ctxConsSubmissions.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Submissions',
          data: data.length ? data : [0],
          borderColor: '#00b894',
          backgroundColor: 'rgba(0, 184, 148, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 4: Placements
  const ctxConsPlacements = document.getElementById('chartConsPlacements');
  if (ctxConsPlacements) {
    const labels = (trends && trends.placements) ? trends.placements.map(t => t.label) : [];
    const data = (trends && trends.placements) ? trends.placements.map(t => t.val) : [];
    new Chart(ctxConsPlacements.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Placements',
          data: data.length ? data : [0],
          backgroundColor: '#e17055',
          borderRadius: 6,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 5: Revenue Trend
  const ctxConsRevenue = document.getElementById('chartConsRevenue');
  if (ctxConsRevenue) {
    const labels = (trends && trends.revenue) ? trends.revenue.map(t => t.label) : [];
    const data = (trends && trends.revenue) ? trends.revenue.map(t => t.val) : [];
    new Chart(ctxConsRevenue.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Revenue (₹)',
          data: data.length ? data : [0],
          borderColor: '#fdcb6e',
          backgroundColor: 'rgba(253, 203, 110, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Consultancy: Add Form
  const consAddForm = document.getElementById('consAddForm');
  if (consAddForm) {
    consAddForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Creating consultancy...', 'info');

      fetch('api/consultancy/create.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('consAddModal').style.display = 'none';
            setTimeout(() => location.reload(), 1200);
          } else {
            showToast(data.message || 'Error creating consultancy.', 'error');
          }
        })
        .catch(() => showToast('Server error creating consultancy.', 'error'));
    });
  }

  // Consultancy: Edit Form
  const consEditForm = document.getElementById('consEditForm');
  if (consEditForm) {
    consEditForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Updating consultancy...', 'info');

      fetch('api/consultancy/update.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('consEditModal').style.display = 'none';
            setTimeout(() => location.reload(), 1200);
          } else {
            showToast(data.message || 'Error updating consultancy.', 'error');
          }
        })
        .catch(() => showToast('Server error updating consultancy.', 'error'));
    });
  }

  // Consultancy: Add Recruiter Form
  const consAddRecruiterForm = document.getElementById('consAddRecruiterForm');
  if (consAddRecruiterForm) {
    consAddRecruiterForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Adding recruiter...', 'info');

      fetch('api/consultancy/recruiters.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('consAddRecruiterModal').style.display = 'none';
            loadConsTeam(document.getElementById('consTeamAgencySelect').value);
          } else {
            showToast(data.message || 'Error adding recruiter.', 'error');
          }
        })
        .catch(() => showToast('Server error adding recruiter.', 'error'));
    });
  }

  // Consultancy: Client Mapping Form
  const consClientMappingForm = document.getElementById('consClientMappingForm');
  if (consClientMappingForm) {
    consClientMappingForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action', 'assign');
      showToast('Mapping client...', 'info');

      fetch('api/consultancy/clients.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            this.querySelector('input[name="client_name"]').value = '';
            this.querySelector('input[name="contact_email"]').value = '';
            loadConsClients(document.getElementById('consClientAgencySelect').value);
          } else {
            showToast(data.message || 'Error mapping client.', 'error');
          }
        })
        .catch(() => showToast('Server error mapping client.', 'error'));
    });
  }

  // Consultancy: Credits/Seats Form
  const consCreditsForm = document.getElementById('consCreditsForm');
  if (consCreditsForm) {
    consCreditsForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Updating credits...', 'info');

      fetch('api/consultancy/update.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('consCreditsModal').style.display = 'none';
            loadConsBilling(document.getElementById('consBillingAgencySelect').value);
          } else {
            showToast(data.message || 'Error updating credits.', 'error');
          }
        })
        .catch(() => showToast('Server error updating credits.', 'error'));
    });
  }

  // Consultancy: Log Invoice Form
  const consInvoiceForm = document.getElementById('consInvoiceForm');
  if (consInvoiceForm) {
    consInvoiceForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Logging invoice...', 'info');

      fetch('api/consultancy/billing.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('consInvoiceModal').style.display = 'none';
            loadConsBilling(document.getElementById('consBillingAgencySelect').value);
          } else {
            showToast(data.message || 'Error logging invoice.', 'error');
          }
        })
        .catch(() => showToast('Server error logging invoice.', 'error'));
    });
  }

  // ============================================
  // Company Chart.js and Form Handlers
  // ============================================
  
  // Chart.js Trends Data Injection
  const compTrendsData = <?php echo json_encode($companyTrends); ?>;

  // Chart 1: Company Signup Growth
  const ctxCompSignups = document.getElementById('chartCompSignups');
  if (ctxCompSignups) {
    const labels = (compTrendsData && compTrendsData.signups) ? compTrendsData.signups.map(t => t.label) : [];
    const data = (compTrendsData && compTrendsData.signups) ? compTrendsData.signups.map(t => t.val) : [];
    new Chart(ctxCompSignups.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Signups',
          data: data.length ? data : [0],
          borderColor: '#0984e3',
          backgroundColor: 'rgba(9, 132, 227, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 2: Job Postings
  const ctxCompJobs = document.getElementById('chartCompJobs');
  if (ctxCompJobs) {
    const labels = (compTrendsData && compTrendsData.jobs) ? compTrendsData.jobs.map(t => t.label) : [];
    const data = (compTrendsData && compTrendsData.jobs) ? compTrendsData.jobs.map(t => t.val) : [];
    new Chart(ctxCompJobs.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Jobs',
          data: data.length ? data : [0],
          backgroundColor: '#00cec9',
          borderRadius: 6,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 3: Submissions
  const ctxCompSubmissions = document.getElementById('chartCompSubmissions');
  if (ctxCompSubmissions) {
    const labels = (compTrendsData && compTrendsData.submissions) ? compTrendsData.submissions.map(t => t.label) : [];
    const data = (compTrendsData && compTrendsData.submissions) ? compTrendsData.submissions.map(t => t.val) : [];
    new Chart(ctxCompSubmissions.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Submissions',
          data: data.length ? data : [0],
          borderColor: '#6c5ce7',
          backgroundColor: 'rgba(108, 92, 231, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 4: Placements
  const ctxCompPlacements = document.getElementById('chartCompPlacements');
  if (ctxCompPlacements) {
    const labels = (compTrendsData && compTrendsData.placements) ? compTrendsData.placements.map(t => t.label) : [];
    const data = (compTrendsData && compTrendsData.placements) ? compTrendsData.placements.map(t => t.val) : [];
    new Chart(ctxCompPlacements.getContext('2d'), {
      type: 'bar',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Placements',
          data: data.length ? data : [0],
          backgroundColor: '#e17055',
          borderRadius: 6,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Chart 5: Revenue Trend
  const ctxCompRevenue = document.getElementById('chartCompRevenue');
  if (ctxCompRevenue) {
    const labels = (compTrendsData && compTrendsData.revenue) ? compTrendsData.revenue.map(t => t.label) : [];
    const data = (compTrendsData && compTrendsData.revenue) ? compTrendsData.revenue.map(t => t.val) : [];
    new Chart(ctxCompRevenue.getContext('2d'), {
      type: 'line',
      data: {
        labels: labels.length ? labels : ['No Data'],
        datasets: [{
          label: 'Revenue (₹)',
          data: data.length ? data : [0],
          borderColor: '#10ac84',
          backgroundColor: 'rgba(16, 172, 132, 0.08)',
          borderWidth: 3,
          fill: true,
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { grid: { color: '#f1f1f1' }, ticks: { color: '#636e72', font: { family: 'Inter' } } },
          x: { grid: { display: false }, ticks: { color: '#636e72', font: { family: 'Inter' } } }
        }
      }
    });
  }

  // Add Company Form Submit Handler
  const addCompanyForm = document.getElementById('addCompanyForm');
  if (addCompanyForm) {
    addCompanyForm.addEventListener('submit', function(e) {
      e.preventDefault();
      
      // Populate hidden description inputs from WYSIWYG editors
      const compDesc = document.getElementById('companyDescEditor').innerHTML;
      document.getElementById('company_description').value = compDesc;
      
      const recDesc = document.getElementById('recruiterDescEditor').innerHTML;
      document.getElementById('recruiter_description').value = recDesc;

      const formData = new FormData(this);
      showToast('Creating company...', 'info');

      fetch('api/company/create.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1200);
          } else {
            showToast(data.message || 'Error creating company.', 'error');
          }
        })
        .catch(() => showToast('Server error creating company.', 'error'));
    });
  }

  // Edit Company Form Submit Handler
  const compEditForm = document.getElementById('compEditForm');
  if (compEditForm) {
    compEditForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Updating company...', 'info');

      fetch('api/company/update.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('compEditModal').style.display = 'none';
            setTimeout(() => location.reload(), 1200);
          } else {
            showToast(data.message || 'Error updating company.', 'error');
          }
        })
        .catch(() => showToast('Server error updating company.', 'error'));
    });
  }

  // Add Recruiter to Team Form Submit Handler
  const compAddRecruiterForm = document.getElementById('compAddRecruiterForm');
  if (compAddRecruiterForm) {
    compAddRecruiterForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Adding recruiter to team...', 'info');

      fetch('api/company/recruiters.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('compAddRecruiterModal').style.display = 'none';
            const companyId = document.getElementById('compTeamCompanySelect').value;
            loadCompTeam(companyId);
            this.reset();
          } else {
            showToast(data.message || 'Error adding recruiter.', 'error');
          }
        })
        .catch(() => showToast('Server error adding recruiter.', 'error'));
    });
  }

  // Client Mapping Form Submit Handler
  const compClientMappingForm = document.getElementById('compClientMappingForm');
  if (compClientMappingForm) {
    compClientMappingForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Saving admin mapping...', 'info');

      fetch('api/company/update.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('compClientMappingModal').style.display = 'none';
            
            // Dynamically update mapping table columns
            const id = document.getElementById('mapCompId').value;
            const mgrSelect = document.getElementById('mapCompManager');
            const recSelect = document.getElementById('mapCompRecruiter');
            const mgrName = mgrSelect.options[mgrSelect.selectedIndex].text || 'Unassigned';
            const recName = recSelect.options[recSelect.selectedIndex].text || 'Unassigned';
            
            const mgrTd = document.getElementById('comp-mgr-td-' + id);
            const recTd = document.getElementById('comp-rec-td-' + id);
            if (mgrTd) mgrTd.innerHTML = `<strong>${mgrName}</strong>`;
            if (recTd) recTd.innerHTML = `<strong>${recName}</strong>`;
          } else {
            showToast(data.message || 'Error saving mapping.', 'error');
          }
        })
        .catch(() => showToast('Server error mapping clients.', 'error'));
    });
  }

  // Log Invoice Form Submit Handler
  const compInvoiceForm = document.getElementById('compInvoiceForm');
  if (compInvoiceForm) {
    compInvoiceForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      showToast('Generating invoice...', 'info');

      fetch('api/company/billing.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
          if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('compInvoiceModal').style.display = 'none';
            const companyId = document.getElementById('compBillingCompanySelect').value;
            loadCompBilling(companyId);
            this.reset();
          } else {
            showToast(data.message || 'Error generating invoice.', 'error');
          }
        })
        .catch(() => showToast('Server error logging invoice.', 'error'));
    });
  }





// ============================================
// Consultancy Module Helper and Controller Actions
// ============================================

// Switch sub-tabs of the Consultancy module
function switchConsTab(tabId) {
  document.querySelectorAll('.cons-view').forEach(v => v.classList.remove('active'));
  const target = document.getElementById(tabId);
  if (target) target.classList.add('active');

  document.querySelectorAll('.cons-tab-btn').forEach(btn => {
    btn.classList.remove('active');
    if (btn.getAttribute('onclick') && btn.getAttribute('onclick').includes("'" + tabId + "'")) {
      btn.classList.add('active');
    }
  });
}

// Client-side quick filter and search inside directory table
function filterConsTable() {
  const status = document.getElementById('consFilterStatus').value.toLowerCase();
  const plan = document.getElementById('consFilterPlan').value.toLowerCase();
  const search = document.getElementById('consSearchInput').value.toLowerCase();
  
  const rows = document.querySelectorAll('#consDirectoryTable tbody tr');
  rows.forEach(row => {
    if (row.id.startsWith('cons-row-')) {
      const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
      const rowPlan = (row.getAttribute('data-plan') || '').toLowerCase();
      const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();
      
      const matchStatus = !status || rowStatus === status;
      const matchPlan = !plan || rowPlan.includes(plan);
      const matchSearch = !search || rowSearch.includes(search);
      
      if (matchStatus && matchPlan && matchSearch) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    }
  });
}

// Fetch single consultancy details and render modal
function viewConsDetails(id) {
  fetch('api/consultancy/detail.php?id=' + id)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('detConsName').innerText = d.name || '-';
        document.getElementById('detConsOwner').innerText = d.owner_name || '-';
        document.getElementById('detConsEmail').innerText = d.email || '-';
        document.getElementById('detConsMobile').innerText = d.mobile || '-';
        document.getElementById('detConsGst').innerText = d.gst_number || '-';
        document.getElementById('detConsAddress').innerText = d.address || '-';
        
        document.getElementById('detConsRecs').innerText = d.recruiters_count || '0';
        document.getElementById('detConsJobs').innerText = d.active_jobs_count || '0';
        document.getElementById('detConsClients').innerText = d.clients_count || '0';
        document.getElementById('detConsCandidates').innerText = d.candidates_count || '0';
        document.getElementById('detConsPlacements').innerText = d.placements_count || '0';
        
        document.getElementById('detConsPlan').innerText = d.plan_name || 'Trial / Free';
        document.getElementById('detConsSeats').innerText = d.seats_purchased || '1';
        document.getElementById('detConsExpiry').innerText = d.subscription_expiry ? new Date(d.subscription_expiry).toLocaleDateString() : 'No Expiry';
        document.getElementById('detConsResume').innerText = d.resume_credits || '0';
        document.getElementById('detConsJobCredits').innerText = d.job_credits || '0';
        document.getElementById('detConsUnlock').innerText = d.unlock_credits || '0';
        
        document.getElementById('consDetailsModal').style.display = 'flex';
      } else {
        showToast('Error loading details: ' + (res.message || 'Unknown error'), 'error');
      }
    })
    .catch(() => showToast('Server error fetching details.', 'error'));
}

// Fetch single consultancy profile details to load edit modal
function editConsProfile(id) {
  fetch('api/consultancy/detail.php?id=' + id)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('editConsId').value = d.id;
        document.getElementById('editConsName').value = d.name;
        document.getElementById('editConsOwner').value = d.owner_name;
        document.getElementById('editConsMobile').value = d.mobile || '';
        document.getElementById('editConsAddress').value = d.address || '';
        document.getElementById('editConsGst').value = d.gst_number || '';
        document.getElementById('editConsWebsite').value = d.website || '';
        document.getElementById('editConsPaymentType').value = d.payment_type || 'Percentage';
        document.getElementById('editConsPayoutRate').value = d.payout_rate || '';
        document.getElementById('editConsManager').value = d.assigned_manager_id || '';
        
        document.getElementById('consEditModal').style.display = 'flex';
      } else {
        showToast('Error loading edit data.', 'error');
      }
    })
    .catch(() => showToast('Server error fetching details.', 'error'));
}

// Update agency active status (Suspend/Activate)
function updateConsStatus(id, status) {
  if (!confirm(`Change consultancy status to "${status}"?`)) return;
  const formData = new FormData();
  formData.append('id', id);
  formData.append('action', 'update_status');
  formData.append('status', status);

  fetch('api/consultancy/update.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 1200);
      } else {
        showToast(data.message || 'Error updating status.', 'error');
      }
    })
    .catch(() => showToast('Server error updating status.', 'error'));
}

// Permanent delete of consultancy agency
function deleteCons(id) {
  if (!confirm('Are you sure you want to permanently delete this consultancy? All associated team and mappings will be removed.')) return;
  const formData = new FormData();
  formData.append('id', id);

  fetch('api/consultancy/delete.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        const row = document.getElementById('cons-row-' + id);
        if (row) row.remove();
      } else {
        showToast(data.message || 'Error deleting consultancy.', 'error');
      }
    })
    .catch(() => showToast('Server error deleting consultancy.', 'error'));
}

// Load team members listing
function loadConsTeam(agencyId) {
  const body = document.getElementById('consTeamBody');
  if (!agencyId) {
    body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Please select an agency to view team members.</td></tr>';
    return;
  }
  body.innerHTML = '<tr><td colspan="9" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading team...</td></tr>';
  
  fetch('api/consultancy/recruiters.php?consultancy_id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No recruiters found for this agency.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(r => {
          html += `
            <tr>
              <td>${r.id}</td>
              <td><strong>${escapeHtml(r.full_name)}</strong></td>
              <td><small>${escapeHtml(r.email)}</small></td>
              <td>${escapeHtml(r.designation)}</td>
              <td><span class="badge bg-info text-dark">${r.active_jobs}</span></td>
              <td><span class="badge bg-secondary">${r.candidates_managed}</span></td>
              <td><span class="badge bg-success">${r.placements}</span></td>
              <td><span class="badge bg-success">${escapeHtml(r.status)}</span></td>
              <td>
                <div class="btn-group btn-group-sm">
                  <button class="btn btn-outline-warning" title="Reset Password" type="button" onclick="resetRecruiterPassword(${agencyId}, ${r.id})"><i class="bi bi-key"></i></button>
                  <button class="btn btn-outline-danger" title="Remove Recruiter" type="button" onclick="removeRecruiter(${agencyId}, ${r.id})"><i class="bi bi-trash"></i></button>
                </div>
              </td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Error loading team: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Server error loading team.</td></tr>';
    });
}

function openAddRecruiterModal() {
  const agencyId = document.getElementById('consTeamAgencySelect').value;
  if (!agencyId) {
    showToast('Please select a consultancy agency first.', 'info');
    return;
  }
  document.getElementById('recruiterConsId').value = agencyId;
  document.getElementById('consAddRecruiterForm').reset();
  document.getElementById('consAddRecruiterModal').style.display = 'flex';
}

function resetRecruiterPassword(agencyId, userId) {
  if (!confirm('Reset recruiter password to default "WelcomeRiksoRecruiter2026!"?')) return;
  const formData = new FormData();
  formData.append('consultancy_id', agencyId);
  formData.append('action', 'reset_password');
  formData.append('user_id', userId);

  fetch('api/consultancy/recruiters.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
      } else {
        showToast(data.message || 'Error resetting password.', 'error');
      }
    })
    .catch(() => showToast('Server error resetting password.', 'error'));
}

function removeRecruiter(agencyId, userId) {
  if (!confirm('Remove this recruiter from the consultancy team?')) return;
  const formData = new FormData();
  formData.append('consultancy_id', agencyId);
  formData.append('action', 'remove');
  formData.append('user_id', userId);

  fetch('api/consultancy/recruiters.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        loadConsTeam(agencyId);
      } else {
        showToast(data.message || 'Error removing recruiter.', 'error');
      }
    })
    .catch(() => showToast('Server error removing recruiter.', 'error'));
}

// Load assigned clients mapping table
function loadConsClients(agencyId) {
  const body = document.getElementById('consClientsBody');
  if (!agencyId) {
    body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Please select an agency to view client mappings.</td></tr>';
    return;
  }
  body.innerHTML = '<tr><td colspan="7" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading mappings...</td></tr>';
  
  fetch('api/consultancy/clients.php?consultancy_id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No client mappings found for this agency.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(c => {
          html += `
            <tr>
              <td>${c.id}</td>
              <td><strong>${escapeHtml(c.client_name || c.company_name)}</strong></td>
              <td>${escapeHtml(c.industry || 'Staffing')}</td>
              <td><span class="badge bg-info text-dark">${c.active_jobs}</span></td>
              <td><span class="badge bg-success">${escapeHtml(c.contract_status)}</span></td>
              <td><small class="text-muted">${c.created_at ? new Date(c.created_at).toLocaleDateString() : '-'}</small></td>
              <td>
                <button class="btn btn-sm btn-outline-danger" title="Remove Mapping" type="button" onclick="removeClientMapping(${agencyId}, ${c.id})"><i class="bi bi-link-45deg"></i> Unmap</button>
              </td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">Error loading mappings: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Server error loading mappings.</td></tr>';
    });
}

function removeClientMapping(agencyId, mappingId) {
  if (!confirm('Remove this client mapping?')) return;
  const formData = new FormData();
  formData.append('consultancy_id', agencyId);
  formData.append('action', 'remove');
  formData.append('id', mappingId);

  fetch('api/consultancy/clients.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        loadConsClients(agencyId);
      } else {
        showToast(data.message || 'Error removing mapping.', 'error');
      }
    })
    .catch(() => showToast('Server error removing mapping.', 'error'));
}

// Load jobs posted by consultancy
function loadConsJobs(agencyId) {
  const body = document.getElementById('consJobsBody');
  const metrics = document.getElementById('consJobsMetrics');
  if (!agencyId) {
    body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view jobs.</td></tr>';
    metrics.style.display = 'none';
    return;
  }
  body.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading jobs...</td></tr>';
  
  fetch('api/consultancy/jobs.php?consultancy_id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        let total = 0, active = 0, closed = 0, draft = 0;
        
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No jobs posted by this agency.</td></tr>';
          document.getElementById('consJobsTotal').innerText = 0;
          document.getElementById('consJobsActive').innerText = 0;
          document.getElementById('consJobsClosed').innerText = 0;
          document.getElementById('consJobsDraft').innerText = 0;
          metrics.style.display = 'flex';
          return;
        }
        
        let html = '';
        res.data.forEach(j => {
          total++;
          const status = (j.status || '').toLowerCase();
          if (status === 'active') active++;
          else if (status === 'closed') closed++;
          else draft++;
          
          let statusBadge = 'bg-secondary';
          if (status === 'active') statusBadge = 'bg-success';
          else if (status === 'closed') statusBadge = 'bg-danger';

          html += `
            <tr>
              <td>${j.id}</td>
              <td><strong>${escapeHtml(j.job_title)}</strong></td>
              <td>${escapeHtml(j.company_name)}</td>
              <td>${escapeHtml(j.recruiter_name || 'Owner')}</td>
              <td>${escapeHtml(j.department || 'General')}</td>
              <td><span class="badge bg-secondary">${j.applications_count}</span></td>
              <td><span class="badge ${statusBadge}">${escapeHtml(j.status)}</span></td>
              <td><small class="text-muted">${j.created_at ? new Date(j.created_at).toLocaleDateString() : '-'}</small></td>
            </tr>
          `;
        });
        body.innerHTML = html;
        
        document.getElementById('consJobsTotal').innerText = total;
        document.getElementById('consJobsActive').innerText = active;
        document.getElementById('consJobsClosed').innerText = closed;
        document.getElementById('consJobsDraft').innerText = draft;
        metrics.style.display = 'flex';
      } else {
        body.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">Error loading jobs: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Server error loading jobs.</td></tr>';
    });
}

// Load candidate tracking submissions
function loadConsCandidates(agencyId) {
  const body = document.getElementById('consCandidatesBody');
  const metrics = document.getElementById('consCandidatesMetrics');
  if (!agencyId) {
    body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view candidates activity.</td></tr>';
    metrics.style.display = 'none';
    return;
  }
  body.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading candidates...</td></tr>';
  
  fetch('api/consultancy/candidates.php?consultancy_id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        let total = 0, interviews = 0, offers = 0, placements = 0;
        
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No candidates in pipeline for this agency.</td></tr>';
          document.getElementById('consCandidatesTotal').innerText = 0;
          document.getElementById('consCandidatesInterviews').innerText = 0;
          document.getElementById('consCandidatesOffers').innerText = 0;
          document.getElementById('consCandidatesPlacements').innerText = 0;
          metrics.style.display = 'flex';
          return;
        }
        
        let html = '';
        res.data.forEach(c => {
          total++;
          const stage = (c.status || '').toLowerCase();
          if (stage.includes('interview')) interviews++;
          else if (stage.includes('offer')) offers++;
          else if (stage === 'hired' || stage === 'placed') placements++;
          
          let stageBadge = 'bg-secondary';
          if (stage === 'hired' || stage === 'placed') stageBadge = 'bg-success';
          else if (stage.includes('interview')) stageBadge = 'bg-info text-dark';
          else if (stage.includes('offer')) stageBadge = 'bg-warning text-dark';
          else if (stage === 'rejected') stageBadge = 'bg-danger';

          html += `
            <tr>
              <td>${c.id}</td>
              <td><strong>${escapeHtml(c.candidate_name)}</strong></td>
              <td><small>${escapeHtml(c.email)}</small></td>
              <td>${escapeHtml(c.recruiter_name || 'Owner')}</td>
              <td><strong>${escapeHtml(c.job_title)}</strong></td>
              <td>${escapeHtml(c.company_name)}</td>
              <td><span class="badge ${stageBadge}">${escapeHtml(c.status)}</span></td>
              <td><small class="text-muted">${c.updated_at ? new Date(c.updated_at).toLocaleDateString() : '-'}</small></td>
            </tr>
          `;
        });
        body.innerHTML = html;
        
        document.getElementById('consCandidatesTotal').innerText = total;
        document.getElementById('consCandidatesInterviews').innerText = interviews;
        document.getElementById('consCandidatesOffers').innerText = offers;
        document.getElementById('consCandidatesPlacements').innerText = placements;
        metrics.style.display = 'flex';
      } else {
        body.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">Error loading candidates: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Server error loading candidates.</td></tr>';
    });
}

// Load subscription and log invoices billing history
function loadConsBilling(agencyId) {
  const body = document.getElementById('consBillingBody');
  const summary = document.getElementById('consSubSummaryRow');
  if (!agencyId) {
    body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Please select an agency to view invoices.</td></tr>';
    summary.style.display = 'none';
    return;
  }
  body.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading billing details...</td></tr>';
  
  // 1. Fetch Subscription Info
  fetch('api/consultancy/detail.php?id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('consSubPlan').innerText = d.plan_name || 'Trial / Free';
        document.getElementById('consSubSeats').innerText = `${d.seats_purchased || 1} (${d.recruiters_count || 0})`;
        document.getElementById('consSubResumeCredits').innerText = d.resume_credits || '0';
        document.getElementById('consSubUnlockCredits').innerText = d.unlock_credits || '0';
        summary.style.display = 'flex';
      }
    });

  // 2. Fetch Invoices list
  fetch('api/consultancy/billing.php?consultancy_id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No billing invoice records found.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(i => {
          const status = (i.status || '').toLowerCase();
          let statusBadge = 'bg-secondary';
          if (status === 'paid') statusBadge = 'bg-success';
          else if (status === 'unpaid') statusBadge = 'bg-warning text-dark';
          else if (status === 'overdue') statusBadge = 'bg-danger';

          let actionBtn = '';
          if (status !== 'paid') {
            actionBtn = `<button class="btn btn-sm btn-outline-success" type="button" onclick="markConsInvoicePaid(${agencyId}, ${i.id})"><i class="bi bi-check-circle"></i> Mark Paid</button>`;
          } else {
            actionBtn = '<span class="text-muted">-</span>';
          }

          html += `
            <tr>
              <td><strong>${escapeHtml(i.invoice_number)}</strong></td>
              <td>${escapeHtml(i.plan_name || 'Credits Upgrade')}</td>
              <td>₹${parseFloat(i.amount).toFixed(2)}</td>
              <td>₹${parseFloat(i.gst_amount).toFixed(2)}</td>
              <td><strong>₹${parseFloat(i.total_amount).toFixed(2)}</strong></td>
              <td><span class="badge ${statusBadge}">${escapeHtml(i.status.toUpperCase())}</span></td>
              <td><small>${i.due_date ? new Date(i.due_date).toLocaleDateString() : '-'}</small></td>
              <td>${actionBtn}</td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">Error loading billing: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Server error loading billing details.</td></tr>';
    });
}

function openCreditsModal() {
  const agencyId = document.getElementById('consBillingAgencySelect').value;
  if (!agencyId) {
    showToast('Please select a consultancy agency first.', 'info');
    return;
  }
  fetch('api/consultancy/detail.php?id=' + agencyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('creditsConsId').value = agencyId;
        document.getElementById('creditsSeats').value = d.seats_purchased || 1;
        document.getElementById('creditsResume').value = d.resume_credits || 0;
        document.getElementById('creditsJobs').value = d.job_credits || 0;
        document.getElementById('creditsUnlock').value = d.unlock_credits || 0;
        document.getElementById('creditsPlanId').value = '';
        
        document.getElementById('consCreditsModal').style.display = 'flex';
      }
    });
}

function openInvoiceModal() {
  const agencyId = document.getElementById('consBillingAgencySelect').value;
  if (!agencyId) {
    showToast('Please select a consultancy agency first.', 'info');
    return;
  }
  document.getElementById('invoiceConsId').value = agencyId;
  document.getElementById('consInvoiceForm').reset();
  const defaultDueDate = new Date();
  defaultDueDate.setDate(defaultDueDate.getDate() + 7);
  document.getElementById('consInvoiceForm').querySelector('input[name="due_date"]').value = defaultDueDate.toISOString().slice(0, 10);
  
  document.getElementById('consInvoiceModal').style.display = 'flex';
}

function markConsInvoicePaid(agencyId, invoiceId) {
  if (!confirm('Mark this invoice as PAID and log the cash/payment transaction?')) return;
  const formData = new FormData();
  formData.append('action', 'mark_paid');
  formData.append('invoice_id', invoiceId);

  fetch('api/consultancy/billing.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        loadConsBilling(agencyId);
      } else {
        showToast(data.message || 'Error updating status.', 'error');
      }
    })
    .catch(() => showToast('Server error updating status.', 'error'));
}

// Generate report with dates filter
function generateConsReport() {
  const reportType = document.getElementById('consReportType').value;
  const agencyId = document.getElementById('consReportAgencyId').value;
  const dateFrom = document.getElementById('consReportFrom').value;
  const output = document.getElementById('consReportOutput');

  if (reportType !== 'consultancy' && !agencyId) {
    showToast('Please select a recruitment agency.', 'info');
    return;
  }

  output.innerHTML = '<div class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:2rem; animation: spin 1s linear infinite;"></i><br>Generating report...</div>';

  let url = `api/consultancy/reports.php?type=${reportType}`;
  if (agencyId) url += `&consultancy_id=${agencyId}`;

  fetch(url)
    .then(r => r.json())
    .then(data => {
      if (!data.success || !data.data || data.data.length === 0) {
        output.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><br>No data available for this report type.</div>';
        return;
      }

      let rows = data.data;
      if (dateFrom) {
        const fromDate = new Date(dateFrom);
        rows = rows.filter(row => {
          const dateStr = row['Joined On'] || row['Posted On'] || row['Last Updated'] || row['Due Date'] || row['Mapped On'];
          if (dateStr) {
            const rowDate = new Date(dateStr);
            return rowDate >= fromDate;
          }
          return true;
        });
      }

      if (rows.length === 0) {
        output.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-calendar-x" style="font-size:2rem;"></i><br>No records match the selected date filters.</div>';
        return;
      }

      const keys = Object.keys(rows[0]);
      let html = `<h6 class="mb-3 text-start"><i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i>Report Preview <small class="text-muted">(${rows.length} records)</small></h6>`;
      html += '<div class="table-responsive"><table class="admin-table" id="consReportTable"><thead><tr>';
      keys.forEach(k => {
        html += `<th>${escapeHtml(k)}</th>`;
      });
      html += '</tr></thead><tbody>';
      rows.forEach(row => {
        html += '<tr>';
        keys.forEach(k => {
          html += `<td>${row[k] !== null && row[k] !== undefined ? escapeHtml(String(row[k])) : '-'}</td>`;
        });
        html += '</tr>';
      });
      html += '</tbody></table></div>';
      output.innerHTML = html;
    })
    .catch(() => {
      output.innerHTML = '<div class="text-center py-4 text-danger"><i class="bi bi-exclamation-triangle" style="font-size:2rem;"></i><br>Error generating report. Please try again.</div>';
    });
}

// Export selected table or report to CSV format
function exportConsCSV(source) {
  let table = null;
  let filename = 'rikso_consultancy_export';

  if (source === 'consultancy') {
    table = document.getElementById('consDirectoryTable');
    filename = 'rikso_consultancies_directory';
  } else if (source === 'report') {
    table = document.getElementById('consReportTable');
    const type = document.getElementById('consReportType').value;
    filename = `rikso_cons_${type}_report`;
  }

  if (!table) {
    showToast('No table data available to export.', 'info');
    return;
  }

  let csv = '';
  const rows = table.querySelectorAll('tr');
  rows.forEach(row => {
    if (row.cells.length > 1) {
      const cells = row.querySelectorAll('th, td');
      const rowData = [];
      cells.forEach((cell, idx) => {
        if (source === 'consultancy' && idx === cells.length - 1) return;
        
        let text = cell.innerText.replace(/"/g, '""');
        rowData.push(`"${text}"`);
      });
      csv += rowData.join(',') + '\n';
    }
  });

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = filename + '_' + new Date().toISOString().slice(0, 10) + '.csv';
  link.click();
  showToast('Data exported as CSV successfully!', 'success');
}

// ============================================
// Company Module Helper and Controller Actions
// ============================================

// Switch sub-tabs of the Company module
function switchCompTab(tabId) {
  document.querySelectorAll('.comp-view').forEach(v => v.classList.remove('active'));
  const target = document.getElementById(tabId);
  if (target) target.classList.add('active');

  document.querySelectorAll('.comp-tab-btn').forEach(btn => {
    btn.classList.remove('active');
    if (btn.getAttribute('onclick') && btn.getAttribute('onclick').includes("'" + tabId + "'")) {
      btn.classList.add('active');
    }
  });
}

// Client-side quick filter and search inside directory cards
function filterCompCards() {
  const status = document.getElementById('compFilterStatus').value.toLowerCase();
  const cycle = document.getElementById('compFilterCycle').value.toLowerCase();
  const search = document.getElementById('compSearchInput').value.toLowerCase();
  
  const wrappers = document.querySelectorAll('.comp-card-wrapper');
  wrappers.forEach(wrap => {
    const rowStatus = (wrap.getAttribute('data-status') || '').toLowerCase();
    const rowCycle = (wrap.getAttribute('data-cycle') || '').toLowerCase();
    const rowSearch = (wrap.getAttribute('data-search') || '').toLowerCase();
    
    const matchStatus = !status || rowStatus === status;
    const matchCycle = !cycle || rowCycle === cycle;
    const matchSearch = !search || rowSearch.includes(search);
    
    if (matchStatus && matchCycle && matchSearch) {
      wrap.style.display = '';
    } else {
      wrap.style.display = 'none';
    }
  });
}

// Fetch single company details and render modal
function viewCompDetails(id) {
  fetch('api/company/detail.php?id=' + id)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('detCompName').innerText = d.company_name || '-';
        document.getElementById('detCompWebsite').innerText = d.website || '-';
        document.getElementById('detCompIndustry').innerText = d.industry || 'Software';
        document.getElementById('detCompGst').innerText = d.gst_no || '-';
        document.getElementById('detCompAddress').innerText = d.address || '-';
        
        document.getElementById('detCompEmail').innerText = d.email || '-';
        document.getElementById('detCompPhone').innerText = d.phone || '-';
        document.getElementById('detCompLocation').innerText = d.location || '-';
        document.getElementById('detCompTotalJobs').innerText = d.total_jobs_count || '0';
        document.getElementById('detCompApps').innerText = d.applications_count || '0';
        
        document.getElementById('detCompSeats').innerText = d.seats_purchased || '1';
        document.getElementById('detCompResumeCredits').innerText = d.resume_credits || '0';
        document.getElementById('detCompJobCredits').innerText = d.job_credits || '0';
        document.getElementById('detCompUnlockCredits').innerText = d.unlock_credits || '0';
        document.getElementById('detCompPaymentType').innerText = d.payment_type || 'Percentage';
        document.getElementById('detCompPayoutRate').innerText = (d.payout_rate || '0') + '%';
        document.getElementById('detCompPaymentCycle').innerText = d.payment_cycle || '30 Days';
        
        document.getElementById('compDetailsModal').style.display = 'flex';
      } else {
        showToast('Error loading details: ' + (res.message || 'Unknown error'), 'error');
      }
    })
    .catch(() => showToast('Server error fetching details.', 'error'));
}

// Fetch single company profile details to load edit modal
function editCompProfile(id) {
  fetch('api/company/detail.php?id=' + id)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('editCompId').value = d.id;
        document.getElementById('editCompName').value = d.company_name;
        document.getElementById('editCompWebsite').value = d.website || '';
        document.getElementById('editCompIndustry').value = d.industry || '';
        document.getElementById('editCompPhone').value = d.phone || '';
        document.getElementById('editCompAddress').value = d.address || '';
        document.getElementById('editCompLocation').value = d.location || '';
        document.getElementById('editCompGst').value = d.gst_no || '';
        document.getElementById('editCompPaymentType').value = d.payment_type || 'Percentage';
        document.getElementById('editCompPayoutRate').value = d.payout_rate || '';
        document.getElementById('editCompPaymentCycle').value = d.payment_cycle || '30 Days';
        document.getElementById('editCompSeatsPurchased').value = d.seats_purchased || 1;
        document.getElementById('editCompResumeCredits').value = d.resume_credits || 0;
        document.getElementById('editCompJobCredits').value = d.job_credits || 0;
        document.getElementById('editCompUnlockCredits').value = d.unlock_credits || 0;
        
        document.getElementById('compEditModal').style.display = 'flex';
      } else {
        showToast('Error loading edit data.', 'error');
      }
    })
    .catch(() => showToast('Server error fetching details.', 'error'));
}

// Update company active status (Suspend/Activate)
function updateCompStatus(id, status) {
  if (!confirm(`Change company status to "${status}"?`)) return;
  const formData = new FormData();
  formData.append('id', id);
  formData.append('action', 'update_status');
  formData.append('status', status);

  fetch('api/company/update.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 1200);
      } else {
        showToast(data.message || 'Error updating status.', 'error');
      }
    })
    .catch(() => showToast('Server error updating status.', 'error'));
}

// Permanent delete of company profile
function deleteComp(id) {
  if (!confirm('Are you sure you want to permanently delete this company? All associated postings, invoices, and credentials will be removed.')) return;
  const formData = new FormData();
  formData.append('id', id);

  fetch('api/company/delete.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        const card = document.getElementById('comp-wrapper-' + id);
        if (card) card.remove();
        const row = document.getElementById('comp-client-row-' + id);
        if (row) row.remove();
      } else {
        showToast(data.message || 'Error deleting company.', 'error');
      }
    })
    .catch(() => showToast('Server error deleting company.', 'error'));
}

// Load team recruiters listing
function loadCompTeam(companyId) {
  const body = document.getElementById('compTeamBody');
  if (!companyId) {
    body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Please select a company to view recruiters.</td></tr>';
    return;
  }
  body.innerHTML = '<tr><td colspan="9" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading team recruiters...</td></tr>';
  
  fetch('api/company/recruiters.php?company_id=' + companyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No recruiters found for this company team.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(r => {
          html += `
            <tr>
              <td>${r.id}</td>
              <td><strong>${escapeHtml(r.full_name)}</strong></td>
              <td>${escapeHtml(r.email)}</td>
              <td>₹${parseFloat(r.base_salary || 0).toFixed(2)}</td>
              <td>${parseFloat(r.commission_rate || 0)}%</td>
              <td><span class="badge bg-info text-dark">${r.active_jobs}</span></td>
              <td><span class="badge bg-secondary">${r.candidates_managed}</span></td>
              <td><span class="badge bg-success">${r.placements}</span></td>
              <td>
                <div class="d-flex gap-1">
                  <button class="btn btn-sm btn-outline-warning" title="Reset Password" type="button" onclick="resetCompRecruiterPassword(${companyId}, ${r.id})"><i class="bi bi-key"></i> Reset</button>
                  <button class="btn btn-sm btn-outline-danger" title="Remove Link" type="button" onclick="removeCompRecruiter(${companyId}, ${r.id})"><i class="bi bi-person-dash"></i> Unlink</button>
                </div>
              </td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Error loading team: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Server error loading recruiters.</td></tr>';
    });
}

function openAddCompRecruiterModal() {
  const companyId = document.getElementById('compTeamCompanySelect').value;
  if (!companyId) {
    showToast('Please select a company first.', 'info');
    return;
  }
  document.getElementById('recruiterCompId').value = companyId;
  document.getElementById('compAddRecruiterForm').reset();
  document.getElementById('compAddRecruiterModal').style.display = 'flex';
}

function removeCompRecruiter(companyId, userId) {
  if (!confirm('Remove this recruiter from the company team?')) return;
  const formData = new FormData();
  formData.append('company_id', companyId);
  formData.append('action', 'remove');
  formData.append('user_id', userId);

  fetch('api/company/recruiters.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        loadCompTeam(companyId);
      } else {
        showToast(data.message || 'Error removing recruiter.', 'error');
      }
    })
    .catch(() => showToast('Server error removing recruiter.', 'error'));
}

function resetCompRecruiterPassword(companyId, userId) {
  if (!confirm('Reset password for this recruiter to WelcomeRiksoRecruiter2026!?')) return;
  const formData = new FormData();
  formData.append('company_id', companyId);
  formData.append('action', 'reset_password');
  formData.append('user_id', userId);

  fetch('api/company/recruiters.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
      } else {
        showToast(data.message || 'Error resetting password.', 'error');
      }
    })
    .catch(() => showToast('Server error resetting password.', 'error'));
}

// Client mapping mapping assign modals loader
function openClientMappingModal(id, currentManagerId, currentRecruiterId) {
  document.getElementById('mapCompId').value = id;
  document.getElementById('mapCompManager').value = currentManagerId || '';
  document.getElementById('mapCompRecruiter').value = currentRecruiterId || '';
  document.getElementById('compClientMappingModal').style.display = 'flex';
}

// Load company jobs list
function loadCompJobs(companyId) {
  const body = document.getElementById('compJobsBody');
  if (!companyId) {
    body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view jobs.</td></tr>';
    return;
  }
  body.innerHTML = '<tr><td colspan="7" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading jobs...</td></tr>';
  
  fetch('api/company/jobs.php?company_id=' + companyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No jobs posted by this company.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(j => {
          const status = (j.status || '').toLowerCase();
          let statusBadge = 'bg-secondary';
          if (status === 'active') statusBadge = 'bg-success';
          else if (status === 'closed') statusBadge = 'bg-danger';

          html += `
            <tr>
              <td>${j.id}</td>
              <td><strong>${escapeHtml(j.job_title)}</strong></td>
              <td>${escapeHtml(j.recruiter_name || 'Owner')}</td>
              <td>${escapeHtml(j.department || 'General')}</td>
              <td><span class="badge bg-secondary">${j.applications_count}</span></td>
              <td><span class="badge ${statusBadge}">${escapeHtml(j.status)}</span></td>
              <td><small class="text-muted">${j.created_at ? new Date(j.created_at).toLocaleDateString() : '-'}</small></td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">Error loading jobs: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Server error loading jobs.</td></tr>';
    });
}

// Load company candidate activities
function loadCompCandidates(companyId) {
  const body = document.getElementById('compCandidatesBody');
  if (!companyId) {
    body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Please select a company to view candidates activity.</td></tr>';
    return;
  }
  body.innerHTML = '<tr><td colspan="7" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading candidates activity...</td></tr>';
  
  fetch('api/company/candidates.php?company_id=' + companyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No candidate activities logged for this company.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(c => {
          const stage = (c.status || '').toLowerCase();
          let stageBadge = 'bg-secondary';
          if (stage === 'hired' || stage === 'placed') stageBadge = 'bg-success';
          else if (stage.includes('interview')) stageBadge = 'bg-info text-dark';
          else if (stage.includes('offer')) stageBadge = 'bg-warning text-dark';
          else if (stage === 'rejected') stageBadge = 'bg-danger';

          html += `
            <tr>
              <td>${c.id}</td>
              <td><strong>${escapeHtml(c.candidate_name)}</strong></td>
              <td><small>${escapeHtml(c.email)}</small></td>
              <td>${escapeHtml(c.recruiter_name || 'Owner')}</td>
              <td><strong>${escapeHtml(c.job_title)}</strong></td>
              <td><span class="badge ${stageBadge}">${escapeHtml(c.status)}</span></td>
              <td><small class="text-muted">${c.updated_at ? new Date(c.updated_at).toLocaleDateString() : '-'}</small></td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">Error loading candidates: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Server error loading candidates.</td></tr>';
    });
}

// Load company invoices history
function loadCompBilling(companyId) {
  const body = document.getElementById('compBillingBody');
  const summary = document.getElementById('compSubSummaryRow');
  if (!companyId) {
    body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Please select a company to view invoices.</td></tr>';
    summary.style.display = 'none';
    return;
  }
  body.innerHTML = '<tr><td colspan="8" class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:1.5rem; animation: spin 1s linear infinite;"></i><br>Loading billing history...</td></tr>';
  
  // 1. Fetch Subscription Limits Info
  fetch('api/company/detail.php?id=' + companyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        document.getElementById('compSubSeats').innerText = `${d.seats_purchased || 1}`;
        document.getElementById('compSubResumeCredits').innerText = d.resume_credits || '0';
        document.getElementById('compSubJobCredits').innerText = d.job_credits || '0';
        document.getElementById('compSubUnlockCredits').innerText = d.unlock_credits || '0';
        summary.style.display = 'flex';
      }
    });

  // 2. Fetch Invoices list
  fetch('api/company/billing.php?company_id=' + companyId)
    .then(r => r.json())
    .then(res => {
      if (res.success && res.data) {
        if (res.data.length === 0) {
          body.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No invoice records logged.</td></tr>';
          return;
        }
        let html = '';
        res.data.forEach(i => {
          const status = (i.status || '').toLowerCase();
          let statusBadge = 'bg-secondary';
          if (status === 'paid') statusBadge = 'bg-success';
          else if (status === 'unpaid') statusBadge = 'bg-warning text-dark';
          else if (status === 'overdue') statusBadge = 'bg-danger';

          let actionBtn = '';
          if (status !== 'paid') {
            actionBtn = `<button class="btn btn-sm btn-outline-success" type="button" onclick="markCompInvoicePaid(${companyId}, ${i.id})"><i class="bi bi-check-circle"></i> Mark Paid</button>`;
          } else {
            actionBtn = '<span class="text-muted">-</span>';
          }

          html += `
            <tr>
              <td><strong>${escapeHtml(i.invoice_number)}</strong></td>
              <td>${escapeHtml(i.plan_name || 'Credits Upgrade / Invoice')}</td>
              <td>₹${parseFloat(i.amount).toFixed(2)}</td>
              <td>₹${parseFloat(i.gst_amount).toFixed(2)}</td>
              <td><strong>₹${parseFloat(i.total_amount).toFixed(2)}</strong></td>
              <td><span class="badge ${statusBadge}">${escapeHtml(i.status.toUpperCase())}</span></td>
              <td><small>${i.due_date ? new Date(i.due_date).toLocaleDateString() : '-'}</small></td>
              <td>${actionBtn}</td>
            </tr>
          `;
        });
        body.innerHTML = html;
      } else {
        body.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4">Error loading billing: ${res.message}</td></tr>`;
      }
    })
    .catch(() => {
      body.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Server error loading billing details.</td></tr>';
    });
}

function openCompInvoiceModal() {
  const companyId = document.getElementById('compBillingCompanySelect').value;
  if (!companyId) {
    showToast('Please select a company client first.', 'info');
    return;
  }
  document.getElementById('invoiceCompId').value = companyId;
  document.getElementById('compInvoiceForm').reset();
  const defaultDueDate = new Date();
  defaultDueDate.setDate(defaultDueDate.getDate() + 7);
  document.getElementById('compInvoiceForm').querySelector('input[name="due_date"]').value = defaultDueDate.toISOString().slice(0, 10);
  
  document.getElementById('compInvoiceModal').style.display = 'flex';
}

function calculateCompGst(val) {
  const base = parseFloat(val) || 0;
  document.getElementById('invoiceCompGst').value = (base * 0.18).toFixed(2);
}

function markCompInvoicePaid(companyId, invoiceId) {
  if (!confirm('Mark this invoice as PAID and log transaction payments?')) return;
  const formData = new FormData();
  formData.append('action', 'mark_paid');
  formData.append('invoice_id', invoiceId);

  fetch('api/company/billing.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast(data.message, 'success');
        loadCompBilling(companyId);
      } else {
        showToast(data.message || 'Error updating status.', 'error');
      }
    })
    .catch(() => showToast('Server error updating status.', 'error'));
}

// Generate report with dates filter
function generateCompReport() {
  const reportType = document.getElementById('compReportType').value;
  const companyId = document.getElementById('compReportCompanyId').value;
  const dateFrom = document.getElementById('compReportFrom').value;
  const output = document.getElementById('compReportOutput');

  if (reportType !== 'company' && !companyId) {
    showToast('Please select a client company.', 'info');
    return;
  }

  output.innerHTML = '<div class="text-center py-4"><i class="bi bi-hourglass-split" style="font-size:2rem; animation: spin 1s linear infinite;"></i><br>Generating report...</div>';

  let url = `api/company/reports.php?type=${reportType}`;
  if (companyId) url += `&company_id=${companyId}`;

  fetch(url)
    .then(r => r.json())
    .then(data => {
      if (!data.success || !data.data || data.data.length === 0) {
        output.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox" style="font-size:2rem;"></i><br>No data available for this report type.</div>';
        return;
      }

      let rows = data.data;
      if (dateFrom) {
        const fromDate = new Date(dateFrom);
        rows = rows.filter(row => {
          const dateStr = row['Joined On'] || row['Posted On'] || row['Last Updated'] || row['Due Date'] || row['Created On'];
          if (dateStr) {
            const rowDate = new Date(dateStr);
            return rowDate >= fromDate;
          }
          return true;
        });
      }

      if (rows.length === 0) {
        output.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-calendar-x" style="font-size:2rem;"></i><br>No records match the selected date filters.</div>';
        return;
      }

      const keys = Object.keys(rows[0]);
      let html = `<h6 class="mb-3 text-start"><i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i>Report Preview <small class="text-muted">(${rows.length} records)</small></h6>`;
      html += '<div class="table-responsive"><table class="admin-table" id="compReportTable"><thead><tr>';
      keys.forEach(k => {
        html += `<th>${escapeHtml(k)}</th>`;
      });
      html += '</tr></thead><tbody>';
      rows.forEach(row => {
        html += '<tr>';
        keys.forEach(k => {
          html += `<td>${row[k] !== null && row[k] !== undefined ? escapeHtml(String(row[k])) : '-'}</td>`;
        });
        html += '</tr>';
      });
      html += '</tbody></table></div>';
      output.innerHTML = html;
    })
    .catch(() => {
      output.innerHTML = '<div class="text-center py-4 text-danger"><i class="bi bi-exclamation-triangle" style="font-size:2rem;"></i><br>Error generating report. Please try again.</div>';
    });
}

function exportCompCSV(source) {
  if (source === 'company') {
    showToast('Exporting company list...', 'info');
    fetch('api/company/reports.php?type=company')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          exportJsonToCsv(res.data, 'rikso_companies_directory');
        } else {
          showToast('Failed to export companies.', 'error');
        }
      })
      .catch(() => showToast('Error exporting companies.', 'error'));
  } else if (source === 'report') {
    const table = document.getElementById('compReportTable');
    if (!table) {
      showToast('Generate a report first before exporting.', 'info');
      return;
    }
    let csv = '';
    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
      const cells = row.querySelectorAll('th, td');
      const rowData = [];
      cells.forEach(cell => {
        let text = cell.innerText.replace(/"/g, '""');
        rowData.push(`"${text}"`);
      });
      csv += rowData.join(',') + '\n';
    });
    downloadCsvBlob(csv, 'rikso_company_report');
  }
}

function exportJsonToCsv(data, filename) {
  if (!data || data.length === 0) return;
  const headers = Object.keys(data[0]);
  let csv = headers.map(h => `"${h}"`).join(',') + '\n';
  data.forEach(row => {
    csv += headers.map(h => {
      let val = row[h] !== null && row[h] !== undefined ? String(row[h]) : '';
      return `"${val.replace(/"/g, '""')}"`;
    }).join(',') + '\n';
  });
  downloadCsvBlob(csv, filename);
}

function downloadCsvBlob(csvContent, filename) {
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = filename + '_' + new Date().toISOString().slice(0, 10) + '.csv';
  link.click();
  showToast('Data exported as CSV successfully!', 'success');
}

// Helper to escape HTML characters
function escapeHtml(str) {
  if (!str) return '';
  return str
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

// User management API Integration
let allApiUsers = [];
let filteredApiUsers = [];
let usersCurrentPage = 1;
const usersPageSize = 10;

async function fetchAndLoadUsers() {
  const roleFilter = document.getElementById('usersFilterRole').value;
  try {
    const response = await fetch(`api/users/list.php?role=${roleFilter}`);
    const result = await response.json();
    if (result.success) {
      allApiUsers = result.data;
      filterUsersTable();
    } else {
      showToast('Failed to load users: ' + result.message, 'error');
    }
  } catch (error) {
    console.error('Error fetching users:', error);
    showToast('Network error fetching users.', 'error');
  }
}

function filterUsersTable() {
  const searchVal = document.getElementById('usersSearchInput').value.toLowerCase();
  
  filteredApiUsers = allApiUsers.filter(user => {
    const nameMatch = user.full_name && user.full_name.toLowerCase().includes(searchVal);
    const emailMatch = user.email && user.email.toLowerCase().includes(searchVal);
    return nameMatch || emailMatch;
  });
  
  usersCurrentPage = 1;
  renderApiUsersTable();
}

function resetUsersFilters() {
  document.getElementById('usersSearchInput').value = '';
  document.getElementById('usersFilterRole').value = 'All';
  fetchAndLoadUsers();
}

function renderApiUsersTable() {
  const tbody = document.getElementById('apiUsersTableBody');
  if (!tbody) return;
  
  tbody.innerHTML = '';
  
  const startIdx = (usersCurrentPage - 1) * usersPageSize;
  const endIdx = startIdx + usersPageSize;
  const pageUsers = filteredApiUsers.slice(startIdx, endIdx);
  
  if (pageUsers.length === 0) {
    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">No users found.</td></tr>`;
    document.getElementById('usersPaginationInfo').textContent = 'Showing 0 to 0 of 0 entries';
    document.getElementById('usersPrevBtn').disabled = true;
    document.getElementById('usersNextBtn').disabled = true;
    document.getElementById('usersPageNumbers').innerHTML = '';
    return;
  }
  
  pageUsers.forEach(user => {
    const tr = document.createElement('tr');
    
    // Nice initials for avatar
    const initials = user.full_name ? user.full_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() : 'U';
    
    // Formatting role output nicely
    const roleLabel = user.role.replace('_', ' ').toUpperCase();
    
    tr.innerHTML = `
      <td>
        <div class="user-cell">
          <div class="user-avatar" style="background: var(--admin-primary); color: white;">${initials}</div>
          <div class="user-info">
            <strong>${escapeHtml(user.full_name)}</strong>
            <span>ID: ${user.id}</span>
          </div>
        </div>
      </td>
      <td>${escapeHtml(user.email)}</td>
      <td><span class="badge user-role-badge badge-role-${user.role}">${roleLabel}</span></td>
      <td>${user.created_at ? new Date(user.created_at).toLocaleDateString() : 'N/A'}</td>
      <td class="text-end">
        <div class="btn-group">
          <button class="btn btn-sm btn-outline-primary me-1" id="btn-edit-user-${user.id}">
            <i class="bi bi-pencil"></i> Edit
          </button>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteUserAccount(${user.id})">
            <i class="bi bi-trash"></i> Delete
          </button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);

    // Bind Edit button click
    document.getElementById(`btn-edit-user-${user.id}`).addEventListener('click', () => {
      openEditUserModal(user);
    });
  });
  
  // Update Pagination Info
  const actualEnd = Math.min(endIdx, filteredApiUsers.length);
  document.getElementById('usersPaginationInfo').textContent = `Showing ${startIdx + 1} to ${actualEnd} of ${filteredApiUsers.length} entries`;
  
  // Update Prev/Next buttons
  document.getElementById('usersPrevBtn').disabled = usersCurrentPage === 1;
  document.getElementById('usersNextBtn').disabled = usersCurrentPage >= Math.ceil(filteredApiUsers.length / usersPageSize);
  
  // Pagination numbers
  const totalPages = Math.ceil(filteredApiUsers.length / usersPageSize);
  const pageNumbersContainer = document.getElementById('usersPageNumbers');
  pageNumbersContainer.innerHTML = '';
  
  for (let i = 1; i <= totalPages; i++) {
    const btn = document.createElement('button');
    btn.className = `pagination-btn ${usersCurrentPage === i ? 'active' : ''}`;
    btn.textContent = i;
    btn.onclick = () => {
      usersCurrentPage = i;
      renderApiUsersTable();
    };
    pageNumbersContainer.appendChild(btn);
  }
}

function changeUsersPage(offset) {
  const totalPages = Math.ceil(filteredApiUsers.length / usersPageSize);
  const newPage = usersCurrentPage + offset;
  if (newPage >= 1 && newPage <= totalPages) {
    usersCurrentPage = newPage;
    renderApiUsersTable();
  }
}

// Add User Form Submission
async function submitAddUserForm(e) {
  e.preventDefault();
  const form = document.getElementById('addUserForm');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/users/create.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      form.reset();
      switchView('users-list');
      fetchAndLoadUsers();
    } else {
      showToast(result.message || 'Failed to add user.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error registering user.', 'error');
  }
}

// Open Edit Modal
function openEditUserModal(user) {
  document.getElementById('editUserId').value = user.id;
  document.getElementById('editUserFullName').value = user.full_name;
  document.getElementById('editUserEmail').value = user.email;
  document.getElementById('editUserRole').value = user.role;
  document.getElementById('editUserPassword').value = ''; // clear password field
  
  const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
  modal.show();
}

// Submit Edit User Form
async function submitEditUserForm(e) {
  e.preventDefault();
  const form = document.getElementById('editUserForm');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/users/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      // Hide modal
      const modalEl = document.getElementById('editUserModal');
      const modal = bootstrap.Modal.getInstance(modalEl);
      if (modal) modal.hide();
      fetchAndLoadUsers();
    } else {
      showToast(result.message || 'Failed to update user.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error updating user.', 'error');
  }
}

// Delete User Account
async function deleteUserAccount(id) {
  if (!confirm('Are you sure you want to permanently delete this user account? This action cannot be undone.')) {
    return;
  }
  
  const formData = new FormData();
  formData.append('id', id);
  
  try {
    const response = await fetch('api/users/delete.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      fetchAndLoadUsers();
    } else {
      showToast(result.message || 'Failed to delete user.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error deleting user.', 'error');
  }
}

// Save System Settings
async function saveSystemSettings(e) {
  e.preventDefault();
  const form = document.getElementById('form-system-settings');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message || 'Failed to save system settings.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving system settings.', 'error');
  }
}

// Save Website Settings
async function saveWebsiteSettings(e) {
  e.preventDefault();
  const form = document.getElementById('form-website-settings');
  
  // Set contenteditable value to hidden input
  const editor = document.getElementById('cookiePolicyEditor');
  const input = document.getElementById('cookiePolicyInput');
  if (editor && input) {
    input.value = editor.innerHTML;
  }
  
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message || 'Failed to save website settings.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving website settings.', 'error');
  }
}

// Switch Website Settings Sub-Tab
function switchWebsiteTab(element, tabId) {
  document.querySelectorAll('#view-website-settings .admin-tab').forEach(tab => {
    tab.classList.remove('active');
  });
  element.classList.add('active');
  
  document.querySelectorAll('.web-tab-content').forEach(content => {
    content.style.display = 'none';
  });
  
  const target = document.getElementById('web-tab-' + tabId);
  if (target) {
    target.style.display = 'block';
  }
}

// Save Contact Settings
async function saveContactSettings(e) {
  e.preventDefault();
  const form = document.getElementById('form-contact-settings');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message || 'Failed to save contact settings.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving contact settings.', 'error');
  }
}

// Save Recaptcha Settings
async function saveRecaptchaSettings(e) {
  e.preventDefault();
  const form = document.getElementById('form-recaptcha-settings');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
    } else {
      showToast(result.message || 'Failed to save recaptcha settings.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving recaptcha settings.', 'error');
  }
}

// Preview uploaded branding images
function previewBrandingImage(input, previewId) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById(previewId).src = e.target.result;
    }
    reader.readAsDataURL(input.files[0]);
  }
}

// Save Branding Logos/Favicons
async function saveLogoSettings(e) {
  e.preventDefault();
  const form = document.getElementById('form-logo-settings');
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      // Update topbar logo dynamically if it was uploaded
      if (result.settings && result.settings.logo_url) {
        const topbarLogo = document.querySelector('.admin-logo img');
        if (topbarLogo) {
          topbarLogo.src = result.settings.logo_url;
        }
      }
    } else {
      showToast(result.message || 'Failed to save branding images.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving branding images.', 'error');
  }
}

// FAQs Interactive Management
let websiteFaqs = <?php echo json_encode($sysSettings['faqs'] ?? []); ?>;

function renderFaqsTable() {
  const tbody = document.getElementById('faqsTableBody');
  if (!tbody) return;
  tbody.innerHTML = '';
  
  if (websiteFaqs.length === 0) {
    tbody.innerHTML = `<tr><td colspan="3" class="text-center py-3 text-muted">No FAQs defined yet. Click Add FAQ to start.</td></tr>`;
    return;
  }
  
  websiteFaqs.forEach((faq, index) => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="fw-bold">${escapeHtml(faq.q)}</td>
      <td>${escapeHtml(faq.a)}</td>
      <td class="text-end">
        <div class="btn-group">
          <button class="btn btn-sm btn-outline-primary me-1" onclick="editFaqEntry(${index})"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-sm btn-outline-danger" onclick="deleteFaqEntry(${index})"><i class="bi bi-trash"></i></button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function showAddFaqForm() {
  document.getElementById('faqFormTitle').textContent = 'Add FAQ';
  document.getElementById('faqEditIndex').value = '-1';
  document.getElementById('faqQuestion').value = '';
  document.getElementById('faqAnswer').value = '';
  document.getElementById('faqFormContainer').style.display = 'block';
}

function hideFaqForm() {
  document.getElementById('faqFormContainer').style.display = 'none';
}

function editFaqEntry(index) {
  const faq = websiteFaqs[index];
  if (!faq) return;
  
  document.getElementById('faqFormTitle').textContent = 'Edit FAQ';
  document.getElementById('faqEditIndex').value = index;
  document.getElementById('faqQuestion').value = faq.q;
  document.getElementById('faqAnswer').value = faq.a;
  document.getElementById('faqFormContainer').style.display = 'block';
}

async function deleteFaqEntry(index) {
  if (!confirm('Are you sure you want to delete this FAQ entry?')) return;
  websiteFaqs.splice(index, 1);
  renderFaqsTable();
  await postFaqsToBackend();
}

async function saveFaqEntry() {
  const question = document.getElementById('faqQuestion').value.trim();
  const answer = document.getElementById('faqAnswer').value.trim();
  const editIndex = parseInt(document.getElementById('faqEditIndex').value);
  
  if (!question || !answer) {
    showToast('Question and Answer are required fields.', 'error');
    return;
  }
  
  if (editIndex > -1) {
    websiteFaqs[editIndex] = { q: question, a: answer };
  } else {
    websiteFaqs.push({ q: question, a: answer });
  }
  
  renderFaqsTable();
  hideFaqForm();
  await postFaqsToBackend();
}

async function postFaqsToBackend() {
  const formData = new FormData();
  formData.append('settings_type', 'faqs');
  formData.append('faqs_json', JSON.stringify(websiteFaqs));
  
  try {
    const response = await fetch('api/settings/update.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast('FAQs saved successfully!', 'success');
    } else {
      showToast('Failed to save FAQs: ' + result.message, 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error saving FAQs.', 'error');
  }
}

// Recruiters Management client logic
let allRecruiters = [];
let filteredRecruiters = [];
let allManagers = [];

async function fetchAndLoadRecruiters() {
  try {
    const response = await fetch('api/users/recruiters.php');
    const result = await response.json();
    if (result.success) {
      allRecruiters = result.recruiters || [];
      allManagers = result.managers || [];
      filterRecruitersTable();
      populateManagerDropdowns();
    } else {
      showToast('Failed to load recruiters: ' + result.message, 'error');
    }
  } catch (error) {
    console.error('Error fetching recruiters:', error);
    showToast('Network error fetching recruiters.', 'error');
  }
}

function filterRecruitersTable() {
  const searchVal = (document.getElementById('recruitersSearchInput')?.value || '').toLowerCase();
  filteredRecruiters = allRecruiters.filter(r => {
    const nameMatch = r.full_name && r.full_name.toLowerCase().includes(searchVal);
    const emailMatch = r.email && r.email.toLowerCase().includes(searchVal);
    return nameMatch || emailMatch;
  });
  renderRecruitersTable();
}

function renderRecruitersTable() {
  const tbody = document.getElementById('recruitersTableBody');
  if (!tbody) return;
  tbody.innerHTML = '';
  
  // Uncheck the master checkbox
  const masterCheck = document.getElementById('checkAllRecruiters');
  if (masterCheck) masterCheck.checked = false;

  if (filteredRecruiters.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-muted">No recruiters found.</td></tr>`;
    return;
  }

  filteredRecruiters.forEach(r => {
    const tr = document.createElement('tr');
    const initials = r.full_name ? r.full_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() : 'R';
    const managerText = r.manager_name ? escapeHtml(r.manager_name) : '<span class="text-muted">Unassigned</span>';
    const phoneText = r.phone ? escapeHtml(r.phone) : 'N/A';
    
    tr.innerHTML = `
      <td><input type="checkbox" class="recruiter-select-checkbox" value="${r.id}" data-name="${escapeHtml(r.full_name)}"></td>
      <td>${r.id}</td>
      <td>
        <div class="user-cell">
          <div class="user-avatar" style="background: var(--admin-primary); color: white;">${initials}</div>
          <div class="user-info">
            <strong>${escapeHtml(r.full_name)}</strong>
            <span>Recruiter</span>
          </div>
        </div>
      </td>
      <td>${escapeHtml(r.email)}</td>
      <td>${phoneText}</td>
      <td><span class="badge bg-info text-dark">${r.applications_count} Applications</span></td>
      <td>${managerText}</td>
      <td><span class="status-badge status-active">Active</span></td>
      <td>${r.created_at ? new Date(r.created_at).toLocaleDateString() : 'N/A'}</td>
    `;
    tbody.appendChild(tr);
  });
}

function toggleSelectAllRecruiters(master) {
  document.querySelectorAll('.recruiter-select-checkbox').forEach(cb => {
    cb.checked = master.checked;
  });
}

function populateManagerDropdowns() {
  const addSelect = document.getElementById('addRecruiterManager');
  const assignSelect = document.getElementById('assignRecruiterManager');
  
  if (addSelect) {
    addSelect.innerHTML = '<option value="">Select Manager (Optional)</option>';
    allManagers.forEach(m => {
      addSelect.innerHTML += `<option value="${m.id}">${escapeHtml(m.full_name)} (${m.role.replace('_', ' ').toUpperCase()})</option>`;
    });
  }
  
  if (assignSelect) {
    assignSelect.innerHTML = '<option value="">Select Manager</option>';
    allManagers.forEach(m => {
      assignSelect.innerHTML += `<option value="${m.id}">${escapeHtml(m.full_name)} (${m.role.replace('_', ' ').toUpperCase()})</option>`;
    });
  }
}

function openAddRecruiterModal() {
  document.getElementById('adminAddRecruiterForm').reset();
  const modal = new bootstrap.Modal(document.getElementById('adminAddRecruiterModal'));
  modal.show();
}

function openAssignManagerModal() {
  const selectedCbs = document.querySelectorAll('.recruiter-select-checkbox:checked');
  if (selectedCbs.length === 0) {
    showToast('Please select at least one recruiter using checkboxes.', 'warning');
    return;
  }
  
  const ids = [];
  const names = [];
  selectedCbs.forEach(cb => {
    ids.push(cb.value);
    names.push(cb.getAttribute('data-name'));
  });
  
  document.getElementById('assignRecruiterIds').value = ids.join(',');
  document.getElementById('selectedRecruitersList').innerHTML = names.map(name => `<div><i class="bi bi-person-fill text-muted me-1"></i>${name}</div>`).join('');
  document.getElementById('assignRecruiterManager').value = '';
  
  const modal = new bootstrap.Modal(document.getElementById('adminAssignManagerModal'));
  modal.show();
}

async function submitAdminAddRecruiterForm(e) {
  e.preventDefault();
  const form = e.target;
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/users/recruiters.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      bootstrap.Modal.getInstance(document.getElementById('adminAddRecruiterModal'))?.hide();
      fetchAndLoadRecruiters();
    } else {
      showToast(result.message || 'Failed to add recruiter.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error creating recruiter.', 'error');
  }
}

async function submitAdminAssignManagerForm(e) {
  e.preventDefault();
  const form = e.target;
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/users/recruiters.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      bootstrap.Modal.getInstance(document.getElementById('adminAssignManagerModal'))?.hide();
      fetchAndLoadRecruiters();
    } else {
      showToast(result.message || 'Failed to assign manager.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error assigning manager.', 'error');
  }
}

// Managers Management client logic
let allManagersList = [];
let filteredManagersList = [];
let mgrAllRecruitersList = [];

async function fetchAndLoadManagers() {
  try {
    const response = await fetch('api/users/managers.php');
    const result = await response.json();
    if (result.success) {
      allManagersList = result.managers || [];
      mgrAllRecruitersList = result.recruiters || [];
      filterManagersTable();
    } else {
      showToast('Failed to load managers: ' + result.message, 'error');
    }
  } catch (error) {
    console.error('Error fetching managers:', error);
    showToast('Network error fetching managers.', 'error');
  }
}

function filterManagersTable() {
  const searchVal = (document.getElementById('managersSearchInput')?.value || '').toLowerCase();
  filteredManagersList = allManagersList.filter(m => {
    const nameMatch = m.full_name && m.full_name.toLowerCase().includes(searchVal);
    const emailMatch = m.email && m.email.toLowerCase().includes(searchVal);
    return nameMatch || emailMatch;
  });
  renderManagersTable();
}

function renderManagersTable() {
  const tbody = document.getElementById('managersTableBody');
  if (!tbody) return;
  tbody.innerHTML = '';
  
  // Uncheck master checkbox
  const masterCheck = document.getElementById('checkAllManagers');
  if (masterCheck) masterCheck.checked = false;

  if (filteredManagersList.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-muted">No managers found.</td></tr>`;
    return;
  }

  filteredManagersList.forEach(m => {
    const tr = document.createElement('tr');
    const initials = m.full_name ? m.full_name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase() : 'M';
    const phoneText = m.phone ? escapeHtml(m.phone) : 'N/A';
    const roleLabel = m.role.replace('_', ' ').toUpperCase();
    
    // Assigned companies summary
    let companiesSummary = `<span class="text-muted" style="font-size:0.8rem;">None</span>`;
    if (parseInt(m.companies_count) > 0) {
      companiesSummary = `<span class="badge bg-primary" style="font-size:0.7rem; font-weight:normal;">${m.companies_count} Companies</span>`;
    }
    
    // Assigned recruiters badge
    const recruitersCount = parseInt(m.recruiters_count || 0);
    const recruitersBadgeClass = recruitersCount > 0 ? 'bg-info text-dark' : 'bg-light text-muted';
    const recruitersSummary = `<span class="badge ${recruitersBadgeClass}" style="font-size:0.75rem;">${recruitersCount} Recruiters</span>`;

    tr.innerHTML = `
      <td><input type="checkbox" class="manager-select-checkbox" value="${m.id}" data-name="${escapeHtml(m.full_name)}"></td>
      <td>${m.id}</td>
      <td>
        <div class="user-cell">
          <div class="user-avatar" style="background: var(--admin-primary); color: white;">${initials}</div>
          <div class="user-info">
            <strong>${escapeHtml(m.full_name)}</strong>
            <span>${escapeHtml(roleLabel)}</span>
          </div>
        </div>
      </td>
      <td>${escapeHtml(m.email)}</td>
      <td>${phoneText}</td>
      <td>${companiesSummary}</td>
      <td>${recruitersSummary}</td>
      <td><span class="status-badge status-active">Active</span></td>
      <td>${m.created_at ? new Date(m.created_at).toLocaleDateString() : 'N/A'}</td>
    `;
    tbody.appendChild(tr);
  });
}

function toggleSelectAllManagers(master) {
  document.querySelectorAll('.manager-select-checkbox').forEach(cb => {
    cb.checked = master.checked;
  });
}

function openAddManagerModal() {
  document.getElementById('adminAddManagerForm').reset();
  const modal = new bootstrap.Modal(document.getElementById('adminAddManagerModal'));
  modal.show();
}

function openAssignRecruitersModal() {
  const selectedCbs = document.querySelectorAll('.manager-select-checkbox:checked');
  if (selectedCbs.length !== 1) {
    showToast('Please select exactly one manager using the checkbox to assign recruiters.', 'warning');
    return;
  }
  
  const managerId = parseInt(selectedCbs[0].value);
  const managerName = selectedCbs[0].getAttribute('data-name');
  
  document.getElementById('assignManagerId').value = managerId;
  document.getElementById('assignRecruitersManagerName').textContent = `Manager: ${managerName}`;
  
  const checklist = document.getElementById('recruitersCheckboxList');
  if (checklist) {
    checklist.innerHTML = '';
    
    if (mgrAllRecruitersList.length === 0) {
      checklist.innerHTML = '<span class="text-muted">No recruiters registered in system.</span>';
      return;
    }
    
    mgrAllRecruitersList.forEach(r => {
      const isChecked = parseInt(r.manager_id) === managerId ? 'checked' : '';
      checklist.innerHTML += `
        <div class="form-check mb-1">
          <input class="form-check-input assign-rec-cb" type="checkbox" value="${r.id}" id="assign_rec_${r.id}" ${isChecked}>
          <label class="form-check-label" for="assign_rec_${r.id}">
            <strong>${escapeHtml(r.full_name)}</strong> (${escapeHtml(r.email)})
          </label>
        </div>
      `;
    });
  }
  
  const modal = new bootstrap.Modal(document.getElementById('adminAssignRecruitersModal'));
  modal.show();
}

async function submitAdminAssignRecruitersForm(e) {
  e.preventDefault();
  
  const managerId = document.getElementById('assignManagerId').value;
  const checkedRecs = document.querySelectorAll('.assign-rec-cb:checked');
  const ids = [];
  checkedRecs.forEach(cb => ids.push(cb.value));
  
  const formData = new FormData();
  formData.append('action', 'assign_recruiters');
  formData.append('manager_id', managerId);
  formData.append('recruiter_ids', ids.join(','));
  
  try {
    const response = await fetch('api/users/managers.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      bootstrap.Modal.getInstance(document.getElementById('adminAssignRecruitersModal'))?.hide();
      fetchAndLoadManagers();
      // Reload recruiters as well since their manager links changed
      if (typeof fetchAndLoadRecruiters === 'function') {
        fetchAndLoadRecruiters();
      }
    } else {
      showToast(result.message || 'Failed to assign recruiters.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error assigning recruiters.', 'error');
  }
}

async function submitAdminAddManagerForm(e) {
  e.preventDefault();
  const form = e.target;
  const formData = new FormData(form);
  
  try {
    const response = await fetch('api/users/managers.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    if (result.success) {
      showToast(result.message, 'success');
      bootstrap.Modal.getInstance(document.getElementById('adminAddManagerModal'))?.hide();
      fetchAndLoadManagers();
    } else {
      showToast(result.message || 'Failed to add manager.', 'error');
    }
  } catch (err) {
    console.error(err);
    showToast('Network error creating manager.', 'error');
  }
}

// Trigger initial fetch when page is loaded
window.addEventListener('DOMContentLoaded', () => {
  fetchAndLoadUsers();
  renderFaqsTable();
  fetchAndLoadRecruiters();
  fetchAndLoadManagers();
});
</script>

<script>
  function switchView(viewId) {
    // Hide all views
    document.querySelectorAll('.admin-view').forEach(view => {
      view.classList.remove('active');
    });
    // Show selected view
    const targetView = document.getElementById('view-' + viewId);
    if (targetView) {
      targetView.classList.add('active');
    }

    if (viewId === 'recruiters' && typeof fetchAndLoadRecruiters === 'function') {
      fetchAndLoadRecruiters();
    }

    if (viewId === 'managers' && typeof fetchAndLoadManagers === 'function') {
      fetchAndLoadManagers();
    }

    if (viewId === 'candidates' && typeof fetchAndRenderCandidates === 'function') {
      fetchAndRenderCandidates();
      fetchAnalytics();
    }

    if (viewId === 'vendors' && typeof vmsInit === 'function') {
      vmsInit();
    }

    // Update active nav links
    document.querySelectorAll('.admin-nav-link, .admin-subnav-link').forEach(link => {
      link.classList.remove('active');
      // Highlight matching tab
      if (link.getAttribute('onclick') && link.getAttribute('onclick').includes("'" + viewId + "'")) {
        link.classList.add('active');
      }
    });
  }

  // Active load state selector
  window.addEventListener('DOMContentLoaded', () => {
    switchView('<?php echo htmlspecialchars($activeView); ?>');
  });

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
</script>

</body>
</html>
