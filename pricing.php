<?php
$pageTitle  = 'Pricing';
$activePage = 'pricing';
include 'includes/header.php';

$plans = [
  [
    'name'      => 'Starter',
    'price'     => '$2',
    'period'    => '/ user / month',
    'badge'     => null,
    'features'  => ['Basic ATS features', 'Job posting & candidate tracking', 'Limited users', 'Email support'],
    'best'      => 'Best for startups',
    'highlight' => false,
  ],
  [
    'name'      => 'Growth',
    'price'     => '$5–$7',
    'period'    => '/ user / month',
    'badge'     => 'Most Popular 🔥',
    'features'  => ['Full ATS features', 'Vendor & sub-vendor management', 'Interview scheduling', 'Pipeline tracking', 'Basic analytics'],
    'best'      => 'Best for SMBs & agencies',
    'highlight' => true,
  ],
  [
    'name'      => 'Pro',
    'price'     => '$10–$15',
    'period'    => '/ user / month',
    'badge'     => null,
    'features'  => ['Advanced analytics', 'Automation workflows', 'Recruiter performance dashboard', 'Multi-client management', 'Priority support'],
    'best'      => 'Best for scaling teams',
    'highlight' => false,
  ],
  [
    'name'      => 'Enterprise',
    'price'     => '$99+',
    'period'    => '/ month',
    'badge'     => null,
    'features'  => ['Unlimited users', 'Custom workflows', 'API integrations', 'Dedicated support', 'White-label options'],
    'best'      => 'Best for enterprises & large staffing firms',
    'highlight' => false,
  ],
];
?>

<section class="section-padding">
  <div class="container-rikso">
    <div class="text-center mb-5 rk-fade-up">
      <h1 class="font-heading fw-bold mb-3" style="font-size:clamp(2rem,5vw,3rem);">
        Simple. Scalable. <span class="gradient-text">Startup-Friendly</span> Pricing
      </h1>
      <p class="text-muted-fg" style="font-size:1.125rem;">
        Up to 50% more affordable than traditional ATS platforms.
      </p>
    </div>

    <div class="row g-4">
      <?php foreach ($plans as $i => $p): ?>
        <div class="col-sm-6 col-lg-3 rk-fade-up rk-delay-<?php echo ($i % 4) + 1; ?>">
          <div class="pricing-card <?php echo $p['highlight'] ? 'highlight' : ''; ?> h-100">
            <?php if ($p['badge']): ?>
              <span class="pricing-badge"><?php echo $p['badge']; ?></span>
            <?php endif; ?>

            <h3 class="font-heading fw-bold" style="font-size:1.125rem;"><?php echo $p['name']; ?></h3>

            <div class="mt-3 mb-1">
              <span class="pricing-price"><?php echo $p['price']; ?></span>
              <span class="pricing-period ms-1"><?php echo $p['period']; ?></span>
            </div>
            <p class="pricing-best mb-4"><?php echo $p['best']; ?></p>

            <ul class="pricing-features mb-4">
              <?php foreach ($p['features'] as $f): ?>
                <li>
                  <i class="bi bi-check-circle-fill"></i>
                  <?php echo $f; ?>
                </li>
              <?php endforeach; ?>
            </ul>

            <a href="contact.php" class="btn <?php echo $p['highlight'] ? 'btn-cta' : 'btn-outline-secondary'; ?> w-100 mt-auto">
              Get Started <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
