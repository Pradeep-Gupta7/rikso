<!-- SETTINGS VIEW -->
<div id="view-settings" class="admin-view">
  <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
    <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
      <i class="bi bi-gear-fill me-2"></i>Personal & Security Settings
    </h5>
  </div>

  <div class="row g-4">
    <!-- Settings Sub-Navigation Sidebar -->
    <div class="col-md-3">
      <div class="card border-0 shadow-sm" style="border-radius:1rem;">
        <div class="card-body p-3">
          <div class="nav flex-column nav-pills" id="settings-pills-tab" role="tablist">
            <button class="nav-link active text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-notifications-tab" data-bs-toggle="pill" data-bs-target="#settings-notifications" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
              <i class="bi bi-bell-fill"></i> Notifications
            </button>
            <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-preferences-tab" data-bs-toggle="pill" data-bs-target="#settings-preferences" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
              <i class="bi bi-sliders"></i> Preferences
            </button>
            <button class="nav-link text-start py-2 px-3 mb-2 d-flex align-items-center gap-2" id="settings-security-tab" data-bs-toggle="pill" data-bs-target="#settings-security" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;" onclick="loadLoginHistory()">
              <i class="bi bi-shield-lock-fill"></i> Security
            </button>
            <button class="nav-link text-start py-2 px-3 d-flex align-items-center gap-2" id="settings-support-tab" data-bs-toggle="pill" data-bs-target="#settings-support" type="button" role="tab" style="font-size:0.85rem; font-weight:500; border-radius:0.5rem;">
              <i class="bi bi-question-circle-fill"></i> Help & Support
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Settings Content Panes -->
    <div class="col-md-9">
      <div class="tab-content" id="settings-pills-tabContent">
        
        <!-- 1. NOTIFICATIONS TAB -->
        <div class="tab-pane fade show active" id="settings-notifications" role="tabpanel">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-bell-fill me-2"></i>Notification Preferences</h6>
              <p class="text-muted small mb-4">Choose how and when you want to receive notifications from Rikso.</p>
              
              <form id="settingsNotificationsForm">
                <div class="mb-4">
                  <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Notification Channels</h6>
                  <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="notif_email" value="1" id="notifEmailSwitch" <?= ($settings['notif_email'] ?? '1') == '1' ? 'checked' : '' ?>>
                    <label class="form-check-label fw-medium text-dark" for="notifEmailSwitch" style="font-size:0.85rem;">Enable Email Notifications</label>
                    <div class="text-muted small">Receive automated alerts directly to your inbox.</div>
                  </div>
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="notif_inapp" value="1" id="notifInAppSwitch" <?= ($settings['notif_inapp'] ?? '1') == '1' ? 'checked' : '' ?>>
                    <label class="form-check-label fw-medium text-dark" for="notifInAppSwitch" style="font-size:0.85rem;">Enable In-App Notifications</label>
                    <div class="text-muted small">See notification alerts directly inside the portal topbar/bell.</div>
                  </div>
                </div>

                <hr class="my-4" style="border-color:var(--admin-border);">

                <div class="mb-4">
                  <h6 class="fw-semibold text-dark mb-3" style="font-size:0.9rem;">Event Triggers</h6>
                  <div class="row g-3">
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_interview" value="1" id="triggerInterview" <?= ($settings['notif_interview'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerInterview" style="font-size:0.85rem; font-weight:500;">Interview Confirmations</label>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_cand_assign" value="1" id="triggerAssign" <?= ($settings['notif_cand_assign'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerAssign" style="font-size:0.85rem; font-weight:500;">Candidate Assignments</label>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_job_deadline" value="1" id="triggerDeadline" <?= ($settings['notif_job_deadline'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerDeadline" style="font-size:0.85rem; font-weight:500;">Job Deadlines</label>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_offer" value="1" id="triggerOffer" <?= ($settings['notif_offer'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerOffer" style="font-size:0.85rem; font-weight:500;">Offer Releases & Updates</label>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_daily_summary" value="1" id="triggerDaily" <?= ($settings['notif_daily_summary'] ?? '0') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerDaily" style="font-size:0.85rem; font-weight:500;">Daily Activity Summary</label>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="notif_weekly_summary" value="1" id="triggerWeekly" <?= ($settings['notif_weekly_summary'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <label class="form-check-label text-dark" for="triggerWeekly" style="font-size:0.85rem; font-weight:500;">Weekly Analytics Summary</label>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-save me-1"></i> Save Notifications
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- 2. PREFERENCES TAB -->
        <div class="tab-pane fade" id="settings-preferences" role="tabpanel">
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-sliders me-2"></i>Personal Preferences</h6>
              <p class="text-muted small mb-4">Personalize your Rikso Consultancy Dashboard view parameters.</p>
              
              <form id="settingsPreferencesForm">
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Landing Page</label>
                    <select class="form-select" name="pref_landing">
                      <option value="overview" <?= ($settings['pref_landing'] ?? 'overview') == 'overview' ? 'selected' : '' ?>>Dashboard Overview</option>
                      <option value="clients" <?= ($settings['pref_landing'] ?? '') == 'clients' ? 'selected' : '' ?>>Client Management</option>
                      <option value="recruiters" <?= ($settings['pref_landing'] ?? '') == 'recruiters' ? 'selected' : '' ?>>Recruiter Management</option>
                      <option value="team" <?= ($settings['pref_landing'] ?? '') == 'team' ? 'selected' : '' ?>>Team Hierarchy</option>
                      <option value="jobs-all" <?= ($settings['pref_landing'] ?? '') == 'jobs-all' ? 'selected' : '' ?>>All Jobs list</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Jobs Filter View</label>
                    <select class="form-select" name="pref_jobs_view">
                      <option value="all" <?= ($settings['pref_jobs_view'] ?? 'all') == 'all' ? 'selected' : '' ?>>All Jobs</option>
                      <option value="Active" <?= ($settings['pref_jobs_view'] ?? '') == 'Active' ? 'selected' : '' ?>>Active Jobs Only</option>
                      <option value="Draft" <?= ($settings['pref_jobs_view'] ?? '') == 'Draft' ? 'selected' : '' ?>>Draft Jobs Only</option>
                      <option value="Closed" <?= ($settings['pref_jobs_view'] ?? '') == 'Closed' ? 'selected' : '' ?>>Closed Jobs Only</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Default Applications View</label>
                    <select class="form-select" name="pref_apps_view">
                      <option value="all" <?= ($settings['pref_apps_view'] ?? 'all') == 'all' ? 'selected' : '' ?>>All Applications</option>
                      <option value="pipeline" <?= ($settings['pref_apps_view'] ?? '') == 'pipeline' ? 'selected' : '' ?>>ATS Pipeline View</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Color Theme Mode</label>
                    <select class="form-select" name="pref_theme" id="settingsThemeSelector">
                      <option value="light" <?= ($settings['pref_theme'] ?? 'light') == 'light' ? 'selected' : '' ?>>Light Theme</option>
                      <option value="dark" <?= ($settings['pref_theme'] ?? '') == 'dark' ? 'selected' : '' ?>>Dark Theme</option>
                      <option value="system" <?= ($settings['pref_theme'] ?? '') == 'system' ? 'selected' : '' ?>>Follow System Preference</option>
                    </select>
                  </div>
                  
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Preferred Language</label>
                    <select class="form-select" name="pref_lang">
                      <option value="en" <?= ($settings['pref_lang'] ?? 'en') == 'en' ? 'selected' : '' ?>>English (United States)</option>
                      <option value="es" <?= ($settings['pref_lang'] ?? '') == 'es' ? 'selected' : '' ?>>Español (Spanish)</option>
                      <option value="fr" <?= ($settings['pref_lang'] ?? '') == 'fr' ? 'selected' : '' ?>>Français (French)</option>
                      <option value="de" <?= ($settings['pref_lang'] ?? '') == 'de' ? 'selected' : '' ?>>Deutsch (German)</option>
                    </select>
                  </div>

                  <div class="col-md-3">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Date Format</label>
                    <select class="form-select" name="pref_date_format">
                      <option value="YYYY-MM-DD" <?= ($settings['pref_date_format'] ?? 'YYYY-MM-DD') == 'YYYY-MM-DD' ? 'selected' : '' ?>>YYYY-MM-DD</option>
                      <option value="DD/MM/YYYY" <?= ($settings['pref_date_format'] ?? '') == 'DD/MM/YYYY' ? 'selected' : '' ?>>DD/MM/YYYY</option>
                      <option value="MM/DD/YYYY" <?= ($settings['pref_date_format'] ?? '') == 'MM/DD/YYYY' ? 'selected' : '' ?>>MM/DD/YYYY</option>
                    </select>
                  </div>
                  
                  <div class="col-md-3">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Time Format</label>
                    <select class="form-select" name="pref_time_format">
                      <option value="12h" <?= ($settings['pref_time_format'] ?? '12h') == '12h' ? 'selected' : '' ?>>12-hour (AM/PM)</option>
                      <option value="24h" <?= ($settings['pref_time_format'] ?? '') == '24h' ? 'selected' : '' ?>>24-hour</option>
                    </select>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-save me-1"></i> Save Preferences
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- 3. SECURITY TAB -->
        <div class="tab-pane fade" id="settings-security" role="tabpanel">
          <!-- Change Password Card -->
          <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-shield-lock-fill me-2"></i>Security & Credentials</h6>
              <p class="text-muted small mb-4">Ensure your credentials are up to date and secure.</p>
              
              <form id="settingsChangePasswordForm">
                <div class="row g-3 mb-4">
                  <div class="col-md-12">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Current Password</label>
                    <input type="password" class="form-control" name="current_password" required placeholder="••••••••">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">New Password</label>
                    <input type="password" class="form-control" name="new_password" required placeholder="••••••••">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Confirm New Password</label>
                    <input type="password" class="form-control" name="confirm_password" required placeholder="••••••••">
                  </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                  <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" name="pref_2fa" value="1" id="twoFaSwitch" <?= ($settings['pref_2fa'] ?? '0') == '1' ? 'checked' : '' ?> onchange="toggle2FAPreference(this.checked)">
                    <label class="form-check-label fw-semibold text-dark m-0" for="twoFaSwitch" style="font-size:0.85rem;">Two-Factor Authentication (2FA)</label>
                  </div>
                  <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-key-fill me-1"></i> Update Password
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Active Session Details -->
          <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-laptop me-2"></i>Active Device Session</h6>
              <div class="d-flex align-items-center gap-3 p-3 bg-light" style="border-radius:0.75rem;">
                <i class="bi bi-pc-display-horizontal fs-3 text-secondary"></i>
                <div>
                  <div class="fw-bold text-dark" style="font-size:0.85rem;">Current Device Session</div>
                  <div class="text-muted small">IP Address: <span id="currentSessionIp"><?= $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ?></span> (This Device)</div>
                  <div class="text-muted small">Browser: <span style="font-size: 0.75rem;"><?= htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Agent', 0, 100)) ?>...</span></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Login History Logs -->
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-clock-history me-2"></i>Recent Login History</h6>
              <div class="table-responsive">
                <table class="table table-sm mgr-table mb-0">
                  <thead>
                    <tr>
                      <th>Login Time</th>
                      <th>IP Address</th>
                      <th>Status</th>
                      <th>Device / Agent</th>
                    </tr>
                  </thead>
                  <tbody id="loginHistoryTableBody">
                    <tr>
                      <td colspan="4" class="text-center py-3 text-muted">Loading login history...</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- 4. HELP & SUPPORT TAB -->
        <div class="tab-pane fade" id="settings-support" role="tabpanel">
          <!-- FAQs & User Guide Accordions -->
          <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-secondary"><i class="bi bi-question-circle-fill me-2"></i>Help & User Guide</h6>
              <p class="text-muted small mb-4">Learn about managing job postings and recruiting with Rikso.</p>
              
              <div class="accordion accordion-flush" id="supportFaqAccordion">
                <div class="accordion-item bg-transparent">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-1">
                      How do I assign candidates to specific recruiters?
                    </button>
                  </h2>
                  <div id="faq-1" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                    <div class="accordion-body px-0 text-muted small">
                      Navigate to the **Recruiter Management** panel, select a recruiter profile, click on **Assign Work**, and choose the target Job or Candidate record to route to their recruitment queue.
                    </div>
                  </div>
                </div>
                <div class="accordion-item bg-transparent">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-2">
                      Where can I customize my hiring pipeline workflows?
                    </button>
                  </h2>
                  <div id="faq-2" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                    <div class="accordion-body px-0 text-muted small">
                       Workflow transitions are automatically configured in the Job Creation Wizard during step 3. You can customize active stages, interviewer mappings, and threshold limits.
                    </div>
                  </div>
                </div>
                <div class="accordion-item bg-transparent">
                  <h2 class="accordion-header">
                    <button class="accordion-button collapsed fw-bold px-0 text-dark bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#faq-3">
                      How does dynamic Dark Theme sync?
                    </button>
                  </h2>
                  <div id="faq-3" class="accordion-collapse collapse" data-bs-parent="#supportFaqAccordion">
                    <div class="accordion-body px-0 text-muted small">
                      Rikso's Theme Engine saves your visual preferences into the database and applies them globally upon user login. Color overrides conform to high-contrast accessibility standards.
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Submit Tickets Form -->
          <div class="card border-0 shadow-sm mb-4" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-envelope-plus me-2"></i>Contact Support / Report Bug</h6>
              
              <form id="settingsSupportTicketForm">
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Request Type</label>
                    <select class="form-select" name="type" required>
                      <option value="support">General Support</option>
                      <option value="bug">Report a Bug / Glitch</option>
                      <option value="feedback">Product Feedback</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Subject</label>
                    <input type="text" class="form-control" name="subject" placeholder="e.g. Page layout bug in Chrome" required>
                  </div>
                  <div class="col-md-12">
                    <label class="form-label" style="font-size:0.85rem;font-weight:500;">Describe your request in detail</label>
                    <textarea class="form-control" name="message" rows="4" placeholder="Detail the issue, steps to reproduce, or support queries here..." required></textarea>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn text-white px-4" style="background-color:var(--mgr-primary); border-radius:0.5rem; font-weight:500;">
                    <i class="bi bi-send me-1"></i> Submit Ticket
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Release Notes Card -->
          <div class="card border-0 shadow-sm" style="border-radius:1rem;">
            <div class="card-body p-4">
              <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle me-2"></i>What's New in Rikso (v2.1)</h6>
              <ul class="text-muted small ps-3">
                <li class="mb-2"><strong>Settings Section Restructure</strong>: Introducing granular notifications preferences and dashboard view customizations.</li>
                <li class="mb-2"><strong>Security Auditing</strong>: Active login histories are logged and displayed securely.</li>
                <li class="mb-2"><strong>Database Theme Engine</strong>: Dark mode options are saved persistently into the platform db.</li>
              </ul>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Theme Engine Initialization
    applyThemePreference("<?= htmlspecialchars($settings['pref_theme'] ?? 'light') ?>");

    // Settings Notifications Form
    document.getElementById('settingsNotificationsForm')?.addEventListener('submit', async function(e) {
      e.preventDefault();
      const settingsObj = {};
      
      settingsObj['notif_email'] = document.getElementById('notifEmailSwitch').checked ? '1' : '0';
      settingsObj['notif_inapp'] = document.getElementById('notifInAppSwitch').checked ? '1' : '0';
      settingsObj['notif_interview'] = document.getElementById('triggerInterview').checked ? '1' : '0';
      settingsObj['notif_cand_assign'] = document.getElementById('triggerAssign').checked ? '1' : '0';
      settingsObj['notif_job_deadline'] = document.getElementById('triggerDeadline').checked ? '1' : '0';
      settingsObj['notif_offer'] = document.getElementById('triggerOffer').checked ? '1' : '0';
      settingsObj['notif_daily_summary'] = document.getElementById('triggerDaily').checked ? '1' : '0';
      settingsObj['notif_weekly_summary'] = document.getElementById('triggerWeekly').checked ? '1' : '0';
      
      try {
        const response = await fetch('api/manager/settings/update_settings.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ settings: settingsObj })
        });
        const res = await response.json();
        if (res.success) {
          showToast(res.message, 'success');
        } else {
          showToast(res.message, 'error');
        }
      } catch (error) {
        showToast('Failed to save notification preferences.', 'error');
      }
    });

    // Settings Preferences Form
    document.getElementById('settingsPreferencesForm')?.addEventListener('submit', async function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      const settingsObj = {};
      
      for (let [key, val] of formData.entries()) {
        settingsObj[key] = val;
      }
      
      try {
        const response = await fetch('api/manager/settings/update_settings.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ settings: settingsObj })
        });
        const res = await response.json();
        if (res.success) {
          showToast(res.message, 'success');
          // Apply theme mode change instantly
          applyThemePreference(settingsObj['pref_theme']);
        } else {
          showToast(res.message, 'error');
        }
      } catch (error) {
        showToast('Failed to save preferences.', 'error');
      }
    });

    // Settings Change Password Form
    document.getElementById('settingsChangePasswordForm')?.addEventListener('submit', async function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      try {
        const response = await fetch('api/manager/settings/change_password.php', {
          method: 'POST',
          body: formData
        });
        const res = await response.json();
        if (res.success) {
          showToast(res.message, 'success');
          this.reset();
        } else {
          showToast(res.message, 'error');
        }
      } catch (error) {
        showToast('Failed to change password.', 'error');
      }
    });

    // Settings Support Form
    document.getElementById('settingsSupportTicketForm')?.addEventListener('submit', async function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      try {
        const response = await fetch('api/manager/settings/submit_support.php', {
          method: 'POST',
          body: formData
        });
        const res = await response.json();
        if (res.success) {
          showToast(res.message, 'success');
          this.reset();
        } else {
          showToast(res.message, 'error');
        }
      } catch (error) {
        showToast('Failed to submit support request.', 'error');
      }
    });
});

