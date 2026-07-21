<?php
/**
 * Rikso User Management Frontend Module
 * Self-contained HTML views, forms, modals, and AJAX.
 */
?>
<style>
  .user-role-badge {
    font-size: 0.75rem;
    font-weight: 600;
  }
  
  .badge-role-super_admin { background-color: #d63031; color: white; }
  .badge-role-admin { background-color: #e17055; color: white; }
  .badge-role-sales_admin { background-color: #ffeaa7; color: #2d3436; }
  .badge-role-finance_admin { background-color: #00cec9; color: white; }
  .badge-role-delivery_admin { background-color: #0984e3; color: white; }
  .badge-role-employer { background-color: #6c5ce7; color: white; }
  .badge-role-recruiter { background-color: #fdcb6e; color: #2d3436; }
  .badge-role-vendor { background-color: #00b894; color: white; }
  .badge-role-candidate { background-color: #dfe6e9; color: #2d3436; }

  .user-status-active { background-color: #e2fbe8; color: #28a745; border: 1px solid #c3e6cb; }
  .user-status-inactive { background-color: #fce8e6; color: #dc3545; border: 1px solid #f5c6cb; }
</style>

<!-- ===== VIEW: LIST/MANAGE USERS ===== -->
<div id="view-users-list" class="admin-view">
  <div class="admin-page-header d-flex justify-content-between align-items-center">
    <div>
      <h2 style="color:var(--admin-primary);"><i class="bi bi-people-fill"></i> User Accounts Directory</h2>
      <p class="text-muted" style="font-size: 0.9rem; margin-top: 4px;">Search, monitor, edit, and delete all types of accounts registered on Rikso.</p>
    </div>
    <div>
      <button class="btn btn-admin-primary" onclick="switchView('users-add')" style="background: var(--admin-primary); border: none; color: #fff;">
        <i class="bi bi-person-plus-fill"></i> Add New User
      </button>
    </div>
  </div>

  <!-- Filters & Search Toolbar -->
  <div class="admin-card mb-4">
    <div class="row g-3 align-items-center">
      <div class="col-md-4">
        <label class="form-label-premium"><i class="bi bi-funnel-fill me-1"></i> Filter By Role</label>
        <select class="form-select admin-form-control" id="usersFilterRole" onchange="fetchAndLoadUsers()">
          <option value="All">All Roles</option>
          <option value="super_admin">Super Admin</option>
          <option value="admin">Admin</option>
          <option value="sales_admin">Sales Admin</option>
          <option value="finance_admin">Finance Admin</option>
          <option value="delivery_admin">Delivery Admin</option>
          <option value="employer">Employer / Client</option>
          <option value="recruiter">Recruiter</option>
          <option value="vendor">Vendor Agency</option>
          <option value="candidate">Candidate</option>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label-premium"><i class="bi bi-search me-1"></i> Search Users</label>
        <input type="text" class="admin-form-control" id="usersSearchInput" placeholder="Search by name, email..." onkeyup="filterUsersTable()">
      </div>
      <div class="col-md-3 text-end mt-4 pt-2">
        <button class="btn btn-outline-secondary w-100" onclick="resetUsersFilters()">
          <i class="bi bi-arrow-counterclockwise"></i> Reset Filters
        </button>
      </div>
    </div>
  </div>

  <!-- Users Table Card -->
  <div class="admin-card">
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Email</th>
            <th>Role</th>
            <th>Created At</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="apiUsersTableBody">
          <!-- Populated dynamically via JS -->
          <tr>
            <td colspan="5" class="text-center py-4">
              <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
              <span class="ms-2">Loading users...</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Table Pagination -->
    <div class="table-pagination-controls d-flex justify-content-between align-items-center mt-3">
      <div id="usersPaginationInfo" style="font-size: 0.85rem; color: var(--admin-muted);">
        Showing 0 to 0 of 0 entries
      </div>
      <div class="pagination-btns">
        <button class="pagination-btn" id="usersPrevBtn" onclick="changeUsersPage(-1)">
          <i class="bi bi-chevron-left"></i> Prev
        </button>
        <span id="usersPageNumbers" class="d-flex gap-1"></span>
        <button class="pagination-btn" id="usersNextBtn" onclick="changeUsersPage(1)">
          Next <i class="bi bi-chevron-right"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===== VIEW: ADD NEW USER ===== -->
<div id="view-users-add" class="admin-view">
  <div class="admin-page-header">
    <h2 style="color:var(--admin-primary);"><i class="bi bi-person-plus-fill"></i> Add New User / Administrator</h2>
    <p class="text-muted" style="font-size: 0.9rem; margin-top: 4px;">Register a new system admin, client owner, vendor agency, or candidate.</p>
  </div>

  <div class="admin-card">
    <form id="addUserForm" onsubmit="submitAddUserForm(event)">
      <div class="row g-4">
        <div class="col-md-6">
          <div class="admin-form-group">
            <label class="form-label-premium">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="admin-form-control" name="full_name" placeholder="Enter full name" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="admin-form-group">
            <label class="form-label-premium">Email Address <span class="text-danger">*</span></label>
            <input type="email" class="admin-form-control" name="email" placeholder="Enter email address" required>
          </div>
        </div>
        <div class="col-md-6">
          <div class="admin-form-group">
            <label class="form-label-premium">System Role <span class="text-danger">*</span></label>
            <select class="form-select admin-form-control" name="role" required>
              <option value="">Select Role</option>
              <option value="super_admin">Super Admin</option>
              <option value="admin">Admin</option>
              <option value="sales_admin">Sales Admin</option>
              <option value="finance_admin">Finance Admin</option>
              <option value="delivery_admin">Delivery Admin</option>
              <option value="employer">Employer / Client</option>
              <option value="recruiter">Recruiter</option>
              <option value="vendor">Vendor Agency</option>
              <option value="candidate">Candidate</option>
            </select>
          </div>
        </div>
        <div class="col-md-6">
          <div class="admin-form-group">
            <label class="form-label-premium">Password <span class="text-danger">*</span></label>
            <input type="password" class="admin-form-control" name="password" placeholder="Enter password (min 6 characters)" minlength="6" required>
          </div>
        </div>
      </div>

      <div class="text-end mt-4">
        <button type="button" class="btn btn-outline-secondary me-2" onclick="switchView('users-list')">Cancel</button>
        <button type="submit" class="btn btn-admin-primary" style="background: var(--admin-primary); border: none; color: #fff;">
          <i class="bi bi-save"></i> Register User
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== MODAL: EDIT USER DETAILS ===== -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="editUserModalLabel"><i class="bi bi-pencil-square text-primary"></i> Edit User Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editUserForm" onsubmit="submitEditUserForm(event)">
        <div class="modal-body">
          <input type="hidden" name="id" id="editUserId">
          <div class="admin-form-group mb-3">
            <label class="form-label-premium">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="admin-form-control" name="full_name" id="editUserFullName" required>
          </div>
          <div class="admin-form-group mb-3">
            <label class="form-label-premium">Email Address <span class="text-danger">*</span></label>
            <input type="email" class="admin-form-control" name="email" id="editUserEmail" required>
          </div>
          <div class="admin-form-group mb-3">
            <label class="form-label-premium">System Role <span class="text-danger">*</span></label>
            <select class="form-select admin-form-control" name="role" id="editUserRole" required>
              <option value="super_admin">Super Admin</option>
              <option value="admin">Admin</option>
              <option value="sales_admin">Sales Admin</option>
              <option value="finance_admin">Finance Admin</option>
              <option value="delivery_admin">Delivery Admin</option>
              <option value="employer">Employer / Client</option>
              <option value="recruiter">Recruiter</option>
              <option value="vendor">Vendor Agency</option>
              <option value="candidate">Candidate</option>
            </select>
          </div>
          <div class="admin-form-group mb-0 border-top pt-2">
            <label class="form-label-premium text-muted">Change Password (Leave blank to keep current)</label>
            <input type="password" class="admin-form-control" name="password" id="editUserPassword" placeholder="New password (optional)" minlength="6">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>
