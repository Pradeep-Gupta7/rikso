<?php
/**
 * Rikso — Shared Header
 * Bootstrap 5 + PHP
 *
 * Usage: Set $pageTitle and $activePage before including this file.
 *   $pageTitle  = 'About';
 *   $activePage = 'about';
 *   include 'includes/header.php';
 */

if (!isset($pageTitle))
  $pageTitle = 'Rikso';
if (!isset($activePage))
  $activePage = 'home';

// Load settings from config
$settingsFile = __DIR__ . '/settings.json';
$sysSettings = [];
if (file_exists($settingsFile)) {
  $sysSettings = json_decode(file_get_contents($settingsFile), true) ?? [];
}

$webName = $sysSettings['website_name'] ?? 'Rikso | Modern ATS Platform';
$webTitle = $sysSettings['website_title'] ?? 'Rikso | Modern ATS Platform';
$webDesc = $sysSettings['website_description'] ?? 'Rikso is a modern AI-ready Applicant Tracking System for startups, SMBs & agencies.';
$webAuthor = $sysSettings['author'] ?? 'Rikso';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/x-icon" href="assets/img/favicon3.ico">

  <title><?php echo htmlspecialchars($pageTitle); ?> – <?php echo htmlspecialchars($webTitle); ?></title>
  <meta name="description" content="<?php echo htmlspecialchars($webDesc); ?>">
  <meta name="author" content="<?php echo htmlspecialchars($webAuthor); ?>">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?> – <?php echo htmlspecialchars($webTitle); ?>">
  <meta property="og:description" content="<?php echo htmlspecialchars($webDesc); ?>">

  <!-- Twitter -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?> – <?php echo htmlspecialchars($webTitle); ?>">
  <meta name="twitter:description" content="<?php echo htmlspecialchars($webDesc); ?>">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link href="assets/css/rikso.css" rel="stylesheet">
  <link href="assets/css/auth.css" rel="stylesheet">
</head>

<body>

  <!-- ======== NAVBAR ======== -->
  <nav class="navbar navbar-expand-md rikso-navbar">
    <div class="container-rikso d-flex align-items-center justify-content-between" style="height:64px;">
      <a class="navbar-brand" href="index.php">
        <img src="assets/img/logo.png" alt="Rikso Logo" height="40">
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#riksoNavCollapse"
        aria-controls="riksoNavCollapse" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse justify-content-end" id="riksoNavCollapse">
        <ul class="navbar-nav align-items-md-center gap-md-1 mt-3 mt-md-0">
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'home' ? 'active' : ''; ?>" href="index.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'about' ? 'active' : ''; ?>" href="about.php">About</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'features' ? 'active' : ''; ?>"
              href="features.php">Features</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'solutions' ? 'active' : ''; ?>"
              href="solutions.php">Solutions</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'pricing' ? 'active' : ''; ?>" href="pricing.php">Pricing</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'contact' ? 'active' : ''; ?>" href="contact.php">Contact</a>
          </li>
          <li class="nav-item ms-md-2 mt-2 mt-md-0 d-flex align-items-center gap-2">
            <a class="btn btn-sm rounded-pill d-flex align-items-center gap-2 px-3 py-1" href="post-job.php" style="background-color: #000; border: 1px solid #333; color: #fff; text-decoration: none;">
              <span class="fw-medium">Post a job</span>
              <span class="badge rounded-pill px-2" style="background-color: #198754; font-size: 0.65rem; padding-top: 0.35em; padding-bottom: 0.35em;">FREE</span>
            </a>
            <a class="btn btn-outline-secondary btn-sm" href="login.php">Log In</a>
            <a class="btn btn-cta btn-sm" href="demo.php">Schedule a Demo</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- ======== MAIN CONTENT ======== -->
  <main class="rk-main">