// Load Login History
async function loadLoginHistory() {
  const container = document.getElementById('loginHistoryTableBody');
  if (!container) return;
  
  try {
    const response = await fetch('api/manager/settings/login_history.php');
    const res = await response.json();
    if (res.success && res.history.length) {
      container.innerHTML = res.history.map(row => {
        let statusBadge = row.status === 'success' 
          ? '<span class="badge bg-success" style="font-size:0.75rem;">Success</span>'
          : '<span class="badge bg-danger" style="font-size:0.75rem;">Failed</span>';
          
        return `
          <tr>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem;">${escapeHtml(row.login_time)}</td>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem; font-family:monospace;">${escapeHtml(row.ip_address)}</td>
            <td style="font-size:0.8rem; padding:0.6rem 0.75rem;">${statusBadge}</td>
            <td style="font-size:0.75rem; padding:0.6rem 0.75rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(row.user_agent)}">${escapeHtml(row.user_agent)}</td>
          </tr>
        `;
      }).join('');
    } else {
      container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">No login history recorded.</td></tr>';
    }
  } catch (error) {
    container.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-danger">Failed to load login history logs.</td></tr>';
  }
}

// Toggle 2FA settings
async function toggle2FAPreference(isChecked) {
  const val = isChecked ? '1' : '0';
  try {
    await fetch('api/manager/settings/update_settings.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ settings: { 'pref_2fa': val } })
    });
    showToast('Two-Factor Authentication configuration saved.', 'info');
  } catch (e) {
    showToast('Failed to update 2FA configuration.', 'error');
  }
}
</script>
