<!-- ── CONSULTANCY RECRUITER MANAGEMENT VIEW ───────────────────────── -->
<div id="view-recruiters" class="admin-view">
  <div class="admin-card border-0 shadow-sm py-3 px-4 mb-4 d-flex align-items-center justify-content-between" style="border-radius:1rem;">
    <h5 class="mb-0 fw-bold" style="color:var(--mgr-primary); font-size:1.1rem;">
      <i class="bi bi-person-badge me-2"></i>Recruiter Management
    </h5>
    <div class="d-flex gap-2 align-items-center">
      <input type="text" id="consRecruiterSearch" class="form-control form-control-sm"
             placeholder="Search recruiters..." style="width:220px; border-radius:999px; font-size:0.8rem;"
             oninput="consLoadRecruiters()">
      <button class="btn btn-sm text-white" style="background:var(--mgr-success);border-radius:999px;padding:0.35rem 1rem;font-size:0.8rem;" onclick="consOpenAddRecruiterModal()">
        <i class="bi bi-person-plus-fill me-1"></i>Add Recruiter
      </button>
      <button class="btn btn-sm text-white" style="background:var(--mgr-primary);border-radius:999px;padding:0.35rem 1rem;font-size:0.8rem;" onclick="consLoadRecruiters()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
    </div>
  </div>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-md-3">
      <div class="mgr-kpi-card kpi-blue text-center py-3">
        <div class="kpi-value text-center" id="cons-rm-total">-</div>
        <div class="kpi-label text-center mt-1">Total Recruiters</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mgr-kpi-card kpi-green text-center py-3">
        <div class="kpi-value text-center" id="cons-rm-active">-</div>
        <div class="kpi-label text-center mt-1">Active</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mgr-kpi-card kpi-yellow text-center py-3">
        <div class="kpi-value text-center" id="cons-rm-idle">-</div>
        <div class="kpi-label text-center mt-1">Idle</div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="mgr-kpi-card kpi-red text-center py-3">
        <div class="kpi-value text-center" id="cons-rm-overloaded">-</div>
        <div class="kpi-label text-center mt-1">Overloaded</div>
      </div>
    </div>
  </div>

  <!-- Recruiter Table -->
  <div class="mgr-widget">
    <div class="mgr-widget-header">
      <span><i class="bi bi-table me-2"></i>All Recruiters</span>
      <button class="btn btn-outline-secondary btn-sm" style="font-size:0.75rem;" onclick="consExportRecruitersCSV()">
        <i class="bi bi-download me-1"></i>Export CSV
      </button>
    </div>
    <div class="table-responsive">
      <table class="table mgr-table mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Recruiter</th>
            <th>Active Jobs</th>
            <th>Applications</th>
            <th>Placements</th>
            <th>Success Rate</th>
            <th>Workload</th>
            <th>Status</th>
            <th>Last Login</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="consRecruiterTableBody">
          <tr><td colspan="10" class="text-center py-4 text-muted">Loading recruiters...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ── CONSULTANCY ADD RECRUITER MODAL ─────────────────────────────────────── -->
