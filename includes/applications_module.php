<?php
/**
 * Rikso Applications Management Frontend Module
 * Self-contained HTML views, drag-and-drop Kanban, modals, and AJAX.
 */
?>
<!-- Styles and layout for Kanban Pipeline and Applications -->
<style>
  .apps-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
  }
  .apps-kpi-card {
    background: #ffffff;
    border: 1px solid var(--admin-border);
    border-radius: 0.85rem;
    padding: 1.25rem 1rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.01);
    border-left: 4px solid #ccc;
  }
  .apps-kpi-title {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--admin-muted);
    font-weight: 600;
    margin-bottom: 0.25rem;
  }
  .apps-kpi-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--admin-text);
  }

  /* Kanban Pipeline layout */
  .kanban-board {
    display: flex;
    gap: 1rem;
    overflow-x: auto;
    padding-bottom: 1.5rem;
    min-height: 500px;
    align-items: flex-start;
  }
  .kanban-column {
    background: #f8f9fa;
    border: 1px solid var(--admin-border);
    border-radius: 0.75rem;
    width: 280px;
    flex-shrink: 0;
    padding: 1rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.01);
    max-height: 80vh;
    overflow-y: auto;
  }
  .kanban-column-header {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--admin-text);
    margin-bottom: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid var(--admin-primary);
    padding-bottom: 0.5rem;
  }
  .kanban-column-header .badge {
    background: var(--admin-primary);
    color: #fff;
  }
  .kanban-cards-container {
    min-height: 400px;
  }
  .kanban-card {
    background: #ffffff;
    border: 1px solid var(--admin-border);
    border-radius: 0.5rem;
    padding: 0.85rem;
    margin-bottom: 0.75rem;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
    cursor: grab;
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .kanban-card:active {
    cursor: grabbing;
  }
  .kanban-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(108,92,231,0.08);
  }
  .kanban-card-title {
    font-size: 0.85rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    color: var(--admin-text);
  }
  .kanban-card-subtitle {
    font-size: 0.72rem;
    color: var(--admin-muted);
    margin-bottom: 0.5rem;
  }
  .kanban-card-meta {
    font-size: 0.68rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--admin-muted);
    border-top: 1px solid #f1f3f9;
    padding-top: 0.5rem;
    margin-top: 0.5rem;
  }

  /* History Timeline styles */
  .timeline-list {
    position: relative;
    padding-left: 2rem;
    list-style: none;
  }
  .timeline-list::before {
    content: '';
    position: absolute;
    left: 7px;
    top: 5px;
    bottom: 5px;
    width: 2px;
    background: #e9ecef;
  }
  .timeline-node {
    position: relative;
    margin-bottom: 1.5rem;
  }
  .timeline-node::before {
    content: '';
    position: absolute;
    left: -29px;
    top: 4px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: var(--admin-primary);
    border: 2px solid #fff;
    box-shadow: 0 0 0 3px rgba(108,92,231,0.25);
  }
  .timeline-node-title {
    font-size: 0.85rem;
    font-weight: 700;
  }
  .timeline-node-time {
    font-size: 0.7rem;
    color: var(--admin-muted);
  }
  
  /* Details tab buttons */
  .details-tab-nav {
    display: flex;
    border-bottom: 1px solid var(--admin-border);
    margin-bottom: 1.5rem;
    gap: 0.5rem;
    overflow-x: auto;
  }
  .details-tab-btn {
    padding: 0.5rem 1rem;
    border: none;
    background: none;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--admin-muted);
    border-bottom: 2px solid transparent;
    cursor: pointer;
    white-space: nowrap;
  }
  .details-tab-btn.active {
    color: var(--admin-primary);
    border-bottom-color: var(--admin-primary);
  }
</style>

<!-- ====================================================
     VIEW: ALL APPLICATIONS
