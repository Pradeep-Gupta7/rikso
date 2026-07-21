<?php
$pageTitle = 'Login / Sign Up';
$activePage = 'login';
include 'includes/header.php';
?>

<style>
  /* Reset hero background for universal login */
  .auth-hero-universal {
    background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%) !important;
    /* Premium soft SaaS gradient */
    min-height: calc(100vh - 80px);
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
    padding-top: 80px;
    /* Push content below fixed header */
  }

  .auth-hero-universal::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 50% 50%, rgba(13, 110, 253, 0.15) 0%, rgba(0, 0, 0, 0) 50%);
    z-index: 1;
  }

  .auth-type-card {
    border: 1px solid var(--border-color);
    border-radius: 0.5rem;
    padding: 1.5rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    background: #fff;
    margin-bottom: 1rem;
  }

  .auth-type-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 15px rgba(13, 110, 253, 0.1);
    transform: translateY(-2px);
  }

  .auth-type-card i {
    font-size: 2rem;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
    display: block;
  }

  .auth-type-card h5 {
    margin: 0 0 0.25rem 0;
    font-size: 1.1rem;
    font-weight: 600;
  }

  .auth-type-card p {
    margin: 0;
    font-size: 0.8rem;
    color: var(--text-muted);
  }

  /* Force dark text for the left branding panel on white background */
  .auth-hero-universal .auth-brand-title {
    color: #1a1a1a !important;
  }

  .auth-hero-universal .auth-brand-subtitle {
    color: #4a4a4a !important;
  }

  .auth-hero-universal .auth-feature-item strong {
    color: #1a1a1a !important;
  }

  .auth-hero-universal .auth-feature-item span {
    color: #666666 !important;
  }

  .auth-view {
    display: none;
    animation: fadeIn 0.3s ease;
  }

  .auth-view.active {
    display: block;
  }
</style>

