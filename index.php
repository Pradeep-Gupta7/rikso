<?php
$pageTitle  = 'Hire Faster, Scale Smarter';
$activePage = 'home';
include 'includes/header.php';
?>

<!-- ======== HERO ======== -->
<section class="hero-section">
  <div class="hero-blob hero-blob-1"></div>
  <div class="hero-blob hero-blob-2"></div>

  <div class="container-rikso section-padding text-center position-relative" style="z-index:2;">
    <div class="rk-fade-up">
      <span class="hero-badge">Start hiring at just $2 per user</span>
    </div>

    <h1 class="hero-title rk-fade-up rk-delay-1">
      Hire Faster. Scale Smarter.<br>
      <span class="gradient-text">Manage Hiring Effortlessly.</span>
    </h1>

    <p class="hero-subtitle rk-fade-up rk-delay-2">
      Rikso is a modern, AI-ready Applicant Tracking System built for startups, SMBs, and recruitment agencies to streamline hiring, manage vendors, and scale operations.
    </p>

    <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center rk-fade-up rk-delay-3">
      <a href="pricing.php" class="btn btn-hero">
        Start Free Trial <i class="bi bi-arrow-right ms-1"></i>
      </a>
      <a href="contact.php" class="btn btn-hero-outline">
        Book a Demo
      </a>
    </div>
  </div>
</section>

<!-- ======== STATS ======== -->
<section class="stats-section">
  <div class="container-rikso py-5">
    <div class="row g-4 text-center">
      <?php
      $stats = [
        ['value' => '100K+', 'label' => 'Talent Pool'],
        ['value' => '200+',  'label' => 'Hiring Partners'],
        ['value' => '3X',    'label' => 'Faster Hiring'],
        ['value' => '50%',   'label' => 'Cost Reduction'],
      ];
      foreach ($stats as $i => $s): ?>
        <div class="col-6 col-md-3 rk-fade-up rk-delay-<?php echo ($i % 4) + 1; ?>">
          <div class="stat-value gradient-text"><?php echo $s['value']; ?></div>
          <div class="stat-label"><?php echo $s['label']; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======== VALUE PROPOSITION ======== -->
<section class="bg-section-alt section-padding">
  <div class="container-rikso">
    <div class="text-center mb-5 rk-fade-up">
      <h2 class="font-heading fw-bold mb-3">
        Everything You Need to Hire — <span class="gradient-text">In One Platform</span>
      </h2>
      <p class="text-muted-fg mx-auto" style="max-width:42rem; font-size:1.125rem;">
        Rikso simplifies your entire recruitment lifecycle — from job creation to candidate deployment.
      </p>
    </div>

    <div class="row g-4">
      <?php
      $highlights = [
        ['icon' => 'bi-people-fill',       'text' => 'Built for Startups, SMBs & Agencies'],
        ['icon' => 'bi-lightning-charge-fill', 'text' => 'End-to-End Hiring Workflow'],
        ['icon' => 'bi-globe2',            'text' => 'Affordable Global Pricing'],
        ['icon' => 'bi-graph-down-arrow',  'text' => 'Faster Hiring Turnaround'],
      ];
      foreach ($highlights as $i => $h): ?>
        <div class="col-sm-6 col-lg-3 rk-fade-up rk-delay-<?php echo ($i % 4) + 1; ?>">
          <div class="rk-card h-100">
            <div class="rk-icon-box">
              <i class="bi <?php echo $h['icon']; ?>"></i>
            </div>
            <p class="font-heading fw-semibold mb-0"><?php echo $h['text']; ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======== WHY RIKSO ======== -->
<section class="section-padding">
  <div class="container-rikso">
    <div class="row g-5 align-items-center">
      <div class="col-md-6 rk-fade-up">
        <h2 class="font-heading fw-bold mb-4">
          Why <span class="gradient-text">Rikso</span>?
        </h2>
        <p class="text-muted-fg mb-4" style="font-size:1.125rem;">
          Most ATS platforms are expensive, complex, and not built for real hiring workflows. Rikso is different.
        </p>
        <div>
          <?php
          $reasons = ['Simple to use', 'Cost-effective', 'Built for execution, not just tracking', 'Designed for India & global markets'];
          foreach ($reasons as $r): ?>
            <div class="rk-check-item">
              <i class="bi bi-check-circle-fill"></i>
              <span><?php echo $r; ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-md-6 rk-fade-up rk-delay-1">
        <div class="rk-card text-center p-5">
          <div class="gradient-text font-heading fw-bold" style="font-size:3rem;">$2</div>
          <p class="text-muted-fg mb-1">per user / month</p>
          <p class="text-muted-fg mb-0" style="font-size:0.875rem;">Starting price</p>
          <div class="rk-info-box mt-4">
            <p class="font-heading fw-semibold mb-0" style="font-size:0.875rem;">Up to 50% more affordable than traditional ATS platforms</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ======== HOW IT WORKS ======== -->