==================================================== -->
<div id="view-apps-all" class="admin-view">
  <div class="admin-page-header admin-page-header-purple">
    <div>
      <h2><i class="bi bi-people-fill"></i> Applications Management</h2>
      <p>Monitor candidate workflows, transition states, schedule interviews, and log joining placements.</p>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-light btn-sm" onclick="switchView('apps-pipeline')"><i class="bi bi-bezier2"></i> Kanban Board</button>
      <button class="btn btn-light btn-sm" onclick="switchView('apps-reports')"><i class="bi bi-file-earmark-bar-graph"></i> Reports</button>
    </div>
  </div>

  <!-- KPI Grid -->
  <div class="apps-kpi-grid" id="appsKpiContainer">
    <div class="apps-kpi-card" style="border-left-color: #6c5ce7;">
      <div class="apps-kpi-title">Total Applications</div>
      <div class="apps-kpi-value" id="kpiTotalApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #00cec9;">
      <div class="apps-kpi-title">Under Review</div>
      <div class="apps-kpi-value" id="kpiReviewApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #0984e3;">
      <div class="apps-kpi-title">Shortlisted</div>
      <div class="apps-kpi-value" id="kpiShortApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #fdcb6e;">
      <div class="apps-kpi-title">Interviews Scheduled</div>
      <div class="apps-kpi-value" id="kpiIntApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #e17055;">
      <div class="apps-kpi-title">Offers Released</div>
      <div class="apps-kpi-value" id="kpiOfferApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #00b894;">
      <div class="apps-kpi-title">Placements (Joined)</div>
      <div class="apps-kpi-value" id="kpiPlaceApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #ff7675;">
      <div class="apps-kpi-title">Rejected Candidates</div>
      <div class="apps-kpi-value" id="kpiRejApps">0</div>
    </div>
    <div class="apps-kpi-card" style="border-left-color: #e84393;">
      <div class="apps-kpi-title">Offer Acceptance %</div>
      <div class="apps-kpi-value" id="kpiAcceptApps">0%</div>
    </div>
  </div>

  <!-- Realtime Summary Row -->
  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <div class="admin-card h-100">
        <h5 class="admin-card-title mb-3"><i class="bi bi-clock-history"></i> Recent Applications</h5>
        <div class="table-responsive">
          <table class="admin-table table-sm" style="font-size:0.8rem;">
            <thead>
              <tr>
                <th>Candidate</th>
                <th>Job Title</th>
                <th>Applied</th>
              </tr>
            </thead>
            <tbody id="recentAppsWidgetBody">
              <tr><td colspan="3" class="text-center text-muted">No recent applications</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="admin-card h-100">
        <h5 class="admin-card-title mb-3"><i class="bi bi-calendar2-check"></i> Today's Scheduled Interviews</h5>
        <div class="table-responsive">
          <table class="admin-table table-sm" style="font-size:0.8rem;">
            <thead>
              <tr>
                <th>Candidate</th>
                <th>Job Title</th>
                <th>Time</th>
                <th>Type</th>
              </tr>
            </thead>
            <tbody id="todayInterviewsWidgetBody">
              <tr><td colspan="4" class="text-center text-muted">No interviews scheduled today</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Table Filters & Listings -->
  <div class="admin-card">
    <div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
      <input type="text" id="appsSearch" class="form-control form-control-sm" placeholder="Search candidate, job, ID..." style="width: 200px;" oninput="loadAppsTable()">
      
      <select id="appsStageFilter" class="form-select form-select-sm" style="width: 140px;" onchange="loadAppsTable()">
        <option value="">All Stages</option>
      </select>

      <select id="appsPriorityFilter" class="form-select form-select-sm" style="width: 130px;" onchange="loadAppsTable()">
        <option value="">All Priorities</option>
        <option value="High">High</option>
        <option value="Medium">Medium</option>
        <option value="Low">Low</option>
      </select>

      <select id="appsSourceFilter" class="form-select form-select-sm" style="width: 130px;" onchange="loadAppsTable()">
        <option value="">All Sources</option>
        <option value="Direct">Direct</option>
        <option value="LinkedIn">LinkedIn</option>
        <option value="Referral">Referral</option>
        <option value="Job Board">Job Board</option>
      </select>

      <select id="appsArchiveFilter" class="form-select form-select-sm" style="width: 120px;" onchange="loadAppsTable()">
        <option value="0">Active</option>
        <option value="1">Archived</option>
      </select>

      <button class="btn btn-sm btn-outline-secondary" onclick="resetAppFilters()"><i class="bi bi-funnel"></i> Clear</button>
    </div>

    <!-- Bulk Actions Panel -->
    <div class="p-2 border rounded mb-3 bg-light d-flex align-items-center gap-3" style="font-size: 0.85rem;">
      <span class="fw-bold text-muted"><i class="bi bi-check-all"></i> Bulk Actions:</span>
      <select id="bulkActionSelect" class="form-select form-select-sm" style="width: 180px;" onchange="toggleBulkActionStageSelect()">
        <option value="">Select Action...</option>
        <option value="change_stage">Transition Stage</option>
        <option value="change_priority">Update Priority</option>
        <option value="archive">Archive Selected</option>
      </select>

      <select id="bulkActionStageSelect" class="form-select form-select-sm" style="width: 150px; display:none;">
        <option value="">Choose Stage...</option>
      </select>

      <select id="bulkActionPrioritySelect" class="form-select form-select-sm" style="width: 150px; display:none;">
        <option value="">Choose Priority...</option>
        <option value="High">High</option>
        <option value="Medium">Medium</option>
        <option value="Low">Low</option>
      </select>

      <button class="btn btn-sm btn-primary" onclick="applyBulkAction()">Apply</button>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:40px;"><input type="checkbox" id="checkAllApps" onclick="toggleSelectAllApps(this)"></th>
            <th>ID</th>
            <th>Candidate</th>
            <th>Job & Company</th>
            <th>Source</th>
            <th>Priority</th>
            <th>Stage</th>
            <th>Last Updated</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="appsTableBody">
          <tr><td colspan="9" class="text-center py-4">Loading applications...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ====================================================
     VIEW: ATS PIPELINE KANBAN BOARD
==================================================== -->
<div id="view-apps-pipeline" class="admin-view">
  <div class="admin-page-header">
    <div>
      <h2><i class="bi bi-bezier2"></i> ATS Recruitment Kanban Board</h2>
      <p>Drag and drop candidate cards to trigger instant database state transitions.</p>
    </div>
    <button class="btn btn-outline-secondary btn-sm" onclick="switchView('apps-all')"><i class="bi bi-arrow-left"></i> Back to List</button>
  </div>
  <div class="kanban-board" id="kanbanBoardContainer">
    <!-- Populated dynamically -->
  </div>
</div>

<!-- ====================================================
     VIEWS: SUB-WORKFLOW TRACKERS
