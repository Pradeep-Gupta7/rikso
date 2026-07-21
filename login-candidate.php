<?php
$pageTitle  = 'Candidate Login';
$activePage = 'login';
include 'includes/header.php';
?>

<!-- ======== CANDIDATE LOGIN HERO ======== -->
<section class="auth-hero-section auth-hero-candidate">
  <div class="auth-hero-blob auth-hero-blob-1"></div>
  <div class="auth-hero-blob auth-hero-blob-2"></div>
  <div class="auth-hero-blob auth-hero-blob-3"></div>

  <div class="container-rikso section-padding position-relative" style="z-index:2;">
    <div class="row g-5 align-items-center justify-content-center">

      <!-- LEFT: Branding Panel -->
      <div class="col-lg-5 d-none d-lg-block">
        <div class="auth-brand-panel auth-brand-candidate rk-fade-up">
          <div class="auth-brand-icon">
            <i class="bi bi-person-badge-fill"></i>
          </div>
          <h2 class="auth-brand-title">Candidate Portal</h2>
          <p class="auth-brand-subtitle">
            Find your dream job, upload your resume, and let AI-powered matching connect you with the best opportunities.
          </p>
          <div class="auth-features-list">
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-candidate"><i class="bi bi-file-earmark-arrow-up-fill"></i></div>
              <div>
                <strong>Upload Resume</strong>
                <span>Upload once — auto-create your profile</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-candidate"><i class="bi bi-cpu-fill"></i></div>
              <div>
                <strong>AI Skill Tagging</strong>
                <span>Automatic skill extraction for better job matches</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-candidate"><i class="bi bi-search-heart-fill"></i></div>
              <div>
                <strong>Browse & Apply</strong>
                <span>Find jobs, answer screening questions & apply instantly</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-candidate"><i class="bi bi-bell-fill"></i></div>
              <div>
                <strong>Job Alerts & Tracking</strong>
                <span>Get notified and track your application status live</span>
              </div>
            </div>
            <div class="auth-feature-item">
              <div class="auth-feature-icon auth-feature-icon-candidate"><i class="bi bi-speedometer2"></i></div>
              <div>
                <strong>Profile Strength</strong>
                <span>Optimize your profile for better visibility</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT: Login/Signup Card -->
      <div class="col-lg-5 col-md-8 col-12">
        <div class="auth-card auth-card-candidate rk-fade-up rk-delay-1">
          <!-- Tab Switch -->
          <div class="auth-tab-bar auth-tab-bar-candidate">
            <button class="auth-tab active" data-tab="login" id="cand-login-tab">Sign In</button>
            <button class="auth-tab" data-tab="signup" id="cand-signup-tab">Sign Up</button>
          </div>

          <!-- LOGIN FORM -->
          <form class="auth-form" id="candidate-login-form" autocomplete="off">
            <div class="auth-form-header">
              <h3>Welcome back</h3>
              <p>Sign in to your candidate account</p>
            </div>

            <div class="auth-field">
              <label for="cand-login-email">Email Address</label>
              <div class="auth-input-wrap">
                <i class="bi bi-envelope"></i>
                <input type="email" id="cand-login-email" placeholder="you@email.com" required>
              </div>
            </div>

            <div class="auth-field">
              <label for="cand-login-password">Password</label>
              <div class="auth-input-wrap">
                <i class="bi bi-lock"></i>
                <input type="password" id="cand-login-password" placeholder="Enter your password" required>
                <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
              </div>
            </div>

            <div class="auth-extras">
              <label class="auth-remember">
                <input type="checkbox" id="cand-remember"> <span>Remember me</span>
              </label>
              <a href="#" class="auth-forgot">Forgot password?</a>
            </div>

            <button type="submit" class="auth-submit-btn auth-submit-candidate" id="candidate-login-btn" onclick="event.preventDefault(); if(document.getElementById('cand-login-email').value === 'superadmin@gmail.com') { window.location.href = 'dashboard.php'; } else { alert('Please use superadmin@gmail.com to access the dashboard.'); }">
              <span>Sign In</span>
              <i class="bi bi-arrow-right"></i>
            </button>
          </form>

          <!-- SIGNUP FORM -->
          <form class="auth-form" id="candidate-signup-form" style="display:none;" autocomplete="off">
            <div class="auth-form-header">
              <h3>Create Candidate Account</h3>
              <p>Find your dream job today</p>
            </div>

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
                  <input type="password" id="cand-signup-password" placeholder="Min 8 characters" required minlength="8">
                  <button type="button" class="auth-pw-toggle" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="auth-pw-strength" id="cand-pw-strength">
                  <div class="auth-pw-bar"><div class="auth-pw-bar-fill"></div></div>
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
                <button type="button" class="auth-upload-btn" onclick="document.getElementById('cand-resume-file').click()">
                  <i class="bi bi-folder2-open"></i> Browse Files
                </button>
                <div class="auth-upload-preview" id="cand-file-preview" style="display:none;">
                  <i class="bi bi-file-earmark-check-fill"></i>
                  <span id="cand-file-name">resume.pdf</span>
                  <button type="button" class="auth-upload-remove" id="cand-file-remove"><i class="bi bi-x-lg"></i></button>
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
                <span>Don't have a resume? <a href="#" onclick="candNextStep(3); return false;">Skip for now</a></span>
              </div>

              <div class="d-flex gap-3">
                <button type="button" class="auth-back-btn" onclick="candNextStep(1)">
                  <i class="bi bi-arrow-left"></i><span>Back</span>
                </button>
                <button type="button" class="auth-submit-btn auth-submit-candidate flex-grow-1" onclick="candNextStep(3)">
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
                <button type="submit" class="auth-submit-btn auth-submit-candidate flex-grow-1" id="candidate-create-btn">
                  <span>Create Profile</span><i class="bi bi-check-lg"></i>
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