<section class="bg-section-alt section-padding">
  <div class="container-rikso">
    <h2 class="font-heading fw-bold text-center mb-5 rk-fade-up">
      How It <span class="gradient-text">Works</span>
    </h2>
    <div class="row g-4">
      <?php
      $steps = [
        ['step' => '01', 'title' => 'Create Job',          'desc' => 'Add job requirements and assign recruiters.'],
        ['step' => '02', 'title' => 'Source Candidates',    'desc' => 'Use your database or vendors.'],
        ['step' => '03', 'title' => 'Manage Pipeline',      'desc' => 'Track candidates across hiring stages.'],
        ['step' => '04', 'title' => 'Interview & Select',   'desc' => 'Schedule and evaluate candidates.'],
        ['step' => '05', 'title' => 'Hire & Deploy',        'desc' => 'Close positions faster and efficiently.'],
      ];
      foreach ($steps as $i => $s): ?>
        <div class="col-sm-6 col-lg text-center rk-fade-up rk-delay-<?php echo ($i % 4) + 1; ?>">
          <div class="step-circle"><?php echo $s['step']; ?></div>
          <h3 class="font-heading fw-semibold mb-2" style="font-size:1rem;"><?php echo $s['title']; ?></h3>
          <p class="text-muted-fg" style="font-size:0.875rem;"><?php echo $s['desc']; ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======== COMPARISON TABLE ======== -->
<section class="section-padding">
  <div class="container-rikso" style="max-width:48rem;">
    <h2 class="font-heading fw-bold text-center mb-5 rk-fade-up">
      Rikso vs <span class="gradient-text">Others</span>
    </h2>

    <div class="rk-card overflow-hidden p-0 rk-fade-up rk-delay-1">
      <!-- Header -->
      <div class="row g-0 rk-table-header">
        <div class="col-4 p-3 font-heading fw-semibold" style="font-size:0.875rem;">Feature</div>
        <div class="col-4 p-3 text-center font-heading fw-semibold" style="font-size:0.875rem;">Rikso</div>
        <div class="col-4 p-3 text-center font-heading fw-semibold" style="font-size:0.875rem;">Traditional ATS</div>
      </div>
      <!-- Rows -->
      <?php
      $comparisons = [
        ['feature' => 'Pricing',              'rikso' => 'Very Affordable', 'other' => 'Expensive'],
        ['feature' => 'Ease of Use',          'rikso' => 'High',            'other' => 'Medium'],
        ['feature' => 'Vendor Management',    'rikso' => 'Yes',             'other' => 'No'],
        ['feature' => 'Built for Real Hiring', 'rikso' => 'Yes',            'other' => 'Limited'],
        ['feature' => 'ROI',                  'rikso' => 'High',            'other' => 'Medium'],
      ];
      foreach ($comparisons as $i => $c): ?>
        <div class="row g-0 <?php echo $i % 2 === 0 ? '' : 'rk-table-row-alt'; ?>" style="font-size:0.875rem;">
          <div class="col-4 p-3 fw-medium"><?php echo $c['feature']; ?></div>
          <div class="col-4 p-3 text-center text-accent fw-semibold"><?php echo $c['rikso']; ?></div>
          <div class="col-4 p-3 text-center text-muted-fg"><?php echo $c['other']; ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======== TESTIMONIALS ======== -->
<section class="bg-section-alt section-padding">
  <div class="container-rikso" style="max-width:56rem;">
    <h2 class="font-heading fw-bold text-center mb-5 rk-fade-up">
      What Our Users <span class="gradient-text">Say</span>
    </h2>

    <div class="row g-4">
      <?php
      $testimonials = [
        'Rikso helped us reduce hiring time by 50% and improved our recruiter productivity.',
        'Managing vendors and candidates in one place has completely transformed our hiring process.',
      ];
      foreach ($testimonials as $i => $t): ?>
        <div class="col-md-6 rk-fade-up rk-delay-<?php echo $i + 1; ?>">
          <div class="testimonial-card">
            <div class="testimonial-stars mb-3">
              <?php for ($j = 0; $j < 5; $j++): ?>
                <i class="bi bi-star-fill"></i>
              <?php endfor; ?>
            </div>
            <p class="fst-italic mb-0" style="line-height:1.7;">"<?php echo $t; ?>"</p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ======== BOTTOM CTA ======== -->
<section class="hero-section">
  <div class="container-rikso section-padding text-center position-relative" style="z-index:2;">
    <h2 class="font-heading fw-bold mb-4 rk-fade-up" style="color:#fff; font-size:clamp(1.75rem,4vw,2.5rem);">
      Start Hiring Smarter Today
    </h2>
    <div class="rk-fade-up rk-delay-1">
      <a href="pricing.php" class="btn btn-hero">
        Try Rikso for Free <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