==================================================== -->
<div id="view-apps-interviews" class="admin-view">
  <div class="admin-page-header"><h2><i class="bi bi-camera-video"></i> Interview Rounds</h2></div>
  <div class="admin-card" id="interviewsSubContainer"></div>
</div>

<div id="view-apps-offers" class="admin-view">
  <div class="admin-page-header"><h2><i class="bi bi-award"></i> Offers Logs</h2></div>
  <div class="admin-card" id="offersSubContainer"></div>
</div>

<div id="view-apps-placements" class="admin-view">
  <div class="admin-page-header"><h2><i class="bi bi-trophy"></i> Placement Audits</h2></div>
  <div class="admin-card" id="placementsSubContainer"></div>
</div>

<!-- ====================================================
     VIEW: HIRING ANALYTICS
==================================================== -->
<div id="view-apps-analytics" class="admin-view">
  <div class="admin-page-header"><h2><i class="bi bi-bar-chart-line-fill"></i> Hiring Trends & Metrics</h2></div>
  <div class="row g-4">
    <div class="col-md-6"><div class="admin-card"><h6>Application Inflow Trend</h6><canvas id="appTrendChart"></canvas></div></div>
    <div class="col-md-6"><div class="admin-card"><h6>Candidate Placements Made</h6><canvas id="plcTrendChart"></canvas></div></div>
  </div>
</div>

<!-- ====================================================
     VIEW: APPLICATION REPORTS
==================================================== -->
<div id="view-apps-reports" class="admin-view">
  <div class="admin-page-header"><h2><i class="bi bi-file-earmark-bar-graph"></i> recruitment reports generator</h2></div>
  <div class="admin-card">
    <div class="d-flex gap-3 mb-4">
      <select id="appReportSelect" class="form-select" style="width:280px;">
        <option value="apps_summary">Application Funnel Report</option>
        <option value="interviews">Interview Activity Report</option>
        <option value="offers">Offer Releases & Status Report</option>
        <option value="placements">Placements audit Report</option>
      </select>
      <button class="btn btn-primary" onclick="generateAppsReport()">Generate Report</button>
      <button class="btn btn-success" onclick="exportAppsReportCSV()"><i class="bi bi-file-earmark-arrow-down"></i> Export CSV</button>
    </div>
    <div id="appReportOutput">
      <div class="text-center py-5 text-muted">Click "Generate Report" to view analytics preview.</div>
    </div>
  </div>
</div>

<!-- ====================================================
     MODAL: APPLICATION DETAILS & TIMELINE WIZARD
