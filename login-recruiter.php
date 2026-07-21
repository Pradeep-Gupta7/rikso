<?php
$pageTitle  = 'Recruiter Partner Login';
$activePage = 'login';
include 'includes/header.php';
?>

<!-- ======== RECRUITER LOGIN HERO ======== -->
<section class="auth-hero-section auth-hero-recruiter">
  <div class="auth-hero-blob auth-hero-blob-1"></div>
  <div class="auth-hero-blob auth-hero-blob-2"></div>
  <div class="auth-hero-blob auth-hero-blob-3"></div>

  <div class="container-rikso section-padding position-relative" style="z-index:2;">
    <div class="row g-5 align-items-center justify-content-center">

      <!-- LEFT: Branding Panel -->
      <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-brand-panel auth-brand-recruiter rk-fade-up">
          <div class="auth-brand-icon">
            <i class="bi bi-person-workspace"></i>
          </div>
          <h2 class="auth-brand-title">Recruiter Partner Portal</h2>
          <p class="auth-brand-subtitle">
            Join our recruiter network, access assigned jobs, submit candidates, and earn commissions on successful placements.
          </p>
          <div class="auth-features-list">
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-recruiter"><i class="bi bi-briefcase-fill"></i></div>
              <div>
                <strong>Access Assigned Jobs</strong>
                <span>View and work on jobs assigned by employers</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-recruiter"><i class="bi bi-person-plus-fill"></i></div>
              <div>
                <strong>Submit Candidates</strong>
                <span>Source and submit qualified candidates directly</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-recruiter"><i class="bi bi-bar-chart-line-fill"></i></div>
              <div>
                <strong>Track Candidate Status</strong>
                <span>Real-time tracking of your candidate submissions</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-recruiter"><i class="bi bi-cash-stack"></i></div>
              <div>
                <strong>Commission Dashboard</strong>
                <span>Track earnings & earned commissions transparently</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-recruiter"><i class="bi bi-trophy-fill"></i></div>
              <div>
                <strong>Performance Scores</strong>
                <span>Build your reputation with performance metrics</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT: Login/Signup Card -->
      <div class="col-lg-5 col-md-8 col-12">
        <div class="auth-card auth-card-recruiter rk-fade-up rk-delay-1">
          <!-- Tab Switch -->
          <div class="auth-tab-bar auth-tab-bar-recruiter">
            <button class="auth-tab active" data-tab="login" id="rec-login-tab">Sign In</button>
            <button class="auth-tab" data-tab="signup" id="rec-signup-tab">Sign Up</button>
          </div>

          <!-- LOGIN FORM -->
          <form class="auth-form" id="recruiter-login-form" autocomplete="off">
            <div class="auth-form-header">
              <h3>Welcome back</h3>
              <p>Sign in to your recruiter partner account</p>
            </div>

            <div class="auth-field">
              <label for="rec-login-email">Email Address</label>
              <div class="auth-input-wrap">
                <i class="bi bi-envelope"></i>
                <input type="email" id="rec-login-email" placeholder="you@agency.com" required>
              </div>
            </div>

            <div class="auth-field">
              <label for="rec-login-password">Password</label>
              <div class="auth-input-wrap">
                <i class="bi bi-lock"></i>
                <input type="password" id="rec-login-password" placeholder="Enter your password" required>
                <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
              </div>
            </div>

            <div class="auth-extras">
              <label class="auth-remember">
                <input type="checkbox" id="rec-remember"> <span>Remember me</span>
              </label>
              <a href="#" class="auth-forgot">Forgot password?</a>
            </div>

            <button type="submit" class="auth-submit-btn auth-submit-recruiter" id="recruiter-login-btn" onclick="event.preventDefault(); if(document.getElementById('rec-login-email').value === 'superadmin@gmail.com') { window.location.href = 'dashboard.php'; } else { alert('Please use superadmin@gmail.com to access the dashboard.'); }">
              <span>Sign In</span>
              <i class="bi bi-arrow-right"></i>
            </button>
          </form>

          <!-- SIGNUP FORM -->
          <form class="auth-form" id="recruiter-signup-form" style="display:none;" autocomplete="off">
            <div class="auth-form-header">
              <h3>Join as Recruiter Partner</h3>
              <p>Start earning through placements</p>
            </div>

            <!-- Step Indicator -->
            <div class="auth-steps" id="rec-step-indicator">
              <div class="auth-step active" data-step="1">
                <div class="auth-step-dot auth-step-dot-recruiter">1</div>
                <span>Account</span>
              </div>
              <div class="auth-step-line auth-step-line-recruiter"></div>
              <div class="auth-step" data-step="2">
                <div class="auth-step-dot auth-step-dot-recruiter">2</div>
                <span>KYC</span>
              </div>
              <div class="auth-step-line auth-step-line-recruiter"></div>
              <div class="auth-step" data-step="3">
                <div class="auth-step-dot auth-step-dot-recruiter">3</div>
                <span>Agreement</span>
              </div>
            </div>

            <!-- Step 1: Account Info -->
            <div class="auth-step-content active" id="rec-step-1">
              <div class="auth-field">
                <label for="rec-signup-name">Full Name</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-person"></i>
                  <input type="text" id="rec-signup-name" placeholder="Full Name" required>
                </div>
              </div>
              <div class="auth-field">
                <label for="rec-signup-email">Email Address</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-envelope"></i>
                  <input type="email" id="rec-signup-email" placeholder="you@agency.com" required>
                </div>
              </div>
              <div class="auth-field">
                <label for="rec-signup-phone">Phone Number</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-phone"></i>
                  <input type="tel" id="rec-signup-phone" placeholder="+91 9876543210" required>
                </div>
              </div>
              <div class="auth-field">
                <label for="rec-signup-password">Password</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-lock"></i>
                  <input type="password" id="rec-signup-password" placeholder="Min 8 characters" required minlength="8">
                  <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="auth-pw-strength" id="rec-pw-strength">
                  <div class="auth-pw-bar"><div class="auth-pw-bar-fill"></div></div>
                  <span class="auth-pw-label">Password strength</span>
                </div>
              </div>
              <div class="auth-field">
                <label for="rec-type">Recruiter Type</label>
                <div class="auth-input-wrap auth-select-wrap">
                  <i class="bi bi-diagram-3"></i>
                  <select id="rec-type" required>
                    <option value="" disabled selected>Select type</option>
                    <option>Freelance Recruiter</option>
                    <option>Staffing Agency</option>
                    <option>Recruitment Firm</option>
                    <option>Independent Consultant</option>
                  </select>
                </div>
              </div>
              <button type="button" class="auth-submit-btn auth-submit-recruiter" onclick="recNextStep(2)">
                <span>Continue</span><i class="bi bi-arrow-right"></i>
              </button>
            </div>

            <!-- Step 2: KYC Verification -->
            <div class="auth-step-content" id="rec-step-2">
              <div class="auth-kyc-header">
                <div class="auth-kyc-icon"><i class="bi bi-shield-fill-check"></i></div>
                <h4>KYC Verification</h4>
                <p>Complete identity verification to access the recruiter network</p>
              </div>

              <div class="auth-field">
                <label for="rec-id-type">ID Document Type</label>
                <div class="auth-input-wrap auth-select-wrap">
                  <i class="bi bi-card-heading"></i>
                  <select id="rec-id-type" required>
                    <option value="" disabled selected>Select document type</option>
                    <option>Aadhaar Card</option>
                    <option>PAN Card</option>
                    <option>Passport</option>
                    <option>Driving License</option>
                    <option>Voter ID</option>
                  </select>
                </div>
              </div>

              <div class="auth-field">
                <label for="rec-id-number">Document Number</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-hash"></i>
                  <input type="text" id="rec-id-number" placeholder="Enter document number" required>
                </div>
              </div>

              <div class="auth-upload-zone auth-upload-zone-sm" id="rec-kyc-upload-zone">
                <div class="auth-upload-icon-sm">
                  <i class="bi bi-cloud-arrow-up-fill"></i>
                </div>
                <p>Upload ID Document (front)</p>
                <span class="auth-upload-formats">Supports JPG, PNG, PDF (Max 3MB)</span>
                <input type="file" id="rec-kyc-file" accept=".jpg,.jpeg,.png,.pdf" hidden>
                <button type="button" class="auth-upload-btn auth-upload-btn-sm" onclick="document.getElementById('rec-kyc-file').click()">
                  <i class="bi bi-folder2-open"></i> Browse
                </button>
                <div class="auth-upload-preview" id="rec-kyc-preview" style="display:none;">
                  <i class="bi bi-file-earmark-check-fill"></i>
                  <span id="rec-kyc-file-name">document.pdf</span>
                  <button type="button" class="auth-upload-remove" id="rec-kyc-remove"><i class="bi bi-x-lg"></i></button>
                </div>
              </div>

              <div class="auth-field" id="rec-agency-section" style="display:none;">
                <label for="rec-gst">GST Number (for agencies)</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-receipt"></i>
                  <input type="text" id="rec-gst" placeholder="Enter GST number (optional)">
                </div>
              </div>

              <div class="d-flex gap-3">
                <button type="button" class="auth-back-btn" onclick="recNextStep(1)">
                  <i class="bi bi-arrow-left"></i><span>Back</span>
                </button>
                <button type="button" class="auth-submit-btn auth-submit-recruiter flex-grow-1" onclick="recNextStep(3)">
                  <span>Continue</span><i class="bi bi-arrow-right"></i>
                </button>
              </div>
            </div>

            <!-- Step 3: Agreement Acceptance -->
            <div class="auth-step-content" id="rec-step-3">
              <div class="auth-agreement-box">
                <div class="auth-agreement-icon">
                  <i class="bi bi-file-earmark-text-fill"></i>
                </div>
                <h4>Partner Agreement</h4>
                <div class="auth-agreement-scroll" id="rec-agreement-text">
                  <h5>RIKSO Recruiter Partner Agreement</h5>
                  <p><strong>Effective Date:</strong> Upon acceptance</p>
                  <p>This Recruiter Partner Agreement ("Agreement") is entered into between Rikso ("Company") and the Recruiter Partner ("Partner").</p>

                  <p><strong>1. Scope of Services</strong><br>
                  The Partner agrees to source, screen, and submit qualified candidates for job positions listed on the Rikso platform in accordance with the Company's guidelines.</p>

                  <p><strong>2. Commission Structure</strong><br>
                  The Partner will earn commissions on successful placements as defined in the commission schedule. Payments will be processed within 30 days of candidate's joining date.</p>

                  <p><strong>3. Confidentiality</strong><br>
                  The Partner agrees to maintain strict confidentiality of all employer and candidate information accessed through the platform.</p>

                  <p><strong>4. Code of Conduct</strong><br>
                  The Partner will adhere to ethical recruitment practices, non-discrimination policies, and all applicable labor laws.</p>

                  <p><strong>5. Termination</strong><br>
                  Either party may terminate this Agreement with 30 days written notice. Outstanding commissions will be settled within 45 days of termination.</p>
                </div>
              </div>

              <div class="auth-field">
                <label class="auth-checkbox-label">
                  <input type="checkbox" id="rec-agree-terms" required>
                  <span>I have read and agree to the <strong>Recruiter Partner Agreement</strong></span>
                </label>
              </div>
              <div class="auth-field">
                <label class="auth-checkbox-label">
                  <input type="checkbox" id="rec-agree-privacy" required>
                  <span>I agree to Rikso's <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                </label>
              </div>
              <div class="auth-field">
                <label class="auth-checkbox-label">
                  <input type="checkbox" id="rec-agree-code" required>
                  <span>I agree to follow the <strong>Code of Conduct</strong> and ethical recruitment practices</span>
                </label>
              </div>

              <div class="d-flex gap-3">
                <button type="button" class="auth-back-btn" onclick="recNextStep(2)">
                  <i class="bi bi-arrow-left"></i><span>Back</span>
                </button>
                <button type="submit" class="auth-submit-btn auth-submit-recruiter flex-grow-1" id="recruiter-create-btn">
                  <span>Join as Partner</span><i class="bi bi-check-lg"></i>
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
