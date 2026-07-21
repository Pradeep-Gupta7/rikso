<?php
$pageTitle  = 'Solutions';
$activePage = 'solutions';
include 'includes/header.php';

$solutions = [
  ['icon' => 'bi-rocket-takeoff-fill', 'title' => 'For Startups',              'desc' => 'Hire faster without building a large HR team.'],
  ['icon' => 'bi-building-fill',       'title' => 'For SMBs',                  'desc' => 'Reduce hiring costs and improve efficiency.'],
  ['icon' => 'bi-buildings',           'title' => 'For Enterprises',            'desc' => 'Manage large-scale hiring with structured workflows.'],
  ['icon' => 'bi-handshake-fill',      'title' => 'For Recruitment Agencies',   'desc' => 'Manage clients, candidates, and vendors in one platform.'],
  ['icon' => 'bi-people-fill',         'title' => 'For Staffing Firms',         'desc' => 'Scale contract hiring and deployment operations.'],
];

$useCases = ['IT Hiring', 'Non-IT Hiring', 'Bulk Hiring', 'Campus Hiring', 'Contract Staffing'];
?>

<section class="section-padding">
  <div class="container-rikso">
    <div class="text-center mb-5 rk-fade-up">
      <h1 class="font-heading fw-bold mb-3" style="font-size:clamp(2rem,5vw,3rem);">
        Solutions for <span class="gradient-text">Every Team</span>
      </h1>
    </div>

    <div class="row g-4 mb-5">
      <?php foreach ($solutions as $i => $s): ?>
        <div class="col-sm-6 col-lg-4 rk-fade-up rk-delay-<?php echo ($i % 3) + 1; ?>">
          <div class="rk-card h-100 p-4">
            <div class="rk-icon-box">
              <i class="bi <?php echo $s['icon']; ?>"></i>
            </div>
            <h3 class="font-heading fw-bold mb-2" style="font-size:1.25rem;"><?php echo $s['title']; ?></h3>
            <p class="text-muted-fg mb-0"><?php echo $s['desc']; ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Use Cases -->
    <div class="text-center rk-fade-up">
      <h2 class="font-heading fw-bold mb-4">Use Cases</h2>
      <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
        <?php foreach ($useCases as $uc): ?>
          <span class="use-case-badge"><?php echo $uc; ?></span>
        <?php endforeach; ?>
      </div>
      <a href="contact.php" class="btn btn-cta btn-lg">
        Get Started <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