<div class="modal fade" id="consAddRecruiterModal" tabindex="-1" aria-labelledby="consAddRecruiterModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg" style="border-radius:1.25rem;overflow:hidden;">
      <div class="modal-header border-0 text-white py-3 px-4" style="background:linear-gradient(135deg,var(--mgr-primary),var(--mgr-secondary));">
        <div class="d-flex align-items-center gap-3">
          <div style="width:42px;height:42px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;">
            <i class="bi bi-person-plus-fill" style="font-size:1.2rem;"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold mb-0" id="consAddRecruiterModalLabel">Add New Recruiter</h5>
            <small style="opacity:0.8;">Create a recruiter account and add them to your agency team</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" style="background:#f8f9fc;">
        <form id="consAddRecruiterForm" novalidate>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Full Name <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-person text-muted"></i></span>
                <input type="text" id="cons-ar-name" class="form-control border-0 shadow-sm" placeholder="e.g. Riya Sharma" required style="font-size:0.88rem;">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Email Address <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" id="cons-ar-email" class="form-control border-0 shadow-sm" placeholder="recruiter@agency.com" required style="font-size:0.88rem;">
              </div>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Mobile Number</label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-phone text-muted"></i></span>
                <input type="tel" id="cons-ar-mobile" class="form-control border-0 shadow-sm" placeholder="+91 98765 43210" style="font-size:0.88rem;">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Designation / Role</label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-briefcase text-muted"></i></span>
                <input type="text" id="cons-ar-designation" class="form-control border-0 shadow-sm" value="Recruiter" placeholder="e.g. Senior Recruiter" style="font-size:0.88rem;">
              </div>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Department</label>
              <select id="cons-ar-department" class="form-select border-0 shadow-sm" style="font-size:0.88rem;">
                <option value="">Select Department</option>
                <option>Human Resources</option>
                <option>Talent Acquisition</option>
                <option>Engineering Recruitment</option>
                <option>Sales Recruitment</option>
                <option>Executive Search</option>
                <option>Campus Hiring</option>
                <option>Operations</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Years of Experience</label>
              <select id="cons-ar-experience" class="form-select border-0 shadow-sm" style="font-size:0.88rem;">
                <option value="">Select Experience</option>
                <option value="0">Fresher (0 years)</option>
                <option value="1">1 year</option>
                <option value="2">2 years</option>
                <option value="3">3 years</option>
                <option value="5">5 years</option>
                <option value="7">6-7 years</option>
                <option value="10">10+ years</option>
              </select>
            </div>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" id="cons-ar-password" class="form-control border-0 shadow-sm" placeholder="Min. 6 characters" required style="font-size:0.88rem;">
                <button class="btn border-0 shadow-sm" type="button" style="background:#fff;" onclick="consTogglePw('cons-ar-password','cons-ar-pw-eye')"><i class="bi bi-eye" id="cons-ar-pw-eye"></i></button>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Confirm Password <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text border-0" style="background:#fff;"><i class="bi bi-lock-fill text-muted"></i></span>
                <input type="password" id="cons-ar-confirm" class="form-control border-0 shadow-sm" placeholder="Re-enter password" required style="font-size:0.88rem;">
                <button class="btn border-0 shadow-sm" type="button" style="background:#fff;" onclick="consTogglePw('cons-ar-confirm','cons-ar-cpw-eye')"><i class="bi bi-eye" id="cons-ar-cpw-eye"></i></button>
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:0.82rem;color:#555;">Key Skills / Notes <small class="text-muted fw-normal">(optional)</small></label>
            <textarea id="cons-ar-notes" class="form-control border-0 shadow-sm" rows="2" placeholder="e.g. IT Hiring, Python, Bulk Recruitment..." style="font-size:0.88rem;resize:none;"></textarea>
          </div>
          <!-- Password strength -->
          <div id="cons-ar-pw-strength" style="display:none;" class="mb-2">
            <div style="font-size:0.72rem;color:#888;margin-bottom:3px;">Password strength</div>
            <div style="height:4px;border-radius:999px;background:#e0e0e0;overflow:hidden;">
              <div id="cons-ar-pw-strength-bar" style="height:100%;width:0%;transition:width 0.3s,background 0.3s;"></div>
            </div>
            <div id="cons-ar-pw-strength-label" style="font-size:0.7rem;margin-top:3px;"></div>
          </div>
          <div id="cons-ar-error-alert" class="alert alert-danger d-none align-items-center gap-2 py-2" style="font-size:0.83rem;border-radius:0.75rem;">
            <i class="bi bi-exclamation-triangle-fill"></i><span id="cons-ar-error-msg"></span>
          </div>
        </form>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-2" style="background:#f8f9fc;">
        <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal" style="border-radius:999px;font-size:0.85rem;">Cancel</button>
        <button type="button" class="btn text-white px-4" id="cons-ar-submit-btn" onclick="consSubmitAddRecruiter()" style="background:linear-gradient(135deg,var(--mgr-primary),var(--mgr-secondary));border-radius:999px;font-size:0.85rem;">
          <span id="cons-ar-btn-text"><i class="bi bi-person-plus-fill me-1"></i>Create Recruiter</span>
          <span id="cons-ar-btn-spinner" class="spinner-border spinner-border-sm ms-1" style="display:none;"></span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Recruiter Profile / Action Modal -->
<div class="modal fade" id="consRecruiterActionModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius:1rem;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold" id="consActionModalTitle">Recruiter Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="consActionModalBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-sm text-white" id="consActionModalConfirm" style="background:var(--mgr-primary);border-radius:0.5rem;display:none;">Confirm</button>
      </div>
    </div>
  </div>
</div>

<script>
let consRecruiterData = [];

