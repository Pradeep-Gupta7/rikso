<!-- Centralized Candidate Management UI Module -->
<style>
  :root {
    --cand-primary: #6c5ce7;
    --cand-primary-light: rgba(108, 92, 231, 0.1);
    --cand-success: #00b894;
    --cand-warning: #f1c40f;
    --cand-danger: #d63031;
    --cand-info: #0984e3;
    --cand-muted: #636e72;
    --cand-bg: #f8f9fa;
    --cand-border: #dfe6e9;
  }

  /* Star rating favorite transition */
  .fav-star {
    cursor: pointer;
    font-size: 1.2rem;
    transition: transform 0.2s ease, color 0.2s ease;
  }
  .fav-star:hover {
    transform: scale(1.2);
  }
  .fav-star.active {
    color: var(--cand-warning);
  }

  /* Table avatar styles */
  .cand-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    background: var(--cand-primary-light);
    color: var(--cand-primary);
  }

  /* Profile drawer styles */
  .profile-drawer {
    position: fixed;
    top: 0;
    right: -480px;
    width: 480px;
    height: 100vh;
    background: #fff;
    box-shadow: -5px 0 25px rgba(0,0,0,0.15);
    z-index: 1050;
    transition: right 0.3s cubic-bezier(0.77, 0, 0.175, 1);
    display: flex;
    flex-direction: column;
  }
  .profile-drawer.open {
    right: 0;
  }
  .profile-drawer-header {
    background: #f7f8fc;
    border-bottom: 1px solid var(--cand-border);
    padding: 1.25rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .profile-drawer-body {
    flex-grow: 1;
    overflow-y: auto;
    padding: 1.5rem;
  }

  /* Timeline list styles */
  .timeline-list {
    position: relative;
    border-left: 2px solid var(--cand-border);
    padding-left: 1.25rem;
    margin-left: 0.5rem;
  }
  .timeline-item {
    position: relative;
    margin-bottom: 1.25rem;
  }
  .timeline-marker {
    position: absolute;
    left: -27px;
    top: 2px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--cand-primary);
    border: 2px solid #fff;
  }
  .timeline-item-title {
    font-size: 0.85rem;
    font-weight: 600;
  }
  .timeline-item-time {
    font-size: 0.72rem;
    color: var(--cand-muted);
  }

  /* Notes styling */
  .note-bubble {
    background: #f1f2f6;
    border-radius: 0.75rem;
    padding: 0.75rem 1rem;
    margin-bottom: 0.75rem;
    font-size: 0.82rem;
    border-left: 4px solid var(--cand-primary);
  }

  /* Analytics styling */
  .analytics-card {
    border-radius: 1rem;
    border: 1px solid var(--cand-border);
    padding: 1.25rem;
    background: #fff;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  }

  /* Micro-animations */
  .hover-scale {
    transition: transform 0.2s;
  }
  .hover-scale:hover {
    transform: translateY(-2px);
  }
</style>

<div class="row g-4 mb-4">
  <!-- Dynamic Dashboard metrics for Candidates -->
  <div class="col-lg-3 col-sm-6">
    <div class="analytics-card d-flex align-items-center gap-3">
      <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
        <i class="bi bi-people fs-4"></i>
      </div>
      <div>
        <h3 class="mb-0 fw-bold" id="metric-total-candidates">-</h3>
        <small class="text-muted">Total Candidates</small>
      </div>
    </div>
  </div>
  <div class="col-lg-3 col-sm-6">
    <div class="analytics-card d-flex align-items-center gap-3">
      <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
        <i class="bi bi-person-check fs-4"></i>
      </div>
      <div>
        <h3 class="mb-0 fw-bold" id="metric-placed-candidates">-</h3>
        <small class="text-muted">Placed Candidates</small>
      </div>
    </div>
  </div>
  <div class="col-lg-3 col-sm-6">
    <div class="analytics-card d-flex align-items-center gap-3">
      <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
        <i class="bi bi-star-fill fs-4"></i>
      </div>
      <div>
        <h3 class="mb-0 fw-bold" id="metric-starred-candidates">-</h3>
        <small class="text-muted">Starred Candidates</small>
      </div>
    </div>
  </div>
  <div class="col-lg-3 col-sm-6">
    <div class="analytics-card d-flex align-items-center gap-3">
      <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
        <i class="bi bi-rocket fs-4"></i>
      </div>
      <div>
        <h3 class="mb-0 fw-bold" id="metric-active-pipeline">-</h3>
        <small class="text-muted">In Active Pipeline</small>
      </div>
    </div>
  </div>
</div>

<!-- Main Candidates Section -->
<div class="admin-card border-0 shadow-sm p-4" style="border-radius:1rem; background:#fff;">
  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-person-workspace me-2 text-primary"></i> Candidates Base</h5>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-primary btn-sm rounded-pill" onclick="toggleAnalyticsView()"><i class="bi bi-bar-chart-line me-1"></i> Toggle Analytics</button>
      <button class="btn btn-outline-secondary btn-sm rounded-pill" id="btn-cand-export" onclick="exportCandidatesData()"><i class="bi bi-download me-1"></i> Export CSV</button>
      <button class="btn btn-primary btn-sm rounded-pill" id="btn-cand-add" onclick="openAddCandidateModal()"><i class="bi bi-plus-lg me-1"></i> Add Candidate</button>
    </div>
  </div>

  <!-- Vendor-only: Submit a Candidate CTA (hidden for non-vendors) -->
  <div id="vendor-submit-cta" style="display:none;" class="mb-4">
    <div style="background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 50%, #74b9ff 100%); border-radius: 0.85rem; padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
      <div class="d-flex align-items-center gap-3">
        <div style="background: rgba(255,255,255,0.2); border-radius: 50%; width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
          <i class="bi bi-send-fill" style="font-size: 1.3rem; color: #fff;"></i>
        </div>
        <div>
          <div style="color: #fff; font-weight: 700; font-size: 0.95rem; margin-bottom: 0.15rem;">Submit a Candidate to a Job</div>
          <div style="color: rgba(255,255,255,0.82); font-size: 0.78rem;">Pick any candidate from the list below and submit them to one of your assigned jobs.</div>
        </div>
      </div>
      <button class="btn btn-light fw-bold rounded-pill px-4 py-2 d-flex align-items-center gap-2"
              style="font-size: 0.85rem; color: #6c5ce7; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.12); transition: transform 0.15s ease;"
              onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'"
              onclick="openVendorQuickSubmitModal()">
        <i class="bi bi-plus-circle-fill"></i> Submit a Candidate
      </button>
    </div>
  </div>

  <!-- Analytics charts container (Hidden by default) -->
  <div id="candidates-analytics-block" style="display:none;" class="mb-4 p-3 bg-light rounded-3">
    <div class="row g-3">
      <div class="col-md-4">
        <h6 class="fw-bold mb-2">By Source</h6>
        <div id="chart-by-source" class="d-flex flex-column gap-2"></div>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold mb-2">By Pipeline Stage</h6>
        <div id="chart-by-stage" class="d-flex flex-column gap-2"></div>
      </div>
      <div class="col-md-4">
        <h6 class="fw-bold mb-2">By Status</h6>
        <div id="chart-by-status" class="d-flex flex-column gap-2"></div>
      </div>
    </div>
  </div>

  <!-- Filters Row -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <input type="text" class="form-control form-control-sm" id="cand-search-input" placeholder="Search by name, email, phone, location, tags..." oninput="fetchAndRenderCandidates()">
    </div>
    <div class="col-md-2">
      <input type="text" class="form-control form-control-sm" id="cand-skills-input" placeholder="Filter by skills (e.g. php)" oninput="fetchAndRenderCandidates()">
    </div>
    <div class="col-md-2">
      <select class="form-select form-select-sm" id="cand-status-filter" onchange="fetchAndRenderCandidates()">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="placed">Placed</option>
        <option value="blacklisted">Blacklisted</option>
        <option value="inactive">Inactive</option>
      </select>
    </div>
    <div class="col-md-2">
      <select class="form-select form-select-sm" id="cand-source-filter" onchange="fetchAndRenderCandidates()">
        <option value="">All Sources</option>
        <option value="Direct">Direct</option>
        <option value="LinkedIn">LinkedIn</option>
        <option value="Referral">Referral</option>
        <option value="Job Board">Job Board</option>
        <option value="Vendor">Vendor</option>
      </select>
    </div>
    <div class="col-md-2">
      <select class="form-select form-select-sm" id="cand-fav-filter" onchange="fetchAndRenderCandidates()">
        <option value="">All Favorites</option>
        <option value="1">Favorites Only</option>
      </select>
    </div>
  </div>

  <!-- Candidates Table -->
  <div class="table-responsive">
    <table class="table table-hover align-middle" style="font-size: 0.88rem;">
      <thead class="table-light">
        <tr>
          <th width="40">Star</th>
          <th>Candidate</th>
          <th>Phone / Location</th>
          <th>Skills</th>
          <th>ATS Stage</th>
          <th>Assigned Recruiter</th>
          <th>Joined</th>
          <th width="100">Actions</th>
        </tr>
      </thead>
      <tbody id="candidates-table-body">
        <tr>
          <td colspan="8" class="text-center py-4 text-muted">Loading candidates...</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Add/Edit Candidate Modal -->
<div class="modal fade" id="candidateFormModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form id="cand-form" onsubmit="submitCandidateForm(event)">
        <input type="hidden" name="id" id="cand-form-id">
        <input type="hidden" name="action" id="cand-form-action" value="create">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="cand-modal-title">Add Candidate</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning d-none" id="cand-duplicate-alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> A candidate with this email address already exists. Saving will update/override the record.
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Full Name *</label>
              <input type="text" class="form-control" name="full_name" id="cand-form-name" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Email Address *</label>
              <input type="email" class="form-control" name="email" id="cand-form-email" oninput="detectDuplicateEmail(this.value)" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Phone Number</label>
              <input type="text" class="form-control" name="phone" id="cand-form-phone">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Location / Address</label>
              <input type="text" class="form-control" name="location" id="cand-form-location">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Skills (Comma-separated)</label>
              <input type="text" class="form-control" name="skills" id="cand-form-skills" placeholder="e.g. React, PHP, MySQL">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Current Company</label>
              <input type="text" class="form-control" name="current_company" id="cand-form-curr-company">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Notice Period</label>
              <input type="text" class="form-control" name="notice_period" id="cand-form-notice" placeholder="e.g. Immediate, 1 Month">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Availability</label>
              <input type="text" class="form-control" name="availability" id="cand-form-avail" placeholder="e.g. 15 Days">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Current CTC</label>
              <input type="number" step="0.01" class="form-control" name="current_ctc" id="cand-form-cctc">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Expected CTC</label>
              <input type="number" step="0.01" class="form-control" name="expected_ctc" id="cand-form-ectc">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Source</label>
              <select class="form-select" name="source" id="cand-form-source">
                <option value="Direct">Direct</option>
                <option value="LinkedIn">LinkedIn</option>
                <option value="Referral">Referral</option>
                <option value="Job Board">Job Board</option>
                <option value="Vendor">Vendor</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Status</label>
              <select class="form-select" name="status" id="cand-form-status">
                <option value="active">Active</option>
                <option value="placed">Placed</option>
                <option value="blacklisted">Blacklisted</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
            <div class="col-md-6" id="field-assign-recruiter">
              <label class="form-label fw-semibold">Assign Recruiter</label>
              <select class="form-select" name="assigned_recruiter_id" id="cand-form-recruiter">
                <option value="">Unassigned</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">LinkedIn URL</label>
              <input type="url" class="form-control" name="linkedin_url" id="cand-form-linkedin">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Tags (Comma-separated)</label>
              <input type="text" class="form-control" name="tags" id="cand-form-tags" placeholder="e.g. Lead, Remote">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Upload Resume (PDF/Word)</label>
              <input type="file" class="form-control" name="resume">
            </div>
            <div class="col-md-12">
              <label class="form-label fw-semibold">Notes / Cover Letter</label>
              <textarea class="form-control" name="candidate_notes" id="cand-form-notes" rows="3"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="cand-submit-btn">Save Candidate</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Profile Drawer Panel -->
<div class="profile-drawer" id="candidateProfileDrawer">
  <div class="profile-drawer-header">
    <div class="d-flex align-items-center gap-2">
      <div class="cand-avatar" id="drawer-avatar">C</div>
      <div>
        <h6 class="mb-0 fw-bold" id="drawer-title-name">Candidate Name</h6>
        <span class="badge bg-primary-subtle text-primary" id="drawer-title-role" style="font-size: 0.72rem;">Candidate</span>
      </div>
    </div>
    <button type="button" class="btn-close" onclick="closeProfileDrawer()"></button>
  </div>
  <div class="profile-drawer-body">
    <!-- Quick Actions -->
    <div class="d-flex gap-2 mb-4 flex-wrap">
      <button class="btn btn-xs btn-outline-primary" id="act-btn-move" onclick="openMoveStageModal()"><i class="bi bi-arrow-right-short"></i> Move Stage</button>
      <button class="btn btn-xs btn-outline-secondary" id="act-btn-assign" onclick="openAssignRecruiterModal()"><i class="bi bi-person-fill-gear"></i> Assign</button>
      <button class="btn btn-xs btn-success" id="act-btn-submit-job" style="display:none;" onclick="openVendorSubmitExistingFromDrawer()"><i class="bi bi-send-fill"></i> Submit to Job</button>
      <button class="btn btn-xs btn-outline-success" id="act-btn-note" onclick="openAddNoteModal()"><i class="bi bi-chat-left-text"></i> Add Note</button>
      <a class="btn btn-xs btn-success" id="act-btn-resume" href="#" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Resume</a>
    </div>

    <!-- Navigation Pills -->
    <ul class="nav nav-tabs mb-3" style="font-size: 0.8rem;">
      <li class="nav-item"><a class="nav-link active" href="#tab-details" data-bs-toggle="tab">Details</a></li>
      <li class="nav-item"><a class="nav-link" href="#tab-history" data-bs-toggle="tab">Applications</a></li>
      <li class="nav-item"><a class="nav-link" href="#tab-notes" data-bs-toggle="tab">Notes</a></li>
      <li class="nav-item"><a class="nav-link" href="#tab-timeline" data-bs-toggle="tab">Timeline</a></li>
    </ul>

    <!-- Tabs content -->
    <div class="tab-content" style="font-size: 0.82rem;">
      <!-- Tab 1: Details -->
      <div class="tab-pane fade show active" id="tab-details">
        <table class="table table-sm table-borderless">
          <tr><td class="text-muted fw-medium" width="120">Email:</td><td id="det-email">-</td></tr>
          <tr><td class="text-muted fw-medium">Phone:</td><td id="det-phone">-</td></tr>
          <tr><td class="text-muted fw-medium">Location:</td><td id="det-location">-</td></tr>
          <tr><td class="text-muted fw-medium">Current Comp:</td><td id="det-company">-</td></tr>
          <tr><td class="text-muted fw-medium">Notice Period:</td><td id="det-notice">-</td></tr>
          <tr><td class="text-muted fw-medium">Availability:</td><td id="det-avail">-</td></tr>
          <tr><td class="text-muted fw-medium">Current CTC:</td><td id="det-cctc">-</td></tr>
          <tr><td class="text-muted fw-medium">Expected CTC:</td><td id="det-ectc">-</td></tr>
          <tr><td class="text-muted fw-medium">Source:</td><td id="det-source">-</td></tr>
          <tr><td class="text-muted fw-medium">Status:</td><td id="det-status">-</td></tr>
          <tr><td class="text-muted fw-medium">LinkedIn:</td><td id="det-linkedin">-</td></tr>
        </table>
        <div class="mb-3">
          <h6 class="fw-bold mb-1">Skills</h6>
          <div id="det-skills-container"></div>
        </div>
        <div class="mb-3">
          <h6 class="fw-bold mb-1">Tags</h6>
          <div id="det-tags-container"></div>
        </div>
      </div>

      <!-- Tab 2: Applications & History -->
      <div class="tab-pane fade" id="tab-history">
        <h6 class="fw-bold mb-2">Job Applications</h6>
        <div id="drawer-apps-list" class="d-flex flex-column gap-2 mb-3"></div>
        
        <h6 class="fw-bold mb-2 border-top pt-2">Interviews</h6>
        <div id="drawer-interviews-list" class="d-flex flex-column gap-2 mb-3"></div>

        <h6 class="fw-bold mb-2 border-top pt-2">Offers</h6>
        <div id="drawer-offers-list" class="d-flex flex-column gap-2"></div>
      </div>

      <!-- Tab 3: Notes -->
      <div class="tab-pane fade" id="tab-notes">
        <div id="drawer-notes-list"></div>
      </div>

      <!-- Tab 4: Timeline -->
      <div class="tab-pane fade" id="tab-timeline">
        <div class="timeline-list" id="drawer-timeline-list"></div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Modals inside Profile View -->
<!-- Add Note Modal -->
<div class="modal fade" id="candNoteModal" tabindex="-1" style="z-index: 1100;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="cand-note-form" onsubmit="submitNoteForm(event)">
        <input type="hidden" name="candidate_id" id="cand-note-cid">
        <input type="hidden" name="action" value="add_note">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Add Note</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-medium">Note Type</label>
            <select class="form-select" name="note_type" required>
              <option value="general">General</option>
              <option value="interview">Interview Feedback</option>
              <option value="offer">Offer Note</option>
              <option value="reference">Reference Check</option>
              <option value="warning">Warning / Alert</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-medium">Note Text</label>
            <textarea class="form-control" name="note_text" rows="4" required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm">Add Note</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Assign Recruiter Modal -->
<div class="modal fade" id="candAssignModal" tabindex="-1" style="z-index: 1100;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="cand-assign-form" onsubmit="submitAssignForm(event)">
        <input type="hidden" name="candidate_id" id="cand-assign-cid">
        <input type="hidden" name="action" value="assign_recruiter">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Assign Recruiter</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-medium">Recruiter</label>
            <select class="form-select" name="recruiter_id" id="modal-assign-recruiter-list" required>
              <option value="">Unassigned / Clear</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm">Save Assignment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Move Stage Modal -->
<div class="modal fade" id="candMoveStageModal" tabindex="-1" style="z-index: 1100;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="cand-move-form" onsubmit="submitMoveStageForm(event)">
        <input type="hidden" name="candidate_id" id="cand-move-cid">
        <input type="hidden" name="action" value="move_stage">
        <div class="modal-header">
          <h6 class="modal-title fw-bold">Move ATS Stage</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-medium">ATS Stage</label>
            <select class="form-select" name="stage_id" id="modal-move-stage-list" required>
              <!-- Filled dynamically -->
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary btn-sm">Update Stage</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- JS Controller Logic -->
<script>
  let candAllRecruitersList = [];
  let allStagesList = [];
  let candidatesData = [];
  let currentOpenCandId = null;

  // Initialize UI on load
  function initCandidatesModule() {
    // Hide UI elements based on CAND_CONFIG permissions
    if (window.CAND_CONFIG) {
      if (!window.CAND_CONFIG.canCreate) {
        document.getElementById('btn-cand-add').style.display = 'none';
      }
      if (!window.CAND_CONFIG.canExport) {
        document.getElementById('btn-cand-export').style.display = 'none';
      }
      if (!window.CAND_CONFIG.canAssign) {
        document.getElementById('field-assign-recruiter').style.display = 'none';
        document.getElementById('act-btn-assign').style.display = 'none';
      }
      if (!window.CAND_CONFIG.canMoveStage) {
        document.getElementById('act-btn-move').style.display = 'none';
      }
      if (window.CAND_CONFIG.role === 'vendor') {
        const btnSubmit = document.getElementById('act-btn-submit-job');
        if (btnSubmit) btnSubmit.style.display = 'inline-block';
        const ctaBlock = document.getElementById('vendor-submit-cta');
        if (ctaBlock) ctaBlock.style.display = 'block';
      }
    }

    fetchAndRenderCandidates();
    fetchAnalytics();
  }

  if (document.readyState === 'loading') {
    document.addEventListener("DOMContentLoaded", initCandidatesModule);
  } else {
    initCandidatesModule();
  }

  function fetchAndRenderCandidates() {
    const search = document.getElementById('cand-search-input').value;
    const skills = document.getElementById('cand-skills-input').value;
    const status = document.getElementById('cand-status-filter').value;
    const source = document.getElementById('cand-source-filter').value;
    const fav = document.getElementById('cand-fav-filter').value;

    let url = 'api/candidates/index.php?action=list';
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (skills) url += `&skills=${encodeURIComponent(skills)}`;
    if (status) url += `&status=${encodeURIComponent(status)}`;
    if (source) url += `&source=${encodeURIComponent(source)}`;
    if (fav) url += `&is_favorite=${fav}`;

    fetch(url)
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          candidatesData = res.data || [];
          candAllRecruitersList = res.recruiters || [];
          allStagesList = res.stages || [];
          
          // Populate recruiter dropdowns
          const formRecDropdown = document.getElementById('cand-form-recruiter');
          const modalRecDropdown = document.getElementById('modal-assign-recruiter-list');
          if (formRecDropdown) {
            formRecDropdown.innerHTML = '<option value="">Unassigned</option>';
            candAllRecruitersList.forEach(r => {
              formRecDropdown.innerHTML += `<option value="${r.id}">${r.full_name} (${r.email})</option>`;
            });
          }
          if (modalRecDropdown) {
            modalRecDropdown.innerHTML = '<option value="">Unassigned / Clear</option>';
            candAllRecruitersList.forEach(r => {
              modalRecDropdown.innerHTML += `<option value="${r.id}">${r.full_name}</option>`;
            });
          }

          // Populate Move Stage dropdown
          const moveDropdown = document.getElementById('modal-move-stage-list');
          if (moveDropdown) {
            moveDropdown.innerHTML = '';
            allStagesList.forEach(s => {
              moveDropdown.innerHTML += `<option value="${s.id}">${s.stage_name}</option>`;
            });
          }

          renderCandidatesTable(candidatesData);
        } else {
          showToast('Failed to load candidates: ' + res.message, 'error');
        }
      })
      .catch(err => {
        console.error(err);
        showToast('Network error loading candidates.', 'error');
      });
  }

  function renderCandidatesTable(data) {
    const tbody = document.getElementById('candidates-table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (data.length === 0) {
      tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No candidates found matching the filters.</td></tr>`;
      return;
    }

    data.forEach(c => {
      const starClass = c.is_favorite == 1 ? 'bi-star-fill active' : 'bi-star text-secondary';
      const initials = c.full_name.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase();
      
      const badgeClasses = {
        'Applied': 'bg-secondary',
        'Screening': 'bg-info text-dark',
        'Shortlisted': 'bg-primary',
        'Interview Round 1': 'bg-warning text-dark',
        'Interview Round 2': 'bg-warning text-dark',
        'Offer': 'bg-success',
        'Joined': 'bg-dark'
      };
      const stageName = c.current_stage || 'Applied';
      const stageBadge = `<span class="badge ${badgeClasses[stageName] || 'bg-secondary'}" style="font-size:0.75rem;">${stageName}</span>`;
      
      const recName = c.recruiter_name ? `<span class="badge bg-light text-dark border"><i class="bi bi-person-fill me-1"></i>${escapeHtml(c.recruiter_name)}</span>` : '<span class="text-muted">Unassigned</span>';
      
      const statusLabels = {
        'active': 'bg-success-subtle text-success',
        'placed': 'bg-primary-subtle text-primary',
        'blacklisted': 'bg-danger-subtle text-danger',
        'inactive': 'bg-light text-secondary'
      };
      const statusBadge = `<span class="badge ${statusLabels[c.status] || 'bg-light text-secondary'}" style="font-size:0.72rem; text-transform:uppercase;">${c.status}</span>`;

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><i class="bi ${starClass} fav-star" onclick="toggleCandFavorite(${c.id}, ${c.is_favorite})"></i></td>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div class="cand-avatar">${initials}</div>
            <div>
              <a href="#" class="fw-bold text-dark text-decoration-none" onclick="openProfileDrawer(${c.id}); return false;">${escapeHtml(c.full_name)}</a>
              <div class="text-muted" style="font-size: 0.75rem;">${escapeHtml(c.email)}</div>
            </div>
          </div>
        </td>
        <td>
          <div>${escapeHtml(c.phone || 'N/A')}</div>
          <div class="text-muted" style="font-size: 0.75rem;">${escapeHtml(c.location || 'N/A')}</div>
        </td>
        <td>
          <div class="d-flex flex-wrap gap-1">
            ${c.skills ? c.skills.split(',').slice(0, 3).map(s => `<span class="badge bg-light text-secondary border" style="font-size:0.7rem;">${escapeHtml(s.trim())}</span>`).join('') : '-'}
            ${c.skills && c.skills.split(',').length > 3 ? '<span class="text-muted" style="font-size:0.7rem;">+more</span>' : ''}
          </div>
        </td>
        <td>${stageBadge}</td>
        <td>${recName}</td>
        <td>${statusBadge}</td>
        <td>
          <div class="d-flex gap-1 align-items-center">
            ${window.CAND_CONFIG && window.CAND_CONFIG.canEdit ? `<button class="btn btn-sm btn-outline-primary" onclick="openEditCandidateModal(${c.id})"><i class="bi bi-pencil"></i></button>` : ''}
            ${window.CAND_CONFIG && window.CAND_CONFIG.role === 'vendor' ? `<button class="btn btn-sm btn-success d-flex align-items-center gap-1 py-1" onclick="openVendorSubmitExistingModal(${c.id}, '${escapeHtml(c.full_name)}', '${escapeHtml(c.email)}', '${escapeHtml(c.phone || '')}')" style="font-size:0.75rem;"><i class="bi bi-send-fill"></i> Submit to Job</button>` : ''}
            ${window.CAND_CONFIG && window.CAND_CONFIG.canDelete ? `<button class="btn btn-sm btn-outline-danger" onclick="deleteCandidate(${c.id})"><i class="bi bi-trash"></i></button>` : ''}
          </div>
        </td>
      `;
      tbody.appendChild(tr);
    });
  }

  function toggleCandFavorite(id, current) {
    const nextVal = current == 1 ? 0 : 1;
    const fd = new FormData();
    fd.append('action', 'toggle_favorite');
    fd.append('id', id);
    fd.append('is_favorite', nextVal);

    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          fetchAndRenderCandidates();
          if (currentOpenCandId === id) {
            refreshProfileDrawer(id);
          }
        }
      });
  }

  function deleteCandidate(id) {
    if (!confirm('Are you absolutely sure you want to delete this candidate? All timeline logs, notes, and records will be deleted.')) return;
    
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);

    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          fetchAndRenderCandidates();
          closeProfileDrawer();
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  // Duplicate Check logic
  let emailDebounceTimer;
  function detectDuplicateEmail(email) {
    clearTimeout(emailDebounceTimer);
    if (!email || email.indexOf('@') === -1) {
      document.getElementById('cand-duplicate-alert').classList.add('d-none');
      return;
    }

    emailDebounceTimer = setTimeout(() => {
      // Look up inside loaded candidatesData (since we are doing local duplicate warning checks)
      const isDup = candidatesData.some(c => c.email.toLowerCase() === email.trim().toLowerCase() && c.id != document.getElementById('cand-form-id').value);
      const alertDiv = document.getElementById('cand-duplicate-alert');
      if (isDup) {
        alertDiv.classList.remove('d-none');
      } else {
        alertDiv.classList.add('d-none');
      }
    }, 400);
  }

  // Add Candidate
  function openAddCandidateModal() {
    const form = document.getElementById('cand-form');
    form.reset();
    document.getElementById('cand-form-id').value = '';
    document.getElementById('cand-form-action').value = 'create';
    document.getElementById('cand-modal-title').textContent = 'Add Candidate';
    document.getElementById('cand-submit-btn').textContent = 'Save Candidate';
    document.getElementById('cand-duplicate-alert').classList.add('d-none');
    
    // Enable email field
    document.getElementById('cand-form-email').removeAttribute('readonly');
    document.getElementById('cand-form-email').classList.remove('bg-light');

    new bootstrap.Modal(document.getElementById('candidateFormModal')).show();
  }

  // Edit Candidate
  function openEditCandidateModal(id) {
    const c = candidatesData.find(cand => cand.id == id);
    if (!c) return;

    const form = document.getElementById('cand-form');
    form.reset();
    document.getElementById('cand-form-id').value = c.id;
    document.getElementById('cand-form-action').value = 'update';
    document.getElementById('cand-modal-title').textContent = 'Edit Candidate Profile';
    document.getElementById('cand-submit-btn').textContent = 'Update Profile';
    document.getElementById('cand-duplicate-alert').classList.add('d-none');

    document.getElementById('cand-form-name').value = c.full_name;
    document.getElementById('cand-form-email').value = c.email;
    document.getElementById('cand-form-phone').value = c.phone || '';
    document.getElementById('cand-form-location').value = c.location || '';
    document.getElementById('cand-form-skills').value = c.skills || '';
    document.getElementById('cand-form-curr-company').value = c.current_company || '';
    document.getElementById('cand-form-notice').value = c.notice_period || '';
    document.getElementById('cand-form-avail').value = c.availability || '';
    document.getElementById('cand-form-cctc').value = c.current_ctc || '';
    document.getElementById('cand-form-ectc').value = c.expected_ctc || '';
    document.getElementById('cand-form-source').value = c.source || 'Direct';
    document.getElementById('cand-form-status').value = c.status || 'active';
    document.getElementById('cand-form-recruiter').value = c.assigned_recruiter_id || '';
    document.getElementById('cand-form-linkedin').value = c.linkedin_url || '';
    document.getElementById('cand-form-tags').value = c.tags || '';
    document.getElementById('cand-form-notes').value = c.candidate_notes || '';

    // Lock email field
    document.getElementById('cand-form-email').setAttribute('readonly', 'true');
    document.getElementById('cand-form-email').classList.add('bg-light');

    new bootstrap.Modal(document.getElementById('candidateFormModal')).show();
  }

  function submitCandidateForm(e) {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);

    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          bootstrap.Modal.getInstance(document.getElementById('candidateFormModal')).hide();
          fetchAndRenderCandidates();
          fetchAnalytics();
        } else {
          showToast(res.message, 'error');
        }
      })
      .catch(err => {
        console.error(err);
        showToast('Server connection error.', 'error');
      });
  }

  // Profile Drawer
  function openProfileDrawer(id) {
    currentOpenCandId = id;
    refreshProfileDrawer(id);
    document.getElementById('candidateProfileDrawer').classList.add('open');
  }

  function closeProfileDrawer() {
    currentOpenCandId = null;
    document.getElementById('candidateProfileDrawer').classList.remove('open');
  }

  function refreshProfileDrawer(id) {
    fetch(`api/candidates/index.php?action=get&id=${id}`)
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          const c = res.candidate;
          document.getElementById('drawer-title-name').textContent = c.full_name;
          document.getElementById('drawer-avatar').textContent = c.full_name.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase();
          document.getElementById('drawer-title-role').textContent = (c.current_stage || 'Applied').toUpperCase();
          
          // Populate details
          document.getElementById('det-email').textContent = c.email;
          document.getElementById('det-phone').textContent = c.phone || 'N/A';
          document.getElementById('det-location').textContent = c.location || 'N/A';
          document.getElementById('det-company').textContent = c.current_company || 'N/A';
          document.getElementById('det-notice').textContent = c.notice_period || 'N/A';
          document.getElementById('det-avail').textContent = c.availability || 'N/A';
          document.getElementById('det-cctc').textContent = c.current_ctc ? parseFloat(c.current_ctc).toFixed(2) : 'N/A';
          document.getElementById('det-ectc').textContent = c.expected_ctc ? parseFloat(c.expected_ctc).toFixed(2) : 'N/A';
          document.getElementById('det-source').textContent = c.source;
          document.getElementById('det-status').textContent = c.status.toUpperCase();
          document.getElementById('det-linkedin').innerHTML = c.linkedin_url ? `<a href="${c.linkedin_url}" target="_blank">LinkedIn Profile <i class="bi bi-box-arrow-up-right"></i></a>` : 'N/A';

          // Skills
          const skillsContainer = document.getElementById('det-skills-container');
          skillsContainer.innerHTML = '';
          if (c.skills) {
            c.skills.split(',').forEach(s => {
              skillsContainer.innerHTML += `<span class="badge bg-primary-subtle text-primary me-1 mb-1" style="font-size:0.75rem;">${escapeHtml(s.trim())}</span>`;
            });
          } else {
            skillsContainer.innerHTML = '<span class="text-muted">None</span>';
          }

          // Tags
          const tagsContainer = document.getElementById('det-tags-container');
          tagsContainer.innerHTML = '';
          if (c.tags) {
            c.tags.split(',').forEach(t => {
              tagsContainer.innerHTML += `<span class="badge bg-secondary-subtle text-secondary me-1 mb-1" style="font-size:0.72rem;">${escapeHtml(t.trim())}</span>`;
            });
          } else {
            tagsContainer.innerHTML = '<span class="text-muted">None</span>';
          }

          // Resume action button
          const resumeBtn = document.getElementById('act-btn-resume');
          if (c.resume_path) {
            resumeBtn.href = c.resume_path;
            resumeBtn.classList.remove('disabled');
          } else {
            resumeBtn.href = '#';
            resumeBtn.classList.add('disabled');
          }

          // Applications History
          const appsList = document.getElementById('drawer-apps-list');
          appsList.innerHTML = '';
          if (res.applications && res.applications.length > 0) {
            res.applications.forEach(a => {
              appsList.innerHTML += `
                <div class="p-2 rounded border bg-light">
                  <div class="fw-bold">${escapeHtml(a.job_title)}</div>
                  <div class="text-muted" style="font-size:0.75rem;">Company: ${escapeHtml(a.company_name)}</div>
                  <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:0.72rem;">
                    <span class="badge bg-secondary">${escapeHtml(a.stage_name || 'Applied')}</span>
                    <span class="text-muted">${new Date(a.created_at).toLocaleDateString()}</span>
                  </div>
                </div>
              `;
            });
          } else {
            appsList.innerHTML = '<span class="text-muted">No applications found.</span>';
          }

          // Interviews
          const interviewsList = document.getElementById('drawer-interviews-list');
          interviewsList.innerHTML = '';
          if (res.interviews && res.interviews.length > 0) {
            res.interviews.forEach(i => {
              interviewsList.innerHTML += `
                <div class="p-2 rounded border bg-light">
                  <div class="fw-bold">${escapeHtml(i.job_title)}</div>
                  <div class="text-muted" style="font-size:0.75rem;">Interviewer: ${escapeHtml(i.interviewer_name || 'N/A')}</div>
                  <div class="text-muted" style="font-size:0.75rem;">Date: ${new Date(i.interview_date).toLocaleString()}</div>
                  <div class="mt-1" style="font-size:0.72rem;">Status: <span class="badge bg-info">${i.status}</span></div>
                </div>
              `;
            });
          } else {
            interviewsList.innerHTML = '<span class="text-muted">No interviews scheduled.</span>';
          }

          // Offers
          const offersList = document.getElementById('drawer-offers-list');
          offersList.innerHTML = '';
          if (res.offers && res.offers.length > 0) {
            res.offers.forEach(o => {
              offersList.innerHTML += `
                <div class="p-2 rounded border bg-light">
                  <div class="fw-bold">${escapeHtml(o.job_title)}</div>
                  <div class="text-muted" style="font-size:0.75rem;">Offered Salary: $${parseFloat(o.salary_offered).toLocaleString()}</div>
                  <div class="mt-1" style="font-size:0.72rem;">Status: <span class="badge bg-success">${o.status}</span></div>
                </div>
              `;
            });
          } else {
            offersList.innerHTML = '<span class="text-muted">No offers released.</span>';
          }

          // Notes
          const notesList = document.getElementById('drawer-notes-list');
          notesList.innerHTML = '';
          if (res.notes && res.notes.length > 0) {
            res.notes.forEach(n => {
              const dateText = new Date(n.created_at).toLocaleString();
              notesList.innerHTML += `
                <div class="note-bubble">
                  <div class="d-flex justify-content-between mb-1" style="font-size: 0.72rem; color:var(--cand-muted);">
                    <strong>${escapeHtml(n.author_name)}</strong>
                    <span>${dateText}</span>
                  </div>
                  <div>${escapeHtml(n.note_text)}</div>
                </div>
              `;
            });
          } else {
            notesList.innerHTML = '<span class="text-muted">No notes added.</span>';
          }

          // Timeline
          const timelineList = document.getElementById('drawer-timeline-list');
          timelineList.innerHTML = '';
          if (res.timeline && res.timeline.length > 0) {
            res.timeline.forEach(t => {
              timelineList.innerHTML += `
                <div class="timeline-item">
                  <div class="timeline-marker"></div>
                  <div class="timeline-item-title">${escapeHtml(t.event_label)}</div>
                  <div class="timeline-item-time">${escapeHtml(t.author_name || 'System')} • ${new Date(t.created_at).toLocaleString()}</div>
                </div>
              `;
            });
          } else {
            timelineList.innerHTML = '<span class="text-muted">No timeline log found.</span>';
          }
        }
      });
  }

  // Note Modal Actions
  function openAddNoteModal() {
    if (!currentOpenCandId) return;
    document.getElementById('cand-note-form').reset();
    document.getElementById('cand-note-cid').value = currentOpenCandId;
    new bootstrap.Modal(document.getElementById('candNoteModal')).show();
  }

  function submitNoteForm(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          bootstrap.Modal.getInstance(document.getElementById('candNoteModal')).hide();
          refreshProfileDrawer(currentOpenCandId);
          showToast(res.message, 'success');
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  // Recruiter Assignment Modal Actions
  function openAssignRecruiterModal() {
    if (!currentOpenCandId) return;
    document.getElementById('cand-assign-form').reset();
    document.getElementById('cand-assign-cid').value = currentOpenCandId;
    
    // Set current recruiter selection
    const c = candidatesData.find(cand => cand.id == currentOpenCandId);
    if (c) {
      document.getElementById('modal-assign-recruiter-list').value = c.assigned_recruiter_id || '';
    }

    new bootstrap.Modal(document.getElementById('candAssignModal')).show();
  }

  function submitAssignForm(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          bootstrap.Modal.getInstance(document.getElementById('candAssignModal')).hide();
          fetchAndRenderCandidates();
          refreshProfileDrawer(currentOpenCandId);
          showToast(res.message, 'success');
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  // Move Stage Modal Actions
  function openMoveStageModal() {
    if (!currentOpenCandId) return;
    document.getElementById('cand-move-form').reset();
    document.getElementById('cand-move-cid').value = currentOpenCandId;

    const c = candidatesData.find(cand => cand.id == currentOpenCandId);
    if (c) {
      document.getElementById('modal-move-stage-list').value = c.ats_stage_id || '';
    }

    new bootstrap.Modal(document.getElementById('candMoveStageModal')).show();
  }

  function submitMoveStageForm(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    fetch('api/candidates/index.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          bootstrap.Modal.getInstance(document.getElementById('candMoveStageModal')).hide();
          fetchAndRenderCandidates();
          refreshProfileDrawer(currentOpenCandId);
          showToast(res.message, 'success');
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  // Toggle Analytics View
  function toggleAnalyticsView() {
    const block = document.getElementById('candidates-analytics-block');
    if (block.style.display === 'none') {
      block.style.display = 'block';
      fetchAnalytics();
    } else {
      block.style.display = 'none';
    }
  }

  function fetchAnalytics() {
    fetch('api/candidates/index.php?action=analytics')
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          // Set metrics
          document.getElementById('metric-total-candidates').textContent = res.total;
          
          const placedCount = res.status.find(s => s.status === 'placed')?.count || 0;
          document.getElementById('metric-placed-candidates').textContent = placedCount;

          // Starred candidates count
          const starredCount = candidatesData.filter(c => c.is_favorite == 1).length;
          document.getElementById('metric-starred-candidates').textContent = starredCount;

          // Pipeline candidates count (all except placed, inactive, blacklisted)
          const pipelineCount = candidatesData.filter(c => c.status === 'active').length;
          document.getElementById('metric-active-pipeline').textContent = pipelineCount;

          // Render miniature charts inside the analytics block
          renderMiniChart('chart-by-source', res.source, 'source');
          renderMiniChart('chart-by-stage', res.stage, 'stage_name');
          renderMiniChart('chart-by-status', res.status, 'status');
        }
      });
  }

  function renderMiniChart(elementId, dataset, labelKey) {
    const container = document.getElementById(elementId);
    if (!container) return;
    container.innerHTML = '';

    if (!dataset || dataset.length === 0) {
      container.innerHTML = '<div class="text-muted" style="font-size:0.75rem;">No data available</div>';
      return;
    }

    const maxVal = Math.max(...dataset.map(d => d.count), 1);

    dataset.forEach(d => {
      const label = d[labelKey] || 'N/A';
      const count = d.count || 0;
      const pct = (count / maxVal) * 100;
      
      container.innerHTML += `
        <div style="font-size:0.75rem;">
          <div class="d-flex justify-content-between mb-1">
            <span>${escapeHtml(label)}</span>
            <span class="fw-bold">${count}</span>
          </div>
          <div style="height:6px; background:#dfe6e9; border-radius:4px; overflow:hidden;">
            <div style="height:100%; width:${pct}%; background:var(--cand-primary); border-radius:4px;"></div>
          </div>
        </div>
      `;
    });
  }

  // Export CSV
  function exportCandidatesData() {
    // Generate simple CSV content locally from candidatesData
    if (candidatesData.length === 0) {
      showToast('No candidates available to export.', 'warning');
      return;
    }

    let csv = 'ID,Full Name,Email,Phone,Location,Skills,Source,Status,Created At\n';
    candidatesData.forEach(c => {
      csv += `${c.id},"${c.full_name.replace(/"/g, '""')}","${c.email}","${(c.phone || '').replace(/"/g, '""')}","${(c.location || '').replace(/"/g, '""')}","${(c.skills || '').replace(/"/g, '""')}","${c.source}","${c.status}","${c.created_at}"\n`;
    });

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);
    link.setAttribute("href", url);
    link.setAttribute("download", "candidates_export.csv");
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  // Helper escapes
  function escapeHtml(text) {
    if (!text) return '';
    return text
      .toString()
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  // Submit Existing Candidate to Job Modal Logic
  // Opens a quick-submit modal pre-populated with a candidate picker (vendor CTA button)
  function openVendorQuickSubmitModal() {
    // Build candidate options from currently loaded list
    const options = (candidatesData || []).map(c =>
      `<option value="${c.id}" data-email="${escapeHtml(c.email)}" data-phone="${escapeHtml(c.phone || '')}">${escapeHtml(c.full_name)} — ${escapeHtml(c.email)}</option>`
    ).join('');

    const jobOpts = (window.VENDOR_ASSIGNED_JOBS || []).map(j =>
      `<option value="${j.id}">${escapeHtml(j.job_title)} (${escapeHtml(j.company_name)})</option>`
    ).join('');

    // Remove any stale instance
    const old = document.getElementById('vendorQuickSubmitCtaModal');
    if (old) old.remove();

    const modalEl = document.createElement('div');
    modalEl.id = 'vendorQuickSubmitCtaModal';
    modalEl.className = 'modal fade';
    modalEl.setAttribute('tabindex', '-1');
    modalEl.style.zIndex = '1200';
    modalEl.innerHTML = `
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="vendor-quick-submit-cta-form" onsubmit="submitVendorQuickCtaForm(event)">
            <input type="hidden" name="vendor_id" value="${window.CAND_CONFIG ? window.CAND_CONFIG.scopeId : 0}">
            <input type="hidden" name="candidate_name" id="vqsc-cname">
            <input type="hidden" name="email"          id="vqsc-email">
            <input type="hidden" name="phone"          id="vqsc-phone">
            <div class="modal-header" style="background:linear-gradient(135deg,#6c5ce7,#74b9ff); color:#fff;">
              <h6 class="modal-title fw-bold text-white"><i class="bi bi-send-fill me-2"></i>Submit a Candidate to a Job</h6>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              ${options.length === 0 ? '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>No candidates found. Candidates appear here once they are in the system.</div>' : ''}
              <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Select Candidate *</label>
                <select class="form-select" id="vqsc-cand-select" name="candidate_id" required onchange="syncVendorCtaCandidateFields(this)">
                  <option value="">Choose a candidate...</option>
                  ${options}
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Assigned Job *</label>
                <select class="form-select" name="job_id" required>
                  <option value="">Select Job...</option>
                  ${jobOpts}
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Upload Updated Resume <span class="text-muted fw-normal">(Optional)</span></label>
                <input type="file" class="form-control" name="resume" accept=".pdf,.doc,.docx">
                <div class="text-muted mt-1" style="font-size:0.75rem;">If skipped, the candidate's existing resume will be used.</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold text-secondary">Notes for Recruiter <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea class="form-control" name="feedback" rows="3" placeholder="Any notes..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-success btn-sm" ${options.length === 0 ? 'disabled' : ''}><i class="bi bi-send me-1"></i>Log Submission</button>
            </div>
          </form>
        </div>
      </div>
    `;
    document.body.appendChild(modalEl);
    new bootstrap.Modal(modalEl).show();
  }

  function syncVendorCtaCandidateFields(sel) {
    const opt = sel.selectedOptions[0];
    document.getElementById('vqsc-cname').value = opt ? opt.textContent.split(' — ')[0] : '';
    document.getElementById('vqsc-email').value = opt ? (opt.dataset.email || '') : '';
    document.getElementById('vqsc-phone').value = opt ? (opt.dataset.phone || '') : '';
  }

  function submitVendorQuickCtaForm(e) {
    e.preventDefault();
    const btn = e.target.querySelector('[type="submit"]');
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
    btn.disabled = true;

    fetch('api/vendor_submissions.php', {
      method: 'POST',
      body: new FormData(e.target)
    })
      .then(r => r.json())
      .then(res => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
        if (res.success) {
          showToast(res.message || 'Submission logged successfully!', 'success');
          bootstrap.Modal.getInstance(document.getElementById('vendorQuickSubmitCtaModal')).hide();
        } else {
          showToast(res.message || 'Failed to log submission.', 'error');
        }
      })
      .catch(() => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
        showToast('Connection error. Please try again.', 'error');
      });
  }

  function openVendorSubmitExistingFromDrawer() {
    if (!currentOpenCandId) return;
    const c = candidatesData.find(cand => cand.id == currentOpenCandId);
    if (c) {
      openVendorSubmitExistingModal(c.id, c.full_name, c.email, c.phone || '');
    }
  }

  function openVendorSubmitExistingModal(candidateId, candidateName, email, phone) {
    // 1. Create modal in DOM if not exists
    let modalEl = document.getElementById('vendorSubmitExistingModal');
    if (!modalEl) {
      modalEl = document.createElement('div');
      modalEl.id = 'vendorSubmitExistingModal';
      modalEl.className = 'modal fade';
      modalEl.setAttribute('tabindex', '-1');
      modalEl.setAttribute('aria-hidden', 'true');
      modalEl.style.zIndex = '1200';
      
      const jobsOptions = (window.VENDOR_ASSIGNED_JOBS || []).map(j => 
        `<option value="${j.id}">${escapeHtml(j.job_title)} (${escapeHtml(j.company_name)})</option>`
      ).join('');

      modalEl.innerHTML = `
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form id="vendor-submit-existing-form" onsubmit="submitVendorSubmitExistingForm(event)">
              <input type="hidden" name="candidate_id" id="vsub-cand-id">
              <input type="hidden" name="candidate_name" id="vsub-cand-name">
              <input type="hidden" name="email" id="vsub-cand-email">
              <input type="hidden" name="phone" id="vsub-cand-phone">
              <input type="hidden" name="vendor_id" value="${window.CAND_CONFIG ? window.CAND_CONFIG.scopeId : 0}">
              
              <div class="modal-header" style="background:linear-gradient(135deg,#6c5ce7,#a29bfe); color:#fff;">
                <h6 class="modal-title fw-bold text-white"><i class="bi bi-send-fill me-2"></i>Submit Candidate to Job</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <div class="mb-3">
                  <label class="form-label fw-semibold text-secondary">Candidate Name</label>
                  <input type="text" class="form-control bg-light" id="vsub-display-name" readonly>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-semibold text-secondary">Assigned Job *</label>
                  <select class="form-select" name="job_id" required>
                    <option value="">Select Job...</option>
                    ${jobsOptions}
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-semibold text-secondary">Upload Updated Resume (Optional)</label>
                  <input type="file" class="form-control" name="resume" accept=".pdf,.doc,.docx">
                  <div class="text-muted" style="font-size:0.75rem;">If skipped, the candidate's existing resume in our base will be used.</div>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-semibold text-secondary">Notes / Feedback for Recruiter</label>
                  <textarea class="form-control" name="feedback" rows="3" placeholder="Optional notes..."></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-send me-1"></i>Log Submission</button>
              </div>
            </form>
          </div>
        </div>
      `;
      document.body.appendChild(modalEl);
    }

    // 2. Set modal inputs
    document.getElementById('vsub-cand-id').value = candidateId;
    document.getElementById('vsub-cand-name').value = candidateName;
    document.getElementById('vsub-cand-email').value = email;
    document.getElementById('vsub-cand-phone').value = phone;
    document.getElementById('vsub-display-name').value = `${candidateName} (${email})`;
    
    // Reset form fields
    const form = document.getElementById('vendor-submit-existing-form');
    form.querySelector('select[name="job_id"]').value = '';
    form.querySelector('input[name="resume"]').value = '';
    form.querySelector('textarea[name="feedback"]').value = '';

    // 3. Open modal
    new bootstrap.Modal(modalEl).show();
  }

  function submitVendorSubmitExistingForm(e) {
    e.preventDefault();
    const btn = e.target.querySelector('[type="submit"]');
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
    btn.disabled = true;

    const fd = new FormData(e.target);
    fetch('api/vendor_submissions.php', {
      method: 'POST',
      body: fd
    })
      .then(res => res.json())
      .then(res => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
        if (res.success) {
          showToast(res.message, 'success');
          bootstrap.Modal.getInstance(document.getElementById('vendorSubmitExistingModal')).hide();
          closeProfileDrawer();
        } else {
          showToast(res.message, 'error');
        }
      })
      .catch(err => {
        btn.innerHTML = origHtml;
        btn.disabled = false;
        showToast('Connection error logging submission.', 'error');
      });
  }
</script>
