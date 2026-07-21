<?php
/**
 * Rikso — Recruitment Manager Dashboard
 * Phase 1: Dashboard + Recruiter Management + Team Performance
 */
session_start();
require_once __DIR__ . '/includes/db.php';

// Auth checks
$userId = $_SESSION['user_id'] ?? null;
if (!$userId || ($_SESSION['role'] ?? '') !== 'employer') {
    header('Location: login.php');
    exit();
}

$userName = 'Manager';
$userEmail = '';
$companyName = '';
$companyWebsite = '';
$companySize = '';
$companyIndustry = '';
$companyId = 0;

// Fetch user info
$stmtUser = $conn->prepare("SELECT full_name, email FROM users WHERE id = :id");
$stmtUser->execute(['id' => $userId]);
$userRow = $stmtUser->fetch();
if ($userRow) {
    $userName = $userRow['full_name'];
    $userEmail = $userRow['email'];
}

// Fetch company details
$stmtComp = $conn->prepare("SELECT * FROM companies WHERE user_id = :uid LIMIT 1");
$stmtComp->execute(['uid' => $userId]);
$compRow = $stmtComp->fetch();
if ($compRow) {
    $companyId = $compRow['id'];
    $companyName = $compRow['company_name'];
    $companyWebsite = $compRow['website'];
    $companySize = $compRow['company_size'];
    $companyIndustry = $compRow['industry'];
}