==================================================== -->
<div id="appDetailModal" class="jobs-modal">
  <div class="jobs-modal-content p-4" style="max-width:850px;">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
      <div>
        <h4 class="fw-bold mb-1" id="appDetCandidateName">-</h4>
        <p class="mb-0 text-muted" id="appDetSubHeading">-</p>
      </div>
      <button type="button" class="btn-close" onclick="document.getElementById('appDetailModal').style.display='none'"></button>
    </div>

    <!-- Sub-tab navigations inside details -->
    <div class="details-tab-nav">
      <button class="details-tab-btn active" onclick="switchDetailTab('profile')">Profile Details</button>
      <button class="details-tab-btn" onclick="switchDetailTab('interviews')">Interviews</button>
      <button class="details-tab-btn" onclick="switchDetailTab('offers')">Offer Letter</button>
      <button class="details-tab-btn" onclick="switchDetailTab('placements')">Placements</button>
      <button class="details-tab-btn" onclick="switchDetailTab('metadata')">Priority & Notes</button>
      <button class="details-tab-btn" onclick="switchDetailTab('timeline')">Stage Timeline</button>
    </div>

    <!-- Tab 1: Profile -->
    <div class="detail-tab-pane" id="detTabProfile">
      <div class="row g-3">
        <div class="col-md-8">
          <div class="mb-3">
            <h6 class="fw-bold text-primary">Candidate Skills</h6>
            <div id="appDetSkills">-</div>
          </div>
          <div class="mb-3">
            <h6 class="fw-bold text-primary">Education History</h6>
            <div id="appDetEducation">-</div>
          </div>
          <div class="mb-3">
            <h6 class="fw-bold text-primary">Work Experience</h6>
            <div id="appDetExperience">-</div>
          </div>
          <div class="mb-3">
            <h6 class="fw-bold text-primary">Uploaded Resume File</h6>
            <div id="appDetResumeLink"><span class="text-muted">No resume uploaded</span></div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="p-3 bg-light rounded">
            <h6 class="fw-bold text-primary mb-3">Workflow State</h6>
            <div class="mb-3">
              <label class="form-label-premium">Current Stage</label>
              <select class="form-select form-select-sm" id="appDetStageSelect" onchange="updateApplicationStage()">
                <!-- Populated dynamically -->
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tab 2: Interviews -->
    <div class="detail-tab-pane" id="detTabInterviews" style="display:none;">
      <h6 class="fw-bold text-primary mb-3">Schedule & Manage Interviews</h6>
      <form id="appDetInterviewForm" onsubmit="scheduleInterview(event)" class="row g-2 bg-light p-3 rounded mb-3">
        <div class="col-md-4">
          <label class="form-label-premium">Interview Date & Time</label>
          <input type="datetime-local" name="interview_date" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Format</label>
          <select name="type" class="form-select form-select-sm">
            <option value="video">Video Call</option>
            <option value="telephonic">Telephonic round</option>
            <option value="in_person">In-Person Office interview</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Feedback / Comments</label>
          <input type="text" name="feedback" class="form-control form-control-sm" placeholder="Write feedback details...">
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Interviewer ID</label>
          <input type="number" name="interviewer_id" class="form-control form-control-sm" placeholder="User ID">
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Status</label>
          <select name="status" class="form-select form-select-sm">
            <option value="scheduled">Scheduled</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Feedback Approved?</label>
          <select name="feedback_approved" class="form-select form-select-sm">
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary btn-sm" type="submit">Schedule Round</button>
        </div>
      </form>
      <div id="appDetInterviewsList" class="list-group">
        <!-- List of interviews -->
      </div>
    </div>

    <!-- Tab 3: Offer -->
    <div class="detail-tab-pane" id="detTabOffers" style="display:none;">
      <h6 class="fw-bold text-primary mb-3">Offer Release Log</h6>
      <form id="appDetOfferForm" onsubmit="saveOfferDetails(event)" class="row g-3 bg-light p-3 rounded">
        <div class="col-md-6">
          <label class="form-label-premium">Offered Salary Package (LPA)</label>
          <input type="number" name="salary_offered" step="0.01" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-6">
          <label class="form-label-premium">Offer Status</label>
          <select name="status" class="form-select form-select-sm">
            <option value="draft">Draft Offer</option>
            <option value="sent">Offer Released (Sent)</option>
            <option value="accepted">Accepted</option>
            <option value="declined">Declined</option>
            <option value="expired">Expired</option>
            <option value="withdrawn">Withdrawn</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label-premium">Proposed Joining Date</label>
          <input type="date" name="joined_date" class="form-control form-control-sm">
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary btn-sm" type="submit">Save Offer details</button>
        </div>
      </form>
    </div>

    <!-- Tab 4: Placements -->
    <div class="detail-tab-pane" id="detTabPlacements" style="display:none;">
      <h6 class="fw-bold text-primary mb-3">Candidate Placement, BGV & Doc Status</h6>
      <form id="appDetPlacementForm" onsubmit="savePlacementDetails(event)" class="row g-3 bg-light p-3 rounded">
        <div class="col-md-4">
          <label class="form-label-premium">Actual Joining Date</label>
          <input type="date" name="joining_date" class="form-control form-control-sm" required>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Candidate Status</label>
          <select name="candidate_status" class="form-select form-select-sm">
            <option value="Joined">Joined</option>
            <option value="Not Joined">Not Joined</option>
            <option value="Retained">Retained</option>
            <option value="Exited">Exited</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">BGV Check Status</label>
          <select name="bgv_status" class="form-select form-select-sm">
            <option value="Pending">Pending</option>
            <option value="Passed">Passed</option>
            <option value="Failed">Failed</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label-premium">Documentation Status</label>
          <select name="documentation_status" class="form-select form-select-sm">
            <option value="Pending">Pending</option>
            <option value="Completed">Completed</option>
            <option value="Incomplete">Incomplete</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label-premium">Retention Status Notes</label>
          <input type="text" name="retention_status" class="form-control form-control-sm" placeholder="e.g. 90-days milestone passed">
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary btn-sm" type="submit">Save Placement info</button>
        </div>
      </form>
    </div>

    <!-- Tab 5: Metadata (Notes & Priority) -->
    <div class="detail-tab-pane" id="detTabMetadata" style="display:none;">
      <h6 class="fw-bold text-primary mb-3">Priority, Source, Tags & Notes</h6>
      <form id="appDetMetadataForm" onsubmit="saveMetadataDetails(event)" class="row g-3 bg-light p-3 rounded">
        <div class="col-md-4">
          <label class="form-label-premium">Priority</label>
          <select name="priority" class="form-select form-select-sm">
            <option value="High">High</option>
            <option value="Medium">Medium</option>
            <option value="Low">Low</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Source</label>
          <input type="text" name="source" class="form-control form-control-sm" placeholder="Direct, Referral, LinkedIn...">
        </div>
        <div class="col-md-4">
          <label class="form-label-premium">Tags (Comma-separated)</label>
          <input type="text" name="tags" class="form-control form-control-sm" placeholder="e.g. Java, remote, top_talent">
        </div>
        <div class="col-12">
          <label class="form-label-premium">Internal Candidate Notes</label>
          <textarea name="notes" rows="4" class="form-control form-control-sm" placeholder="Add notes here..."></textarea>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-primary btn-sm" type="submit">Save Details</button>
        </div>
      </form>
    </div>

    <!-- Tab 6: Timeline -->
    <div class="detail-tab-pane" id="detTabTimeline" style="display:none;">
      <h6 class="fw-bold text-primary mb-3">Stage history log</h6>
      <div id="appDetTimelineBox" class="timeline-list">
        <!-- Timeline node -->
      </div>
    </div>
  </div>
</div>

<!-- ====================================================
     CLIENT-SIDE LOGIC FOR APPLICATIONS