// ── Load recruiters ─────────────────────────────────────────────────────────
async function consLoadRecruiters() {
  const search = document.getElementById('consRecruiterSearch')?.value || '';
  const tbody  = document.getElementById('consRecruiterTableBody');
  tbody.innerHTML = '<tr><td colspan="10" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></td></tr>';

  try {
    const res  = await fetch(`api/consultancy/recruiters.php?search=${encodeURIComponent(search)}`);
    const json = await res.json();
    if (!json.success) throw new Error(json.message);
    consRecruiterData = json.data;

    const active     = json.data.filter(r => r.recruiter_status === 'active').length;
    const idle       = json.data.filter(r => r.workload_label === 'Idle').length;
    const overloaded = json.data.filter(r => r.workload_label === 'Overloaded').length;
    document.getElementById('cons-rm-total').textContent      = json.data.length;
    document.getElementById('cons-rm-active').textContent     = active;
    document.getElementById('cons-rm-idle').textContent       = idle;
    document.getElementById('cons-rm-overloaded').textContent = overloaded;

    if (!json.data.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">No recruiters found. Add your first recruiter!</td></tr>';
      return;
    }

    tbody.innerHTML = json.data.map((r, i) => {
      const wColor = r.workload_pct >= 80 ? '#e17055' : r.workload_pct === 0 ? '#fdcb6e' : '#00b894';
      const statusBadge = r.recruiter_status === 'active'
        ? `<span class="badge-active"><i class="bi bi-check-circle me-1"></i>Active</span>`
        : `<span class="badge-suspended"><i class="bi bi-slash-circle me-1"></i>Suspended</span>`;
      return `
        <tr>
          <td style="color:var(--mgr-muted);">${i+1}</td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div class="r-avatar" style="width:34px;height:34px;font-size:0.8rem;">${(r.full_name||'?').charAt(0).toUpperCase()}</div>
              <div>
                <div class="r-name">${escapeHtml(r.full_name)}</div>
                <div class="r-role">${escapeHtml(r.email)}</div>
              </div>
            </div>
          </td>
          <td><span class="badge rounded-pill" style="background:#e8f4fd;color:#0984e3;font-size:0.75rem;">${r.active_jobs}</span></td>
          <td>${r.applications_managed}</td>
          <td><strong style="color:var(--mgr-primary);">${r.placements}</strong></td>
          <td><span style="color:${r.success_rate>=50?'#00b894':'#e17055'};font-weight:700;">${r.success_rate}%</span></td>
          <td style="min-width:120px;">
            <div class="workload-bar"><div class="workload-fill" style="width:${r.workload_pct}%;background:${wColor};"></div></div>
            <div style="font-size:0.65rem;margin-top:2px;">
              <span class="${r.workload_label==='Overloaded'?'badge-overloaded':r.workload_label==='Idle'?'badge-idle':'badge-active'}">${r.workload_label}</span>
            </div>
          </td>
          <td>${statusBadge}</td>
          <td style="color:var(--mgr-muted);font-size:0.78rem;">${timeAgo(r.last_login)}</td>
          <td>
            <div class="dropdown">
              <button class="btn btn-sm btn-light dropdown-toggle" style="font-size:0.75rem;border-radius:0.5rem;" type="button" data-bs-toggle="dropdown">Actions</button>
              <ul class="dropdown-menu shadow border-0 py-1" style="border-radius:0.75rem;font-size:0.8rem;">
                <li><a class="dropdown-item py-2" href="#" onclick="consOpenRecruiterProfile(${r.id})"><i class="bi bi-person me-2 text-primary"></i>View Profile</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><a class="dropdown-item py-2" href="#" onclick="consToggleRecruiterStatus(${r.id},'${r.recruiter_status==='active'?'suspended':'active'}')">
                  <i class="bi bi-${r.recruiter_status==='active'?'slash-circle text-danger':'check-circle text-success'} me-2"></i>
                  ${r.recruiter_status === 'active' ? 'Suspend' : 'Activate'}
                </a></li>
                <li><a class="dropdown-item py-2" href="#" onclick="consDoResetPassword(${r.id})"><i class="bi bi-key me-2 text-warning"></i>Reset Password</a></li>
              </ul>
            </div>
          </td>
        </tr>`;
    }).join('');
  } catch(e) {
    tbody.innerHTML = `<tr><td colspan="10" class="text-center py-4 text-danger">${e.message}</td></tr>`;
  }
}