// Fetch settings
$settings = [];
$stmtFetchSettings = $conn->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :uid");
$stmtFetchSettings->execute(['uid' => $userId]);
$settings = $stmtFetchSettings->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Manager Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manager Dashboard - Rikso | Recruitment Management</title>
  <meta name="description" content="Rikso Recruitment Manager Dashboard — Manage recruiters, monitor hiring KPIs, track team performance and activity.">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <!-- Admin CSS -->
  <link href="assets/css/admin.css" rel="stylesheet">

  <style>
    /* ── Manager Dashboard Custom Variables ─────── */
    :root {
      --mgr-primary:   #6c5ce7;
      --mgr-secondary: #00cec9;
      --mgr-success:   #00b894;
      --mgr-warning:   #fdcb6e;
      --mgr-danger:    #e17055;
      --mgr-info:      #0984e3;
      --mgr-dark:      #2d3436;
      --mgr-muted:     #636e72;
      --mgr-bg:        #f7f8fc;
      --mgr-card:      #ffffff;
    }

    body { background: var(--mgr-bg); font-family: 'Inter', sans-serif; transition: background 0.3s, color 0.3s; }

    /* ── Dark Mode Overrides ── */
    body.dark-mode {
      --mgr-bg: #121216;
      --mgr-card: #1e1e24;
      --mgr-dark: #f1f2f6;
      --mgr-muted: #a4b0be;
      background: var(--mgr-bg) !important;
      color: var(--mgr-dark) !important;
    }
    body.dark-mode .admin-sidebar {
      background: #1e1e24 !important;
      border-right-color: #2b2b36 !important;
    }
    body.dark-mode .admin-topbar {
      background: #1e1e24 !important;
      border-bottom-color: #2b2b36 !important;
    }
    body.dark-mode .admin-topbar .admin-profile-name,
    body.dark-mode .admin-topbar #nav-profile-name,
    body.dark-mode .admin-topbar i {
      color: #f1f2f6 !important;
    }
    body.dark-mode .admin-sidebar .admin-sidebar-user {
      background: linear-gradient(135deg, #1e1e24 0%, #2b2b36 100%) !important;
    }
    body.dark-mode .admin-card, 
    body.dark-mode .card,
    body.dark-mode .modal-content {
      background-color: #1e1e24 !important;
      border-color: #2b2b36 !important;
      color: #f1f2f6 !important;
    }
    body.dark-mode .admin-card h5,
    body.dark-mode .admin-card h6,
    body.dark-mode .card h5,
    body.dark-mode .card h6,
    body.dark-mode .card label,
    body.dark-mode .card p,
    body.dark-mode .card span,
    body.dark-mode .card div,
    body.dark-mode h5,
    body.dark-mode h6,
    body.dark-mode th,
    body.dark-mode td {
      color: #f1f2f6 !important;
    }
    body.dark-mode th {
      background: #121216 !important;
      color: #a4b0be !important;
    }
    body.dark-mode .admin-nav-link:hover,
    body.dark-mode .admin-nav-link.active,
    body.dark-mode .nav-pills .nav-link.active {
      background: rgba(108, 92, 231, 0.25) !important;
      color: #fff !important;
    }
    body.dark-mode .form-control,
    body.dark-mode .form-select,
    body.dark-mode .accordion-item {
      background-color: #121216 !important;
      border-color: #2b2b36 !important;
      color: #f1f2f6 !important;
    }
    body.dark-mode .accordion-button {
      background-color: #1e1e24 !important;
      color: #f1f2f6 !important;
    }
    body.dark-mode .accordion-button::after {
      filter: invert(1);
    }
    body.dark-mode .form-check-input {
      background-color: #121216 !important;
      border-color: #2b2b36 !important;
    }
    body.dark-mode .form-check-input:checked {
      background-color: var(--mgr-primary) !important;
      border-color: var(--mgr-primary) !important;
    }
    body.dark-mode .bg-light,
    body.dark-mode .modal-body {
      background-color: #121216 !important;
    }
    body.dark-mode .border-top {
      border-top-color: #2b2b36 !important;
    }

    /* ── KPI Cards ───────────────────────────────── */
    .mgr-kpi-card {
      background: var(--mgr-card);
      border-radius: 1rem;
      padding: 1.25rem 1.5rem;
      box-shadow: 0 2px 12px rgba(108,92,231,0.07);
      transition: transform 0.2s, box-shadow 0.2s;
      border: 1px solid #f0eefc;
      position: relative;
      overflow: hidden;
    }
    .mgr-kpi-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 3px;
    }
    .mgr-kpi-card.kpi-blue::before   { background: var(--mgr-primary); }
    .mgr-kpi-card.kpi-teal::before   { background: var(--mgr-secondary); }
    .mgr-kpi-card.kpi-green::before  { background: var(--mgr-success); }
    .mgr-kpi-card.kpi-yellow::before { background: var(--mgr-warning); }
    .mgr-kpi-card.kpi-red::before    { background: var(--mgr-danger); }
    .mgr-kpi-card.kpi-navy::before   { background: var(--mgr-info); }

    .mgr-kpi-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(108,92,231,0.14); }
    .mgr-kpi-card .kpi-icon {
      width: 44px; height: 44px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.25rem; flex-shrink: 0;
    }
    .mgr-kpi-card .kpi-value { font-size: 1.75rem; font-weight: 800; color: var(--mgr-dark); line-height: 1; }
    .mgr-kpi-card .kpi-label { font-size: 0.75rem; font-weight: 600; color: var(--mgr-muted); text-transform: uppercase; letter-spacing: 0.5px; }
    .mgr-kpi-card .kpi-sub   { font-size: 0.7rem; color: var(--mgr-muted); margin-top: 0.25rem; }
    .kpi-badge { font-size: 0.65rem; padding: 0.2rem 0.55rem; border-radius: 999px; font-weight: 600; }

    /* ── Section Headers ─────────────────────────── */
    .mgr-section-title {
      font-size: 1.05rem; font-weight: 700; color: var(--mgr-primary);
      display: flex; align-items: center; gap: 0.5rem;
      padding-bottom: 0.75rem; margin-bottom: 1.25rem;
      border-bottom: 2px solid #f0eefc;
    }

    /* ── Widget Cards ────────────────────────────── */
    .mgr-widget {
      background: var(--mgr-card);
      border-radius: 1rem;
      box-shadow: 0 2px 12px rgba(108,92,231,0.07);
      border: 1px solid #f0eefc;
      overflow: hidden;
    }
    .mgr-widget-header {
      padding: 1rem 1.25rem 0.75rem;
      border-bottom: 1px solid #f0eefc;
      font-weight: 600; font-size: 0.85rem; color: var(--mgr-dark);
      display: flex; align-items: center; justify-content: space-between;
    }
    .mgr-widget-body { padding: 1rem 1.25rem; }

    /* ── Recruiter List ──────────────────────────── */
    .recruiter-row {
      display: flex; align-items: center; gap: 0.75rem;
      padding: 0.75rem 0; border-bottom: 1px solid #f5f5f9;
    }
    .recruiter-row:last-child { border-bottom: none; }
    .r-avatar {
      width: 38px; height: 38px; border-radius: 50%;
      background: linear-gradient(135deg, #a29bfe, #6c5ce7);
      color: #fff; display: flex; align-items: center; justify-content: center;
      font-weight: 700; font-size: 0.85rem; flex-shrink: 0;
    }
    .r-name { font-size: 0.85rem; font-weight: 600; color: var(--mgr-dark); }
    .r-role { font-size: 0.7rem; color: var(--mgr-muted); }

    /* ── Workload Bar ────────────────────────────── */
    .workload-bar { height: 6px; border-radius: 999px; background: #eee; overflow: hidden; }
    .workload-fill { height: 100%; border-radius: 999px; transition: width 0.6s ease; }

    /* ── Status Badges ───────────────────────────── */
    .badge-active    { background: #e8faf4; color: #00b894; font-size: 0.7rem; border-radius: 999px; padding: 0.2rem 0.7rem; font-weight: 600; }
    .badge-suspended { background: #ffeaea; color: #e17055; font-size: 0.7rem; border-radius: 999px; padding: 0.2rem 0.7rem; font-weight: 600; }
    .badge-idle      { background: #fff3cd; color: #856404; font-size: 0.7rem; border-radius: 999px; padding: 0.2rem 0.7rem; font-weight: 600; }
    .badge-overloaded{ background: #ffeaea; color: #e17055; font-size: 0.7rem; border-radius: 999px; padding: 0.2rem 0.7rem; font-weight: 600; }

    /* ── Activity Feed ───────────────────────────── */
    .activity-item {
      display: flex; align-items: flex-start; gap: 0.75rem;
      padding: 0.75rem 0; border-bottom: 1px solid #f5f5f9;
      font-size: 0.8rem;
    }
    .activity-item:last-child { border-bottom: none; }
    .activity-icon {
      width: 32px; height: 32px; border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.85rem; flex-shrink: 0;
    }
    .act-application { background: #e8f4fd; color: #0984e3; }
    .act-interview   { background: #fef8e7; color: #fdcb6e; }
    .act-offer       { background: #e8faf4; color: #00b894; }
    .act-job         { background: #f0ecff; color: #6c5ce7; }

    /* ── KPI Target Bars ─────────────────────────── */
    .target-row { margin-bottom: 1rem; }
    .target-label { font-size: 0.78rem; font-weight: 600; color: var(--mgr-dark); margin-bottom: 0.3rem; display: flex; justify-content: space-between; }
    .target-bar-track { height: 8px; border-radius: 999px; background: #eee; overflow: hidden; }
    .target-bar-fill  { height: 100%; border-radius: 999px; transition: width 0.6s ease; }

    /* ── Search Panel ────────────────────────────── */
    #searchResultsPanel {
      position: absolute; top: 100%; left: 0; right: 0;
      background: #fff; border-radius: 0.75rem;
      box-shadow: 0 8px 32px rgba(0,0,0,0.15);
      z-index: 9999; max-height: 400px; overflow-y: auto;
      display: none;
    }
    .search-result-item { padding: 0.6rem 1rem; font-size: 0.82rem; cursor: pointer; border-bottom: 1px solid #f5f5f9; }
    .search-result-item:hover { background: #f7f8fc; }
    .search-result-type { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: var(--mgr-primary); }

    /* ── Notification Badge ──────────────────────── */
    .notif-badge {
      position: absolute; top: -4px; right: -4px;
      background: var(--mgr-danger); color: #fff;
      font-size: 0.6rem; width: 16px; height: 16px;
      border-radius: 50%; display: flex; align-items: center; justify-content: center;
      font-weight: 700;
    }

    /* ── Table Improvements ──────────────────────── */
    .mgr-table th { font-size: 0.75rem; font-weight: 600; color: var(--mgr-muted); text-transform: uppercase; letter-spacing: 0.4px; padding: 0.75rem 0.75rem; border: none; background: #f7f8fc; }
    .mgr-table td { font-size: 0.82rem; padding: 0.75rem; vertical-align: middle; border-bottom: 1px solid #f5f5f9; color: var(--mgr-dark); }
    .mgr-table tbody tr:hover { background: #fafafe; }

    /* ── Leaderboard Medal ───────────────────────── */
    .medal-1 { color: #ffd700; }
    .medal-2 { color: #c0c0c0; }
    .medal-3 { color: #cd7f32; }

    /* ── Responsive ──────────────────────────────── */
    @media(max-width: 768px) {
      .mgr-kpi-card .kpi-value { font-size: 1.4rem; }
    }
  </style>
</head>
<body>

<div class="admin-layout">

  <!-- ══ TOPBAR ════════════════════════════════════════════════════════════ -->
  <div class="admin-topbar">
    <div class="admin-logo">
      <img src="assets/img/logo.png" alt="Rikso Logo" height="40">
    </div>
    <div class="d-flex align-items-center gap-3">
      <!-- Global Search -->
      <div class="position-relative" style="width: 260px;">
        <input type="text" id="globalSearchInput" class="form-control form-control-sm ps-4"
               placeholder="Search recruiters, jobs, candidates..."
               style="border-radius: 999px; border: 1px solid #e0deff; font-size: 0.8rem; background: #f7f8fc;"
               autocomplete="off">
        <i class="bi bi-search position-absolute" style="left:0.75rem; top:50%; transform:translateY(-50%); color:#a29bfe; font-size:0.8rem;"></i>
        <div id="searchResultsPanel"></div>
      </div>



      <!-- Profile Menu -->
      <div class="admin-profile-menu" onclick="switchView('profile', event)">
        <div class="avatar-placeholder rounded-circle bg-light text-secondary d-flex justify-content-center align-items-center" style="width:32px;height:32px;">
          <i class="bi bi-person-fill"></i>
        </div>
        <div class="admin-profile-info">
          <span class="admin-profile-name fw-medium text-dark" id="nav-profile-name" style="font-size:0.85rem;"><?= htmlspecialchars($userName) ?></span>
          <span class="admin-profile-role text-muted" style="font-size:0.75rem;">Recruitment Manager</span>
        </div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1"
         style="font-size:0.8rem;border-radius:50rem;padding:0.4rem 1rem;font-weight:500;">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>

  <!-- ══ SIDEBAR ═══════════════════════════════════════════════════════════ -->
  <div class="admin-sidebar">
    <div class="admin-sidebar-user text-center py-4"
         style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%);">
      <div class="avatar-placeholder rounded-circle bg-light text-secondary mx-auto mb-2 d-flex justify-content-center align-items-center"
           style="width:48px;height:48px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);">
        <i class="bi bi-person-workspace fs-4" style="color:#6c5ce7;"></i>
      </div>
      <h6 class="mb-0 fw-bold text-white" id="sidebar-profile-name"><?= htmlspecialchars($userName) ?></h6>
    </div>

    <div class="admin-nav-label" style="font-size:0.7rem;font-weight:700;color:#a0a0a0;padding:1rem 1.5rem 0.5rem;text-transform:uppercase;letter-spacing:1px;">
      Main Menu
    </div>
    <ul class="admin-nav">
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link active" onclick="switchView('overview')">
          <i class="bi bi-grid-1x2"></i> Dashboard
        </a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('recruiters')">
          <i class="bi bi-person-badge"></i> Recruiter Management
        </a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('candidates')">
          <i class="bi bi-person-workspace"></i> Candidates
        </a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('vendors')">
          <i class="bi bi-shop"></i> Vendors Management
        </a>
      </li>



      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-briefcase"></i> Jobs</a>
        <ul class="admin-subnav">
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-all')">All Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-active')">Active Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-draft')">Draft Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-closed')">Closed Jobs</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-archived')">Archived</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-analytics')">Job Analytics</a></li>
          <li><a href="#" class="admin-subnav-link" onclick="switchView('jobs-reports')">Job Reports</a></li>
        </ul>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link admin-nav-has-sub"><i class="bi bi-file-earmark-text"></i> Applications</a>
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


      <li class="admin-nav-item border-top mt-2 pt-2">
        <a href="#" class="admin-nav-link" onclick="switchView('settings', event)">
          <i class="bi bi-gear-fill"></i> Settings
        </a>
      </li>
    
    </ul>
  </div>

  <!-- ══ MAIN CONTENT ══════════════════════════════════════════════════════ -->
  <div class="admin-main">

    <!-- ─── OVERVIEW / DASHBOARD VIEW ─────────────────────────────────── -->
    <div id="view-overview" class="admin-view active">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
          <i class="bi bi-speedometer2 me-2"></i>Recruitment Manager Dashboard
        </h5>
        <span class="text-muted" style="font-size:0.8rem;" id="dashboardTimestamp">Loading...</span>
      </div>

      <!-- KPI CARDS ROW 1 -->
      <div class="row g-3 mb-3" id="kpiCardsRow1">
        <!-- Cards filled dynamically by JS -->
        <div class="col-12 text-center py-4 text-muted" id="kpiLoading">
          <div class="spinner-border spinner-border-sm text-primary me-2"></div> Loading live data...
        </div>
      </div>

      <!-- KPI CARDS ROW 2 -->
      <div class="row g-3 mb-4" id="kpiCardsRow2"></div>

      <!-- REAL-TIME WIDGETS ROW -->
      <div class="row g-4 mb-4">
        <!-- Today's Interviews -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-camera-video me-2" style="color:#0984e3;"></i>Today's Interviews</span>
              <span id="todayInterviewCount" class="badge rounded-pill text-bg-primary" style="font-size:0.7rem;">-</span>
            </div>
            <div class="mgr-widget-body" id="todayInterviewsList">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Today's Joining -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-person-check me-2" style="color:#00b894;"></i>Today's Joining</span>
              <span id="todayJoiningCount" class="badge rounded-pill text-bg-success" style="font-size:0.7rem;">-</span>
            </div>
            <div class="mgr-widget-body" id="todayJoiningList">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Pending Offers -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-envelope-open me-2" style="color:#e17055;"></i>Pending Offer Approval</span>
              <span id="pendingOfferCount" class="badge rounded-pill text-bg-danger" style="font-size:0.7rem;">-</span>
            </div>
            <div class="mgr-widget-body" id="pendingOffersList">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Pending Feedback -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-chat-square-dots me-2" style="color:#fdcb6e;"></i>Pending Candidate Feedback</span>
              <span id="pendingFeedbackCount" class="badge rounded-pill text-bg-warning" style="font-size:0.7rem;">-</span>
            </div>
            <div class="mgr-widget-body" id="pendingFeedbackList">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Jobs Requiring Attention -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-exclamation-triangle me-2" style="color:#e17055;"></i>SLA Alerts</span>
              <span id="slaAlertCount" class="badge rounded-pill text-bg-danger" style="font-size:0.7rem;">-</span>
            </div>
            <div class="mgr-widget-body" id="slaAlertsList">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-4 col-md-6">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-lightning me-2" style="color:#6c5ce7;"></i>Recent Activity</span>
            </div>
            <div class="mgr-widget-body" id="recentActivityMini">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- MY TEAM REPORT TABLE -->
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="mgr-widget">
            <div class="mgr-widget-header">
              <span><i class="bi bi-people me-2" style="color:var(--mgr-primary);"></i>Team Quick View</span>
              <a href="#" onclick="switchView('recruiters')" style="font-size:0.75rem;color:var(--mgr-primary);">Manage Recruiters</a>
            </div>
            <div class="mgr-widget-body p-0">
              <div class="table-responsive">
                <table class="table mgr-table mb-0" id="teamQuickTable">
                  <thead>
                    <tr>
                      <th>Recruiter</th>
                      <th>Active Jobs</th>
                      <th>Applications</th>
                      <th>Placements</th>
                      <th>Status</th>
                      <th>Workload</th>
                    </tr>
                  </thead>
                  <tbody id="teamQuickBody">
                    <tr><td colspan="6" class="text-center py-3 text-muted">Loading...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="mgr-widget h-100">
            <div class="mgr-widget-header">
              <span><i class="bi bi-bullseye me-2" style="color:var(--mgr-primary);"></i>Monthly KPI Progress</span>
            </div>
            <div class="mgr-widget-body" id="kpiProgressMini">
              <div class="text-muted text-center py-3" style="font-size:0.82rem;">Loading...</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ─── RECRUITER MANAGEMENT VIEW ─────────────────────────────────── -->
    <div id="view-recruiters" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
          <i class="bi bi-person-badge me-2"></i>Recruiter Management
        </h5>
        <div class="d-flex gap-2 align-items-center">
          <input type="text" id="recruiterSearch" class="form-control form-control-sm"
                 placeholder="Search recruiters..." style="width:220px; border-radius:999px; font-size:0.8rem;"
                 oninput="loadRecruiters()">
          <button class="btn btn-sm text-white" style="background:var(--mgr-success);border-radius:999px;padding:0.35rem 1rem;font-size:0.8rem;" onclick="openAddRecruiterModal()">
            <i class="bi bi-person-plus-fill me-1"></i>Add Recruiter
          </button>
          <button class="btn btn-sm text-white" style="background:var(--mgr-primary);border-radius:999px;padding:0.35rem 1rem;font-size:0.8rem;" onclick="loadRecruiters()">
            <i class="bi bi-arrow-clockwise me-1"></i>Refresh
          </button>
        </div>
      </div>

      <!-- Recruiter Summary Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="mgr-kpi-card kpi-blue text-center py-3">
            <div class="kpi-value text-center" id="rm-total">-</div>
            <div class="kpi-label text-center mt-1">Total Recruiters</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="mgr-kpi-card kpi-green text-center py-3">
            <div class="kpi-value text-center" id="rm-active">-</div>
            <div class="kpi-label text-center mt-1">Active</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="mgr-kpi-card kpi-yellow text-center py-3">
            <div class="kpi-value text-center" id="rm-idle">-</div>
            <div class="kpi-label text-center mt-1">Idle</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="mgr-kpi-card kpi-red text-center py-3">
            <div class="kpi-value text-center" id="rm-overloaded">-</div>
            <div class="kpi-label text-center mt-1">Overloaded</div>
          </div>
        </div>
      </div>

      <!-- Recruiter Table -->
      <div class="mgr-widget">
        <div class="mgr-widget-header">
          <span><i class="bi bi-table me-2"></i>All Recruiters</span>
          <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" style="font-size:0.75rem;" onclick="exportRecruitersCSV()">
              <i class="bi bi-download me-1"></i>Export CSV
            </button>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table mgr-table mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Recruiter</th>
                <th>Active Jobs</th>
                <th>Applications</th>
                <th>Placements</th>
                <th>Success Rate</th>
                <th>Workload</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="recruiterTableBody">
              <tr><td colspan="10" class="text-center py-4 text-muted">Loading recruiters...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ─── JOBS MODULE (shared, full-featured) ──────────────────────── -->
    <!-- Global session variables for included modules -->
    <script>
      var currentSessionUserId = <?php echo (int)($_SESSION['user_id'] ?? 0); ?>;
      var currentSessionRole = "<?php echo htmlspecialchars($_SESSION['role'] ?? 'employer'); ?>";
    </script>
    <?php include_once __DIR__ . '/includes/jobs_module.php'; ?>

    <!-- ─── APPLICATIONS MODULE (shared, full-featured) ──────────────── -->
    <?php include_once __DIR__ . '/includes/applications_module.php'; ?>

    <!-- CANDIDATES VIEW -->
    <div id="view-candidates" class="admin-view">
      <?php 
        $role = 'employer';
        $userId = $_SESSION['user_id'] ?? null;
        // Find company_id
        $stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $compId = $stmt->fetchColumn() ?: 0;

        $canCreate    = 1;
        $canEdit      = 1;
        $canDelete    = 1;
        $canExport    = 1;
        $canAssign    = 1;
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

    <!-- VENDORS VIEW -->
    <div id="view-vendors" class="admin-view">
      <?php 
        $userId = $_SESSION['user_id'] ?? null;
        $stmt = $conn->prepare("SELECT id FROM companies WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $compId = $stmt->fetchColumn() ?: 0;
      ?>
      <script>
        window.VEND_CONFIG = {
          role: "employer",
          companyId: <?= (int)$compId ?>,
          canDelete: 0,
          canManagePermissions: 0
        };
      </script>
      <?php include 'includes/vendors_module.php'; ?>
    </div>

    <!-- PROFILE VIEW -->
    <div id="view-profile" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
          <i class="bi bi-person-fill-gear me-2"></i>My Profile Settings
        </h5>
      </div>

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <form id="profileUpdateForm" autocomplete="off">
                <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-person me-2"></i>Personal Information</h6>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Full Name</label>
                    <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($userName) ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Email Address</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($userEmail) ?>" required>
                  </div>
                  <div class="col-md-12">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">New Password (leave blank to keep current)</label>
                    <input type="password" class="form-control" name="password" placeholder="••••••••">
                  </div>
                </div>

                <hr class="my-4" style="border-color:var(--admin-border);">

                <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-building me-2"></i>Company Details</h6>
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Company Name</label>
                    <input type="text" class="form-control" name="company_name" value="<?= htmlspecialchars($companyName) ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Company Website</label>
                    <input type="url" class="form-control" name="website" value="<?= htmlspecialchars($companyWebsite) ?>" placeholder="https://example.com">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Company Size</label>
                    <select class="form-select" name="company_size">
                      <option value="">Select Size</option>
                      <option value="1-10 employees" <?= $companySize == '1-10 employees' ? 'selected' : '' ?>>1-10 employees</option>
                      <option value="11-50 employees" <?= $companySize == '11-50 employees' ? 'selected' : '' ?>>11-50 employees</option>
                      <option value="51-200 employees" <?= $companySize == '51-200 employees' ? 'selected' : '' ?>>51-200 employees</option>
                      <option value="201-500 employees" <?= $companySize == '201-500 employees' ? 'selected' : '' ?>>201-500 employees</option>
                      <option value="500+ employees" <?= $companySize == '500+ employees' ? 'selected' : '' ?>>500+ employees</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Industry</label>
                    <input type="text" class="form-control" name="industry" value="<?= htmlspecialchars($companyIndustry) ?>" placeholder="e.g. Technology, Finance, Health">
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-save me-1"></i> Save Profile
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card border-0 shadow-sm text-center p-4" style="border-radius:1rem; background: linear-gradient(135deg, #ffffff 0%, #f1efff 100%);">
            <div class="card-body">
              <div class="avatar-placeholder rounded-circle bg-light text-secondary mx-auto mb-3 d-flex justify-content-center align-items-center"
                   style="width:80px;height:80px;box-shadow:0 8px 16px -2px rgba(108, 92, 231, 0.2);">
                <i class="bi bi-person-workspace fs-1" style="color:var(--mgr-primary);"></i>
              </div>
              <h5 class="fw-bold mb-1 text-dark" id="preview-full-name"><?= htmlspecialchars($userName) ?></h5>
              <p class="text-muted small mb-3" id="preview-email"><?= htmlspecialchars($userEmail) ?></p>
              <span class="badge text-white px-3 py-2 mb-4" style="background-color:var(--mgr-primary); border-radius:50rem; font-size:0.75rem;">
                Recruitment Manager
              </span>
              
              <div class="border-top pt-3 text-start">
                <div class="d-flex justify-content-between mb-2">
                  <span class="text-muted small">Company</span>
                  <span class="fw-medium text-dark small" id="preview-company-name"><?= htmlspecialchars($companyName ?: 'Not Set') ?></span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted small">Website</span>
                  <span class="fw-medium text-dark small" id="preview-website"><?= htmlspecialchars($companyWebsite ?: 'Not Set') ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SETTINGS VIEW -->
    <div id="view-settings" class="admin-view">
      <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
        <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
          <i class="bi bi-gear-fill me-2"></i>Personal & Security Settings
        </h5>
      </div>

      <div class="row g-4">
        <!-- Settings Sub-Navigation Sidebar -->
        <div class="col-md-3">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-3">
              <div class="nav flex-column nav-pills" id="settings-pills-tab" role="tablist">
                <button class="nav-link active text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-notifications-tab" data-bs-toggle="pill" data-bs-target="#settings-notifications" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-bell-fill"></i> Notifications
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-preferences-tab" data-bs-toggle="pill" data-bs-target="#settings-preferences" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-sliders"></i> Preferences
                </button>
                <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-security-tab" data-bs-toggle="pill" data-bs-target="#settings-security" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;" onclick="loadLoginHistory()">
                  <i class="bi bi-shield-lock-fill"></i> Security
                </button>
                <button class="nav-link text-start py-2 px-3 d-flex align-items-center gap-2" id="settings-support-tab" data-bs-toggle="pill" data-bs-target="#settings-support" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
                  <i class="bi bi-question-circle-fill"></i> Help & Support
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Settings Content Panes -->
        <div class="col-md-9">
          <div class="tab-content" id="settings-pills-tabContent">
            
            <!-- 1. NOTIFICATIONS TAB -->
            <div class="tab-pane fade show active" id="settings-notifications" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-bell-fill me-2"></i>Notification Preferences</h6>
                  <p class="text-muted small mb-4">Choose how and when you want to receive notifications from Rikso.</p>
                  
                  <form id="settingsNotificationsForm">
                    <div class="mb-4">
                      <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Notification Channels</h6>
                      <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="notif_email" value="1" id="notifEmailSwitch" <?= ($settings['notif_email'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-dark" for="notifEmailSwitch" style="font-size:0.85rem;">Enable Email Notifications</label>
                        <div class="text-muted small">Receive automated alerts directly to your inbox.</div>
                      </div>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="notif_inapp" value="1" id="notifInAppSwitch" <?= ($settings['notif_inapp'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-medium text-dark" for="notifInAppSwitch" style="font-size:0.85rem;">Enable In-App Notifications</label>
                        <div class="text-muted small">See notification alerts directly inside the portal topbar/bell.</div>
                      </div>
                    </div>

                    <hr class="my-4" style="border-color:var(--admin-border);">

                    <div class="mb-4">
                      <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Event Triggers</h6>
                      <div class="row g-3">
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_interview" value="1" id="triggerInterview" <?= ($settings['notif_interview'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerInterview" style="font-size:0.85rem; font-weight:500;">Interview Confirmations</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_cand_assign" value="1" id="triggerAssign" <?= ($settings['notif_cand_assign'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerAssign" style="font-size:0.85rem; font-weight:500;">Candidate Assignments</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_job_deadline" value="1" id="triggerDeadline" <?= ($settings['notif_job_deadline'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerDeadline" style="font-size:0.85rem; font-weight:500;">Job Deadlines</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_offer" value="1" id="triggerOffer" <?= ($settings['notif_offer'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerOffer" style="font-size:0.85rem; font-weight:500;">Offer Releases & Updates</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_daily_summary" value="1" id="triggerDaily" <?= ($settings['notif_daily_summary'] ?? '0') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerDaily" style="font-size:0.85rem; font-weight:500;">Daily Activity Summary</label>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="notif_weekly_summary" value="1" id="triggerWeekly" <?= ($settings['notif_weekly_summary'] ?? '1') == '1' ? 'checked' : '' ?>>
                            <label class="form-check-label text-dark" for="triggerWeekly" style="font-size:0.85rem; font-weight:500;">Weekly Analytics Summary</label>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Notifications
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 2. PREFERENCES TAB -->
            <div class="tab-pane fade" id="settings-preferences" role="tabpanel">
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-sliders me-2"></i>Personal Preferences</h6>
                  <p class="text-muted small mb-4">Personalize your Rikso Manager Dashboard view parameters.</p>
                  
                  <form id="settingsPreferencesForm">
                    <div class="row g-3 mb-4">
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Landing Page</label>
                        <select class="form-select" name="pref_landing">
                          <option value="overview" <?= ($settings['pref_landing'] ?? 'overview') == 'overview' ? 'selected' : '' ?>>Dashboard Overview</option>
                          <option value="recruiters" <?= ($settings['pref_landing'] ?? '') == 'recruiters' ? 'selected' : '' ?>>Recruiter Management</option>
                          <option value="candidates" <?= ($settings['pref_landing'] ?? '') == 'candidates' ? 'selected' : '' ?>>Candidates Directory</option>
                          <option value="vendors" <?= ($settings['pref_landing'] ?? '') == 'vendors' ? 'selected' : '' ?>>Vendors Directory</option>
                          <option value="jobs-all" <?= ($settings['pref_landing'] ?? '') == 'jobs-all' ? 'selected' : '' ?>>All Jobs list</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Jobs Filter View</label>
                        <select class="form-select" name="pref_jobs_view">
                          <option value="all" <?= ($settings['pref_jobs_view'] ?? 'all') == 'all' ? 'selected' : '' ?>>All Jobs</option>
                          <option value="Active" <?= ($settings['pref_jobs_view'] ?? '') == 'Active' ? 'selected' : '' ?>>Active Jobs Only</option>
                          <option value="Draft" <?= ($settings['pref_jobs_view'] ?? '') == 'Draft' ? 'selected' : '' ?>>Draft Jobs Only</option>
                          <option value="Closed" <?= ($settings['pref_jobs_view'] ?? '') == 'Closed' ? 'selected' : '' ?>>Closed Jobs Only</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Applications View</label>
                        <select class="form-select" name="pref_apps_view">
                          <option value="all" <?= ($settings['pref_apps_view'] ?? 'all') == 'all' ? 'selected' : '' ?>>All Applications</option>
                          <option value="pipeline" <?= ($settings['pref_apps_view'] ?? '') == 'pipeline' ? 'selected' : '' ?>>ATS Pipeline View</option>
                          <option value="interviews" <?= ($settings['pref_apps_view'] ?? '') == 'interviews' ? 'selected' : '' ?>>Interviews list</option>
                          <option value="offers" <?= ($settings['pref_apps_view'] ?? '') == 'offers' ? 'selected' : '' ?>>Offers Released</option>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Color Theme Mode</label>
                        <select class="form-select" name="pref_theme" id="settingsThemeSelector">
                          <option value="light" <?= ($settings['pref_theme'] ?? 'light') == 'light' ? 'selected' : '' ?>>Light Theme</option>
                          <option value="dark" <?= ($settings['pref_theme'] ?? '') == 'dark' ? 'selected' : '' ?>>Dark Theme</option>
                          <option value="system" <?= ($settings['pref_theme'] ?? '') == 'system' ? 'selected' : '' ?>>Follow System Preference</option>
                        </select>
                      </div>
                      
                      <div class="col-md-6">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Preferred Language</label>
                        <select class="form-select" name="pref_lang">
                          <option value="en" <?= ($settings['pref_lang'] ?? 'en') == 'en' ? 'selected' : '' ?>>English (United States)</option>
                          <option value="es" <?= ($settings['pref_lang'] ?? '') == 'es' ? 'selected' : '' ?>>Español (Spanish)</option>
                          <option value="fr" <?= ($settings['pref_lang'] ?? '') == 'fr' ? 'selected' : '' ?>>Français (French)</option>
                          <option value="de" <?= ($settings['pref_lang'] ?? '') == 'de' ? 'selected' : '' ?>>Deutsch (German)</option>
                        </select>
                      </div>

                      <div class="col-md-3">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Date Format</label>
                        <select class="form-select" name="pref_date_format">
                          <option value="YYYY-MM-DD" <?= ($settings['pref_date_format'] ?? 'YYYY-MM-DD') == 'YYYY-MM-DD' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                          <option value="DD/MM/YYYY" <?= ($settings['pref_date_format'] ?? '') == 'DD/MM/YYYY' ? 'selected' : '' ?>>DD/MM/YYYY</option>
                          <option value="MM/DD/YYYY" <?= ($settings['pref_date_format'] ?? '') == 'MM/DD/YYYY' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                        </select>
                      </div>
                      
                      <div class="col-md-3">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Time Format</label>
                        <select class="form-select" name="pref_time_format">
                          <option value="12h" <?= ($settings['pref_time_format'] ?? '12h') == '12h' ? 'selected' : '' ?>>12-hour (AM/PM)</option>
                          <option value="24h" <?= ($settings['pref_time_format'] ?? '') == '24h' ? 'selected' : '' ?>>24-hour</option>
                        </select>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-save me-1"></i> Save Preferences
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <!-- 3. SECURITY TAB -->
            <div class="tab-pane fade" id="settings-security" role="tabpanel">
              <!-- Change Password Card -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-shield-lock-fill me-2"></i>Security & Credentials</h6>
                  <p class="text-muted small mb-4">Ensure your credentials are up to date and secure.</p>
                  
                  <form id="settingsChangePasswordForm">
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
                        <input class="form-check-input" type="checkbox" name="pref_2fa" value="1" id="twoFaSwitch" <?= ($settings['pref_2fa'] ?? '0') == '1' ? 'checked' : '' ?> onchange="toggle2FAPreference(this.checked)">
                        <label class="form-check-label fw-semibold text-dark m-0" for="twoFaSwitch" style="font-size:0.85rem;">Two-Factor Authentication (2FA)</label>
                      </div>
                      <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-key-fill me-1"></i> Update Password
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Active Session Details -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-laptop me-2"></i>Active Device Session</h6>
                  <div class="d-flex align-items-center gap-3 p-3 bg-light" style="border-radius:0.75rem;">
                    <i class="bi bi-pc-display-horizontal fs-3 text-secondary"></i>
                    <div>
                      <div class="fw-bold text-dark" style="font-size:0.85rem;">Current Device Session</div>
                      <div class="text-muted small">IP Address: <span id="currentSessionIp"><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></span> (This Device)</div>
                      <div class="text-muted small">Browser: <span style="font-size: 0.75rem;"><?= htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Agent', 0, 100)) ?>...</span></div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Login History Logs -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-clock-history me-2"></i>Recent Login History</h6>
                  <div class="table-responsive">
                    <table class="table table-sm mgr-table mb-0">
                      <thead>
                        <tr>
                          <th>Login Time</th>
                          <th>IP Address</th>
                          <th>Status</th>
                          <th>Device / Agent</th>
                        </tr>
                      </thead>
                      <tbody id="loginHistoryTableBody">
                        <tr>
                          <td colspan="4" class="text-center py-3 text-muted">Loading login history...</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <!-- 4. HELP & SUPPORT TAB -->
            <div class="tab-pane fade" id="settings-support" role="tabpanel">
              <!-- FAQs & User Guide Accordions -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-question-circle-fill me-2"></i>Help & User Guide</h6>
                  <p class="text-muted small mb-4">Learn about managing job postings and recruiting with Rikso.</p>
                  
                  <div class="accordion accordion-flush" id="supportFaqAccordion">
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-1">
                          How do I assign candidates to specific recruiters?
                        </button>
                      </h2>
                      <div id="faq-1" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Navigate to the **Recruiter Management** panel, select a recruiter profile, click on **Assign Work**, and choose the target Job or Candidate record to route to their recruitment queue.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-2">
                          Where can I customize my hiring pipeline workflows?
                        </button>
                      </h2>
                      <div id="faq-2" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                           Workflow transitions are automatically configured in the Job Creation Wizard during step 3. You can customize active stages, interviewer mappings, and threshold limits.
                        </div>
                      </div>
                    </div>
                    <div class="accordion-item bg-transparent">
                      <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-3">
                          How does dynamic Dark Theme sync?
                        </button>
                      </h2>
                      <div id="faq-3" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                        <div class="accordion-body px-0 text-muted small">
                          Rikso's Theme Engine saves your visual preferences into the database and applies them globally upon user login. Color overrides conform to high-contrast accessibility standards.
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Submit Tickets Form -->
              <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-envelope-plus me-2"></i>Contact Support / Report Bug</h6>
                  
                  <form id="settingsSupportTicketForm">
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
                        <input type="text" class="form-control" name="subject" placeholder="e.g. Page layout bug in Chrome" required>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label" style="font-size:0.85rem;font-weight:500;">Describe your request in detail</label>
                        <textarea class="form-control" name="message" rows="4" placeholder="Detail the issue, steps to reproduce, or support queries here..." required></textarea>
                      </div>
                    </div>

                    <div class="d-flex justify-content-end">
                      <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                        <i class="bi bi-send me-1"></i> Submit Ticket
                      </button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- Release Notes Card -->
              <div class="card border-0 shadow-sm" style="border-radius:1rem;">
                <div class="card-body p-4">
                  <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle me-2"></i>What's New in Rikso (v2.1)</h6>
                  <ul class="text-muted small ps-3">
                    <li class="mb-2"><strong>Settings Section Restructure</strong>: Introducing granular notifications preferences and dashboard view customizations.</li>
                    <li class="mb-2"><strong>Security Auditing</strong>: Active login histories are logged and displayed securely.</li>
                    <li class="mb-2"><strong>Database Theme Engine</strong>: Dark mode options are saved persistently into the platform db.</li>
                  </ul>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>


  </div><!-- /admin-main -->
</div><!-- /admin-layout -->

<!-- ── MODALS ─────────────────────────────────────────────────────────────── -->

<!-- Recruiter Action Modal -->
<div class="modal fade" id="recruiterActionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius:1rem;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="actionModalTitle">Recruiter Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="actionModalBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sm text-white" id="actionModalConfirm" style="background:var(--mgr-primary);border-radius:0.5rem;">Confirm</button>
      </div>
    </div>
  </div>
</div>

<!-- Transfer Job Modal -->
<div class="modal fade" id="transferJobModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius:1rem;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Transfer Job</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="transferFromId">
        <input type="hidden" id="transferJobId">
        <div class="mb-3">
          <label class="form-label" style="font-size:0.82rem;font-weight:600;">Select Job to Transfer</label>
          <select id="transferJobSelect" class="form-select form-select-sm" style="font-size:0.82rem;"></select>
        </div>
        <div class="mb-3">
          <label class="form-label" style="font-size:0.82rem;font-weight:600;">Transfer to Recruiter</label>
          <select id="transferToSelect" class="form-select form-select-sm" style="font-size:0.82rem;"></select>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-sm text-white" style="background:var(--mgr-primary);" onclick="doTransferJob()">Transfer</button>
      </div>
    </div>
  </div>
</div>

<!-- ─── ADD RECRUITER MODAL ──────────────────────────────────────────────── -->
<div class="modal fade" id="addRecruiterModal" tabindex="-1" aria-labelledby="addRecruiterModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:1.25rem;overflow:hidden;">

      <!-- Header -->
      <div class="modal-header border-0 text-white py-3 px-4" style="background:linear-gradient(135deg,var(--mgr-primary),var(--mgr-secondary));">
        <div class="d-flex align-items-center gap-3">
          <div style="width:42px;height:42px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;">
            <i class="bi bi-person-plus-fill" style="font-size:1.2rem;"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="addRecruiterModalLabel">Add New Recruiter</h5>
            <small style="opacity:0.8;">Create a recruiter account and add them to your team</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
      </div>

      <!-- Body -->
      <div class="modal-body p-4" style="background:#f8f9fc;">
        <form id="addRecruiterForm" novalidate>

          <!-- Row 1: Name + Email -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Full Name <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-person text-muted"></i></span>
                <input type="text" id="ar-name" class="form-control border-0 shadow-sm" placeholder="e.g. Riya Sharma" required style="font-size:0.88rem;">
              </div>
              <div class="invalid-feedback" id="ar-name-err"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Email Address <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" id="ar-email" class="form-control border-0 shadow-sm" placeholder="recruiter@company.com" required style="font-size:0.88rem;">
              </div>
              <div class="invalid-feedback" id="ar-email-err"></div>
            </div>
          </div>

          <!-- Row 2: Mobile + Designation -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Mobile Number</label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-phone text-muted"></i></span>
                <input type="tel" id="ar-mobile" class="form-control border-0 shadow-sm" placeholder="+91 98765 43210" style="font-size:0.88rem;">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Designation / Role</label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-briefcase text-muted"></i></span>
                <input type="text" id="ar-designation" class="form-control border-0 shadow-sm" value="Recruiter" placeholder="e.g. Senior Recruiter" style="font-size:0.88rem;">
              </div>
            </div>
          </div>

          <!-- Row 3: Department + Experience -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Department</label>
              <select id="ar-department" class="form-select border-0 shadow-sm" style="font-size:0.88rem;">
                <option value="">Select Department</option>
                <option>Human Resources</option>
                <option>Talent Acquisition</option>
                <option>Engineering Recruitment</option>
                <option>Sales Recruitment</option>
                <option>Executive Search</option>
                <option>Campus Hiring</option>
                <option>Operations</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Years of Experience</label>
              <select id="ar-experience" class="form-select border-0 shadow-sm" style="font-size:0.88rem;">
                <option value="">Select Experience</option>
                <option value="0">Fresher (0 years)</option>
                <option value="1">1 year</option>
                <option value="2">2 years</option>
                <option value="3">3 years</option>
                <option value="4">4 years</option>
                <option value="5">5 years</option>
                <option value="7">6-7 years</option>
                <option value="10">8-10 years</option>
                <option value="15">10+ years</option>
              </select>
            </div>
          </div>

          <!-- Row 4: Password + Confirm -->
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" id="ar-password" class="form-control border-0 shadow-sm" placeholder="Min. 6 characters" required style="font-size:0.88rem;">
                <button class="btn border-0 shadow-sm" type="button" style="background:#fff;" onclick="togglePwVisibility('ar-password','ar-pw-eye')">
                  <i class="bi bi-eye" id="ar-pw-eye"></i>
                </button>
              </div>
              <div class="invalid-feedback" id="ar-pw-err"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-lock-fill text-muted"></i></span>
                <input type="password" id="ar-confirm" class="form-control border-0 shadow-sm" placeholder="Re-enter password" required style="font-size:0.88rem;">
                <button class="btn border-0 shadow-sm" type="button" style="background:#fff;" onclick="togglePwVisibility('ar-confirm','ar-cpw-eye')">
                  <i class="bi bi-eye" id="ar-cpw-eye"></i>
                </button>
              </div>
              <div class="invalid-feedback" id="ar-cpw-err"></div>
            </div>
          </div>

          <!-- Row 5: Skills/Notes -->
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Key Skills / Notes <small class="text-muted fw-normal">(optional)</small></label>
            <textarea id="ar-notes" class="form-control border-0 shadow-sm" rows="2" placeholder="e.g. Python, Java, IT Hiring, Bulk Recruitment..." style="font-size:0.88rem;resize:none;"></textarea>
          </div>

          <!-- Password strength indicator -->
          <div id="ar-pw-strength" class="mb-2" style="display:none;">
            <div style="font-size:0.72rem;color:#888;margin-bottom:3px;">Password strength</div>
            <div style="height:4px;border-radius:999px;background:#e0e0e0;overflow:hidden;">
              <div id="ar-pw-strength-bar" style="height:100%;width:0%;transition:width 0.3s,background 0.3s;"></div>
            </div>
            <div id="ar-pw-strength-label" style="font-size:0.7rem;margin-top:3px;"></div>
          </div>

          <!-- Error alert -->
          <div id="ar-error-alert" class="alert alert-danger d-none align-items-center gap-2 py-2" style="font-size:0.83rem;border-radius:0.75rem;">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span id="ar-error-msg"></span>
          </div>

        </form>
      </div>

      <!-- Footer -->
      <div class="modal-footer border-0 px-4 pb-4 pt-2" style="background:#f8f9fc;">
        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal" style="border-radius:999px;font-size:0.85rem;">Cancel</button>
        <button type="button" class="btn text-white px-4" id="ar-submit-btn" onclick="submitAddRecruiter()" style="background:linear-gradient(135deg,var(--mgr-primary),var(--mgr-secondary));border-radius:999px;font-size:0.85rem;">
          <span id="ar-btn-text"><i class="bi bi-person-plus-fill me-1"></i>Create Recruiter</span>
          <span id="ar-btn-spinner" class="spinner-border spinner-border-sm ms-1" style="display:none;"></span>
        </button>
      </div>

    </div>
  </div>
</div>

<!-- Toast Container -->
<div id="managerToastContainer" style="position:fixed;top:1rem;right:1rem;z-index:99999;display:flex;flex-direction:column;gap:0.5rem;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Theme Engine Initialization
function applyThemePreference(theme) {
  if (theme === 'dark') {
    document.body.classList.add('dark-mode');
  } else if (theme === 'system') {
    const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (isDark) {
      document.body.classList.add('dark-mode');
    } else {
      document.body.classList.remove('dark-mode');
    }
  } else {
    document.body.classList.remove('dark-mode');
  }
}

// Set initial theme
applyThemePreference("<?= htmlspecialchars($settings['pref_theme'] ?? 'light') ?>");

// Match Media Listener for system theme change
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
  const currentSelect = document.getElementById('settingsThemeSelector')?.value || "<?= htmlspecialchars($settings['pref_theme'] ?? 'light') ?>";
  if (currentSelect === 'system') {
    applyThemePreference('system');
  }
});

/* ============================================================
   RIKSO MANAGER DASHBOARD — JavaScript Engine v2.0
   ============================================================ */

let kpiData = {};
let recruiterData = [];
let leaderboardData = [];
let placementChart = null;
let appsChart = null;

// ── View Switcher ─────────────────────────────────────────────────────────────
function switchView(view, event) {
  document.querySelectorAll('.admin-view').forEach(v => v.classList.remove('active'));
  const el = document.getElementById('view-' + view);
  if (el) el.classList.add('active');

  document.querySelectorAll('.admin-nav-link, .admin-subnav-link').forEach(l => l.classList.remove('active'));
  if (event && event.currentTarget) event.currentTarget.classList.add('active');

  // Lazy-load content
  switch(view) {
    case 'overview':     loadDashboard(); break;
    case 'recruiters':   loadRecruiters(); break;
    case 'candidates':   if (typeof fetchAndRenderCandidates === 'function') { fetchAndRenderCandidates(); fetchAnalytics(); } break;
    case 'vendors':      if (typeof vmsInit === 'function') vmsInit(); break;

    // Jobs sub-views — delegate to jobs_module.php
    case 'jobs-all':      if (typeof loadJobsTable === 'function') loadJobsTable('all');      break;
    case 'jobs-active':   if (typeof loadJobsTable === 'function') loadJobsTable('Active');   break;
    case 'jobs-draft':    if (typeof loadJobsTable === 'function') loadJobsTable('Draft');    break;
    case 'jobs-closed':   if (typeof loadJobsTable === 'function') loadJobsTable('Closed');   break;
    case 'jobs-archived': if (typeof loadJobsTable === 'function') loadJobsTable('Archived'); break;
    case 'jobs-analytics': if (typeof initAnalyticsCharts === 'function') initAnalyticsCharts(); break;
    case 'jobs-reports':  break;

    // Applications sub-views — delegate to applications_module.php
    case 'apps-all':        if (typeof loadAppsTable === 'function') loadAppsTable(); break;
    case 'apps-pipeline':   if (typeof loadAppsTable === 'function') loadAppsTable(); break;
    case 'apps-interviews': if (typeof loadAppsTable === 'function') loadAppsTable(); break;
    case 'apps-offers':     if (typeof loadAppsTable === 'function') loadAppsTable(); break;
    case 'apps-placements': if (typeof loadAppsTable === 'function') loadAppsTable(); break;
    case 'apps-analytics':  if (typeof initAppsCharts === 'function') initAppsCharts(); break;
    case 'apps-reports':    break;
  }
}

// ── Sidebar Toggle ────────────────────────────────────────────────────────────
document.querySelectorAll('.admin-nav-has-sub').forEach(link => {
  link.addEventListener('click', function(e) {
    e.preventDefault(); e.stopPropagation();
    this.closest('.admin-nav-item')?.classList.toggle('open');
  });
});

// ── Toast ─────────────────────────────────────────────────────────────────────
function showToast(msg, type='success') {
  const colors = {success:'#00b894',error:'#d63031',info:'#0984e3',warning:'#fdcb6e'};
  const icons  = {success:'bi-check-circle-fill',error:'bi-x-circle-fill',info:'bi-info-circle-fill',warning:'bi-exclamation-triangle-fill'};
  const c = document.getElementById('managerToastContainer');
  const t = document.createElement('div');
  t.style.cssText = `background:#fff;border-left:4px solid ${colors[type]||colors.info};border-radius:0.5rem;padding:0.75rem 1rem;box-shadow:0 4px 20px rgba(0,0,0,0.15);display:flex;align-items:center;gap:0.75rem;min-width:280px;font-size:0.85rem;opacity:0;transition:opacity 0.3s;`;
  t.innerHTML = `<i class="bi ${icons[type]||icons.info}" style="color:${colors[type]||colors.info};font-size:1.1rem;"></i><span>${msg}</span>`;
  c.appendChild(t);
  setTimeout(()=>t.style.opacity='1',10);
  setTimeout(()=>{ t.style.opacity='0'; setTimeout(()=>t.remove(),300); },3500);
}

function escapeHtml(s) {
  if (!s) return '';
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}

function timeAgo(dateStr) {
  if (!dateStr) return 'Never';
  const d = new Date(dateStr), now = new Date();
  const diff = Math.floor((now - d) / 1000);
  if (diff < 60) return diff + 's ago';
  if (diff < 3600) return Math.floor(diff/60) + 'm ago';
  if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
  return Math.floor(diff/86400) + 'd ago';
}

// ── Load Dashboard KPIs ───────────────────────────────────────────────────────
async function loadDashboard() {
  try {
    const res = await fetch('api/manager/dashboard.php');
    const json = await res.json();
    if (!json.success) throw new Error(json.message);
    kpiData = json.data;
    renderKpiCards(kpiData);
    renderRealTimeWidgets(kpiData);
    loadRecruitersQuickView();
    loadKpiProgressMini();
    document.getElementById('dashboardTimestamp').textContent = 'Last updated: ' + new Date().toLocaleTimeString();
  } catch(e) {
    const loader = document.getElementById('kpiLoading');
    if (loader) loader.innerHTML = `<span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i>${e.message}</span>`;
  }
}

function renderKpiCards(d) {
  const loader = document.getElementById('kpiLoading');
  if (loader) loader.style.display = 'none';

  const row1Cards = [
    { label:'Active Recruiters',  value:d.active_recruiters,    icon:'bi-people-fill',    color:'blue',   sub:`${d.total_recruiters} total` },
    { label:'Active Jobs',        value:d.active_jobs,          icon:'bi-briefcase-fill', color:'teal',   sub:`${d.draft_jobs} drafts` },
    { label:'Applications Rcvd',  value:d.total_applications,   icon:'bi-file-earmark',   color:'navy',   sub:`${d.applications_today} today` },
    { label:'Interviews Today',   value:d.interviews_today,     icon:'bi-camera-video',   color:'blue',   sub:`${d.interviews_scheduled} scheduled` },
    { label:'Offers Pending',     value:d.offers_pending,       icon:'bi-envelope-open',  color:'yellow', sub:'Awaiting response' },
    { label:'Placements / Month', value:d.placements_month,     icon:'bi-person-check-fill',color:'green', sub:`${d.total_placements} total` },
  ];

  const row2Cards = [
    { label:'Team Success Rate',  value:d.team_success_rate+'%', icon:'bi-graph-up-arrow', color:'green', sub:'Placement / application' },
    { label:'Avg Time to Hire',   value:d.avg_time_to_hire+'d',  icon:'bi-stopwatch',      color:'teal',  sub:'Calendar days' },
    { label:'Recruiter Productivity', value:d.recruiter_productivity, icon:'bi-lightning-fill', color:'blue', sub:'Apps per recruiter' },
    { label:'Recruiter Utilization',  value:d.recruiter_utilization+'%', icon:'bi-bar-chart-fill', color:'navy', sub:'With active jobs' },
    { label:'Pending Feedback',   value:d.pending_feedback,      icon:'bi-chat-dots',      color:'yellow','sub':'Completed interviews' },
    { label:'SLA Alerts',         value:d.sla_alerts,            icon:'bi-exclamation-triangle-fill', color:'red', sub:'Jobs >30 days open' },
  ];

  document.getElementById('kpiCardsRow1').innerHTML = row1Cards.map(renderKpiCard).join('');
  document.getElementById('kpiCardsRow2').innerHTML = row2Cards.map(renderKpiCard).join('');
}

function renderKpiCard({label, value, icon, color, sub}) {
  return `
    <div class="col-lg-2 col-md-4 col-sm-6">
      <div class="mgr-kpi-card kpi-${color}">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div class="kpi-icon" style="background:rgba(108,92,231,0.1);color:var(--mgr-primary);">
            <i class="bi ${icon}"></i>
          </div>
        </div>
        <div class="kpi-value">${value ?? '-'}</div>
        <div class="kpi-label mt-1">${label}</div>
        <div class="kpi-sub">${sub}</div>
      </div>
    </div>`;
}

// ── Real-time Widgets ─────────────────────────────────────────────────────────
async function renderRealTimeWidgets(d) {
  // Update badge counts
  document.getElementById('todayInterviewCount').textContent = d.interviews_today;
  document.getElementById('todayJoiningCount').textContent   = d.joining_today;
  document.getElementById('pendingOfferCount').textContent   = d.offers_pending;
  document.getElementById('pendingFeedbackCount').textContent= d.pending_feedback;
  document.getElementById('slaAlertCount').textContent       = d.sla_alerts;

  // Load activity for mini panel
  try {
    const res  = await fetch('api/manager/activity.php');
    const json = await res.json();
    if (json.success && json.data.length > 0) {
      const icons = {application:'act-application bi-file-earmark', interview:'act-interview bi-camera-video', offer:'act-offer bi-award', job:'act-job bi-briefcase'};
      const mini  = json.data.slice(0,5).map(a => `
        <div class="activity-item">
          <div class="activity-icon ${icons[a.type]?.split(' ')[0] || 'act-job'}">
            <i class="bi ${icons[a.type]?.split(' ')[1] || 'bi-circle'}"></i>
          </div>
          <div>
            <div style="font-weight:600;">${escapeHtml(a.event)}</div>
            <div style="color:var(--mgr-muted);">${escapeHtml(a.candidate || a.company_name || '')} — ${escapeHtml(a.job_title||'')}</div>
            <div style="color:var(--mgr-muted);font-size:0.7rem;">${timeAgo(a.created_at)}</div>
          </div>
        </div>`).join('');
      document.getElementById('recentActivityMini').innerHTML = mini;

      // Today interviews
      const todayIntv = json.data.filter(a=>a.type==='interview').slice(0,3);
      document.getElementById('todayInterviewsList').innerHTML = todayIntv.length
        ? todayIntv.map(a=>`<div class="activity-item"><div class="activity-icon act-interview"><i class="bi bi-camera-video"></i></div><div><div style="font-weight:600;">${escapeHtml(a.candidate||'')}</div><div style="color:var(--mgr-muted);font-size:0.75rem;">${escapeHtml(a.job_title||'')} • ${timeAgo(a.created_at)}</div></div></div>`).join('')
        : `<div class="text-muted text-center py-2" style="font-size:0.8rem;">No interviews today</div>`;

      // Joining today
      document.getElementById('todayJoiningList').innerHTML = `<div class="text-muted text-center py-2" style="font-size:0.8rem;">${d.joining_today > 0 ? d.joining_today + ' candidate(s) joining today' : 'No joining scheduled today'}</div>`;

      // Pending offers
      document.getElementById('pendingOffersList').innerHTML = `<div class="text-muted text-center py-2" style="font-size:0.8rem;">${d.offers_pending > 0 ? d.offers_pending + ' offer(s) awaiting response' : 'No pending offers'}</div>`;

      // Pending feedback
      document.getElementById('pendingFeedbackList').innerHTML = `<div class="text-muted text-center py-2" style="font-size:0.8rem;">${d.pending_feedback > 0 ? d.pending_feedback + ' interview(s) awaiting feedback' : 'All feedback submitted'}</div>`;

      // SLA alerts
      document.getElementById('slaAlertsList').innerHTML = `<div class="text-${d.sla_alerts>0?'danger':'muted'} text-center py-2" style="font-size:0.8rem;">${d.sla_alerts > 0 ? d.sla_alerts + ' job(s) open >30 days — action needed!' : 'No SLA breaches'}</div>`;
    }
  } catch(e) { /* silent */ }

  // Notification badge
  const totalAlerts = (d.pending_feedback||0) + (d.offers_pending||0) + (d.sla_alerts||0);
  if (totalAlerts > 0) {
    const b = document.getElementById('notifBadge');
    b.textContent = totalAlerts; b.style.display = 'flex';
  }
}

// ── Team Quick View ───────────────────────────────────────────────────────────
async function loadRecruitersQuickView() {
  try {
    const res  = await fetch('api/manager/recruiters.php');
    const json = await res.json();
    if (!json.success) return;
    recruiterData = json.data;

    const tbody = document.getElementById('teamQuickBody');
    if (!recruiterData.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">No recruiters found</td></tr>';
      return;
    }

    tbody.innerHTML = recruiterData.slice(0,8).map(r => {
      const wColor = r.workload_pct >= 80 ? '#e17055' : r.workload_pct === 0 ? '#fdcb6e' : '#00b894';
      const statusBadge = r.recruiter_status === 'active'
        ? `<span class="badge-active">Active</span>` : `<span class="badge-suspended">Suspended</span>`;
      return `
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="r-avatar">${(r.full_name||'?').charAt(0).toUpperCase()}</div>
              <div><div class="r-name">${escapeHtml(r.full_name)}</div><div class="r-role">${escapeHtml(r.email)}</div></div>
            </div>
          </td>
          <td><span class="badge rounded-pill" style="background:#e8f4fd;color:#0984e3;">${r.active_jobs}</span></td>
          <td>${r.applications_managed}</td>
          <td><strong style="color:var(--mgr-primary);">${r.placements}</strong></td>
          <td>${statusBadge}</td>
          <td style="min-width:100px;">
            <div class="workload-bar"><div class="workload-fill" style="width:${r.workload_pct}%;background:${wColor};"></div></div>
            <div style="font-size:0.65rem;color:var(--mgr-muted);margin-top:2px;">${r.workload_label} (${r.workload_pct}%)</div>
          </td>
        </tr>`;
    }).join('');
  } catch(e) { /* silent */ }
}

// ── KPI Progress Mini ─────────────────────────────────────────────────────────
async function loadKpiProgressMini() {
  try {
    const label = new Date().toISOString().slice(0,7);
    const res   = await fetch(`api/manager/targets.php?period=monthly&label=${label}`);
    const json  = await res.json();
    if (!json.success) {
      document.getElementById('kpiProgressMini').innerHTML = '<div class="text-muted text-center py-3" style="font-size:0.8rem;">No targets set.<br><a href="#" onclick="switchView(\'targets\')">Set KPI Targets</a></div>';
      return;
    }

    const achieved = json.achieved || {};
    const kpis = [
      {key:'placements',label:'Placements'},
      {key:'applications',label:'Applications'},
      {key:'interviews',label:'Interviews'},
      {key:'offers',label:'Offers'},
    ];

    const rows = kpis.map(k => {
      const target = json.data.find(t=>t.kpi===k.key);
      const ach    = achieved[k.key] || 0;
      const tv     = target?.target_value || 0;
      const pct    = tv > 0 ? Math.min(100, Math.round((ach/tv)*100)) : 0;
      const color  = pct >= 100 ? '#00b894' : pct >= 50 ? '#fdcb6e' : '#e17055';
      return `
        <div class="target-row">
          <div class="target-label"><span>${k.label}</span><span style="color:${color};font-weight:700;">${ach}/${tv || '?'}</span></div>
          <div class="target-bar-track"><div class="target-bar-fill" style="width:${pct}%;background:${color};"></div></div>
          <div style="font-size:0.68rem;color:var(--mgr-muted);margin-top:2px;">${pct}% ${pct>=100?'✓ Target Hit!':''}</div>
        </div>`;
    }).join('');

    document.getElementById('kpiProgressMini').innerHTML = rows || '<div class="text-muted text-center py-2" style="font-size:0.8rem;">No targets set yet.</div>';
  } catch(e) {
    document.getElementById('kpiProgressMini').innerHTML = '<div class="text-muted text-center py-2" style="font-size:0.8rem;">Set targets to see progress.</div>';
  }
}

// ── Recruiter Management ──────────────────────────────────────────────────────
async function loadRecruiters() {
  const search = document.getElementById('recruiterSearch')?.value || '';
  const tbody  = document.getElementById('recruiterTableBody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';

  try {
    const res  = await fetch(`api/manager/recruiters.php?search=${encodeURIComponent(search)}`);
    const json = await res.json();
    if (!json.success) throw new Error(json.message);
    recruiterData = json.data;

    // Update summary cards
    const active     = json.data.filter(r=>r.recruiter_status==='active').length;
    const idle       = json.data.filter(r=>r.workload_label==='Idle').length;
    const overloaded = json.data.filter(r=>r.workload_label==='Overloaded').length;
    document.getElementById('rm-total').textContent     = json.data.length;
    document.getElementById('rm-active').textContent    = active;
    document.getElementById('rm-idle').textContent      = idle;
    document.getElementById('rm-overloaded').textContent= overloaded;

    if (!json.data.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No recruiters found</td></tr>';
      return;
    }

    tbody.innerHTML = json.data.map((r,i) => {
      const wColor = r.workload_pct >= 80 ? '#e17055' : r.workload_pct === 0 ? '#fdcb6e' : '#00b894';
      const statusBadge = r.recruiter_status === 'active'
        ? `<span class="badge-active"><i class="bi bi-check-circle me-1"></i>Active</span>`
        : `<span class="badge-suspended"><i class="bi bi-slash-circle me-1"></i>Suspended</span>`;

      return `
        <tr>
          <td style="color:var(--mgr-muted);">${i+1}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="r-avatar" style="width:34px;height:34px;font-size:0.8rem;">${(r.full_name||'?').charAt(0).toUpperCase()}</div>
              <div>
                <div class="r-name">${escapeHtml(r.full_name)}</div>
                <div class="r-role">${escapeHtml(r.email)}</div>
              </div>
            </div>
          </td>
          <td><span class="badge rounded-pill" style="background:#e8f4fd;color:#0984e3;font-size:0.75rem;">${r.active_jobs}</span></td>
          <td>${r.applications_managed}</td>
          <td><strong style="color:var(--mgr-primary);">${r.placements}</strong></td>
          <td>
            <span style="color:${r.success_rate>=50?'#00b894':'#e17055'};font-weight:700;">${r.success_rate}%</span>
          </td>
          <td style="min-width:120px;">
            <div class="workload-bar"><div class="workload-fill" style="width:${r.workload_pct}%;background:${wColor};"></div></div>
            <div style="font-size:0.65rem;margin-top:2px;">
              <span class="${r.workload_label==='Overloaded'?'badge-overloaded':r.workload_label==='Idle'?'badge-idle':'badge-active'}">${r.workload_label}</span>
            </div>
          </td>
          <td>${statusBadge}</td>
          <td style="color:var(--mgr-muted);font-size:0.78rem;">${timeAgo(r.last_login)}</td>
          <td>
            <div class="dropdown">
              <button class="btn btn-sm btn-light dropdown-toggle" style="font-size:0.75rem;border-radius:0.5rem;" type="button" data-bs-toggle="dropdown">
                Actions
              </button>
              <ul class="dropdown-menu shadow border-0 py-1" style="border-radius:0.75rem;font-size:0.8rem;">
                <li><a class="dropdown-item py-2" href="#" onclick="openRecruiterProfile(${r.id})"><i class="bi bi-person me-2 text-primary"></i>View Profile</a></li>
                <li><a class="dropdown-item py-2" href="#" onclick="openAssignJob(${r.id})"><i class="bi bi-briefcase me-2 text-success"></i>Assign Job</a></li>
                <li><a class="dropdown-item py-2" href="#" onclick="openTransferJob(${r.id})"><i class="bi bi-arrow-left-right me-2 text-info"></i>Transfer Job</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><a class="dropdown-item py-2" href="#" onclick="toggleRecruiterStatus(${r.id},'${r.recruiter_status==='active'?'suspended':'active'}')">
                  <i class="bi bi-${r.recruiter_status==='active'?'slash-circle text-danger':'check-circle text-success'} me-2"></i>
                  ${r.recruiter_status === 'active' ? 'Suspend' : 'Activate'}
                </a></li>
                <li><a class="dropdown-item py-2" href="#" onclick="doResetPassword(${r.id})"><i class="bi bi-key me-2 text-warning"></i>Reset Password</a></li>
              </ul>
            </div>
          </td>
        </tr>`;
    }).join('');

  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="10" class="text-center py-4 text-danger">${e.message}</td></tr>`;
  }
}

// ── Add Recruiter Modal ───────────────────────────────────────────────────────
function openAddRecruiterModal() {
  // Reset form
  document.getElementById('addRecruiterForm').reset();
  document.getElementById('ar-designation').value = 'Recruiter';
  const errAlert = document.getElementById('ar-error-alert');
  if (errAlert) {
    errAlert.classList.add('d-none');
    errAlert.classList.remove('d-flex');
  }
  document.getElementById('ar-pw-strength').style.display = 'none';
  document.getElementById('ar-pw-strength-bar').style.width = '0%';
  const modal = new bootstrap.Modal(document.getElementById('addRecruiterModal'));
  modal.show();
}

function togglePwVisibility(inputId, iconId) {
  const inp = document.getElementById(inputId);
  const ico = document.getElementById(iconId);
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.className = 'bi bi-eye-slash';
  } else {
    inp.type = 'password';
    ico.className = 'bi bi-eye';
  }
}

// Password strength meter
document.addEventListener('DOMContentLoaded', () => {
  const pwInput = document.getElementById('ar-password');
  if (!pwInput) return;
  pwInput.addEventListener('input', () => {
    const val = pwInput.value;
    const bar = document.getElementById('ar-pw-strength-bar');
    const lbl = document.getElementById('ar-pw-strength-label');
    const wrap = document.getElementById('ar-pw-strength');
    if (!val) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'block';
    let score = 0;
    if (val.length >= 6) score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^a-zA-Z0-9]/.test(val)) score++;
    const levels = [
      { pct:'20%', color:'#e17055', text:'Very Weak' },
      { pct:'40%', color:'#fdcb6e', text:'Weak' },
      { pct:'60%', color:'#f0a500', text:'Fair' },
      { pct:'80%', color:'#00b894', text:'Strong' },
      { pct:'100%',color:'#00cec9', text:'Very Strong' }
    ];
    const l = levels[Math.min(score, 4)];
    bar.style.width   = l.pct;
    bar.style.background = l.color;
    lbl.style.color   = l.color;
    lbl.textContent   = l.text;
  });
});

async function submitAddRecruiter() {
  const name   = document.getElementById('ar-name').value.trim();
  const email  = document.getElementById('ar-email').value.trim();
  const mobile = document.getElementById('ar-mobile').value.trim();
  const desig  = document.getElementById('ar-designation').value.trim() || 'Recruiter';
  const dept   = document.getElementById('ar-department').value;
  const exp    = document.getElementById('ar-experience').value;
  const pw     = document.getElementById('ar-password').value;
  const cpw    = document.getElementById('ar-confirm').value;
  const notes  = document.getElementById('ar-notes').value.trim();

  const errAlert = document.getElementById('ar-error-alert');
  const errMsg   = document.getElementById('ar-error-msg');

  const showErr = (msg) => {
    errMsg.textContent = msg;
    errAlert.classList.remove('d-none');
    errAlert.classList.add('d-flex');
    errAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };
  errAlert.classList.add('d-none');
  errAlert.classList.remove('d-flex');

  // Client-side validation
  if (!name)               { showErr('Full name is required.'); return; }
  if (!email || !/^[^@]+@[^@]+\.[^@]+$/.test(email)) { showErr('Enter a valid email address.'); return; }
  if (pw.length < 6)       { showErr('Password must be at least 6 characters.'); return; }
  if (pw !== cpw)          { showErr('Passwords do not match.'); return; }

  // Loading state
  const btn  = document.getElementById('ar-submit-btn');
  const txt  = document.getElementById('ar-btn-text');
  const spin = document.getElementById('ar-btn-spinner');
  btn.disabled = true;
  txt.innerHTML = 'Creating...';
  spin.style.display = 'inline-block';

  try {
    const fd = new FormData();
    fd.append('full_name',   name);
    fd.append('email',       email);
    fd.append('mobile',      mobile);
    fd.append('designation', desig);
    fd.append('department',  dept);
    fd.append('experience',  exp);
    fd.append('password',    pw);
    fd.append('notes',       notes);

    const res  = await fetch('api/manager/recruiters.php?action=add', { method: 'POST', body: fd });
    const json = await res.json();

    if (json.success) {
      bootstrap.Modal.getInstance(document.getElementById('addRecruiterModal')).hide();
      showToast(`✅ ${json.message}`, 'success');
      loadRecruiters(); // Refresh the table
    } else {
      showErr(json.message || 'Failed to create recruiter.');
    }
  } catch (e) {
    showErr('Network error: ' + e.message);
  } finally {
    btn.disabled = false;
    txt.innerHTML = '<i class="bi bi-person-plus-fill me-1"></i>Create Recruiter';
    spin.style.display = 'none';
  }
}

// ── Recruiter Actions ─────────────────────────────────────────────────────────
async function toggleRecruiterStatus(userId, newStatus) {
  if (!confirm(`${newStatus === 'suspended' ? 'Suspend' : 'Activate'} this recruiter?`)) return;
  try {
    const fd = new FormData();
    fd.append('user_id', userId); fd.append('status', newStatus);
    const res  = await fetch('api/manager/recruiters.php?action=update_status', { method:'POST', body:fd });
    const json = await res.json();
    if (json.success) { showToast(json.message, 'success'); loadRecruiters(); }
    else showToast(json.message, 'error');
  } catch(e) { showToast('Request failed', 'error'); }
}

async function doResetPassword(userId) {
  if (!confirm('Reset this recruiter\'s password? A new temporary password will be generated.')) return;
  try {
    const fd = new FormData(); fd.append('user_id', userId);
    const res  = await fetch('api/manager/recruiters.php?action=reset_password', { method:'POST', body:fd });
    const json = await res.json();
    if (json.success) showToast(`Password reset! New password: ${json.new_password}`, 'info');
    else showToast(json.message, 'error');
  } catch(e) { showToast('Request failed', 'error'); }
}

function openRecruiterProfile(id) {
  const r = recruiterData.find(r=>r.id==id);
  if (!r) return;
  const modal  = new bootstrap.Modal(document.getElementById('recruiterActionModal'));
  document.getElementById('actionModalTitle').textContent = 'Recruiter Profile';
  document.getElementById('actionModalBody').innerHTML = `
    <div class="text-center mb-3">
      <div class="r-avatar mx-auto mb-2" style="width:56px;height:56px;font-size:1.25rem;">${r.full_name.charAt(0).toUpperCase()}</div>
      <h6 class="mb-1 fw-bold">${escapeHtml(r.full_name)}</h6>
      <div class="text-muted" style="font-size:0.8rem;">${escapeHtml(r.email)}</div>
    </div>
    <div class="row g-2 text-center">
      ${[['Active Jobs',r.active_jobs,'#0984e3'],['Applications',r.applications_managed,'#6c5ce7'],['Interviews',r.interviews_conducted,'#fdcb6e'],['Offers',r.offers_released,'#00cec9'],['Placements',r.placements,'#00b894'],['Success Rate',r.success_rate+'%','#e17055']].map(([l,v,c])=>`
        <div class="col-4"><div style="background:#f7f8fc;border-radius:0.5rem;padding:0.5rem;">
          <div style="font-size:1.1rem;font-weight:700;color:${c};">${v}</div>
          <div style="font-size:0.65rem;color:var(--mgr-muted);">${l}</div>
        </div></div>`).join('')}
    </div>
    <div class="mt-3 text-muted" style="font-size:0.78rem;">
      <i class="bi bi-clock me-1"></i>Last Login: ${timeAgo(r.last_login)}<br>
      <i class="bi bi-bar-chart me-1"></i>Workload: ${r.workload_label} (${r.workload_pct}%)
    </div>`;
  document.getElementById('actionModalConfirm').style.display = 'none';
  modal.show();
}

function openAssignJob(recruiterId) {
  const r = recruiterData.find(r=>r.id==recruiterId);
  const modal = new bootstrap.Modal(document.getElementById('recruiterActionModal'));
  document.getElementById('actionModalTitle').textContent = `Assign Job to ${r?.full_name||'Recruiter'}`;
  document.getElementById('actionModalBody').innerHTML = `
    <label class="form-label" style="font-size:0.82rem;font-weight:600;">Select Job</label>
    <select id="assignJobSelect" class="form-select form-select-sm mb-2" style="font-size:0.82rem;">
      <option>Loading jobs...</option>
    </select>`;
  document.getElementById('actionModalConfirm').style.display = 'inline-flex';
  document.getElementById('actionModalConfirm').onclick = () => doAssignJob(recruiterId);
  // Load jobs
  fetch('api/jobs.php?status=Active&limit=50')
    .then(r=>r.json()).then(j=>{
      const sel = document.getElementById('assignJobSelect');
      if (j.data && j.data.length) {
        sel.innerHTML = j.data.map(job=>`<option value="${job.id}">${escapeHtml(job.job_title)} — ${escapeHtml(job.company_name)}</option>`).join('');
      } else sel.innerHTML = '<option>No active jobs available</option>';
    }).catch(()=>{
      const sel = document.getElementById('assignJobSelect');
      sel.innerHTML = '<option value="">Unable to load jobs</option>';
    });
  modal.show();
}

async function doAssignJob(recruiterId) {
  const jobId = document.getElementById('assignJobSelect')?.value;
  if (!jobId) return;
  try {
    const fd = new FormData(); fd.append('user_id', recruiterId); fd.append('job_id', jobId);
    const res  = await fetch('api/manager/recruiters.php?action=assign_job', {method:'POST',body:fd});
    const json = await res.json();
    if (json.success) { showToast('Job assigned successfully', 'success'); bootstrap.Modal.getInstance(document.getElementById('recruiterActionModal')).hide(); }
    else showToast(json.message, 'error');
  } catch(e) { showToast('Request failed','error'); }
}

function openTransferJob(fromId) {
  const r = recruiterData.find(r=>r.id==fromId);
  // Populate dropdowns
  const toOptions = recruiterData.filter(r=>r.id!=fromId).map(r=>`<option value="${r.id}">${escapeHtml(r.full_name)}</option>`).join('');
  document.getElementById('transferFromId').value = fromId;
  document.getElementById('transferToSelect').innerHTML = toOptions || '<option>No other recruiters</option>';
  // Load jobs for this recruiter
  document.getElementById('transferJobSelect').innerHTML = '<option>Loading...</option>';
  fetch(`api/manager/recruiters.php?user_id=${fromId}&get_jobs=1`)
    .then(r=>r.json()).then(j=>{
      if(j.data && j.data.length) document.getElementById('transferJobSelect').innerHTML = j.data.map(job=>`<option value="${job.id}">${escapeHtml(job.job_title)}</option>`).join('');
      else document.getElementById('transferJobSelect').innerHTML = '<option value="">No jobs assigned</option>';
    }).catch(()=>{ document.getElementById('transferJobSelect').innerHTML = '<option value="">Unable to load</option>'; });
  new bootstrap.Modal(document.getElementById('transferJobModal')).show();
}

async function doTransferJob() {
  const fromId = document.getElementById('transferFromId').value;
  const toId   = document.getElementById('transferToSelect').value;
  const jobId  = document.getElementById('transferJobSelect').value;
  if (!fromId || !toId || !jobId) { showToast('Please select all fields','warning'); return; }
  try {
    const fd = new FormData(); fd.append('from_user_id',fromId); fd.append('to_user_id',toId); fd.append('job_id',jobId);
    const res  = await fetch('api/manager/recruiters.php?action=transfer_job', {method:'POST',body:fd});
    const json = await res.json();
    if (json.success) { showToast('Job transferred successfully','success'); bootstrap.Modal.getInstance(document.getElementById('transferJobModal')).hide(); loadRecruiters(); }
    else showToast(json.message,'error');
  } catch(e) { showToast('Request failed','error'); }
}

// ── Workload ──────────────────────────────────────────────────────────────────
async function loadWorkload() {
  if (!recruiterData.length) {
    const res = await fetch('api/manager/recruiters.php');
    const j = await res.json();
    if (j.success) recruiterData = j.data;
  }

  const container = document.getElementById('workloadCardsContainer');
  if (!recruiterData.length) { container.innerHTML = '<div class="col-12 text-center py-4 text-muted">No recruiters found.</div>'; return; }

  const overloaded = recruiterData.filter(r=>r.workload_label==='Overloaded');
  const idle       = recruiterData.filter(r=>r.workload_label==='Idle');
  const normal     = recruiterData.filter(r=>r.workload_label==='Normal');

  let html = '';
  if (overloaded.length) {
    html += `<div class="col-12"><div class="alert alert-danger border-0 rounded-3 py-2 px-3" style="font-size:0.82rem;"><i class="bi bi-exclamation-triangle me-2"></i><strong>${overloaded.length} overloaded recruiter(s):</strong> ${overloaded.map(r=>escapeHtml(r.full_name)).join(', ')} — Consider job redistribution.</div></div>`;
  }
  if (idle.length) {
    html += `<div class="col-12"><div class="alert alert-warning border-0 rounded-3 py-2 px-3" style="font-size:0.82rem;"><i class="bi bi-info-circle me-2"></i><strong>${idle.length} idle recruiter(s):</strong> ${idle.map(r=>escapeHtml(r.full_name)).join(', ')} — Assign new jobs.</div></div>`;
  }

  html += recruiterData.map(r => {
    const wColor = r.workload_pct>=80 ? '#e17055' : r.workload_pct===0 ? '#fdcb6e' : '#00b894';
    return `
      <div class="col-lg-3 col-md-4 col-sm-6">
        <div class="mgr-kpi-card ${r.workload_label==='Overloaded'?'kpi-red':r.workload_label==='Idle'?'kpi-yellow':'kpi-green'}">
          <div class="d-flex align-items-center gap-2 mb-3">
            <div class="r-avatar" style="width:36px;height:36px;font-size:0.85rem;">${r.full_name.charAt(0).toUpperCase()}</div>
            <div>
              <div style="font-size:0.82rem;font-weight:600;">${escapeHtml(r.full_name)}</div>
              <span class="${r.workload_label==='Overloaded'?'badge-overloaded':r.workload_label==='Idle'?'badge-idle':'badge-active'}">${r.workload_label}</span>
            </div>
          </div>
          <div class="workload-bar mb-1"><div class="workload-fill" style="width:${r.workload_pct}%;background:${wColor};"></div></div>
          <div style="font-size:0.7rem;color:var(--mgr-muted);margin-bottom:0.75rem;">${r.workload_pct}% capacity used</div>
          <div class="row g-1 text-center" style="font-size:0.72rem;">
            <div class="col-4"><div style="background:#f7f8fc;border-radius:0.4rem;padding:0.3rem;"><div style="font-weight:700;color:var(--mgr-primary);">${r.active_jobs}</div><div style="color:var(--mgr-muted);">Jobs</div></div></div>
            <div class="col-4"><div style="background:#f7f8fc;border-radius:0.4rem;padding:0.3rem;"><div style="font-weight:700;color:#0984e3;">${r.interviews_pending}</div><div style="color:var(--mgr-muted);">Interviews</div></div></div>
            <div class="col-4"><div style="background:#f7f8fc;border-radius:0.4rem;padding:0.3rem;"><div style="font-weight:700;color:#00b894;">${r.placements}</div><div style="color:var(--mgr-muted);">Placed</div></div></div>
          </div>
          <div class="d-flex gap-1 mt-2">
            <button class="btn btn-sm flex-grow-1" style="background:#e8f4fd;color:#0984e3;border-radius:0.4rem;font-size:0.7rem;padding:0.25rem;" onclick="openAssignJob(${r.id})">+ Assign Job</button>
            <button class="btn btn-sm flex-grow-1" style="background:#f0ecff;color:var(--mgr-primary);border-radius:0.4rem;font-size:0.7rem;padding:0.25rem;" onclick="openTransferJob(${r.id})">Transfer</button>
          </div>
        </div>
      </div>`;
  }).join('');

  container.innerHTML = html;
}

// ── Team Performance & Leaderboard ────────────────────────────────────────────
async function loadLeaderboard() {
  const orderBy = document.getElementById('leaderboardSort')?.value || 'placements';
  const tbody   = document.getElementById('leaderboardBody');
  tbody.innerHTML = '<tr><td colspan="11" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';

  try {
    const res  = await fetch(`api/manager/leaderboard.php?order_by=${orderBy}`);
    const json = await res.json();
    if (!json.success) throw new Error(json.message);

    leaderboardData = json.leaderboard;
    const medals = ['medal-1','medal-2','medal-3'];

    tbody.innerHTML = leaderboardData.map((r,i) => {
      const medal = medals[i] ? `<i class="bi bi-trophy-fill ${medals[i]}"></i>` : i+1;
      return `
        <tr>
          <td>${medal}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="r-avatar" style="width:32px;height:32px;font-size:0.78rem;">${(r.full_name||'?').charAt(0).toUpperCase()}</div>
              <div>
                <div class="r-name">${escapeHtml(r.full_name)}</div>
                <div class="r-role">${escapeHtml(r.department||'General')}</div>
              </div>
            </div>
          </td>
          <td>${r.active_jobs}</td>
          <td>${r.applications_managed}</td>
          <td>${r.interviews_conducted}</td>
          <td>${r.offers_released}</td>
          <td><strong style="color:var(--mgr-primary);">${r.placements}</strong></td>
          <td><span style="color:${r.success_rate>=50?'#00b894':'#e17055'};font-weight:700;">${r.success_rate}%</span></td>
          <td>${r.interview_conversion}%</td>
          <td>${r.offer_conversion}%</td>
          <td><span class="badge rounded-pill" style="background:#f0ecff;color:var(--mgr-primary);font-size:0.78rem;">${r.productivity_score}</span></td>
        </tr>`;
    }).join('') || '<tr><td colspan="11" class="text-center py-4 text-muted">No recruiter data</td></tr>';

    // Render charts
    renderLeaderboardCharts(json.hiring_trend, json.apps_trend);

  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="11" class="text-center py-4 text-danger">${e.message}</td></tr>`;
  }
}

function renderLeaderboardCharts(trend, appsTrend) {
  const baseOpts = { responsive:true, plugins:{ legend:{display:false} }, scales:{ x:{grid:{display:false}}, y:{beginAtZero:true,grid:{color:'#f0eefc'}} } };

  if (placementChart) placementChart.destroy();
  placementChart = new Chart(document.getElementById('placementTrendChart'), {
    type: 'bar',
    data: {
      labels: trend.map(t=>t.month_label),
      datasets: [{ label:'Placements', data: trend.map(t=>t.placements), backgroundColor:'rgba(108,92,231,0.7)', borderRadius:6 }]
    },
    options: baseOpts
  });

  if (appsChart) appsChart.destroy();
  appsChart = new Chart(document.getElementById('appsTrendChart'), {
    type: 'line',
    data: {
      labels: appsTrend.map(t=>t.month_label),
      datasets: [{ label:'Applications', data: appsTrend.map(t=>t.applications), borderColor:'#00cec9', backgroundColor:'rgba(0,206,201,0.1)', fill:true, tension:0.4, pointRadius:4 }]
    },
    options: baseOpts
  });
}

// ── Targets ───────────────────────────────────────────────────────────────────
async function loadTargets() {
  const period = document.getElementById('targetPeriod').value;
  const label  = document.getElementById('targetLabel').value;
  if (!label) { showToast('Please select a period','warning'); return; }

  document.getElementById('targetsProgress').innerHTML = '<div class="text-muted text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>';

  try {
    const res  = await fetch(`api/manager/targets.php?period=${period}&label=${label}`);
    const json = await res.json();
    const achieved = json.achieved || {};

    const kpis = [{key:'placements',label:'Placements'},{key:'applications',label:'Applications'},{key:'interviews',label:'Interviews'},{key:'offers',label:'Offers'},{key:'jobs_filled',label:'Jobs Filled'}];

    const rows = kpis.map(k => {
      const target = json.data?.find(t=>t.kpi===k.key);
      const ach    = achieved[k.key] || 0;
      const tv     = target?.target_value || 0;
      const pct    = tv > 0 ? Math.min(100, Math.round((ach/tv)*100)) : 0;
      const color  = pct >= 100 ? '#00b894' : pct >= 50 ? '#fdcb6e' : '#e17055';
      return `
        <div class="target-row">
          <div class="target-label">
            <span><strong>${k.label}</strong></span>
            <span style="color:${color};font-weight:700;">${ach} / ${tv||'Not set'}</span>
          </div>
          <div class="target-bar-track"><div class="target-bar-fill" style="width:${pct}%;background:${color};"></div></div>
          <div style="font-size:0.72rem;color:var(--mgr-muted);margin-top:4px;">
            ${pct}% complete ${pct>=100?'<span class="badge-active ms-1">✓ Hit!</span>':''}
            ${tv>0&&ach<tv?`<span style="color:var(--mgr-muted);">(${tv-ach} remaining)</span>`:''}
          </div>
        </div>`;
    }).join('');

    document.getElementById('targetsProgress').innerHTML = rows;
  } catch(e) {
    document.getElementById('targetsProgress').innerHTML = `<div class="text-danger text-center py-3">${e.message}</div>`;
  }
}

async function saveTarget() {
  const period = document.getElementById('targetPeriod').value;
  const label  = document.getElementById('targetLabel').value;
  const kpi    = document.getElementById('targetKpi').value;
  const value  = document.getElementById('targetValue').value;

  if (!label || !kpi || !value) { showToast('Fill all fields','warning'); return; }

  try {
    const body = JSON.stringify({period, label, kpi, target_value:value});
    const res  = await fetch('api/manager/targets.php?action=save', {method:'POST',headers:{'Content-Type':'application/json'},body});
    const json = await res.json();
    if (json.success) { showToast('Target saved!','success'); loadTargets(); document.getElementById('targetValue').value=''; }
    else showToast(json.message,'error');
  } catch(e) { showToast('Failed to save','error'); }
}

// ── Activity Feed ─────────────────────────────────────────────────────────────
async function loadActivity() {
  const container = document.getElementById('activityFeed');
  container.innerHTML = '<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>';

  try {
    const res  = await fetch('api/manager/activity.php');
    const json = await res.json();
    if (!json.success) throw new Error(json.message);

    const typeConfig = {
      application: { cls:'act-application', icon:'bi-file-earmark', color:'#0984e3', label:'Application' },
      interview:   { cls:'act-interview',   icon:'bi-camera-video', color:'#fdcb6e', label:'Interview' },
      offer:       { cls:'act-offer',       icon:'bi-award',        color:'#00b894', label:'Offer' },
      job:         { cls:'act-job',         icon:'bi-briefcase',    color:'#6c5ce7', label:'Job' },
    };

    if (!json.data.length) { container.innerHTML = '<div class="text-muted text-center py-4">No recent activity</div>'; return; }

    container.innerHTML = json.data.map(a => {
      const cfg = typeConfig[a.type] || typeConfig.job;
      return `
        <div class="activity-item">
          <div class="activity-icon ${cfg.cls}"><i class="bi ${cfg.icon}"></i></div>
          <div class="flex-grow-1">
            <div style="font-weight:600;font-size:0.82rem;">${escapeHtml(a.event)}</div>
            <div style="color:var(--mgr-muted);font-size:0.78rem;">
              ${a.candidate ? `<strong>${escapeHtml(a.candidate)}</strong> — ` : ''}${escapeHtml(a.job_title||'')}
              ${a.company_name ? ` @ ${escapeHtml(a.company_name)}` : ''}
            </div>
          </div>
          <div style="font-size:0.72rem;color:var(--mgr-muted);white-space:nowrap;">${timeAgo(a.created_at)}</div>
        </div>`;
    }).join('');
  } catch(e) {
    container.innerHTML = `<div class="text-danger text-center py-4">${e.message}</div>`;
  }
}

// ── Notifications ─────────────────────────────────────────────────────────────
async function loadNotifications() {
  const container = document.getElementById('notificationsBody');
  // Compose notifications from KPI data
  if (!kpiData || Object.keys(kpiData).length===0) await loadDashboard();

  const notifs = [];
  if (kpiData.sla_alerts > 0) notifs.push({icon:'bi-exclamation-triangle-fill', color:'#e17055', title:'SLA Alert', msg:`${kpiData.sla_alerts} job(s) have been open for more than 30 days. Action required.`, time:'Now'});
  if (kpiData.offers_pending > 0) notifs.push({icon:'bi-envelope-open-fill', color:'#0984e3', title:'Pending Offers', msg:`${kpiData.offers_pending} offer(s) are awaiting candidate response.`, time:'Now'});
  if (kpiData.pending_feedback > 0) notifs.push({icon:'bi-chat-dots-fill', color:'#fdcb6e', title:'Feedback Pending', msg:`${kpiData.pending_feedback} completed interview(s) are awaiting feedback.`, time:'Now'});
  if (kpiData.interviews_today > 0) notifs.push({icon:'bi-camera-video-fill', color:'#0984e3', title:'Interviews Today', msg:`${kpiData.interviews_today} interview(s) scheduled for today.`, time:'Today'});
  if (kpiData.joining_today > 0) notifs.push({icon:'bi-person-check-fill', color:'#00b894', title:'Joining Today', msg:`${kpiData.joining_today} candidate(s) joining today.`, time:'Today'});

  if (!notifs.length) {
    container.innerHTML = '<div class="text-muted text-center py-4"><i class="bi bi-bell-slash fs-3 d-block mb-2"></i>No pending notifications</div>';
    return;
  }

  container.innerHTML = notifs.map(n => `
    <div class="activity-item">
      <div class="activity-icon" style="background:rgba(0,0,0,0.05);color:${n.color};">
        <i class="bi ${n.icon}"></i>
      </div>
      <div class="flex-grow-1">
        <div style="font-weight:600;font-size:0.82rem;">${n.title}</div>
        <div style="color:var(--mgr-muted);font-size:0.78rem;">${n.msg}</div>
      </div>
      <div style="font-size:0.72rem;color:var(--mgr-muted);white-space:nowrap;">${n.time}</div>
    </div>`).join('');
}


// ── Reports Export ─────────────────────────────────────────────────────────────
function exportReport(type, format) {
  showToast(`Generating ${type} report as ${format.toUpperCase()}...`, 'info');
  // For CSV, generate from existing data
  if (format === 'csv' && type === 'recruiter-performance' && leaderboardData.length) {
    const headers = ['Name','Active Jobs','Applications','Interviews','Offers','Placements','Success Rate','Productivity Score'];
    const rows = leaderboardData.map(r => [r.full_name,r.active_jobs,r.applications_managed,r.interviews_conducted,r.offers_released,r.placements,r.success_rate+'%',r.productivity_score]);
    downloadCSV([headers,...rows], 'recruiter-performance.csv');
  } else if (format === 'csv' && type === 'recruiter-workload' && recruiterData.length) {
    const headers = ['Name','Active Jobs','Placements','Workload %','Status'];
    const rows = recruiterData.map(r => [r.full_name,r.active_jobs,r.placements,r.workload_pct+'%',r.recruiter_status]);
    downloadCSV([headers,...rows], 'recruiter-workload.csv');
  } else {
    setTimeout(()=> showToast('Load the related view first to export data.','warning'), 1500);
  }
}

function downloadCSV(rows, filename) {
  const csv  = rows.map(r => r.map(cell => `"${String(cell||'').replace(/"/g,'""')}"`).join(',')).join('\n');
  const blob = new Blob([csv], {type:'text/csv'});
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a'); a.href=url; a.download=filename; a.click();
  URL.revokeObjectURL(url);
  showToast(`${filename} downloaded!`, 'success');
}

function exportRecruitersCSV() {
  if (!recruiterData.length) { showToast('Load recruiters first','warning'); return; }
  const headers = ['Name','Email','Active Jobs','Applications','Placements','Success Rate','Status','Last Login'];
  const rows = recruiterData.map(r=>[r.full_name,r.email,r.active_jobs,r.applications_managed,r.placements,r.success_rate+'%',r.recruiter_status,r.last_login||'Never']);
  downloadCSV([headers,...rows], 'recruiters.csv');
}

// ── Global Search ─────────────────────────────────────────────────────────────
let searchTimeout;
document.getElementById('globalSearchInput').addEventListener('input', function() {
  clearTimeout(searchTimeout);
  const q = this.value.trim();
  const panel = document.getElementById('searchResultsPanel');
  if (q.length < 2) { panel.style.display='none'; return; }
  searchTimeout = setTimeout(async () => {
    try {
      const res  = await fetch(`api/manager/search.php?q=${encodeURIComponent(q)}`);
      const json = await res.json();
      if (!json.success) return;
      const d = json.data;
      let html = '';
      if (d.recruiters?.length) html += `<div class="px-3 py-1" style="font-size:0.7rem;font-weight:700;color:var(--mgr-primary);text-transform:uppercase;">Recruiters</div>` + d.recruiters.map(r=>`<div class="search-result-item" onclick="switchView('recruiters')">${escapeHtml(r.name)} <span style="color:var(--mgr-muted);font-size:0.75rem;">${escapeHtml(r.email)}</span></div>`).join('');
      if (d.jobs?.length) html += `<div class="px-3 py-1" style="font-size:0.7rem;font-weight:700;color:var(--mgr-secondary);text-transform:uppercase;">Jobs</div>` + d.jobs.map(j=>`<div class="search-result-item" onclick="switchView('jobs-all')">${escapeHtml(j.name)} <span style="color:var(--mgr-muted);font-size:0.75rem;">@ ${escapeHtml(j.company_name)}</span></div>`).join('');
      if (d.candidates?.length) html += `<div class="px-3 py-1" style="font-size:0.7rem;font-weight:700;color:#0984e3;text-transform:uppercase;">Candidates</div>` + d.candidates.map(c=>`<div class="search-result-item">${escapeHtml(c.name)}</div>`).join('');
      panel.innerHTML = html || '<div class="search-result-item text-muted">No results found</div>';
      panel.style.display = 'block';
    } catch(e) { /* silent */ }
  }, 350);
});

document.addEventListener('click', e => {
  if (!e.target.closest('#globalSearchInput') && !e.target.closest('#searchResultsPanel')) {
    document.getElementById('searchResultsPanel').style.display='none';
  }
});

// ── Profile Form Handler ──────────────────────────────────────────────────────
document.getElementById('profileUpdateForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  try {
    const response = await fetch('api/manager/update_profile.php', {
      method: 'POST',
      body: formData
    });
    const res = await response.json();
    if (res.success) {
      showToast(res.message, 'success');
      // Update preview card and top bar/sidebar names in real-time
      const newName = formData.get('full_name');
      const newEmail = formData.get('email');
      const newCompany = formData.get('company_name');
      const newWebsite = formData.get('website');
      
      document.getElementById('preview-full-name').innerText = newName;
      document.getElementById('preview-email').innerText = newEmail;
      document.getElementById('preview-company-name').innerText = newCompany || 'Not Set';
      document.getElementById('preview-website').innerText = newWebsite || 'Not Set';
      
      document.getElementById('nav-profile-name').innerText = newName;
      document.getElementById('sidebar-profile-name').innerText = newName;
      
      // Clear password field
      this.querySelector('input[name="password"]').value = '';
    } else {
      showToast(res.message, 'error');
    }
  } catch (error) {
    showToast('Failed to save profile details.', 'error');
  }
});

// ── Settings Notifications Form ──────────────────────────────────────────────
document.getElementById('settingsNotificationsForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const settingsObj = {};
  
  settingsObj['notif_email'] = document.getElementById('notifEmailSwitch').checked ? '1' : '0';
  settingsObj['notif_inapp'] = document.getElementById('notifInAppSwitch').checked ? '1' : '0';
  settingsObj['notif_interview'] = document.getElementById('triggerInterview').checked ? '1' : '0';
  settingsObj['notif_cand_assign'] = document.getElementById('triggerAssign').checked ? '1' : '0';
  settingsObj['notif_job_deadline'] = document.getElementById('triggerDeadline').checked ? '1' : '0';
  settingsObj['notif_offer'] = document.getElementById('triggerOffer').checked ? '1' : '0';
  settingsObj['notif_daily_summary'] = document.getElementById('triggerDaily').checked ? '1' : '0';
  settingsObj['notif_weekly_summary'] = document.getElementById('triggerWeekly').checked ? '1' : '0';
  
  try {
    const response = await fetch('api/manager/settings/update_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ settings: settingsObj })
    });
    const res = await response.json();
    if (res.success) {
      showToast(res.message, 'success');
    } else {
      showToast(res.message, 'error');
    }
  } catch (error) {
    showToast('Failed to save notification preferences.', 'error');
  }
});

// ── Settings Preferences Form ────────────────────────────────────────────────
document.getElementById('settingsPreferencesForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  const settingsObj = {};
  
  for (let [key, val] of formData.entries()) {
    settingsObj[key] = val;
  }
  
  try {
    const response = await fetch('api/manager/settings/update_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ settings: settingsObj })
    });
    const res = await response.json();
    if (res.success) {
      showToast(res.message, 'success');
      // Apply theme mode change instantly
      applyThemePreference(settingsObj['pref_theme']);
    } else {
      showToast(res.message, 'error');
    }
  } catch (error) {
    showToast('Failed to save preferences.', 'error');
  }
});

// ── Settings Change Password Form ────────────────────────────────────────────
document.getElementById('settingsChangePasswordForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  try {
    const response = await fetch('api/manager/settings/change_password.php', {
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

// ── Settings Support Form ────────────────────────────────────────────────────
document.getElementById('settingsSupportTicketForm')?.addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  try {
    const response = await fetch('api/manager/settings/submit_support.php', {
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
    showToast('Failed to submit support request.', 'error');
  }
});

// ── Load Login History ────────────────────────────────────────────────────────
async function loadLoginHistory() {
  const container = document.getElementById('loginHistoryTableBody');
  if (!container) return;
  
  try {
    const response = await fetch('api/manager/settings/login_history.php');
    const res = await response.json();
    if (res.success && res.history.length) {
      container.innerHTML = res.history.map(row => {
        let statusBadge = row.status === 'success' 
          ? '<span class="badge bg-success" style="font-size:0.75rem;">Success</span>'
          : '<span class="badge bg-danger" style="font-size:0.75rem;">Failed</span>';
          
        return `
          <tr>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem;">${escapeHtml(row.login_time)}</td>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem; font-family:monospace;">${escapeHtml(row.ip_address)}</td>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem;">${statusBadge}</td>
            <td style="font-size:0.75rem; padding:0.6rem 0.75rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(row.user_agent)}">${escapeHtml(row.user_agent)}</td>
          </tr>
        `;
      }).join('');
    } else {
      container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">No login history recorded.</td></tr>';
    }
  } catch (error) {
    container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-danger">Failed to load login history logs.</td></tr>';
  }
}

// ── Helper to Toggle 2FA settings ────────────────────────────────────────────
async function toggle2FAPreference(isChecked) {
  const val = isChecked ? '1' : '0';
  try {
    await fetch('api/manager/settings/update_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ settings: { 'pref_2fa': val } })
    });
    showToast('Two-Factor Authentication configuration saved.', 'info');
  } catch (e) {
    showToast('Failed to update 2FA configuration.', 'error');
  }
}

// ── Init ──────────────────────────────────────────────────────────────────────
function initDashboard() {
  loadDashboard();
  // Auto-refresh every 60 seconds
  setInterval(loadDashboard, 60000);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initDashboard);
} else {
  initDashboard();
}
</script>
</body>
</html>