==================================================== -->
<script>
  let activeAppDetailId = null;
  let pipelineStagesList = [];

  function initAppsModule() {
    fetchPipelineStages();
    loadAppsKpis();
    loadRealtimeWidgets();
    loadAppsTable();
    initAppsCharts();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAppsModule);
  } else {
    initAppsModule();
  }

  function fetchPipelineStages() {
    fetch('api/applications.php?session_user_id=' + currentSessionUserId + '&session_role=' + currentSessionRole)
      .then(r => r.json())
      .then(res => {
        pipelineStagesList = [
          { id: 1, name: 'Applied' },
          { id: 2, name: 'Screening' },
          { id: 3, name: 'Shortlisted' },
          { id: 4, name: 'Interview Round 1' },
          { id: 5, name: 'Interview Round 2' },
          { id: 6, name: 'Offer' },
          { id: 7, name: 'Joined' }
        ];
        
        // Populate stage filters and dropdowns
        const stageFilter = document.getElementById('appsStageFilter');
        const bulkStage = document.getElementById('bulkActionStageSelect');
        const modalSelect = document.getElementById('appDetStageSelect');
        
        if (stageFilter) {
          stageFilter.innerHTML = '<option value="">All Stages</option>';
          bulkStage.innerHTML = '<option value="">Choose Stage...</option>';
          modalSelect.innerHTML = '';
          pipelineStagesList.forEach(s => {
            stageFilter.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            bulkStage.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            modalSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
          });
        }
        renderKanbanStructure();
      });
  }

  function renderKanbanStructure() {
    const board = document.getElementById('kanbanBoardContainer');
    if (!board) return;
    board.innerHTML = '';

    pipelineStagesList.forEach(s => {
      board.innerHTML += `
        <div class="kanban-column" ondragover="allowDrop(event)" ondrop="handleDrop(event, ${s.id})">
          <div class="kanban-column-header">
            <span>${s.name}</span>
            <span class="badge rounded-pill" id="kb-count-${s.id}">0</span>
          </div>
          <div class="kanban-cards-container" id="kb-stage-${s.id}">
            <!-- Cards -->
          </div>
        </div>
      `;
    });
    loadKanbanCards();
  }

  function loadKanbanCards() {
    fetch(`api/applications.php?session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          pipelineStagesList.forEach(s => {
            const el = document.getElementById(`kb-stage-${s.id}`);
            if (el) el.innerHTML = '';
            const cnt = document.getElementById(`kb-count-${s.id}`);
            if (cnt) cnt.innerText = 0;
          });

          res.data.forEach(a => {
            const stageId = a.current_stage_id || 1;
            const container = document.getElementById(`kb-stage-${stageId}`);
            const countBadge = document.getElementById(`kb-count-${stageId}`);

            if (container) {
              container.innerHTML += `
                <div class="kanban-card" draggable="true" ondragstart="handleDragStart(event, ${a.id})" onclick="openAppDetail(${a.id})">
                  <div class="kanban-card-title">${escapeHtml(a.candidate_name)}</div>
                  <div class="kanban-card-subtitle">${escapeHtml(a.job_title)}</div>
                  <div class="kanban-card-meta">
                    <span>${escapeHtml(a.company_name)}</span>
                    <span class="badge bg-secondary text-white">${escapeHtml(a.priority)}</span>
                  </div>
                </div>
              `;
              countBadge.innerText = parseInt(countBadge.innerText) + 1;
            }
          });
        }
      });
  }

  function handleDragStart(event, appId) {
    event.dataTransfer.setData("application_id", appId);
  }
  function allowDrop(event) {
    event.preventDefault();
  }
  function handleDrop(event, targetStageId) {
    event.preventDefault();
    const appId = event.dataTransfer.getData("application_id");
    if (!appId) return;

    const fd = new FormData();
    fd.append('application_id', appId);
    fd.append('stage_id', targetStageId);
    fd.append('notes', 'Stage moved via Kanban board Drag & Drop');

    fetch('api/applications.php?action=update_stage', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          loadKanbanCards();
          loadAppsTable();
          loadAppsKpis();
          loadRealtimeWidgets();
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  function loadAppsKpis() {
    fetch('api/applications.php?action=dashboard_metrics')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.kpis) {
          const k = res.kpis;
          document.getElementById('kpiTotalApps').innerText = k.total_applications;
          document.getElementById('kpiReviewApps').innerText = k.under_review;
          document.getElementById('kpiShortApps').innerText = k.shortlisted;
          document.getElementById('kpiIntApps').innerText = k.interviews_scheduled;
          document.getElementById('kpiOfferApps').innerText = k.offers_released;
          document.getElementById('kpiPlaceApps').innerText = k.placements;
          document.getElementById('kpiRejApps').innerText = k.rejected_candidates;
          document.getElementById('kpiAcceptApps').innerText = k.offer_acceptance_rate + '%';
        }
      });
  }

  function loadRealtimeWidgets() {
    fetch('api/applications.php?action=realtime_widgets')
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          // Recent applications
          const recBody = document.getElementById('recentAppsWidgetBody');
          recBody.innerHTML = '';
          if (res.recent_applications.length === 0) {
            recBody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No recent applications</td></tr>';
          } else {
            res.recent_applications.forEach(a => {
              recBody.innerHTML += `
                <tr>
                  <td><strong>${escapeHtml(a.candidate_name)}</strong></td>
                  <td>${escapeHtml(a.job_title)}</td>
                  <td><span class="badge bg-light text-muted">${new Date(a.created_at).toLocaleDateString()}</span></td>
                </tr>
              `;
            });
          }

          // Scheduled Interviews
          const intBody = document.getElementById('todayInterviewsWidgetBody');
          intBody.innerHTML = '';
          if (res.today_interviews.length === 0) {
            intBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No interviews today</td></tr>';
          } else {
            res.today_interviews.forEach(i => {
              intBody.innerHTML += `
                <tr>
                  <td><strong>${escapeHtml(i.candidate_name)}</strong></td>
                  <td>${escapeHtml(i.job_title)}</td>
                  <td>${new Date(i.interview_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</td>
                  <td><span class="badge bg-info">${escapeHtml(i.type)}</span></td>
                </tr>
              `;
            });
          }
        }
      });
  }

  function loadAppsTable() {
    const search = document.getElementById('appsSearch').value;
    const stageId = document.getElementById('appsStageFilter').value;
    const priority = document.getElementById('appsPriorityFilter').value;
    const source = document.getElementById('appsSourceFilter').value;
    const isArchived = document.getElementById('appsArchiveFilter').value;
    const tbody = document.getElementById('appsTableBody');

    let url = `api/applications.php?is_archived=${isArchived}`;
    if (search) url += `&search=${encodeURIComponent(search)}`;
    if (stageId) url += `&stage_id=${stageId}`;
    if (priority) url += `&priority=${priority}`;
    if (source) url += `&source=${source}`;

    fetch(url)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;

          renderAppsSubpage(list.filter(a => a.status === 'interview'), 'interviewsSubContainer', 'Interview');
          renderAppsSubpage(list.filter(a => a.status === 'offered'), 'offersSubContainer', 'Offer');
          renderAppsSubpage(list.filter(a => a.status === 'hired'), 'placementsSubContainer', 'Placement');

          if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No applications found</td></tr>';
            return;
          }

          let html = '';
          list.forEach(a => {
            html += `
              <tr>
                <td><input type="checkbox" class="app-row-checkbox" value="${a.id}"></td>
                <td>${a.id}</td>
                <td><strong>${escapeHtml(a.candidate_name)}</strong><br><small class="text-muted">${escapeHtml(a.candidate_email)}</small></td>
                <td><strong>${escapeHtml(a.job_title)}</strong><br><small class="text-muted">${escapeHtml(a.company_name)}</small></td>
                <td>${escapeHtml(a.source)}</td>
                <td><span class="badge bg-secondary">${escapeHtml(a.priority)}</span></td>
                <td><span class="badge bg-purple-light text-primary">${escapeHtml(a.current_stage_name || 'Applied')}</span></td>
                <td><small>${new Date(a.updated_at).toLocaleDateString()}</small></td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-primary" onclick="openAppDetail(${a.id})"><i class="bi bi-eye"></i> View</button>
                </td>
              </tr>
            `;
          });
          tbody.innerHTML = html;
        }
      });
  }

  function renderAppsSubpage(list, containerId, type) {
    const el = document.getElementById(containerId);
    if (!el) return;

    if (list.length === 0) {
      el.innerHTML = `<div class="text-center py-4 text-muted">No candidate applications in ${type} stage.</div>`;
      return;
    }

    let html = `<table class="admin-table"><thead><tr><th>ID</th><th>Candidate</th><th>Job Title</th><th>Company</th><th>Actions</th></tr></thead><tbody>`;
    list.forEach(a => {
      html += `<tr><td>${a.id}</td><td><strong>${escapeHtml(a.candidate_name)}</strong></td><td>${escapeHtml(a.job_title)}</td><td>${escapeHtml(a.company_name)}</td><td><button class="btn btn-sm btn-primary" onclick="openAppDetail(${a.id})">Manage</button></td></tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
  }

  function toggleSelectAllApps(master) {
    document.querySelectorAll('.app-row-checkbox').forEach(cb => {
      cb.checked = master.checked;
    });
  }

  function toggleBulkActionStageSelect() {
    const act = document.getElementById('bulkActionSelect').value;
    document.getElementById('bulkActionStageSelect').style.display = act === 'change_stage' ? 'inline-block' : 'none';
    document.getElementById('bulkActionPrioritySelect').style.display = act === 'change_priority' ? 'inline-block' : 'none';
  }

  function applyBulkAction() {
    const act = document.getElementById('bulkActionSelect').value;
    const stageId = document.getElementById('bulkActionStageSelect').value;
    const priority = document.getElementById('bulkActionPrioritySelect').value;
    
    const checkedBoxes = document.querySelectorAll('.app-row-checkbox:checked');
    if (checkedBoxes.length === 0) {
      showToast('No applications selected.', 'error');
      return;
    }

    const appIds = Array.from(checkedBoxes).map(cb => cb.value);
    const fd = new FormData();
    appIds.forEach(id => fd.append('application_ids[]', id));
    fd.append('bulk_action', act);
    if (stageId) fd.append('stage_id', stageId);
    if (priority) fd.append('priority', priority);

    fetch('api/applications.php?action=bulk_update', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          loadAppsTable();
          loadKanbanCards();
          loadAppsKpis();
          document.getElementById('checkAllApps').checked = false;
        } else {
          showToast(res.message, 'error');
        }
      });
  }

  function resetAppFilters() {
    document.getElementById('appsSearch').value = '';
    document.getElementById('appsStageFilter').value = '';
    document.getElementById('appsPriorityFilter').value = '';
    document.getElementById('appsSourceFilter').value = '';
    loadAppsTable();
  }

  function openAppDetail(appId) {
    activeAppDetailId = appId;
    switchDetailTab('profile');

    fetch(`api/applications.php?id=${appId}&session_user_id=${currentSessionUserId}&session_role=${currentSessionRole}`)
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const d = res.data;
          document.getElementById('appDetCandidateName').innerText = d.candidate_name;
          document.getElementById('appDetSubHeading').innerText = `${d.job_title} at ${d.company_name}`;
          
          document.getElementById('appDetSkills').innerText = d.skills || 'None';
          document.getElementById('appDetEducation').innerText = d.education || 'None';
          document.getElementById('appDetExperience').innerText = d.experience || 'None';
          
          const resLink = document.getElementById('appDetResumeLink');
          if (d.resume_path) {
            resLink.innerHTML = `<a href="${d.resume_path}" class="btn btn-xs btn-outline-success" target="_blank"><i class="bi bi-file-earmark-pdf"></i> Download Resume</a>`;
          } else {
            resLink.innerHTML = '<span class="text-muted">No resume uploaded</span>';
          }

          document.getElementById('appDetStageSelect').value = d.current_stage_id || 1;

          // Populate interviews
          const intList = document.getElementById('appDetInterviewsList');
          intList.innerHTML = '';
          if (d.interviews.length === 0) {
            intList.innerHTML = '<div class="text-center text-muted p-3">No interviews scheduled yet.</div>';
          } else {
            d.interviews.forEach(i => {
              intList.innerHTML += `
                <div class="list-group-item">
                  <div class="d-flex justify-content-between">
                    <strong>${i.type.toUpperCase()} Round</strong>
                    <span class="badge bg-secondary">${i.status}</span>
                  </div>
                  <div><small class="text-muted">${new Date(i.interview_date).toLocaleString()}</small></div>
                  <div class="mt-1" style="font-size:0.8rem;">Feedback: ${i.feedback || 'None'} ${i.feedback_approved == 1 ? '✅ Approved' : '❌ Pending Approval'}</div>
                </div>
              `;
            });
          }

          // Timeline
          const timeline = document.getElementById('appDetTimelineBox');
          timeline.innerHTML = '';
          d.timeline.forEach(t => {
            timeline.innerHTML += `
              <div class="timeline-node">
                <div class="timeline-node-title">${t.stage_name}</div>
                <div class="timeline-node-time">${new Date(t.created_at).toLocaleString()} by ${t.updated_by_name || 'System'}</div>
                <div style="font-size:0.8rem; opacity:0.85;">${t.notes || ''}</div>
              </div>
            `;
          });

          // Offer Form Pre-populate
          const offerForm = document.getElementById('appDetOfferForm');
          offerForm.reset();
          if (d.offer) {
            offerForm.elements['salary_offered'].value = d.offer.salary_offered;
            offerForm.elements['status'].value = d.offer.status;
            offerForm.elements['joined_date'].value = d.offer.joined_date;
          }

          // Placement Form Pre-populate
          const plcForm = document.getElementById('appDetPlacementForm');
          plcForm.reset();
          if (d.placement) {
            plcForm.elements['joining_date'].value = d.placement.joining_date;
            plcForm.elements['candidate_status'].value = d.placement.candidate_status;
            plcForm.elements['bgv_status'].value = d.placement.bgv_status || 'Pending';
            plcForm.elements['documentation_status'].value = d.placement.documentation_status || 'Pending';
            plcForm.elements['retention_status'].value = d.placement.retention_status;
          }

          // Metadata Form Pre-populate
          const metaForm = document.getElementById('appDetMetadataForm');
          metaForm.elements['priority'].value = d.priority || 'Medium';
          metaForm.elements['source'].value = d.source || 'Direct';
          metaForm.elements['tags'].value = d.tags || '';
          metaForm.elements['notes'].value = d.notes || '';

          document.getElementById('appDetailModal').style.display = 'flex';
        }
      });
  }

  function switchDetailTab(tabId) {
    document.querySelectorAll('.details-tab-btn').forEach(btn => {
      btn.classList.remove('active');
      if (btn.innerText.toLowerCase().includes(tabId)) btn.classList.add('active');
    });

    document.querySelectorAll('.detail-tab-pane').forEach(pane => {
      pane.style.display = 'none';
    });

    if (tabId === 'profile') document.getElementById('detTabProfile').style.display = 'block';
    if (tabId === 'interviews') document.getElementById('detTabInterviews').style.display = 'block';
    if (tabId === 'offers') document.getElementById('detTabOffers').style.display = 'block';
    if (tabId === 'placements') document.getElementById('detTabPlacements').style.display = 'block';
    if (tabId === 'metadata') document.getElementById('detTabMetadata').style.display = 'block';
    if (tabId === 'timeline') document.getElementById('detTabTimeline').style.display = 'block';
  }

  function updateApplicationStage() {
    const stageId = document.getElementById('appDetStageSelect').value;
    const fd = new FormData();
    fd.append('application_id', activeAppDetailId);
    fd.append('stage_id', stageId);
    fd.append('notes', 'Stage updated manually via Application detail viewer');

    fetch('api/applications.php?action=update_stage', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openAppDetail(activeAppDetailId);
          loadAppsTable();
          loadKanbanCards();
          loadAppsKpis();
          loadRealtimeWidgets();
        }
      });
  }

  function scheduleInterview(event) {
    event.preventDefault();
    const form = document.getElementById('appDetInterviewForm');
    const fd = new FormData(form);
    fd.append('application_id', activeAppDetailId);

    fetch('api/applications.php?action=create_interview', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openAppDetail(activeAppDetailId);
          loadRealtimeWidgets();
        }
      });
  }

  function saveOfferDetails(event) {
    event.preventDefault();
    const form = document.getElementById('appDetOfferForm');
    const fd = new FormData(form);
    fd.append('application_id', activeAppDetailId);

    fetch('api/applications.php?action=create_offer', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openAppDetail(activeAppDetailId);
          loadAppsKpis();
        }
      });
  }

  function savePlacementDetails(event) {
    event.preventDefault();
    const form = document.getElementById('appDetPlacementForm');
    const fd = new FormData(form);
    fd.append('application_id', activeAppDetailId);

    fetch('api/applications.php?action=create_placement', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openAppDetail(activeAppDetailId);
          loadAppsTable();
          loadAppsKpis();
          loadRealtimeWidgets();
        }
      });
  }

  function saveMetadataDetails(event) {
    event.preventDefault();
    const form = document.getElementById('appDetMetadataForm');
    const fd = new FormData(form);
    fd.append('application_id', activeAppDetailId);

    fetch('api/applications.php?action=save_metadata', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          showToast(res.message, 'success');
          openAppDetail(activeAppDetailId);
          loadAppsTable();
        }
      });
  }

  function generateAppsReport() {
    const type = document.getElementById('appReportSelect').value;
    const output = document.getElementById('appReportOutput');
    output.innerHTML = '<div class="text-center py-5">Loading report preview...</div>';

    fetch('api/applications.php')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;
          let html = '';

          if (type === 'apps_summary') {
            html += '<table class="admin-table"><thead><tr><th>ID</th><th>Candidate</th><th>Job Title</th><th>Stage</th><th>Priority</th></tr></thead><tbody>';
            list.forEach(a => {
              html += `<tr><td>${a.id}</td><td>${escapeHtml(a.candidate_name)}</td><td>${escapeHtml(a.job_title)}</td><td>${escapeHtml(a.current_stage_name || 'Applied')}</td><td>${escapeHtml(a.priority)}</td></tr>`;
            });
            html += '</tbody></table>';
          } else if (type === 'interviews') {
            html += '<table class="admin-table"><thead><tr><th>ID</th><th>Candidate</th><th>Job Title</th><th>Workflow Stage</th></tr></thead><tbody>';
            list.forEach(a => {
              html += `<tr><td>${a.id}</td><td>${escapeHtml(a.candidate_name)}</td><td>${escapeHtml(a.job_title)}</td><td>${escapeHtml(a.current_stage_name || 'Applied')}</td></tr>`;
            });
            html += '</tbody></table>';
          } else if (type === 'offers') {
            html += '<table class="admin-table"><thead><tr><th>ID</th><th>Candidate</th><th>Job Title</th><th>Status</th></tr></thead><tbody>';
            list.forEach(a => {
              html += `<tr><td>${a.id}</td><td>${escapeHtml(a.candidate_name)}</td><td>${escapeHtml(a.job_title)}</td><td>${escapeHtml(a.status)}</td></tr>`;
            });
            html += '</tbody></table>';
          } else {
            html += '<table class="admin-table"><thead><tr><th>ID</th><th>Candidate</th><th>Job Title</th><th>Placement Stage</th></tr></thead><tbody>';
            list.forEach(a => {
              html += `<tr><td>${a.id}</td><td>${escapeHtml(a.candidate_name)}</td><td>${escapeHtml(a.job_title)}</td><td>${escapeHtml(a.status === 'hired' ? 'Placed' : 'In Pipeline')}</td></tr>`;
            });
            html += '</tbody></table>';
          }

          output.innerHTML = html;
        }
      });
  }

  function exportAppsReportCSV() {
    fetch('api/applications.php')
      .then(r => r.json())
      .then(res => {
        if (res.success && res.data) {
          const list = res.data;
          let csvContent = "data:text/csv;charset=utf-8,ID,Candidate Name,Email,Job Title,Company,Priority,Source,Stage\n";
          list.forEach(a => {
            csvContent += `"${a.id}","${a.candidate_name}","${a.candidate_email}","${a.job_title}","${a.company_name}","${a.priority}","${a.source}","${a.current_stage_name || 'Applied'}"\n`;
          });

          const encodedUri = encodeURI(csvContent);
          const link = document.createElement("a");
          link.setAttribute("href", encodedUri);
          link.setAttribute("download", `Recruitment_Report_${new Date().toISOString().slice(0,10)}.csv`);
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
          showToast('CSV report downloaded successfully.', 'success');
        }
      });
  }

  function initAppsCharts() {
    const plcCtx = document.getElementById('plcTrendChart');
    if (!plcCtx) return;

    new Chart(plcCtx.getContext('2d'), {
      type: 'bar',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
          label: 'Placements Made',
          data: [6, 11, 14, 18, 9, 15],
          backgroundColor: '#00b894'
        }]
      }
    });

    const appCtx = document.getElementById('appTrendChart');
    if (appCtx) {
      new Chart(appCtx.getContext('2d'), {
        type: 'line',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
          datasets: [{
            label: 'Applications',
            data: [45, 62, 85, 78, 92, 105],
            borderColor: '#6c5ce7',
            tension: 0.15
          }]
        }
      });
    }
  }
</script>