// ── Open Add Modal ──────────────────────────────────────────────────────────
function consOpenAddRecruiterModal() {
  document.getElementById('consAddRecruiterForm').reset();
  document.getElementById('cons-ar-designation').value = 'Recruiter';
  const errAlert = document.getElementById('cons-ar-error-alert');
  errAlert.classList.add('d-none'); errAlert.classList.remove('d-flex');
  document.getElementById('cons-ar-pw-strength').style.display = 'none';
  new bootstrap.Modal(document.getElementById('consAddRecruiterModal')).show();
}

function consTogglePw(inputId, iconId) {
  const inp = document.getElementById(inputId);
  const ico = document.getElementById(iconId);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  ico.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}

document.addEventListener('DOMContentLoaded', () => {
  const pw = document.getElementById('cons-ar-password');
  if (!pw) return;
  pw.addEventListener('input', () => {
    const val = pw.value;
    const bar  = document.getElementById('cons-ar-pw-strength-bar');
    const lbl  = document.getElementById('cons-ar-pw-strength-label');
    const wrap = document.getElementById('cons-ar-pw-strength');
    if (!val) { wrap.style.display = 'none'; return; }
    wrap.style.display = 'block';
    let score = 0;
    if (val.length >= 6) score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^a-zA-Z0-9]/.test(val)) score++;
    const levels = [
      {pct:'20%',color:'#e17055',text:'Very Weak'},
      {pct:'40%',color:'#fdcb6e',text:'Weak'},
      {pct:'60%',color:'#f0a500',text:'Fair'},
      {pct:'80%',color:'#00b894',text:'Strong'},
      {pct:'100%',color:'#00cec9',text:'Very Strong'}
    ];
    const l = levels[Math.min(score,4)];
    bar.style.width = l.pct; bar.style.background = l.color;
    lbl.style.color = l.color; lbl.textContent = l.text;
  });
});

async function consSubmitAddRecruiter() {
  const name  = document.getElementById('cons-ar-name').value.trim();
  const email = document.getElementById('cons-ar-email').value.trim();
  const mobile= document.getElementById('cons-ar-mobile').value.trim();
  const desig = document.getElementById('cons-ar-designation').value.trim() || 'Recruiter';
  const dept  = document.getElementById('cons-ar-department').value;
  const exp   = document.getElementById('cons-ar-experience').value;
  const pw    = document.getElementById('cons-ar-password').value;
  const cpw   = document.getElementById('cons-ar-confirm').value;
  const notes = document.getElementById('cons-ar-notes').value.trim();

  const errAlert = document.getElementById('cons-ar-error-alert');
  const errMsg   = document.getElementById('cons-ar-error-msg');
  const showErr  = (msg) => { errMsg.textContent = msg; errAlert.classList.remove('d-none'); errAlert.classList.add('d-flex'); };
  errAlert.classList.add('d-none'); errAlert.classList.remove('d-flex');

  if (!name)  { showErr('Full name is required.'); return; }
  if (!email || !/^[^@]+@[^@]+\.[^@]+$/.test(email)) { showErr('Enter a valid email address.'); return; }
  if (pw.length < 6) { showErr('Password must be at least 6 characters.'); return; }
  if (pw !== cpw)    { showErr('Passwords do not match.'); return; }

  const btn  = document.getElementById('cons-ar-submit-btn');
  const txt  = document.getElementById('cons-ar-btn-text');
  const spin = document.getElementById('cons-ar-btn-spinner');
  btn.disabled = true; txt.innerHTML = 'Creating...'; spin.style.display = 'inline-block';

  try {
    const fd = new FormData();
    fd.append('full_name',   name);
    fd.append('email',       email);
    fd.append('mobile',      mobile);
    fd.append('designation', desig);
    fd.append('department',  dept);
    fd.append('experience',  exp);
    fd.append('password',    pw);
    fd.append('notes',       notes);

    const res  = await fetch('api/consultancy/recruiters.php?action=add', { method: 'POST', body: fd });
    const json = await res.json();

    if (json.success) {
      bootstrap.Modal.getInstance(document.getElementById('consAddRecruiterModal')).hide();
      showToast(`✅ ${json.message}`, 'success');
      consLoadRecruiters();
    } else {
      showErr(json.message || 'Failed to create recruiter.');
    }
  } catch(e) {
    showErr('Network error: ' + e.message);
  } finally {
    btn.disabled = false;
    txt.innerHTML = '<i class="bi bi-person-plus-fill me-1"></i>Create Recruiter';
    spin.style.display = 'none';
  }
}

