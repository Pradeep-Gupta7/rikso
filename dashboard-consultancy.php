<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';

// Auth Guard: Ensure role is 'employer' and belongs to consultancy
$userId = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? '';

if (!$userId || $role !== 'employer') {
    header('Location: login.php');
    exit();
}

// Fetch Consultancy details
$stmt = $conn->prepare("SELECT * FROM consultancies WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $userId]);
$consultancy = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$consultancy) {
    // If not a consultancy, redirect to manager dashboard
    header('Location: dashboard-manager.php');
    exit();
}

$consultancyId = (int)$consultancy['id'];
$_SESSION['consultancy_id'] = $consultancyId;

$consName = htmlspecialchars($consultancy['name']);
$ownerName = htmlspecialchars($consultancy['owner_name'] ?? '');
$logoPath = htmlspecialchars($consultancy['logo_path'] ?? 'assets/img/logo.png');

// Fetch settings (personal notifications & preferences)
$settings = [];
$stmtFetchSettings = $conn->prepare("SELECT setting_key, setting_value FROM user_settings WHERE user_id = :uid");
$stmtFetchSettings->execute(['uid' => $userId]);
$settings = $stmtFetchSettings->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'Consultancy Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $pageTitle; ?> - Rikso</title>
  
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
    body { transition: background 0.3s, color 0.3s; }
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
      <div class="admin-profile-menu" onclick="switchView('profile', event)" style="cursor: pointer;">
        <div class="avatar-placeholder rounded-circle bg-light text-secondary d-flex justify-content-center align-items-center" style="width: 32px; height: 32px;"><i class="bi bi-person-fill"></i></div>
        <div class="admin-profile-info">
          <span class="admin-profile-name fw-medium text-dark" style="font-size: 0.85rem;"><?php echo $ownerName ?: 'Owner'; ?></span>
          <span class="admin-profile-role text-muted" style="font-size: 0.75rem;"><?php echo $consName; ?></span>
        </div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1" style="font-size: 0.8rem; border-radius: 50rem; padding: 0.4rem 1rem; font-weight: 500;">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>
  
  <!-- Toast Container -->
  <div id="managerToastContainer" style="position:fixed;top:1rem;right:1rem;z-index:99999;display:flex;flex-direction:column;gap:0.5rem;"></div>

  <!-- Sidebar -->
  <div class="admin-sidebar">
    <div class="admin-sidebar-user text-center py-4" style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%);">
      <div class="avatar-placeholder rounded-circle bg-light text-secondary mx-auto mb-2 d-flex justify-content-center align-items-center" style="width: 48px; height: 48px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);"><i class="bi bi-building fs-4" style="color:#6c5ce7;"></i></div>
      <h6 class="mb-0 fw-bold text-white"><?php echo $consName; ?></h6>
    </div>

    <div class="admin-nav-label" style="font-size:0.75rem; font-weight:700; color:#a0a0a0; padding:1rem 1.5rem 0.5rem; text-transform:uppercase; letter-spacing:1px;">Navigation</div>
    <ul class="admin-nav">
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link active" onclick="switchView('overview')"><i class="bi bi-grid-1x2"></i> Dashboard</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('companies')"><i class="bi bi-building"></i> Companies</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('recruiters')"><i class="bi bi-person-badge"></i> Recruiter Management</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('candidates')"><i class="bi bi-person-workspace"></i> Candidates</a>
      </li>
      <li class="admin-nav-item">
        <a href="#" class="admin-nav-link" onclick="switchView('vendors')"><i class="bi bi-shop"></i> Vendor Management</a>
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
        <a href="#" class="admin-nav-link" onclick="switchView('settings', event)"><i class="bi bi-gear-fill"></i> Settings</a>
      </li>
    
    </ul>
  </div>

  <!-- Main Content -->
  <div class="admin-main">
    <!-- VIEW CONTAINER -->
    <div class="container-fluid p-4">
      
      <!-- SUB-MODULES INCLUDE -->
      <script>
        var currentSessionUserId = <?php echo (int)($_SESSION['user_id'] ?? 1); ?>;
        var currentSessionRole   = "<?php echo htmlspecialchars($_SESSION['role'] ?? 'employer'); ?>";
      </script>
      <?php 
        include_once __DIR__ . '/includes/consultancy_home.php';
        include_once __DIR__ . '/includes/consultancy_companies.php';
        include_once __DIR__ . '/includes/consultancy_recruiters.php';
        include_once __DIR__ . '/includes/jobs_module.php';
        include_once __DIR__ . '/includes/applications_module.php';

        // ── Candidates module scoped to consultancy ──────────────────────────
        $cRole        = 'employer';
        $cUserId      = $_SESSION['user_id'] ?? null;
        $cConsId      = $consultancyId;
        $cCanCreate   = 1;
        $cCanEdit     = 1;
        $cCanDelete   = 1;
        $cCanExport   = 1;
        $cCanAssign   = 1;
        $cCanMoveStage= 1;
      ?>
      <script>
        window.CAND_CONFIG = {
          role:         "<?= $cRole ?>",
          userId:       <?= (int)$cUserId ?>,
          scopeId:      <?= (int)$cConsId ?>,
          scopeType:    "consultancy",
          canCreate:    <?= $cCanCreate ?>,
          canEdit:      <?= $cCanEdit ?>,
          canDelete:    <?= $cCanDelete ?>,
          canExport:    <?= $cCanExport ?>,
          canAssign:    <?= $cCanAssign ?>,
          canMoveStage: <?= $cCanMoveStage ?>
        };
      </script>
      ?>
      <!-- CANDIDATES VIEW -->
      <div id="view-candidates" class="admin-view">
        <?php include_once __DIR__ . '/includes/candidates_module.php'; ?>
      </div>

      <?php
        // ── Vendor management scoped to consultancy ──────────────────────────
        $vCompId = $consultancyId;
      ?>
      <script>
        window.VEND_CONFIG = {
          role:                 "employer",
          companyId:            <?= (int)$vCompId ?>,
          canDelete:            1,
          canManagePermissions: 0
        };
      </script>
      <!-- VENDORS VIEW -->
      <div id="view-vendors" class="admin-view">
        <?php include_once __DIR__ . '/includes/vendors_module.php'; ?>
      </div>

      <?php
        include_once __DIR__ . '/includes/consultancy_profile.php';
        include_once __DIR__ . '/includes/consultancy_settings.php';
      ?>

    </div>
  </div>

