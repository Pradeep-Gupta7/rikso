<?php
$pageTitle  = 'Features';
$activePage = 'features';
include 'includes/header.php';

$features = [
  [
    'icon'  => 'bi-people-fill',
    'title' => 'Candidate Management',
    'items' => ['Centralized candidate database', 'Resume parsing', 'Profile tracking', 'Talent pipeline visibility'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-briefcase-fill',
    'title' => 'Job & Requirement Management',
    'items' => ['Create and manage job roles', 'Client-wise requirement tracking', 'Custom hiring workflows'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-diagram-3-fill',
    'title' => 'Vendor & Sub-Vendor Management',
    'items' => ['Manage multiple vendors in one place', 'Track submissions and performance', 'Improve hiring efficiency', 'Control hiring pipeline'],
    'usp'   => true,
  ],
  [
    'icon'  => 'bi-calendar-event-fill',
    'title' => 'Interview Scheduling',
    'items' => ['Automated scheduling', 'Candidate coordination', 'Status tracking'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-activity',
    'title' => 'Recruiter Dashboard',
    'items' => ['Track recruiter performance', 'Monitor daily activity', 'Manage hiring pipelines'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-bar-chart-line-fill',
    'title' => 'Analytics & Reports',
    'items' => ['Time-to-hire tracking', 'Hiring funnel visibility', 'Performance insights'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-chat-square-text-fill',
    'title' => 'Collaboration Tools',
    'items' => ['Team communication', 'Notes & feedback', 'Role-based access'],
    'usp'   => false,
  ],
  [
    'icon'  => 'bi-phone-fill',
    'title' => 'Mobile Ready',
    'items' => ['Access anywhere', 'Fully responsive platform'],
    'usp'   => false,
  ],
];
?>

<section class="section-padding">
  <div class="container-rikso">
    <div class="text-center mb-5 rk-fade-up">
      <h1 class="font-heading fw-bold mb-3" style="font-size:clamp(2rem,5vw,3rem);">
        Powerful <span class="gradient-text">Features</span>
      </h1>
      <p class="text-muted-fg mx-auto" style="max-width:42rem; font-size:1.125rem;">
        Everything you need to streamline your hiring process from end to end.
      </p>
    </div>

    <div class="row g-4">
      <?php foreach ($features as $i => $f): ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 rk-fade-up rk-delay-<?php echo ($i % 4) + 1; ?>">
          <div class="rk-card h-100 <?php echo $f['usp'] ? 'rk-card-usp' : ''; ?>">
            <?php if ($f['usp']): ?>
              <span class="text-accent fw-semibold" style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em;">USP</span>
            <?php endif; ?>
            <div class="rk-icon-box-sm my-2">
              <i class="bi <?php echo $f['icon']; ?>"></i>
            </div>
            <h3 class="font-heading fw-semibold mb-3" style="font-size:1rem;"><?php echo $f['title']; ?></h3>
            <ul class="list-unstyled mb-0">
              <?php foreach ($f['items'] as $item): ?>
                <li class="text-muted-fg mb-1" style="font-size:0.875rem;">• <?php echo $item; ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