// ── Recruiter Actions ───────────────────────────────────────────────────────
async function consToggleRecruiterStatus(userId, newStatus) {
  if (!confirm(`${newStatus === 'suspended' ? 'Suspend' : 'Activate'} this recruiter?`)) return;
  try {
    const fd = new FormData();
    fd.append('user_id', userId); fd.append('status', newStatus);
    const res  = await fetch('api/consultancy/recruiters.php?action=update_status', { method:'POST', body:fd });
    const json = await res.json();
    if (json.success) { showToast(json.message, 'success'); consLoadRecruiters(); }
    else showToast(json.message, 'error');
  } catch(e) { showToast('Request failed', 'error'); }
}

async function consDoResetPassword(userId) {
  if (!confirm("Reset this recruiter's password?")) return;
  try {
    const fd = new FormData(); fd.append('user_id', userId);
    const res  = await fetch('api/consultancy/recruiters.php?action=reset_password', { method:'POST', body:fd });
    const json = await res.json();
    if (json.success) showToast(`Password reset! New: ${json.new_password}`, 'info');
    else showToast(json.message, 'error');
  } catch(e) { showToast('Request failed', 'error'); }
}

function consOpenRecruiterProfile(id) {
  const r = consRecruiterData.find(r => r.id == id);
  if (!r) return;
  const modal = new bootstrap.Modal(document.getElementById('consRecruiterActionModal'));
  document.getElementById('consActionModalTitle').textContent = 'Recruiter Profile';
  document.getElementById('consActionModalBody').innerHTML = `
    <div class="text-center mb-3">
      <div class="r-avatar mx-auto mb-2" style="width:56px;height:56px;font-size:1.25rem;">${r.full_name.charAt(0).toUpperCase()}</div>
      <h6 class="mb-1 fw-bold">${escapeHtml(r.full_name)}</h6>
      <div class="text-muted" style="font-size:0.8rem;">${escapeHtml(r.email)}</div>
      <div class="text-muted" style="font-size:0.75rem;">${escapeHtml(r.designation||'Recruiter')}</div>
    </div>
    <div class="row g-2 text-center">
      ${[['Active Jobs',r.active_jobs,'#0984e3'],['Applications',r.applications_managed,'#6c5ce7'],['Interviews',r.interviews_conducted,'#fdcb6e'],['Offers',r.offers_released,'#00cec9'],['Placements',r.placements,'#00b894'],['Success Rate',r.success_rate+'%','#e17055']].map(([l,v,c])=>`
        <div class="col-4"><div style="background:#f7f8fc;border-radius:0.5rem;padding:0.5rem;">
          <div style="font-size:1.1rem;font-weight:700;color:${c};">${v}</div>
          <div style="font-size:0.65rem;color:var(--mgr-muted);">${l}</div>
        </div></div>`).join('')}
    </div>
    <div class="mt-3 text-muted" style="font-size:0.78rem;">
      <i class="bi bi-clock me-1"></i>Last Login: ${timeAgo(r.last_login)}<br>
      <i class="bi bi-bar-chart me-1"></i>Workload: ${r.workload_label} (${r.workload_pct}%)
    </div>`;
  document.getElementById('consActionModalConfirm').style.display = 'none';
  modal.show();
}

function consExportRecruitersCSV() {
  if (!consRecruiterData.length) { showToast('No data to export', 'warning'); return; }
  const headers = ['Name','Email','Active Jobs','Applications','Placements','Success Rate','Workload','Status'];
  const rows    = consRecruiterData.map(r => [r.full_name,r.email,r.active_jobs,r.applications_managed,r.placements,r.success_rate+'%',r.workload_label,r.recruiter_status]);
  const csv     = [headers, ...rows].map(r => r.map(c => `"${String(c).replace(/"/g,'""')}"`).join(',')).join('\n');
  const blob    = new Blob([csv], { type: 'text/csv' });
  const a       = document.createElement('a'); a.href = URL.createObjectURL(blob);
  a.download    = 'recruiters_export.csv'; a.click();
}

// Helper: timeAgo (reuse from parent scope or define locally)
if (typeof timeAgo === 'undefined') {
  window.timeAgo = function(dateStr) {
    if (!dateStr) return 'Never';
    const d = new Date(dateStr), now = new Date();
    const diff = Math.floor((now - d) / 1000);
    if (diff < 60) return diff + 's ago';
    if (diff < 3600) return Math.floor(diff/60) + 'm ago';
    if (diff < 86400) return Math.floor(diff/3600) + 'h ago';
    return Math.floor(diff/86400) + 'd ago';
  };
}
</script>