</div>

<!-- JS Routings & Dropdowns logic -->
<script>
  // Toggle sidebar dropdown sub-menus
  document.querySelectorAll('.admin-nav-has-sub').forEach(function(el) {
    el.addEventListener('click', function(e) {
      e.preventDefault();
      var parent = this.parentElement;
      parent.classList.toggle('open');
    });
  });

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

  // Set initial theme on page load
  applyThemePreference("<?= htmlspecialchars($settings['pref_theme'] ?? 'light') ?>");

  // Match Media Listener for system theme change
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    const currentSelect = document.getElementById('settingsThemeSelector')?.value || "<?= htmlspecialchars($settings['pref_theme'] ?? 'light') ?>";
    if (currentSelect === 'system') {
      applyThemePreference('system');
    }
  });

  // Switch between view sections (full lazy-load version)
  function switchView(viewId, e = null) {
    if (e) { e.preventDefault(); e.stopPropagation(); }

    // Hide all views
    document.querySelectorAll('.admin-view').forEach(v => v.classList.remove('active'));
    const el = document.getElementById('view-' + viewId);
    if (el) el.classList.add('active');

    // Set active link highlight
    document.querySelectorAll('.admin-nav-link, .admin-subnav-link').forEach(l => l.classList.remove('active'));
    const activeLink = document.querySelector(`[onclick*="switchView('${viewId}'"]`) || document.querySelector(`[onclick*="switchView('${viewId}')"]`);
    if (activeLink) {
      activeLink.classList.add('active');
      const parentSubnav = activeLink.closest('.admin-subnav');
      if (parentSubnav) parentSubnav.parentElement.classList.add('open');
    }

    // Lazy-load module content
    switch(viewId) {
      case 'companies':
        if (typeof loadConsCompanies === 'function') loadConsCompanies();
        break;
      case 'recruiters':
        if (typeof consLoadRecruiters === 'function') consLoadRecruiters();
        break;
      case 'candidates':
        if (typeof fetchAndRenderCandidates === 'function') { fetchAndRenderCandidates(); fetchAnalytics(); }
        break;
      case 'vms':
      case 'vendors':
        if (typeof vmsInit === 'function') vmsInit();
        break;
      // Jobs sub-views
      case 'jobs-all':      if (typeof loadJobsTable === 'function') loadJobsTable('all');      break;
      case 'jobs-active':   if (typeof loadJobsTable === 'function') loadJobsTable('Active');   break;
      case 'jobs-draft':    if (typeof loadJobsTable === 'function') loadJobsTable('Draft');    break;
      case 'jobs-closed':   if (typeof loadJobsTable === 'function') loadJobsTable('Closed');   break;
      case 'jobs-archived': if (typeof loadJobsTable === 'function') loadJobsTable('Archived'); break;
      case 'jobs-analytics': if (typeof initAnalyticsCharts === 'function') initAnalyticsCharts(); break;
      case 'jobs-reports':  break;
      // Applications sub-views
      case 'apps-all':        if (typeof loadAppsTable === 'function') loadAppsTable(); break;
      case 'apps-pipeline':   if (typeof loadAppsTable === 'function') loadAppsTable(); break;
      case 'apps-interviews': if (typeof loadAppsTable === 'function') loadAppsTable(); break;
      case 'apps-offers':     if (typeof loadAppsTable === 'function') loadAppsTable(); break;
      case 'apps-placements': if (typeof loadAppsTable === 'function') loadAppsTable(); break;
      case 'apps-analytics':  if (typeof initAppsCharts === 'function') initAppsCharts(); break;
      case 'apps-reports':    break;
    }
  }

  // Toast Notification System
  function showToast(msg, type='success') {
    const container = document.getElementById('managerToastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show shadow-sm border-0`;
    toast.style.margin = '0';
    toast.style.borderRadius = '0.5rem';
    toast.style.fontSize = '0.85rem';
    toast.style.fontWeight = '500';
    toast.innerHTML = `
      <div class="d-flex align-items-center gap-2">
        <i class="bi ${type === 'error' ? 'bi-exclamation-circle-fill' : 'bi-check-circle-fill'}"></i>
        <div>${msg}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" style="padding:0.85rem 1rem;"></button>
      </div>`;
    container.appendChild(toast);
    setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => toast.remove(), 150);
    }, 4000);
  }

  // Escape HTML helper
  function escapeHtml(str) {
    if (!str) return '';
    return str.toString()
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
