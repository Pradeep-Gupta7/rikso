<?php
$pageTitle  = 'Employer Login';
$activePage = 'login';
include 'includes/header.php';
?>

<!-- ======== EMPLOYER LOGIN HERO ======== -->
<section class="auth-hero-section">
  <div class="auth-hero-blob auth-hero-blob-1"></div>
  <div class="auth-hero-blob auth-hero-blob-2"></div>
  <div class="auth-hero-blob auth-hero-blob-3"></div>

  <div class="container-rikso section-padding position-relative" style="z-index:2;">
    <div class="row g-5 align-items-center justify-content-center">

      <!-- LEFT: Branding Panel -->
      <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-brand-panel rk-fade-up">
          <div class="auth-brand-icon">
            <i class="bi bi-building-fill"></i>
          </div>
          <h2 class="auth-brand-title">Employer Portal</h2>
          <p class="auth-brand-subtitle">
            Post jobs, manage pipelines, search talent and hire faster — all from one powerful dashboard.
          </p>
          <div class="auth-features-list">
            <div class="auth-feature-item">
              <div class="auth-feature-icon"><i class="bi bi-briefcase-fill"></i></div>
              <div>
                <strong>Post & Manage Jobs</strong>
                <span>Add details, screening questions & visibility controls</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon"><i class="bi bi-kanban-fill"></i></div>
              <div>
                <strong>ATS Pipeline (RIKSO)</strong>
                <span>Screening → Interview → Assessment → Offer → Hired</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon"><i class="bi bi-cloud-fill"></i></div>
              <div>
                <strong>Search Talent (DIJIT Cloud)</strong>
                <span>Filter, view profiles, shortlist & save candidates</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon"><i class="bi bi-graph-up-arrow"></i></div>
              <div>
                <strong>Reports & Analytics</strong>
                <span>Hiring funnel, time-to-hire, source & team analytics</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon"><i class="bi bi-people-fill"></i></div>
              <div>
                <strong>Team Management</strong>
                <span>Add sub-users, assign roles & manage permissions</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT: Login/Signup Card -->
      <div class="col-lg-5 col-md-8 col-12">
        <div class="auth-card rk-fade-up rk-delay-1">
          <!-- Tab Switch -->
          <div class="auth-tab-bar">
            <button class="auth-tab active" data-tab="login" id="employer-login-tab">Sign In</button>
            <button class="auth-tab" data-tab="signup" id="employer-signup-tab">Sign Up</button>
          </div>

          <!-- LOGIN FORM -->
          <form class="auth-form" id="employer-login-form" autocomplete="off">
            <div class="auth-form-header">
              <h3>Welcome back</h3>
              <p>Sign in to your employer account</p>
            </div>

            <div class="auth-field">
              <label for="emp-login-email">Email Address</label>
              <div class="auth-input-wrap">
                <i class="bi bi-envelope"></i>
                <input type="email" id="emp-login-email" placeholder="you@company.com" required>
              </div>
            </div>

            <div class="auth-field">
              <label for="emp-login-password">Password</label>
              <div class="auth-input-wrap">
                <i class="bi bi-lock"></i>
                <input type="password" id="emp-login-password" placeholder="Enter your password" required>
                <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
              </div>
            </div>

            <div class="auth-extras">
              <label class="auth-remember">
                <input type="checkbox" id="emp-remember"> <span>Remember me</span>
              </label>
              <a href="#" class="auth-forgot">Forgot password?</a>
            </div>

            <button type="submit" class="auth-submit-btn" id="employer-login-btn" onclick="event.preventDefault(); if(document.getElementById('emp-login-email').value === 'superadmin@gmail.com') { window.location.href = 'dashboard.php'; } else { alert('Please use superadmin@gmail.com to access the dashboard.'); }">
              <span>Sign In</span>
              <i class="bi bi-arrow-right"></i>
            </button>
          </form>

          <!-- SIGNUP FORM -->
          <form class="auth-form" id="employer-signup-form" style="display:none;" autocomplete="off">
            <div class="auth-form-header">
              <h3>Create Employer Account</h3>
              <p>Start hiring smarter today</p>
            </div>

            <!-- Step Indicator -->
            <div class="auth-steps" id="emp-step-indicator">
              <div class="auth-step active" data-step="1">
                <div class="auth-step-dot">1</div>
                <span>Account</span>
              </div>
              <div class="auth-step-line"></div>
              <div class="auth-step" data-step="2">
                <div class="auth-step-dot">2</div>
                <span>Company</span>
              </div>
              <div class="auth-step-line"></div>
              <div class="auth-step" data-step="3">
                <div class="auth-step-dot">3</div>
                <span>Verify</span>
              </div>
            </div>

            <!-- Step 1: Account Info -->
            <div class="auth-step-content active" id="emp-step-1">
              <div class="auth-field">
                <label for="emp-signup-name">Full Name</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-person"></i>
                  <input type="text" id="emp-signup-name" placeholder="John Doe" required>
                </div>
              </div>
              <div class="auth-field">
                <label for="emp-signup-email">Work Email</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-envelope"></i>
                  <input type="email" id="emp-signup-email" placeholder="you@company.com" required>
                </div>
              </div>
              <div class="auth-field">
                <label for="emp-signup-password">Password</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-lock"></i>
                  <input type="password" id="emp-signup-password" placeholder="Min 8 characters" required minlength="8">
                  <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="auth-pw-strength" id="emp-pw-strength">
                  <div class="auth-pw-bar"><div class="auth-pw-bar-fill"></div></div>
                  <span class="auth-pw-label">Password strength</span>
                </div>
              </div>
              <button type="button" class="auth-submit-btn" onclick="empNextStep(2)">
                <span>Continue</span><i class="bi bi-arrow-right"></i>
              </button>
            </div>

            <!-- Step 2: Company Verification -->
            <div class="auth-step-content" id="emp-step-2">
              <div class="auth-field">
                <label for="emp-company-name">Company Name</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-building"></i>
                  <input type="text" id="emp-company-name" placeholder="Acme Inc." required>
                </div>
              </div>
              <div class="auth-field">
                <label for="emp-company-website">Company Website</label>
                <div class="auth-input-wrap">
                  <i class="bi bi-globe2"></i>
                  <input type="url" id="emp-company-website" placeholder="https://company.com">
                </div>
              </div>
              <div class="auth-field">
                <label for="emp-company-size">Company Size</label>
                <div class="auth-input-wrap auth-select-wrap">
                  <i class="bi bi-people"></i>
                  <select id="emp-company-size">
                    <option value="" disabled selected>Select size</option>
                    <option>1–10 employees</option>
                    <option>11–50 employees</option>
                    <option>51–200 employees</option>
                    <option>201–500 employees</option>
                    <option>500+ employees</option>
                  </select>
                </div>
              </div>
              <div class="auth-field">
                <label for="emp-industry">Industry</label>
                <div class="auth-input-wrap auth-select-wrap">
                  <i class="bi bi-briefcase"></i>
                  <select id="emp-industry">
                    <option value="" disabled selected>Select industry</option>
                    <option>Technology</option>
                    <option>Healthcare</option>
                    <option>Finance</option>
                    <option>Education</option>
                    <option>Manufacturing</option>
                    <option>Retail</option>
                    <option>Other</option>
                  </select>
                </div>
              </div>
              <div class="d-flex gap-3">
                <button type="button" class="auth-back-btn" onclick="empNextStep(1)">
                  <i class="bi bi-arrow-left"></i><span>Back</span>
                </button>
                <button type="button" class="auth-submit-btn flex-grow-1" onclick="empNextStep(3)">
                  <span>Continue</span><i class="bi bi-arrow-right"></i>
                </button>
              </div>
            </div>

            <!-- Step 3: Verification -->
            <div class="auth-step-content" id="emp-step-3">
              <div class="auth-verify-box">
                <div class="auth-verify-icon">
                  <i class="bi bi-shield-check"></i>
                </div>
                <h4>Company Verification</h4>
                <p>We'll verify your company domain to ensure security. A verification email will be sent to your work email.</p>
              </div>
              <div class="auth-field">
                <label class="auth-checkbox-label">
                  <input type="checkbox" id="emp-terms" required>
                  <span>I agree to Rikso's <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                </label>
              </div>
              <div class="d-flex gap-3">
                <button type="button" class="auth-back-btn" onclick="empNextStep(2)">
                  <i class="bi bi-arrow-left"></i><span>Back</span>
                </button>
                <button type="submit" class="auth-submit-btn flex-grow-1" id="employer-create-btn">
                  <span>Create Account</span><i class="bi bi-check-lg"></i>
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
