<?php
$pageTitle  = 'About Us';
$activePage = 'about';
include 'includes/header.php';
?>

<section class="section-padding">
  <div class="container-rikso" style="max-width:56rem;">
    <div class="rk-fade-up">
      <h1 class="font-heading fw-bold mb-4" style="font-size:clamp(2rem,5vw,3rem);">
        Who We <span class="gradient-text">Are</span>
      </h1>
      <p class="text-muted-fg mb-5" style="font-size:1.125rem; line-height:1.8;">
        Rikso is a next-generation Applicant Tracking System built under the DIJIT ecosystem to solve fragmented and inefficient hiring processes. We are building a unified hiring infrastructure that connects companies, recruiters, vendors, and talent into one seamless platform.
      </p>
    </div>

    <div class="row g-4 mt-3">
      <!-- Vision -->
      <div class="col-md-6 rk-fade-up">
        <div class="rk-card h-100 p-4">
          <div class="rk-icon-box">
            <i class="bi bi-eye-fill"></i>
          </div>
          <h3 class="font-heading fw-bold mb-3" style="font-size:1.25rem;">Our Vision</h3>
          <p class="text-muted-fg mb-0">
            To become the global hiring operating system powering millions of hires across industries.
          </p>
        </div>
      </div>

      <!-- Mission -->
      <div class="col-md-6 rk-fade-up rk-delay-1">
        <div class="rk-card h-100 p-4">
          <div class="rk-icon-box">
            <i class="bi bi-crosshair"></i>
          </div>
          <h3 class="font-heading fw-bold mb-3" style="font-size:1.25rem;">Our Mission</h3>
          <p class="text-muted-fg mb-0">
            To simplify and scale hiring using technology, data, and a strong talent network.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