<section class="auth-hero-section auth-hero-universal" id="auth-main-section">
  <div class="auth-hero-blob auth-hero-blob-1"></div>
  <div class="auth-hero-blob auth-hero-blob-2"></div>
  <div class="auth-hero-blob auth-hero-blob-3"></div>

  <div class="container-rikso section-padding position-relative" style="z-index:2;">
    <div class="row g-5 align-items-center justify-content-center">

      <!-- LEFT: Universal Branding -->
      <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-brand-panel rk-fade-up" id="brand-panel">
          <div class="auth-brand-icon" style="background:rgba(13,110,253,0.1); color:#0d6efd;">
            <i class="bi bi-rocket-takeoff-fill"></i>
          </div>
          <h2 class="auth-brand-title">Welcome to Rikso</h2>
          <p class="auth-brand-subtitle">
            The all-in-one AI recruitment platform. One account to hire talent, find jobs, or manage your agency.
          </p>
          <div class="auth-features-list">
            <div class="auth-feature-item">
              <div class="auth-feature-icon" style="color:#0d6efd;"><i class="bi bi-shield-check"></i>
              </div>
              <div>
                <strong>Secure & Unified</strong>
                <span>One secure login for all platform features</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon" style="color:#0d6efd;"><i class="bi bi-cpu"></i></div>
              <div>
                <strong>AI-Powered Matching</strong>
                <span>Smart algorithms connect the right talent with the right roles</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT: Interactive Auth Card -->
      <div class="col-lg-5 col-md-8 col-12">
        <div class="auth-card rk-fade-up rk-delay-1" style="min-height: 500px;">

          <!-- Default View: Login & Signup Selection -->
          <div id="view-default" class="auth-view active">
            <div class="auth-tab-bar">
              <button class="auth-tab active" id="tab-signin" onclick="toggleMainTabs('signin')">Sign In</button>
              <button class="auth-tab" id="tab-signup" onclick="toggleMainTabs('signup')">Sign Up</button>
            </div>

            <!-- Login Form (Universal) -->
            <div id="form-signin" class="mt-4">
              <div class="auth-form-header">
                <h3>Welcome back</h3>
                <p>Sign in to your Rikso account</p>
              </div>
              <form class="auth-form" autocomplete="off">
                <div class="auth-field">
                  <label>Email Address</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-envelope"></i>
                    <input type="email" id="univ-login-email" placeholder="you@email.com" required>
                  </div>
                </div>
                <div class="auth-field">
                  <label>Password</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="univ-login-pw" placeholder="Enter your password" required>
                    <button type="button" class="auth-pw-toggle"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
                <div class="auth-extras">
                  <label class="auth-remember">
                    <input type="checkbox"> <span>Remember me</span>
                  </label>
                  <a href="#" class="auth-forgot">Forgot password?</a>
                </div>
                <button type="button" class="auth-submit-btn" id="universalLoginBtn"
                  onclick="handleUniversalLogin()">
                  <span>Sign In</span>
                  <i class="bi bi-arrow-right"></i>
                </button>
              </form>
            </div>

            <!-- Signup Selection -->
            <div id="form-signup" class="mt-4" style="display:none;">
              <div class="auth-form-header">
                <h3>Join Rikso</h3>
                <p>Choose your account type to get started</p>
              </div>

              <div class="auth-type-card" onclick="openSignup('employer')">
                <i class="bi bi-building"></i>
                <h5>Employer</h5>
                <p>I want to hire talent and post jobs</p>
              </div>
              <div class="auth-type-card" onclick="openSignup('candidate')" style="border-left: 4px solid #6c5ce7;">
                <i class="bi bi-person-badge" style="color:#6c5ce7;"></i>
                <h5>Candidate</h5>
                <p>I want to find a job and upload my resume</p>
              </div>
              <div class="auth-type-card" onclick="openSignup('recruiter')" style="border-left: 4px solid #00b894;">
                <i class="bi bi-person-workspace" style="color:#00b894;"></i>
                <h5>Recruiter Partner</h5>
                <p>I want to submit candidates for commission</p>
              </div>
            </div>
          </div>

          <!-- Employer Signup View -->
          <div id="view-signup-employer" class="auth-view">
            <button class="btn btn-sm btn-light mb-3" onclick="closeSignup()"><i class="bi bi-arrow-left"></i> Back to
              options</button>
            <div class="auth-form-header">
              <h3>Create Employer Account</h3>
              <p>Start hiring smarter today</p>
            </div>
            <form class="auth-form">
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
                    <input type="password" id="emp-signup-password" placeholder="Min 8 characters" required
                      minlength="8">
                    <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i
                        class="bi bi-eye"></i></button>
                  </div>
                  <div class="auth-pw-strength" id="emp-pw-strength">
                    <div class="auth-pw-bar">
                      <div class="auth-pw-bar-fill"></div>
                    </div>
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
                  <p>We'll verify your company domain to ensure security. A verification email will be sent to your work
                    email.</p>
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

          <!-- Candidate Signup View -->
          <div id="view-signup-candidate" class="auth-view">
            <button class="btn btn-sm btn-light mb-3" onclick="closeSignup()"><i class="bi bi-arrow-left"></i> Back to
              options</button>
            <div class="auth-form-header">
              <h3>Create Candidate Account</h3>
              <p>Find your dream job today</p>
            </div>
            <form class="auth-form">
              <!-- Step Indicator -->
              <div class="auth-steps" id="cand-step-indicator">
                <div class="auth-step active" data-step="1">
                  <div class="auth-step-dot auth-step-dot-candidate">1</div>
                  <span>Account</span>
                </div>
                <div class="auth-step-line auth-step-line-candidate"></div>
                <div class="auth-step" data-step="2">
                  <div class="auth-step-dot auth-step-dot-candidate">2</div>
                  <span>Resume</span>
                </div>
                <div class="auth-step-line auth-step-line-candidate"></div>
                <div class="auth-step" data-step="3">
                  <div class="auth-step-dot auth-step-dot-candidate">3</div>
                  <span>Profile</span>
                </div>
              </div>

              <!-- Step 1: Account Info -->
              <div class="auth-step-content active" id="cand-step-1">
                <div class="auth-field">
                  <label for="cand-signup-name">Full Name</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-person"></i>
                    <input type="text" id="cand-signup-name" placeholder="Jane Doe" required>
                  </div>
                </div>
                <div class="auth-field">
                  <label for="cand-signup-email">Email Address</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-envelope"></i>
                    <input type="email" id="cand-signup-email" placeholder="you@email.com" required>
                  </div>
                </div>
                <div class="auth-field">
                  <label for="cand-signup-phone">Phone Number</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-phone"></i>
                    <input type="tel" id="cand-signup-phone" placeholder="+91 9876543210">
                  </div>
                </div>
                <div class="auth-field">
                  <label for="cand-signup-password">Password</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="cand-signup-password" placeholder="Min 8 characters" required
                      minlength="8">
                    <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i
                        class="bi bi-eye"></i></button>
                  </div>
                  <div class="auth-pw-strength" id="cand-pw-strength">
                    <div class="auth-pw-bar">
                      <div class="auth-pw-bar-fill"></div>
                    </div>
                    <span class="auth-pw-label">Password strength</span>
                  </div>
                </div>
                <button type="button" class="auth-submit-btn auth-submit-candidate" onclick="candNextStep(2)">
                  <span>Continue</span><i class="bi bi-arrow-right"></i>
                </button>
              </div>

              <!-- Step 2: Resume Upload -->
              <div class="auth-step-content" id="cand-step-2">
                <div class="auth-upload-zone" id="cand-upload-zone">
                  <div class="auth-upload-icon">
                    <i class="bi bi-cloud-arrow-up-fill"></i>
                  </div>
                  <h4>Upload Your Resume</h4>
                  <p>Drag & drop your resume here, or click to browse</p>
                  <span class="auth-upload-formats">Supports PDF, DOCX, DOC (Max 5MB)</span>
                  <input type="file" id="cand-resume-file" accept=".pdf,.doc,.docx" hidden>
                  <button type="button" class="auth-upload-btn"
                    onclick="document.getElementById('cand-resume-file').click()">
                    <i class="bi bi-folder2-open"></i> Browse Files
                  </button>
                  <div class="auth-upload-preview" id="cand-file-preview" style="display:none;">
                    <i class="bi bi-file-earmark-check-fill"></i>
                    <span id="cand-file-name">resume.pdf</span>
                    <button type="button" class="auth-upload-remove" id="cand-file-remove"><i
                        class="bi bi-x-lg"></i></button>
                  </div>
                </div>

                <div class="auth-ai-tag-box" id="cand-ai-box" style="display:none;">
                  <div class="auth-ai-header">
                    <div class="auth-ai-icon"><i class="bi bi-cpu-fill"></i></div>
                    <div>
                      <strong>AI Skill Tagging</strong>
                      <span>Auto-extracted skills from your resume</span>
                    </div>
                  </div>
                  <div class="auth-ai-tags" id="cand-ai-tags">
                    <!-- Filled by JS -->
                  </div>
                </div>

                <div class="auth-skip-link">
                  <span>Don't have a resume? <a href="#" onclick="candNextStep(3); return false;">Skip for
                      now</a></span>
                </div>

                <div class="d-flex gap-3">
                  <button type="button" class="auth-back-btn" onclick="candNextStep(1)">
                    <i class="bi bi-arrow-left"></i><span>Back</span>
                  </button>
                  <button type="button" class="auth-submit-btn auth-submit-candidate flex-grow-1"
                    onclick="candNextStep(3)">
                    <span>Continue</span><i class="bi bi-arrow-right"></i>
                  </button>
                </div>
              </div>

              <!-- Step 3: Auto Profile -->
              <div class="auth-step-content" id="cand-step-3">
                <div class="auth-profile-preview">
                  <div class="auth-profile-avatar" id="cand-avatar">
                    <i class="bi bi-person-fill"></i>
                  </div>
                  <div class="auth-profile-info">
                    <h4 id="cand-preview-name">Your Name</h4>
                    <p id="cand-preview-email">email@example.com</p>
                  </div>
                </div>

                <div class="auth-field">
                  <label for="cand-headline">Professional Headline</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-type-h1"></i>
                    <input type="text" id="cand-headline" placeholder="e.g. Full Stack Developer | 3 Years Experience">
                  </div>
                </div>

                <div class="auth-field">
                  <label for="cand-location">Current Location</label>
                  <div class="auth-input-wrap">
                    <i class="bi bi-geo-alt"></i>
                    <input type="text" id="cand-location" placeholder="e.g. Mumbai, India">
                  </div>
                </div>

                <div class="auth-field">
                  <label for="cand-experience">Years of Experience</label>
                  <div class="auth-input-wrap auth-select-wrap">
                    <i class="bi bi-calendar3"></i>
                    <select id="cand-experience">
                      <option value="" disabled selected>Select experience</option>
                      <option>Fresher (0–1 year)</option>
                      <option>Junior (1–3 years)</option>
                      <option>Mid-level (3–5 years)</option>
                      <option>Senior (5–10 years)</option>
                      <option>Lead (10+ years)</option>
                    </select>
                  </div>
                </div>

                <div class="auth-field">
                  <label class="auth-checkbox-label">
                    <input type="checkbox" id="cand-terms" required>
                    <span>I agree to Rikso's <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                  </label>
                </div>

                <div class="d-flex gap-3">
                  <button type="button" class="auth-back-btn" onclick="candNextStep(2)">
                    <i class="bi bi-arrow-left"></i><span>Back</span>
                  </button>
                  <button type="submit" class="auth-submit-btn auth-submit-candidate flex-grow-1"
                    id="candidate-create-btn">
                    <span>Create Profile</span><i class="bi bi-check-lg"></i>
                  </button>
                </div>
              </div>

            </form>
          </div>

          <!-- Recruiter Signup View -->
          <div id="view-signup-recruiter" class="auth-view">
            <button class="btn btn-sm btn-light mb-3" onclick="closeSignup()"><i class="bi bi-arrow-left"></i> Back to
              options</button>
            <div class="auth-form-header">
              <h3>Join as Recruiter Partner</h3>
              <p>Start earning through placements</p>
            </div>
            <form class="auth-form">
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
                    <input type="password" id="rec-signup-password" placeholder="Min 8 characters" required
                      minlength="8">
                    <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i
                        class="bi bi-eye"></i></button>
                  </div>
                  <div class="auth-pw-strength" id="rec-pw-strength">
                    <div class="auth-pw-bar">
                      <div class="auth-pw-bar-fill"></div>
                    </div>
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
                  <button type="button" class="auth-upload-btn auth-upload-btn-sm"
                    onclick="document.getElementById('rec-kyc-file').click()">
                    <i class="bi bi-folder2-open"></i> Browse
                  </button>
                  <div class="auth-upload-preview" id="rec-kyc-preview" style="display:none;">
                    <i class="bi bi-file-earmark-check-fill"></i>
                    <span id="rec-kyc-file-name">document.pdf</span>
                    <button type="button" class="auth-upload-remove" id="rec-kyc-remove"><i
                        class="bi bi-x-lg"></i></button>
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
                  <button type="button" class="auth-submit-btn auth-submit-recruiter flex-grow-1"
                    onclick="recNextStep(3)">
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
                    <p>This Recruiter Partner Agreement ("Agreement") is entered into between Rikso ("Company") and the
                      Recruiter Partner ("Partner").</p>

                    <p><strong>1. Scope of Services</strong><br>
                      The Partner agrees to source, screen, and submit qualified candidates for job positions listed on
                      the Rikso platform in accordance with the Company's guidelines.</p>

                    <p><strong>2. Commission Structure</strong><br>
                      The Partner will earn commissions on successful placements as defined in the commission schedule.
                      Payments will be processed within 30 days of candidate's joining date.</p>

                    <p><strong>3. Confidentiality</strong><br>
                      The Partner agrees to maintain strict confidentiality of all employer and candidate information
                      accessed through the platform.</p>

                    <p><strong>4. Code of Conduct</strong><br>
                      The Partner will adhere to ethical recruitment practices, non-discrimination policies, and all
                      applicable labor laws.</p>

                    <p><strong>5. Termination</strong><br>
                      Either party may terminate this Agreement with 30 days written notice. Outstanding commissions
                      will be settled within 45 days of termination.</p>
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
                    <span>I agree to follow the <strong>Code of Conduct</strong> and ethical recruitment
                      practices</span>
                  </label>
                </div>

                <div class="d-flex gap-3">
                  <button type="button" class="auth-back-btn" onclick="recNextStep(2)">
                    <i class="bi bi-arrow-left"></i><span>Back</span>
                  </button>
                  <button type="submit" class="auth-submit-btn auth-submit-recruiter flex-grow-1"
                    id="recruiter-create-btn">
                    <span>Join as Partner</span><i class="bi bi-check-lg"></i>
                  </button>
                </div>
              </div>

            </form>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<script>
  function toggleMainTabs(type) {
    if (type === 'signin') {
      document.getElementById('tab-signin').classList.add('active');
      document.getElementById('tab-signup').classList.remove('active');
      document.getElementById('form-signin').style.display = 'block';
      document.getElementById('form-signup').style.display = 'none';
    } else {
      document.getElementById('tab-signup').classList.add('active');
      document.getElementById('tab-signin').classList.remove('active');
      document.getElementById('form-signup').style.display = 'block';
      document.getElementById('form-signin').style.display = 'none';
    }
  }

  function openSignup(role) {
    // Hide default view
    document.getElementById('view-default').classList.remove('active');
    // Show specific signup view
    document.getElementById('view-signup-' + role).classList.add('active');

    // Optional: Update background colors to match role
    const section = document.getElementById('auth-main-section');
    section.className = 'auth-hero-section auth-hero-universal'; // reset
    if (role === 'candidate') section.classList.add('auth-hero-candidate');
    if (role === 'recruiter') section.classList.add('auth-hero-recruiter');
  }

  function closeSignup() {
    // Hide all signup views
    document.querySelectorAll('.auth-view').forEach(el => el.classList.remove('active'));
    // Show default view
    document.getElementById('view-default').classList.add('active');

    // Reset background
    document.getElementById('auth-main-section').className = 'auth-hero-section auth-hero-universal';
  }

  // ── Universal Login Handler (sets real PHP session via API) ──
  function handleUniversalLogin() {
    const email = document.getElementById('univ-login-email').value.trim();
    const pw    = document.getElementById('univ-login-pw').value.trim();
    const btn   = document.getElementById('universalLoginBtn');

    if (!email || !pw) {
      alert('Please enter your email and password.');
      return;
    }

    btn.disabled = true;
    btn.querySelector('span').textContent = 'Signing in...';

    const fd = new FormData();
    fd.append('email', email);
    fd.append('password', pw);

    fetch('api/auth/login.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          window.location.href = res.redirect;
        } else {
          alert(res.message || 'Invalid credentials. Try superadmin@gmail.com / recruiter@rikso.com / vendor@rikso.com / pradeep@rikso.com / manager@rikso.com with password 123456');
          btn.disabled = false;
          btn.querySelector('span').textContent = 'Sign In';
        }
      })
      .catch(() => {
        alert('Connection error. Please try again.');
        btn.disabled = false;
        btn.querySelector('span').textContent = 'Sign In';
      });
  }
</script>

<?php include 'includes/footer.php'; ?>