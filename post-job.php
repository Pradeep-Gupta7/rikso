<?php
$pageTitle = 'Post a Job';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Post a Job - Rikso</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <style>
    body { background-color: #ffffff; font-family: 'Inter', sans-serif; }
    
    .job-post-header { background-color: white; border-bottom: 1px solid #eaeaea; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; }
    
    .sidebar-menu { list-style: none; padding: 0; margin-top: 32px; position: relative; }
    .sidebar-menu li { position: relative; padding: 16px 0 16px 36px; color: #6c757d; font-weight: 500; font-size: 0.95rem; cursor: pointer; }
    .sidebar-menu li::before {
      content: '';
      position: absolute;
      left: 6px;
      top: 50%;
      transform: translateY(-50%);
      width: 14px;
      height: 14px;
      border-radius: 50%;
      background-color: white;
      border: 2px solid #dee2e6;
      z-index: 2;
    }
    .sidebar-menu li::after {
      content: '';
      position: absolute;
      left: 12px;
      top: 50%;
      width: 2px;
      height: 100%;
      background-color: #f1f3f5;
      z-index: 1;
    }
    .sidebar-menu li:last-child::after { display: none; }
    .sidebar-menu li.active { color: #212529; }
    .sidebar-menu li.active::before { 
      background-color: #0d6efd; 
      border-color: #0d6efd;
      box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.15); 
    }
    .sidebar-menu li.completed { color: #212529; }
    .sidebar-menu li.completed::before {
      background-color: #198754;
      border-color: #198754;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M4 8.5l2.5 2.5 5-5'/%3e%3c/svg%3e");
      background-size: 10px 10px;
      background-position: center;
      background-repeat: no-repeat;
    }
    
    .form-container { background: white; padding: 0; border-radius: 0; border: none; }
    .form-label { color: #212529; font-weight: 600; font-size: 0.9rem; margin-bottom: 0.5rem; }
    .form-control, .form-select { border-color: #dee2e6; padding: 0.6rem 1rem; font-size: 0.95rem; box-shadow: none !important; border-radius: 4px; }
    .form-control:focus, .form-select:focus { border-color: #86b7fe; }
    
    .role-btn { border: 1px solid #0d6efd; background: white; color: #0d6efd; border-radius: 20px; padding: 6px 18px; font-size: 0.85rem; margin-right: 8px; cursor: pointer; transition: all 0.2s; font-weight: 500;}
    .role-btn.inactive { border: 1px solid #dee2e6; color: #495057; }
    .role-btn:hover:not(.active) { background-color: #f8f9fa; }
    
    .pill-btn { border: 1px solid #dee2e6; background: white; color: #495057; border-radius: 20px; padding: 6px 18px; font-size: 0.85rem; cursor: pointer; transition: all 0.2s; font-weight: 500;}
    .pill-btn.active { border-color: #0d6efd; color: #0d6efd; background-color: #f8fbff; }
    .pill-btn:hover:not(.active) { background-color: #f8f9fa; }
    
    .perks-container { border: 1px solid #dee2e6; border-radius: 4px; padding: 12px; background: white; min-height: 48px; }
    .perks-container:focus-within { border-color: #86b7fe; }
    .selected-perks { display: flex; flex-wrap: wrap; gap: 8px; }
    .perk-badge { border: 1px solid #dee2e6; background: white; color: #495057; border-radius: 20px; padding: 6px 14px; font-size: 0.85rem; margin-right: 8px; margin-bottom: 8px; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all 0.2s; }
    .perk-badge.selected { border-color: #0d6efd; color: #0d6efd; background-color: #f8fbff; margin-bottom: 0; margin-right: 0;}
    .perk-badge:hover:not(.selected) { background-color: #f8f9fa; }
    
    .input-group-text.rupee { background: white; border-right: none; color: #6c757d; padding-right: 0; }
    .form-control.rupee-input { border-left: none; padding-left: 8px; }
    
    /* Validation Styles */
    .form-control.is-invalid, .form-select.is-invalid { border-color: #dc3545; background-image: none; }
    .input-group.is-invalid .input-group-text { border-color: #dc3545; }
    .input-group.is-invalid .form-control { border-color: #dc3545; }
    .error-text { color: #dc3545; font-size: 0.8rem; margin-top: 0.35rem; display: none; }
    
    /* Autocomplete Dropdown */
    .company-dropdown { position: absolute; z-index: 1000; width: 100%; max-height: 250px; overflow-y: auto; background: white; border: 1px solid #ced4da; border-radius: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); display: none; padding: 0; margin-top: 2px; list-style: none; }
    .company-dropdown.show { display: block; }
    .company-dropdown li { padding: 10px 16px; font-size: 0.9rem; color: #212529; cursor: pointer; border-bottom: 1px solid #f8f9fa; }
    .company-dropdown li:last-child { border-bottom: none; }
    .company-dropdown li:hover { background-color: #f8fbff; color: #0d6efd; }
    .company-dropdown li strong { font-weight: 600; color: #000; }

    /* Location Dropdown */
    .location-dropdown { position: absolute; z-index: 1000; width: 100%; max-height: 260px; overflow-y: auto; background: white; border: 1px solid #ced4da; border-radius: 4px; box-shadow: 0 4px 14px rgba(0,0,0,0.1); display: none; padding: 0; margin-top: 2px; list-style: none; top: 100%; left: 0; }
    .location-dropdown.show { display: block; }
    .location-dropdown li { padding: 10px 16px; font-size: 0.9rem; color: #212529; cursor: pointer; border-bottom: 1px solid #f8f9fa; transition: background 0.15s; }
    .location-dropdown li:last-child { border-bottom: none; }
    .location-dropdown li:hover { background-color: #f0f5ff; color: #0d6efd; }
    .location-dropdown li .city-icon { color: #adb5bd; margin-right: 8px; font-size: 0.95rem; }
    .location-dropdown li strong { font-weight: 600; color: #0d6efd; }

    /* Degree Two-Panel Picker */
    .degree-picker-wrapper { position: relative; }
    .degree-picker-dropdown { position: absolute; z-index: 1050; background: white; border: 1px solid #ced4da; border-radius: 4px; box-shadow: 0 4px 20px rgba(0,0,0,0.13); display: none; width: 640px; top: 100%; left: 0; margin-top: 2px; }
    .degree-picker-dropdown.show { display: flex; }
    .degree-panel-left { width: 50%; border-right: 1px solid #eee; overflow-y: auto; max-height: 290px; flex-shrink: 0; }
    .degree-panel-right { width: 50%; overflow-y: auto; max-height: 290px; }
    .degree-search-box { padding: 8px 12px; border-bottom: 1px solid #eee; position: sticky; top: 0; background: white; z-index: 2; }
    .degree-search-box input { width: 100%; border: 1px solid #dee2e6; border-radius: 4px; padding: 6px 10px; font-size: 0.875rem; outline: none; box-shadow: none; }
    .degree-search-box input:focus { border-color: #86b7fe; }
    #degreeList { list-style: none; padding: 0; margin: 0; }
    .degree-item { display: flex; align-items: center; padding: 10px 14px; cursor: pointer; font-size: 0.875rem; border-bottom: 1px solid #f8f9fa; gap: 8px; transition: background 0.12s; }
    .degree-item:hover, .degree-item.active-deg { background: #f0f5ff; }
    .degree-item input[type="checkbox"] { margin: 0; flex-shrink: 0; width: 15px; height: 15px; cursor: pointer; accent-color: #0d6efd; }
    .degree-item .deg-name { flex: 1; color: #212529; }
    .degree-item .deg-arrow { color: #adb5bd; font-size: 0.75rem; }
    .spec-panel-inner { padding: 0; }
    .spec-item { display: flex; align-items: center; padding: 10px 14px; cursor: pointer; font-size: 0.875rem; border-bottom: 1px solid #f8f9fa; gap: 8px; transition: background 0.12s; }
    .spec-item:hover { background: #f0f5ff; }
    .spec-item.checked-spec { background: #eef3ff; }
    .spec-item input[type="checkbox"] { margin: 0; flex-shrink: 0; width: 15px; height: 15px; cursor: pointer; accent-color: #0d6efd; }

    /* Skill Star */
    .skill-star { cursor: pointer; font-size: 0.9rem; color: #adb5bd; transition: color 0.18s; margin-right: 4px; }
    .skill-star:hover { color: #f0ad4e; }
    .skill-star.preferred { color: #f0ad4e; }

    /* Industry Dropdown */
    .industry-dropdown { position: absolute; z-index: 1000; width: 100%; max-height: 300px; overflow-y: auto; background: white; border: 1px solid #ced4da; border-radius: 4px; box-shadow: 0 4px 14px rgba(0,0,0,0.1); margin-top: 2px; display: none; }
    .industry-dropdown.show { display: block; }
    .industry-group-label { padding: 8px 14px 4px; font-size: 0.68rem; font-weight: 700; color: #6c757d; letter-spacing: 1px; text-transform: uppercase; background: #f8f9fa; }
    .industry-item { display: flex; align-items: center; padding: 9px 14px; gap: 10px; font-size: 0.875rem; cursor: pointer; border-bottom: 1px solid #f8f9fa; transition: background 0.12s; }
    .industry-item:hover { background: #f0f5ff; }
    .industry-item input[type="checkbox"] { width: 15px; height: 15px; accent-color: #0d6efd; flex-shrink: 0; cursor: pointer; }

    /* Screening Questions */
    .sq-add-btn { border: 1.5px dashed #0d6efd; color: #0d6efd; background: white; border-radius: 6px; padding: 12px; width: 100%; text-align: center; cursor: pointer; font-size: 0.9rem; font-weight: 500; transition: background 0.15s; display: block; }
    .sq-add-btn:hover { background: #f0f5ff; }
    .sq-suggestion-link { color: #0d6efd; font-size: 0.85rem; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .sq-suggestion-link:hover { text-decoration: underline; }
    .sq-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 1040; display: none; }
    .sq-overlay.show { display: block; }
    .sq-drawer { position: fixed; right: 0; top: 0; bottom: 0; width: 440px; background: white; z-index: 1050; box-shadow: -4px 0 24px rgba(0,0,0,0.15); display: flex; flex-direction: column; transform: translateX(100%); transition: transform 0.28s ease; }
    .sq-drawer.show { transform: translateX(0); }
    .sq-drawer-header { padding: 16px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
    .sq-drawer-header h6 { margin: 0; font-weight: 600; font-size: 1rem; }
    .sq-drawer-body { flex: 1; overflow-y: auto; padding: 16px 20px; }
    .sq-drawer-footer { padding: 12px 20px; border-top: 1px solid #eee; background: white; flex-shrink: 0; }
    .sq-question-card { border: 1px solid #dee2e6; border-radius: 6px; padding: 16px; margin-bottom: 16px; background: white; }
    .sq-question-label { font-size: 0.78rem; color: #6c757d; font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; }
    .sq-question-input { border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 12px; font-size: 0.875rem; width: 100%; outline: none; transition: border-color 0.15s; }
    .sq-question-input:focus { border-color: #86b7fe; }
    .sq-question-input.sq-error { border-color: #dc3545; }
    .sq-err-msg { color: #dc3545; font-size: 0.75rem; margin-top: 4px; display: none; }
    .sq-err-msg.show { display: block; }
    .sq-type-btns { display: flex; gap: 6px; margin: 10px 0; flex-wrap: wrap; }
    .sq-type-btn { border: 1px solid #dee2e6; border-radius: 20px; padding: 5px 14px; font-size: 0.8rem; cursor: pointer; background: white; color: #495057; transition: all 0.15s; }
    .sq-type-btn.active { border-color: #0d6efd; background: #e8f0fe; color: #0d6efd; font-weight: 600; }
    .sq-option-row { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
    .sq-option-row input[type="radio"], .sq-option-row input[type="checkbox"] { flex-shrink: 0; width: 15px; height: 15px; accent-color: #0d6efd; }
    .sq-option-input { flex: 1; border: 1px solid #dee2e6; border-radius: 4px; padding: 7px 10px; font-size: 0.85rem; outline: none; }
    .sq-option-input:focus { border-color: #86b7fe; }
    .sq-preferred-label { font-size: 0.78rem; color: #adb5bd; white-space: nowrap; }
    .sq-add-option { color: #0d6efd; font-size: 0.82rem; cursor: pointer; background: none; border: none; padding: 2px 0; display: inline-flex; align-items: center; gap: 3px; }
    .sq-card-actions { display: flex; justify-content: flex-end; gap: 16px; margin-top: 12px; padding-top: 10px; border-top: 1px solid #f1f1f1; }
    .sq-card-btn { background: none; border: none; color: #6c757d; font-size: 0.8rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; padding: 0; }
    .sq-card-btn:hover { color: #0d6efd; }
    .sq-card-btn.remove:hover { color: #dc3545; }
    .sq-mandatory-wrap { display: flex; align-items: center; gap: 6px; font-size: 0.8rem; color: #6c757d; cursor: pointer; }
    .sq-added-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f1f1f1; font-size: 0.875rem; }

    /* Job Description Editor */
    .jd-editor-wrapper { border: 1px solid #dee2e6; border-radius: 4px; overflow: hidden; }
    .jd-auto-banner { background: #1a2b4a; color: #e0e8f8; padding: 9px 14px; font-size: 0.82rem; display: flex; align-items: center; gap: 8px; }
    .jd-toolbar { display: flex; align-items: center; gap: 2px; padding: 6px 10px; border-bottom: 1px solid #dee2e6; background: #f8f9fa; }
    .jd-toolbar-btn { background: none; border: none; cursor: pointer; padding: 4px 8px; border-radius: 3px; font-size: 0.875rem; color: #495057; line-height: 1; transition: background 0.15s; }
    .jd-toolbar-btn:hover { background: #e9ecef; color: #0d6efd; }
    .jd-divider { width: 1px; height: 18px; background: #dee2e6; margin: 0 5px; flex-shrink: 0; }
    .jd-regen-btn { background: none; border: none; color: #0d6efd; font-size: 0.8rem; cursor: pointer; display: inline-flex; align-items: center; gap: 3px; white-space: nowrap; padding: 3px 6px; border-radius: 3px; }
    .jd-regen-btn:hover { background: #e8f0fe; }
    .jd-editor { padding: 14px 16px; min-height: 140px; max-height: 300px; overflow-y: auto; outline: none; font-size: 0.875rem; line-height: 1.7; color: #d4700a; }
    .jd-editor p, .jd-editor ul, .jd-editor ol { margin-bottom: 6px; }
    .jd-char-counter { text-align: right; padding: 5px 14px; font-size: 0.78rem; color: #adb5bd; border-top: 1px solid #f1f1f1; }
    .jd-about-textarea { border: none; width: 100%; min-height: 95px; padding: 12px 16px; font-size: 0.875rem; color: #495057; resize: none; outline: none; display: block; }

    /* Communication Preferences */
    .cp-info-text { font-size: 0.8rem; color: #6c757d; display: flex; align-items: flex-start; gap: 5px; margin-top: 8px; }
    .cp-recruiter-group { display: flex; gap: 10px; }
    .cp-recruiter-group > .form-control { flex: 1; min-width: 0; width: auto; }
    .cp-phone-input { display: flex; align-items: center; border: 1px solid #dee2e6; border-radius: 4px; overflow: hidden; flex: 1; background: white; }
    .cp-phone-input:focus-within { border-color: #86b7fe; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.12); }
    .cp-phone-prefix { background: #f8f9fa; border-right: 1px solid #dee2e6; padding: 9px 10px; font-size: 0.875rem; color: #495057; white-space: nowrap; flex-shrink: 0; }
    .cp-phone-input input[type="tel"] { border: none; outline: none; padding: 9px 10px; font-size: 0.875rem; flex: 1; width: 100%; }
    .cp-time-row { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .cp-time-select { border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 28px 8px 12px; font-size: 0.875rem; color: #495057; outline: none; cursor: pointer; appearance: auto; background: white; }
    .cp-time-select:focus { border-color: #86b7fe; }
    .cp-days-wrap { position: relative; display: inline-block; }
    .cp-days-btn { background: none; border: none; color: #0d6efd; font-size: 0.875rem; font-weight: 600; cursor: pointer; padding: 0; display: inline-flex; align-items: center; gap: 3px; }
    .cp-days-btn:hover { text-decoration: underline; }
    .cp-days-dropdown { background: white; border: 1px solid #dee2e6; border-radius: 6px; padding: 10px 14px; box-shadow: 0 4px 14px rgba(0,0,0,0.1); display: none; position: absolute; z-index: 300; top: 28px; left: 0; min-width: 140px; }
    .cp-days-dropdown.show { display: block; }
    .cp-day-item { display: flex; align-items: center; gap: 8px; padding: 5px 0; font-size: 0.875rem; cursor: pointer; border-bottom: 1px solid #f8f9fa; }
    .cp-day-item:last-child { border-bottom: none; }
    .cp-day-item input { width: 15px; height: 15px; accent-color: #0d6efd; cursor: pointer; flex-shrink: 0; }
    .cp-info-banner { background: #1a2b4a; color: #d8e4f5; padding: 10px 14px; border-radius: 5px; font-size: 0.8rem; display: flex; align-items: flex-start; gap: 8px; }
    
    .footer-actions { background: white; border-top: 1px solid #eaeaea; padding: 16px 24px; position: fixed; bottom: 0; left: 0; right: 0; z-index: 1030; box-shadow: 0 -2px 10px rgba(0,0,0,0.02); }
    .btn-next { background-color: #0d6efd; color: white; font-weight: 500; padding: 8px 32px; border-radius: 4px; }
    .btn-next:hover { background-color: #0b5ed7; color: white; }
    
    .main-content { margin-bottom: 100px; margin-top: 32px; }
    
    select.text-muted { color: #6c757d !important; }
  </style>
</head>
<body>

  <header class="job-post-header sticky-top">
    <div class="ms-3">
      <a href="index.php"><img src="assets/img/logo.png" alt="Rikso Logo" height="36" onerror="this.src='https://via.placeholder.com/120x40?text=Rikso'"></a>
    </div>
    <div class="d-flex align-items-center gap-4 me-3">
      <span class="text-dark small fw-medium"><i class="bi bi-telephone-fill me-1 text-muted"></i> xxxx-xxx-xxxx</span>
      <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-4 py-1" style="font-weight: 500;">Exit</a>
    </div>
  </header>

  <!-- MAIN CONTAINER: Change max-width here to adjust how wide the whole page spreads -->
  <div class="container main-content" style="max-width: 1300px;">
    <div class="row justify-content-between">
      
      <!-- SIDEBAR COLUMN: Change col-md-3 to col-md-2 if you want the sidebar to take up less width -->
      <div class="col-md-3">
        <h5 class="fw-bold d-flex align-items-center gap-2 mb-4" style="font-size: 1.1rem; color: #111;">
          Post a job
          <span class="badge text-success bg-success bg-opacity-10 rounded-pill border border-success border-opacity-25" style="font-size: 0.7rem; font-weight: 500; padding: 4px 8px;">Free</span>
        </h5>
        <ul class="sidebar-menu mt-0">
          <li class="active" id="nav-step1">Job details</li>
          <li id="nav-step2">Candidate preferences</li>
          <li id="nav-step3">Screening questions</li>
          <li id="nav-step4">Job description</li>
          <li id="nav-step5">Communication preferences</li>
        </ul>
      </div>
      
      <!-- FORM COLUMN: Change col-md-8 to a smaller number or add ms-md-5 to increase the gap -->
      <div class="col-md-8 ps-md-5">
        <div class="form-container" id="step1" style="max-width: 550px;">
          
          <div class="mb-4 pb-2">
            <label class="form-label mb-2 fw-normal text-muted" style="font-size: 0.95rem;">You're posting this job as a:</label>
            <div class="d-flex flex-wrap gap-2 mt-1" id="roleGroup">
              <button type="button" class="role-btn active" onclick="setRole(this)">Company/Business</button>
              <button type="button" class="role-btn inactive" onclick="setRole(this)">Consultancy</button>
            </div>
          </div>
          
          <div class="mb-4 pb-2 position-relative">
            <label class="form-label" id="companyLabel">Your company name</label>
            <input type="text" class="form-control req-input" id="companyName" placeholder="Company name" autocomplete="off">
            <ul class="company-dropdown" id="companySuggestions"></ul>
            <div class="error-text" id="companyNameErr">Please enter company name</div>
          </div>
          
          <div class="mb-4 pb-2 position-relative" id="hiringForContainer" style="display: none;">
            <label class="form-label">Company you're hiring for</label>
            <input type="text" class="form-control" id="hiringForCompany" placeholder="Add company" autocomplete="off">
            <ul class="company-dropdown" id="hiringForSuggestions"></ul>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="hideCompany">
              <label class="form-check-label text-muted" for="hideCompany" style="font-size: 0.85rem;">
                Don't show this information to candidate
              </label>
            </div>
          </div>
          
          <div class="mb-4 pb-2 position-relative">
            <label class="form-label">Job title</label>
            <input type="text" class="form-control req-input" id="jobTitle" placeholder="Ex. Sales manager" autocomplete="off">
            <ul class="company-dropdown" id="jobTitleSuggestions"></ul>
            <div class="error-text" id="jobTitleErr">Please select a job title</div>
          </div>
          
          <div class="mb-4 pb-2">
            <label class="form-label">Work experience</label>
            <div class="d-flex align-items-center gap-3 mt-1">
              <select class="form-select text-muted req-select exp-select" id="minExp" onchange="updateTextColor(this)">
                <option value="" disabled selected hidden>Min exp.</option>
                <option value="0">0 years</option>
                <option value="1">1 year</option>
                <option value="2">2 years</option>
                <option value="3">3 years</option>
              </select>
              <span class="text-muted small">to</span>
              <select class="form-select text-muted req-select exp-select" id="maxExp" onchange="updateTextColor(this)">
                <option value="" disabled selected hidden>Max exp.</option>
                <option value="1">1 year</option>
                <option value="2">2 years</option>
                <option value="3">3 years</option>
                <option value="4">4 years</option>
                <option value="5">5 years</option>
              </select>
            </div>
            <div class="form-check mt-3" id="freshersContainer" style="display: none;">
              <input class="form-check-input" type="checkbox" id="freshers" checked>
              <label class="form-check-label text-dark" for="freshers" style="font-size: 0.85rem;">
                Freshers can also apply
              </label>
            </div>
            <div class="error-text" id="expErr">Please select maximum experience</div>
          </div>
          
          <div class="mb-4 pb-2">
            <label class="form-label">Salary per month</label>
            <div class="d-flex align-items-center gap-3 mt-1">
              <div class="input-group">
                <span class="input-group-text rupee">₹</span>
                <input type="number" class="form-control rupee-input req-salary" id="minSalary" placeholder="Min">
              </div>
              <span class="text-muted small">to</span>
              <div class="input-group">
                <span class="input-group-text rupee">₹</span>
                <input type="number" class="form-control rupee-input req-salary" id="maxSalary" placeholder="Max">
              </div>
            </div>
            <div class="error-text" id="salaryErr">Please enter minimum and maximum salary</div>
          </div>
          
          <div class="mb-4 pb-2">
            <label class="form-label mb-2">Perks and benefits <span class="text-muted fw-normal" style="font-size: 0.85rem;">(Optional)</span></label>
            <div class="perks-container mb-3 d-flex flex-wrap align-items-center gap-2">
              <div class="selected-perks" id="selectedPerks"></div>
              <input type="text" class="form-control border-0 px-1 py-1 shadow-none flex-grow-1" style="min-width: 200px;" placeholder="Search for perks and benefits">
            </div>
            
            <div>
              <p class="text-muted mb-2" style="font-size: 0.75rem; letter-spacing: 0.5px;">Suggestions</p>
              <div class="d-flex flex-wrap" id="suggestedPerks">
                <span class="perk-badge suggestion-btn" data-value="Office cab/shuttle" onclick="addPerk(this)"><i class="bi bi-plus"></i> Office cab/shuttle</span>
                <span class="perk-badge suggestion-btn" data-value="Food allowance" onclick="addPerk(this)"><i class="bi bi-plus"></i> Food allowance</span>
                <span class="perk-badge suggestion-btn" data-value="Health insurance" onclick="addPerk(this)"><i class="bi bi-plus"></i> Health insurance</span>
                <span class="perk-badge suggestion-btn" data-value="Annual bonus" onclick="addPerk(this)"><i class="bi bi-plus"></i> Annual bonus</span>
                <span class="perk-badge suggestion-btn" data-value="Provident fund" onclick="addPerk(this)"><i class="bi bi-plus"></i> Provident fund</span>
              </div>
            </div>
          </div>
          
        </div>

        <!-- Step 2: Candidate Preferences -->
        <div class="form-container" id="step2" style="display: none; max-width: 550px;">
          
          <div class="mb-4 pb-2">
            <label class="form-label">Department</label>
            <select class="form-select text-muted" id="department">
              <option value="" disabled selected hidden>Select department</option>
              <option value="1">Engineering - Software & QA</option>
              <option value="2">Sales & Business Development</option>
              <option value="3">Marketing & Communication</option>
              <option value="4">Human Resources</option>
              <option value="5">Finance & Accounting</option>
              <option value="6">Customer Success, Service & Operations</option>
              <option value="7">Data Science & Analytics</option>
              <option value="8">Business Intelligence & Analytics</option>
            </select>
          </div>

          <div class="mb-4 pb-2">
            <label class="form-label">Job role</label>
            <select class="form-select text-muted" id="jobRole">
              <option value="" disabled selected hidden>Select job role</option>
              <option value="1">Software Developer</option>
              <option value="2">Frontend Developer</option>
              <option value="3">Backend Developer</option>
              <option value="4">Analytics / BI Manager</option>
              <option value="5">QA Engineer</option>
              <option value="6">Sales Executive</option>
              <option value="7">HR Manager</option>
              <option value="8">Data Analyst</option>
            </select>
          </div>

          <div class="mb-4 pb-2 position-relative">
            <label class="form-label">Job location</label>
            <div class="perks-container mb-1 d-flex flex-wrap align-items-center gap-2" id="locationContainer" style="cursor: text;" onclick="document.getElementById('locationInput').focus()">
              <div class="selected-perks" id="selectedLocations"></div>
              <input type="text" class="form-control border-0 px-1 py-1 shadow-none flex-grow-1" style="min-width: 150px;" placeholder="Search for location" id="locationInput" autocomplete="off">
            </div>
            <ul class="location-dropdown" id="locationDropdown"></ul>
          </div>

          <div class="mb-4 pb-2">
            <label class="form-label mb-2">Candidate's qualification</label>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="pill-btn inactive" onclick="selectQualification(this)">12th Pass</button>
              <button type="button" class="pill-btn inactive" onclick="selectQualification(this)">Diploma</button>
              <button type="button" class="pill-btn active" onclick="selectQualification(this)">Graduate</button>
              <button type="button" class="pill-btn inactive" onclick="selectQualification(this)">Post-Graduate</button>
            </div>
          </div>

          <div class="mb-4 pb-2" id="educationDegreeSection">
            <label class="form-label">Educational degree candidates should have <span class="text-muted fw-normal" style="font-size: 0.85rem;">(Optional)</span></label>
            <div class="degree-picker-wrapper">
              <div class="perks-container mb-1 d-flex flex-wrap align-items-center gap-2" id="degreeContainer" style="cursor: pointer; min-height: 44px;">
                <div class="selected-perks" id="selectedDegrees"></div>
                <span class="text-muted" id="degreePlaceholder" style="font-size: 0.9rem; padding: 2px 4px;">Search for degree</span>
              </div>
              <div class="degree-picker-dropdown" id="degreeDropdown">
                <div class="degree-panel-left">
                  <div class="degree-search-box">
                    <input type="text" id="degreeSearchInput" placeholder="Search for degree" autocomplete="off">
                  </div>
                  <ul id="degreeList"></ul>
                </div>
                <div class="degree-panel-right" id="specPanel">
                  <p class="text-muted text-center p-4" style="font-size:0.85rem;margin-top:16px;">Select a degree to view specializations</p>
                </div>
              </div>
            </div>
          </div>

          <div class="mb-4 pb-2">
            <label class="form-label mb-2">Gender preference</label>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="pill-btn active" onclick="selectPill(this, 'gender')">Any</button>
              <button type="button" class="pill-btn inactive" onclick="selectPill(this, 'gender')">Male</button>
              <button type="button" class="pill-btn inactive" onclick="selectPill(this, 'gender')">Female</button>
            </div>
          </div>

          <div class="mb-4 pb-2">
            <label class="form-label">Add skills</label>
            <div class="perks-container mb-2 d-flex flex-wrap align-items-center gap-2" id="skillsContainer" style="cursor: text;" onclick="document.getElementById('skillInput').focus()">
              <div class="selected-perks" id="selectedSkills"></div>
              <input type="text" class="form-control border-0 px-1 py-1 shadow-none" style="min-width: 120px; flex: 1;" placeholder="Type skill" id="skillInput" autocomplete="off">
            </div>
            <div>
              <p class="text-muted mb-2" style="font-size: 0.75rem; letter-spacing: 0.5px;">Suggestions</p>
              <div class="d-flex flex-wrap" id="suggestedSkills">
                <span class="perk-badge suggestion-btn" data-skill="Business Loan" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Business Loan</span>
                <span class="perk-badge suggestion-btn" data-skill="Team Handling" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Team Handling</span>
                <span class="perk-badge suggestion-btn" data-skill="Sales Analytics" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Sales Analytics</span>
                <span class="perk-badge suggestion-btn" data-skill="DWH" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> DWH</span>
                <span class="perk-badge suggestion-btn" data-skill="Sales" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Sales</span>
                <span class="perk-badge suggestion-btn" data-skill="Data Warehousing" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Data Warehousing</span>
                <span class="perk-badge suggestion-btn" data-skill="Sales Management" onclick="addSkillTag(this.dataset.skill,this)"><i class="bi bi-plus"></i> Sales Management</span>
              </div>
            </div>
          </div>

          <div class="mb-4 pb-2 position-relative" id="industrySection">
            <label class="form-label">Candidate's industry you want to hire from</label>
            <div class="selected-perks mb-2 d-flex flex-wrap gap-2" id="selectedIndustries"></div>
            <input type="text" class="form-control" id="industryInput" placeholder="Search for candidate industries" autocomplete="off">
            <div class="industry-dropdown" id="industryDropdown"></div>
          </div>

          <div class="mb-4 pb-2 border-bottom pb-3">
            <div class="d-flex justify-content-between align-items-center" onclick="toggleLanguages()" style="cursor: pointer;">
              <label class="form-label mb-0" style="cursor: pointer;">Languages known <span class="text-muted fw-normal" style="font-size: 0.85rem;">(Optional)</span></label>
              <i class="bi bi-plus text-muted fs-5" id="langToggleIcon"></i>
            </div>
            <div id="languageSection" style="display:none; margin-top:12px;">
              <div class="selected-perks mb-2 d-flex flex-wrap gap-2" id="selectedLanguages"></div>
              <div class="d-flex flex-wrap gap-2" id="langPills">
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> English</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Hindi</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Marathi</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Tamil</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Telugu</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Bengali</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Kannada</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Punjabi</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Gujarati</span>
                <span class="perk-badge suggestion-btn" onclick="addLanguage(this)"><i class="bi bi-plus"></i> Malayalam</span>
              </div>
            </div>
          </div>

        </div>

        <!-- Step 3: Screening Questions -->
        <div class="form-container" id="step3" style="display: none; max-width: 550px;">
          <button class="sq-add-btn mb-4" onclick="openSQDrawer(null)">
            <i class="bi bi-plus"></i> Add a question
          </button>
          <div id="sqAddedQuestions" class="mb-3"></div>
          <p class="text-dark fw-semibold mb-2" style="font-size:0.85rem;">Suggested questions:</p>
          <div class="row g-2">
            <div class="col-6"><a class="sq-suggestion-link" onclick="addSuggestedQ('What\'s your current salary?')"><i class="bi bi-plus"></i> What's your current salary?</a></div>
            <div class="col-6"><a class="sq-suggestion-link" onclick="addSuggestedQ('What\'s your expected salary?')"><i class="bi bi-plus"></i> What's your expected salary?</a></div>
            <div class="col-6"><a class="sq-suggestion-link" onclick="addSuggestedQ('What\'s your notice period?')"><i class="bi bi-plus"></i> What's your notice period?</a></div>
            <div class="col-6"><a class="sq-suggestion-link" onclick="addSuggestedQ('Are you comfortable with English?')"><i class="bi bi-plus"></i> Are you comfortable with English?</a></div>
            <div class="col-12"><a class="sq-suggestion-link" onclick="addSuggestedQ('What kind of job are you comfortable with?')"><i class="bi bi-plus"></i> What kind of job are you comfortable with?</a></div>
            <div class="col-12"><a class="sq-suggestion-link" onclick="addSuggestedQ('Are you willing to attend in-person interview?')"><i class="bi bi-plus"></i> Are you willing to attend in-person interview?</a></div>
          </div>
        </div>

        <!-- Step 4: Job Description -->
        <div class="form-container" id="step4" style="display: none; max-width: 600px;">

          <div class="mb-4">
            <label class="form-label fw-semibold">Job description</label>
            <div class="jd-editor-wrapper">
              <div class="jd-auto-banner">
                <i class="bi bi-lightbulb-fill" style="color:#ffc107;"></i>
                <span>Auto-generated based on your details. You can edit it as well.</span>
              </div>
              <div class="jd-toolbar">
                <button class="jd-toolbar-btn" onclick="execJD('bold')" title="Bold"><strong>B</strong></button>
                <button class="jd-toolbar-btn fst-italic" onclick="execJD('italic')" title="Italic"><em>I</em></button>
                <button class="jd-toolbar-btn" onclick="execJD('underline')" title="Underline" style="text-decoration:underline;">U</button>
                <span class="jd-divider"></span>
                <button class="jd-toolbar-btn" onclick="execJD('insertUnorderedList')" title="Bullet list"><i class="bi bi-list-ul"></i></button>
                <button class="jd-toolbar-btn" onclick="execJD('insertOrderedList')" title="Numbered list"><i class="bi bi-list-ol"></i></button>
                <div class="ms-auto">
                  <button class="jd-regen-btn" onclick="regenerateJD()"><i class="bi bi-arrow-clockwise"></i> Regenerate</button>
                </div>
              </div>
              <div class="jd-editor" id="jdEditor" contenteditable="true" spellcheck="false"></div>
              <div class="jd-char-counter"><span id="jdCharCount">0</span>/250</div>
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">About company <span class="text-muted fw-normal" style="font-size:0.85rem;">(Optional)</span></label>
            <div class="jd-editor-wrapper">
              <textarea class="jd-about-textarea" id="aboutCompany" placeholder="Add your company details, address, website." maxlength="250"></textarea>
              <div class="jd-char-counter"><span id="aboutCharCount">0</span>/250</div>
            </div>
          </div>

        </div>

        <!-- Step 5: Communication Preferences -->
        <div class="form-container" id="step5" style="display: none; max-width: 550px;">

          <div class="mb-4 pb-2">
            <label class="form-label fw-semibold">Allow candidates to call you directly for <span class="text-primary">this job?</span></label>
            <div class="d-flex gap-2 mt-2">
              <button type="button" class="pill-btn active" id="cpYesBtn" onclick="setCPOption(true)">Yes</button>
              <button type="button" class="pill-btn inactive" id="cpNoBtn" onclick="setCPOption(false)">No</button>
            </div>
            <div class="cp-info-text">
              <i class="bi bi-info-circle"></i>
              <span>Complete KYC after posting job to get candidate calls</span>
            </div>
          </div>

          <div id="cpCallSection">
            <div class="mb-4 pb-2">
              <label class="form-label fw-semibold">Candidate will be calling</label>
              <div class="cp-recruiter-group">
                <input type="text" class="form-control" id="recruiterName" placeholder="Recruiter name">
                <div class="cp-phone-input">
                  <span class="cp-phone-prefix">+91</span>
                  <input type="tel" id="recruiterPhone" placeholder="Mobile number" maxlength="10">
                </div>
              </div>
              <div class="cp-info-text">
                <i class="bi bi-info-circle"></i>
                <span>You can stop receiving calls by editing the job later</span>
              </div>
              <div class="error-text" id="recruiterNameErr" style="display:none; margin-top:4px;">Please enter recruiter's name</div>
            </div>

            <div class="mb-4 pb-2">
              <label class="form-label fw-semibold">Receive calls between</label>
              <div class="cp-time-row">
                <select class="cp-time-select" id="cpTimeFrom">
                  <option>08:00 am</option><option>08:30 am</option><option>09:00 am</option>
                  <option selected>09:30 am</option><option>10:00 am</option><option>10:30 am</option>
                  <option>11:00 am</option><option>11:30 am</option><option>12:00 pm</option>
                </select>
                <span class="text-muted" style="font-size:0.9rem;">to</span>
                <select class="cp-time-select" id="cpTimeTo">
                  <option>12:00 pm</option><option>01:00 pm</option><option>02:00 pm</option>
                  <option>03:00 pm</option><option>04:00 pm</option><option>05:00 pm</option>
                  <option>05:30 pm</option><option selected>06:30 pm</option>
                  <option>07:00 pm</option><option>08:00 pm</option>
                </select>
              </div>
            </div>

            <div class="mb-4 pb-2">
              <span class="text-muted" style="font-size:0.875rem;">Days&nbsp;</span>
              <div class="cp-days-wrap">
                <button class="cp-days-btn" id="cpDaysBtn" onclick="toggleCPDays(event)">Mon-Fri <i class="bi bi-chevron-down" style="font-size:0.72rem;"></i></button>
                <div class="cp-days-dropdown" id="cpDaysDropdown">
                  <div class="cp-day-item"><input type="checkbox" id="dayMon" checked><label for="dayMon">Monday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="dayTue" checked><label for="dayTue">Tuesday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="dayWed" checked><label for="dayWed">Wednesday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="dayThu" checked><label for="dayThu">Thursday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="dayFri" checked><label for="dayFri">Friday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="daySat"><label for="daySat">Saturday</label></div>
                  <div class="cp-day-item"><input type="checkbox" id="daySun"><label for="daySun">Sunday</label></div>
                </div>
              </div>
            </div>

            <div class="cp-info-banner">
              <i class="bi bi-lightbulb-fill" style="color:#ffc107;flex-shrink:0;margin-top:2px;"></i>
              <span>Rikso allows job seekers to call you only during your specified availability, but they may call anytime once they have your number.</span>
            </div>
          </div>

        </div>

      </div>
    </div>
  </div>

  <!-- Screening Questions Overlay & Drawer -->
  <div class="sq-overlay" id="sqOverlay" onclick="closeSQDrawer()"></div>
  <div class="sq-drawer" id="sqDrawer">
    <div class="sq-drawer-header">
      <h6>Add questions</h6>
      <button onclick="closeSQDrawer()" style="background:none;border:none;padding:0;cursor:pointer;"><i class="bi bi-x-lg text-muted"></i></button>
    </div>
    <div class="sq-drawer-body">
      <div id="sqQuestionCards"></div>
      <button class="sq-add-btn mt-2 mb-4" onclick="addNewSQCard(null)">
        <i class="bi bi-plus"></i> Add a question
      </button>
      <p class="text-dark fw-semibold mb-2" style="font-size:0.85rem;">Suggested questions:</p>
      <div class="d-flex flex-wrap gap-2" id="sqDrawerSuggestions"></div>
    </div>
    <div class="sq-drawer-footer">
      <button class="btn btn-next w-100" onclick="saveSQDrawer()">Done</button>
    </div>
  </div>

  <div class="footer-actions">
    <div class="container d-flex justify-content-between align-items-center" style="max-width: 1200px;">
      <button class="btn btn-outline-primary" id="backBtn" style="display: none; font-weight: 500; padding: 8px 32px; border-radius: 4px;" onclick="goToStep(currentStep - 1)">Back</button>
      <div class="ms-auto">
        <button class="btn btn-next" id="nextBtn" onclick="handleNext()">Next</button>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function setRole(element) {
      document.querySelectorAll('.role-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.classList.add('inactive');
      });
      element.classList.remove('inactive');
      element.classList.add('active');
      
      const isConsultancy = element.innerText.trim() === 'Consultancy';
      document.getElementById('companyLabel').innerText = isConsultancy ? 'Your consultancy name' : 'Your company name';
      document.getElementById('companyName').placeholder = isConsultancy ? 'Consultancy name' : 'Company name';
      document.getElementById('hiringForContainer').style.display = isConsultancy ? 'block' : 'none';
    }
    
    function updateTextColor(select) {
      if(select.value !== "") {
        select.classList.remove('text-muted');
        document.getElementById('freshersContainer').style.display = 'block';
      }
      validateExperience();
    }
    
    function addPerk(element) {
      const value = element.getAttribute('data-value');
      element.style.display = 'none';
      
      const selectedContainer = document.getElementById('selectedPerks');
      const badge = document.createElement('span');
      badge.className = 'perk-badge selected m-0';
      badge.innerHTML = `${value} <i class="bi bi-x text-primary" style="font-size: 1.1rem; margin-left: 4px;"></i>`;
      badge.onclick = function() {
        selectedContainer.removeChild(badge);
        element.style.display = 'inline-flex';
      };
      selectedContainer.appendChild(badge);
    }

    // Validation Logic
    document.querySelectorAll('.req-input').forEach(input => {
      input.addEventListener('blur', function() {
        if (this.value.trim() === '') {
          this.classList.add('is-invalid');
          document.getElementById(this.id + 'Err').style.display = 'block';
        } else {
          this.classList.remove('is-invalid');
          document.getElementById(this.id + 'Err').style.display = 'none';
        }
      });
      input.addEventListener('input', function() {
        if (this.value.trim() !== '') {
          this.classList.remove('is-invalid');
          document.getElementById(this.id + 'Err').style.display = 'none';
        }
      });
    });

    document.querySelectorAll('.exp-select').forEach(select => {
      select.addEventListener('blur', validateExperience);
    });

    function validateExperience() {
      const min = document.getElementById('minExp');
      const max = document.getElementById('maxExp');
      const err = document.getElementById('expErr');
      
      if (min.value === '' || max.value === '') {
        min.classList.add('is-invalid');
        max.classList.add('is-invalid');
        err.style.display = 'block';
        return false;
      } else {
        min.classList.remove('is-invalid');
        max.classList.remove('is-invalid');
        err.style.display = 'none';
        return true;
      }
    }

    document.querySelectorAll('.req-salary').forEach(input => {
      input.addEventListener('blur', validateSalary);
      input.addEventListener('input', function() {
        if (document.getElementById('minSalary').value !== '' && document.getElementById('maxSalary').value !== '') {
          validateSalary();
        }
      });
    });

    function validateSalary() {
      const min = document.getElementById('minSalary');
      const max = document.getElementById('maxSalary');
      const err = document.getElementById('salaryErr');
      const group1 = min.parentElement;
      const group2 = max.parentElement;
      
      if (min.value === '' || max.value === '') {
        min.classList.add('is-invalid');
        max.classList.add('is-invalid');
        group1.classList.add('is-invalid');
        group2.classList.add('is-invalid');
        err.style.display = 'block';
        return false;
      } else {
        min.classList.remove('is-invalid');
        max.classList.remove('is-invalid');
        group1.classList.remove('is-invalid');
        group2.classList.remove('is-invalid');
        err.style.display = 'none';
        return true;
      }
    }

    // Generic Company Autocomplete using Clearbit API
    function setupCompanyAutocomplete(inputId, suggestionsId, errorId) {
      const input = document.getElementById(inputId);
      const suggestions = document.getElementById(suggestionsId);
      if (!input || !suggestions) return;
      
      let timer;
      input.addEventListener('input', function() {
        const val = this.value.trim();
        clearTimeout(timer);
        
        if (!val) {
          suggestions.innerHTML = '';
          suggestions.classList.remove('show');
          return;
        }
        
        timer = setTimeout(() => {
          fetch(`https://autocomplete.clearbit.com/v1/companies/suggest?query=${encodeURIComponent(val)}`)
            .then(res => res.json())
            .then(data => {
              suggestions.innerHTML = '';
              if (data && data.length > 0) {
                data.forEach(company => {
                  const li = document.createElement('li');
                  const regex = new RegExp(`(${val})`, "gi");
                  const highlightedName = company.name.replace(regex, "<strong>$1</strong>");
                  const logoHtml = company.logo 
                    ? `<img src="${company.logo}" width="20" height="20" class="me-2 rounded" style="object-fit: contain;" onerror="this.style.display='none'">` 
                    : '<i class="bi bi-building me-2 text-muted"></i>';
                  
                  li.innerHTML = `<div class="d-flex align-items-center">${logoHtml} ${highlightedName} <small class="text-muted ms-auto" style="font-size: 0.75rem;">${company.domain}</small></div>`;
                  
                  li.onclick = function(e) {
                    e.preventDefault();
                    input.value = company.name;
                    suggestions.classList.remove('show');
                    input.classList.remove('is-invalid');
                    if(errorId) document.getElementById(errorId).style.display = 'none';
                  };
                  suggestions.appendChild(li);
                });
                suggestions.classList.add('show');
              } else {
                suggestions.innerHTML = `<li class="text-muted text-center py-2"><small>No companies found</small></li>`;
                suggestions.classList.add('show');
              }
            })
            .catch(err => console.error('Error fetching companies:', err));
        }, 300);
      });

      document.addEventListener('click', function(e) {
        if (e.target !== input && !suggestions.contains(e.target)) {
          suggestions.classList.remove('show');
        }
      });
    }

    setupCompanyAutocomplete('companyName', 'companySuggestions', 'companyNameErr');
    setupCompanyAutocomplete('hiringForCompany', 'hiringForSuggestions', null);

    // Job Title Autocomplete using Real Dataset
    let allJobTitles = [];
    fetch('https://raw.githubusercontent.com/jneidel/job-titles/master/job-titles.json')
      .then(res => res.json())
      .then(data => {
        if (data && data["job-titles"]) {
          allJobTitles = data["job-titles"];
        }
      })
      .catch(err => console.error("Error fetching job titles:", err));

    const jobInput = document.getElementById('jobTitle');
    const jobSuggestions = document.getElementById('jobTitleSuggestions');

    jobInput.addEventListener('input', function() {
      const val = this.value.trim();
      jobSuggestions.innerHTML = '';
      
      if (!val) {
        jobSuggestions.classList.remove('show');
        return;
      }
      
      const valLower = val.toLowerCase();
      
      let matches = [];
      if (allJobTitles.length > 0) {
        matches = allJobTitles.filter(job => job.toLowerCase().includes(valLower)).slice(0, 15);
      } else {
        matches = ["Software Engineer", "Sales Manager", "Marketing Executive", "Product Manager"].filter(j => j.toLowerCase().includes(valLower));
      }
      
      if (matches.length > 0) {
        matches.forEach(match => {
          const formattedMatch = match.replace(/\w\S*/g, (txt) => txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase());
          
          const li = document.createElement('li');
          const regex = new RegExp(`(${val})`, "gi");
          li.innerHTML = formattedMatch.replace(regex, "<strong>$1</strong>");
          
          li.onclick = function(e) {
            e.preventDefault();
            jobInput.value = formattedMatch;
            jobSuggestions.classList.remove('show');
            jobInput.classList.remove('is-invalid');
            document.getElementById('jobTitleErr').style.display = 'none';
          };
          jobSuggestions.appendChild(li);
        });
        jobSuggestions.classList.add('show');
      } else {
        jobSuggestions.innerHTML = `<li class="text-muted text-center py-2"><small>No job titles found</small></li>`;
        jobSuggestions.classList.add('show');
      }
    });

    document.addEventListener('click', function(e) {
      if (e.target !== jobInput && !jobSuggestions.contains(e.target)) {
        jobSuggestions.classList.remove('show');
      }
    });

    function handleNext() {
      if (currentStep < 5) {
        goToStep(currentStep + 1);
      } else {
        // Save job summary to sessionStorage for create-profile page
        const jobData = {
          jobTitle:  document.getElementById('jobTitle')?.value  || 'Job Position',
          company:   document.getElementById('companyName')?.value || '',
          expMin:    document.getElementById('expFrom')?.value || '0',
          expMax:    document.getElementById('expTo')?.value   || '5',
          location:  Array.from(document.querySelectorAll('#selectedLocations .perk-badge')).map(b => b.dataset.city).filter(Boolean).join(', ') || 'Any',
          salary:    (() => {
            const min = document.getElementById('salaryMin')?.value;
            const max = document.getElementById('salaryMax')?.value;
            return min && max ? `${parseInt(min).toLocaleString('en-IN')}-${parseInt(max).toLocaleString('en-IN')}/month` : 'Not disclosed';
          })()
        };
        sessionStorage.setItem('rikso_job', JSON.stringify(jobData));
        window.location.href = 'create-profile.php';
      }
    }

    let currentStep = 1;

    function goToStep(step) {
      if (step > currentStep && currentStep === 1 && !validateStep1()) return;

      // Hide all steps
      [1, 2, 3, 4, 5].forEach(n => {
        const el = document.getElementById('step' + n);
        if (el) el.style.display = 'none';
      });
      const target = document.getElementById('step' + step);
      if (target) target.style.display = 'block';

      // Update sidebar nav
      ['nav-step1','nav-step2','nav-step3','nav-step4','nav-step5'].forEach((id, i) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('active', 'completed');
        if (i + 1 < step) el.classList.add('completed');
        else if (i + 1 === step) el.classList.add('active');
      });

      document.getElementById('backBtn').style.display = step > 1 ? 'block' : 'none';
      currentStep = step;
      window.scrollTo({ top: 0, behavior: 'smooth' });

      // Step-specific init
      if (step === 4) initJDEditor();
    }

    function validateStep1() {
      let isValid = true;
      document.querySelectorAll('#step1 .req-input').forEach(input => {
        if (input.offsetParent !== null && input.value.trim() === '') {
          input.classList.add('is-invalid');
          document.getElementById(input.id + 'Err').style.display = 'block';
          isValid = false;
        }
      });
      if (!validateExperience()) isValid = false;
      if (!validateSalary()) isValid = false;
      return isValid;
    }

    function selectPill(element, group) {
      const container = element.parentElement;
      container.querySelectorAll('.pill-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.classList.add('inactive');
      });
      element.classList.remove('inactive');
      element.classList.add('active');
    }

    function selectQualification(element) {
      const container = element.parentElement;
      container.querySelectorAll('.pill-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.classList.add('inactive');
      });
      element.classList.remove('inactive');
      element.classList.add('active');

      const val = element.innerText.trim();
      const degreeSection = document.getElementById('educationDegreeSection');
      if (val === 'Graduate' || val === 'Post-Graduate') {
        degreeSection.style.display = 'block';
      } else {
        degreeSection.style.display = 'none';
        degreeSelections = {};
        activeDegKey = null;
        updateDegreeTags();
        document.getElementById('degreeDropdown').classList.remove('show');
      }
    }

    // =============================================
    // Skills — Star Toggle + Comma Entry
    // =============================================
    let skillsList = [];

    function addSkillTag(value, btnEl) {
      const trimmed = value.trim();
      if (!trimmed || skillsList.includes(trimmed)) return;
      skillsList.push(trimmed);

      if (btnEl) btnEl.style.display = 'none';

      const container = document.getElementById('selectedSkills');
      const badge = document.createElement('span');
      badge.className = 'perk-badge selected m-0';
      badge.dataset.skill = trimmed;
      badge.innerHTML =
        `<i class="bi bi-star skill-star"></i>${trimmed}` +
        `<i class="bi bi-x text-primary" style="font-size:1.1rem;margin-left:6px;cursor:pointer;"></i>`;

      // Star toggle — preferred / key skill
      badge.querySelector('.skill-star').addEventListener('click', function(e) {
        e.stopPropagation();
        const isPreferred = this.classList.toggle('preferred');
        this.classList.toggle('bi-star', !isPreferred);
        this.classList.toggle('bi-star-fill', isPreferred);
      });

      // Remove skill
      badge.querySelector('.bi-x').addEventListener('click', function(e) {
        e.stopPropagation();
        skillsList = skillsList.filter(s => s !== trimmed);
        badge.remove();
        // Re-show suggestion if applicable
        document.querySelectorAll('#suggestedSkills .suggestion-btn').forEach(btn => {
          if (btn.dataset.skill === trimmed) btn.style.display = 'inline-flex';
        });
      });

      container.appendChild(badge);
    }

    // Comma or Enter creates a tag
    const skillInput = document.getElementById('skillInput');
    skillInput.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        const val = this.value.replace(/,/g, '').trim();
        if (val) { addSkillTag(val, null); this.value = ''; }
      }
    });
    skillInput.addEventListener('input', function() {
      if (this.value.includes(',')) {
        const parts = this.value.split(',');
        parts.slice(0, -1).forEach(p => { if (p.trim()) addSkillTag(p, null); });
        this.value = parts[parts.length - 1].trimStart();
      }
    });

    // =============================================
    // Industry — Grouped Checkbox Dropdown
    // =============================================
    const INDUSTRY_GROUPS = [
      { group: 'BPM',          items: ['Analytics / KPO / Research', 'BPM / BPO'] },
      { group: 'IT SERVICES',  items: ['IT Services & Consulting', 'Software Product', 'Internet / E-Commerce'] },
      { group: 'TECHNOLOGY',   items: ['Electronic Components / Semiconductors', 'Telecom / ISP', 'Hardware & Networking'] },
      { group: 'BFSI',         items: ['Banking / Finance', 'Insurance', 'Stock Broking / Trading', 'Financial Services'] },
      { group: 'MANUFACTURING',items: ['Automobile / Auto Ancillary', 'FMCG / Foods / Beverage', 'Industrial Equipment', 'Chemicals / Plastics'] },
      { group: 'HEALTHCARE',   items: ['Pharma / Biotech / R&D', 'Medical / Hospital / Nursing', 'Medical Devices & Equipment'] },
      { group: 'RETAIL',       items: ['Retail / Wholesale', 'Gems & Jewellery', 'Logistics / Courier / Supply Chain'] },
      { group: 'MEDIA',        items: ['Advertising & Marketing', 'Publishing / Printing', 'Entertainment / Media / Publishing'] },
      { group: 'EDUCATION',    items: ['Education / Training', 'E-Learning / EdTech'] },
      { group: 'CONSTRUCTION', items: ['Real Estate / Property', 'Construction / Engineering', 'Architecture / Interior Design'] },
      { group: 'OTHER',        items: ['Government / Defence', 'NGO / Social Services', 'Agriculture / Forestry', 'Hospitality / Travel / Tourism'] }
    ];

    let selectedIndustriesList = [];

    function renderIndustryDropdown(filter) {
      const dd = document.getElementById('industryDropdown');
      dd.innerHTML = '';
      const fl = (filter || '').toLowerCase();
      let hasAny = false;

      INDUSTRY_GROUPS.forEach(group => {
        const filteredItems = group.items.filter(i => i.toLowerCase().includes(fl));
        if (!filteredItems.length) return;
        hasAny = true;

        const label = document.createElement('div');
        label.className = 'industry-group-label';
        label.textContent = group.group;
        dd.appendChild(label);

        filteredItems.forEach(item => {
          const div = document.createElement('div');
          div.className = 'industry-item';
          const isChecked = selectedIndustriesList.includes(item);
          div.innerHTML = `<input type="checkbox" ${isChecked ? 'checked' : ''}><span>${item}</span>`;
          const cb = div.querySelector('input');
          const doToggle = function() {
            if (cb.checked) {
              if (!selectedIndustriesList.includes(item)) selectedIndustriesList.push(item);
            } else {
              selectedIndustriesList = selectedIndustriesList.filter(i => i !== item);
            }
            updateIndustryTags();
            document.getElementById('industryDropdown').classList.remove('show');
          };
          cb.addEventListener('change', doToggle);
          div.addEventListener('click', function(e) {
            if (e.target === cb) return;
            cb.checked = !cb.checked; doToggle();
          });
          dd.appendChild(div);
        });
      });

      dd.classList.toggle('show', hasAny || !filter);
      if (!hasAny && filter) {
        dd.innerHTML = `<div class="text-muted text-center py-3" style="font-size:0.85rem;">No industries found</div>`;
        dd.classList.add('show');
      }
    }

    function updateIndustryTags() {
      const container = document.getElementById('selectedIndustries');
      container.innerHTML = '';
      selectedIndustriesList.forEach(industry => {
        const badge = document.createElement('span');
        badge.className = 'perk-badge selected m-0';
        badge.innerHTML = `${industry} <i class="bi bi-x text-primary" style="font-size:1.1rem;margin-left:4px;cursor:pointer;"></i>`;
        badge.querySelector('i').addEventListener('click', function(e) {
          e.stopPropagation();
          selectedIndustriesList = selectedIndustriesList.filter(i => i !== industry);
          updateIndustryTags();
          renderIndustryDropdown(document.getElementById('industryInput').value.trim());
        });
        container.appendChild(badge);
      });
    }

    const industryInput = document.getElementById('industryInput');
    industryInput.addEventListener('focus', function() { renderIndustryDropdown(this.value.trim()); });
    industryInput.addEventListener('click', function(e) { e.stopPropagation(); renderIndustryDropdown(this.value.trim()); });
    industryInput.addEventListener('input', function() { renderIndustryDropdown(this.value.trim()); });
    document.addEventListener('click', function(e) {
      const sec = document.getElementById('industrySection');
      if (sec && !sec.contains(e.target)) document.getElementById('industryDropdown').classList.remove('show');
    });

    // =============================================
    // Languages Known
    // =============================================
    let selectedLanguages = [];

    function toggleLanguages() {
      const sec = document.getElementById('languageSection');
      const icon = document.getElementById('langToggleIcon');
      const isOpen = sec.style.display !== 'none';
      sec.style.display = isOpen ? 'none' : 'block';
      icon.className = isOpen ? 'bi bi-plus text-muted fs-5' : 'bi bi-dash text-muted fs-5';
    }

    function addLanguage(el) {
      const lang = el.innerText.replace('+', '').trim();
      if (selectedLanguages.includes(lang)) return;
      selectedLanguages.push(lang);
      el.style.display = 'none';

      const container = document.getElementById('selectedLanguages');
      const badge = document.createElement('span');
      badge.className = 'perk-badge selected m-0';
      badge.innerHTML = `${lang} <i class="bi bi-x text-primary" style="font-size:1.1rem;margin-left:4px;cursor:pointer;"></i>`;
      badge.querySelector('i').addEventListener('click', function(e) {
        e.stopPropagation();
        selectedLanguages = selectedLanguages.filter(l => l !== lang);
        badge.remove();
        el.style.display = 'inline-flex';
      });
      container.appendChild(badge);
    }

    // =============================================
    // Job Location — City Picker
    // =============================================
    const INDIAN_CITIES = [
      'Delhi / NCR', 'Mumbai', 'Bangalore', 'Hyderabad', 'Chennai', 'Pune',
      'Kolkata', 'Ahmedabad', 'Jaipur', 'Surat', 'Lucknow', 'Kanpur',
      'Nagpur', 'Indore', 'Thane', 'Bhopal', 'Visakhapatnam', 'Patna',
      'Vadodara', 'Ghaziabad', 'Ludhiana', 'Agra', 'Nashik', 'Faridabad',
      'Meerut', 'Rajkot', 'Chandigarh', 'Guwahati', 'Coimbatore', 'Kochi',
      'Noida', 'Gurgaon', 'Mysore', 'Bhubaneswar', 'Dehradun', 'Amritsar',
      'Ranchi', 'Jodhpur', 'Raipur', 'Thiruvananthapuram', 'Srinagar',
      'Aurangabad', 'Dhanbad', 'Allahabad', 'Varanasi', 'Jabalpur'
    ];

    let selectedCities = [];

    function renderLocationDropdown(filter) {
      const dropdown = document.getElementById('locationDropdown');
      const filterLower = (filter || '').toLowerCase();

      const available = INDIAN_CITIES.filter(city =>
        !selectedCities.includes(city) &&
        city.toLowerCase().includes(filterLower)
      );

      dropdown.innerHTML = '';

      if (available.length === 0) {
        dropdown.innerHTML = `<li class="text-muted text-center py-2"><small>No cities found</small></li>`;
        dropdown.classList.add('show');
        return;
      }

      available.forEach(city => {
        const li = document.createElement('li');
        const regex = filter ? new RegExp(`(${filter.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi') : null;
        const highlighted = regex ? city.replace(regex, '<strong>$1</strong>') : city;
        li.innerHTML = `<i class="bi bi-geo-alt city-icon"></i>${highlighted}`;
        li.addEventListener('mousedown', function(e) {
          e.preventDefault();
          addLocationTag(city);
          document.getElementById('locationInput').value = '';
          dropdown.classList.remove('show');
        });
        dropdown.appendChild(li);
      });

      dropdown.classList.add('show');
    }

    function addLocationTag(city) {
      if (selectedCities.includes(city)) return;
      selectedCities.push(city);

      const container = document.getElementById('selectedLocations');
      const badge = document.createElement('span');
      badge.className = 'perk-badge selected m-0';
      badge.dataset.city = city;
      badge.innerHTML = `${city} <i class="bi bi-x text-primary" style="font-size: 1.1rem; margin-left: 4px; cursor:pointer;"></i>`;
      badge.querySelector('i').addEventListener('click', function(e) {
        e.stopPropagation();
        selectedCities = selectedCities.filter(c => c !== city);
        badge.remove();
      });
      container.appendChild(badge);
    }

    const locationInput  = document.getElementById('locationInput');
    const locationDropdown = document.getElementById('locationDropdown');

    locationInput.addEventListener('focus', function() {
      renderLocationDropdown(this.value.trim());
    });
    locationInput.addEventListener('click', function(e) {
      e.stopPropagation();
      renderLocationDropdown(this.value.trim());
    });
    locationInput.addEventListener('input', function() {
      renderLocationDropdown(this.value.trim());
    });

    document.addEventListener('click', function(e) {
      const container = document.getElementById('locationContainer');
      if (!container.contains(e.target) && !locationDropdown.contains(e.target)) {
        locationDropdown.classList.remove('show');
      }
    });
    // =============================================
    // Educational Degree Two-Panel Picker
    // =============================================
    const DEGREE_DATA = {
      'B.Tech / B.E.':        ['Any Specialization','Aeronautical','Aerospace Engineering','Agricultural Engineering','Chemical','Civil','Computer Science','Electrical','Electronics & Communication','Information Technology','Mechanical','Mining','Petroleum'],
      'B.Com':                ['Any Specialization','Accountancy','Finance','Taxation','Banking & Insurance','Economics'],
      'B.Sc':                 ['Any Specialization','Agriculture','Biology','Biotechnology','Chemistry','Computer Science','Mathematics','Nursing','Physics','Statistics'],
      'B.A. - Bachelor of Arts': ['Any Specialization','Economics','English','Hindi','History','Political Science','Psychology','Sociology'],
      'B.C.A.':               ['Any Specialization'],
      'BBA':                  ['Any Specialization','Finance','Human Resources','International Business','Marketing','Operations'],
      'B.Arch':               ['Any Specialization'],
      'MBBS':                 ['Any Specialization'],
      'B.Pharm':              ['Any Specialization','Pharmaceutical Chemistry','Pharmaceutics','Pharmacology'],
      'LLB':                  ['Any Specialization','Civil Law','Constitutional Law','Corporate Law','Criminal Law'],
      'B.Design':             ['Any Specialization','Fashion Design','Graphic Design','Interior Design','Product Design'],
      'BHM':                  ['Any Specialization','Food & Beverage','Housekeeping','Hospitality Management'],
      'MBA':                  ['Any Specialization','Finance','Healthcare Management','Human Resources','Information Technology','International Business','Marketing','Operations'],
      'M.Tech / M.E.':        ['Any Specialization','Aerospace','Chemical','Civil','Computer Science','Electronics','Mechanical'],
      'M.Sc':                 ['Any Specialization','Biology','Biotechnology','Chemistry','Computer Science','Mathematics','Physics','Statistics'],
      'M.Com':                ['Any Specialization','Accountancy','Banking','Finance','Taxation'],
      'M.A.':                 ['Any Specialization','Economics','English','Hindi','History','Political Science','Psychology','Sociology'],
      'MCA':                  ['Any Specialization'],
      'M.Arch':               ['Any Specialization'],
      'MD / MS':              ['Any Specialization','Dermatology','General Medicine','Orthopedics','Pediatrics','Radiology','Surgery'],
      'M.Pharm':              ['Any Specialization','Pharmaceutics','Pharmacology'],
      'LLM':                  ['Any Specialization','Corporate Law','Criminal Law','International Law'],
      'PGDM':                 ['Any Specialization','Finance','Human Resources','Marketing','Operations'],
      'M.Des':                ['Any Specialization','Communication Design','Fashion Design','Product Design'],
      'Ph.D':                 ['Any Specialization'],
      'M.Phil':               ['Any Specialization']
    };

    let degreeSelections = {};   // { 'B.Tech / B.E.': ['Any Specialization', 'Civil'], ... }
    let activeDegKey = null;

    // Toggle dropdown open/close
    document.getElementById('degreeContainer').addEventListener('click', function(e) {
      e.stopPropagation();
      const dd = document.getElementById('degreeDropdown');
      if (dd.classList.contains('show')) { dd.classList.remove('show'); return; }
      renderDegreeList('');
      dd.classList.add('show');
      document.getElementById('degreeSearchInput').focus();
    });

    document.getElementById('degreeSearchInput').addEventListener('input', function() {
      renderDegreeList(this.value.trim());
    });
    document.getElementById('degreeSearchInput').addEventListener('click', function(e) { e.stopPropagation(); });

    // Close on outside click
    document.addEventListener('click', function(e) {
      const wrapper = document.querySelector('.degree-picker-wrapper');
      const dd = document.getElementById('degreeDropdown');
      if (wrapper && !wrapper.contains(e.target)) dd.classList.remove('show');
    });

    function renderDegreeList(filter) {
      const ul = document.getElementById('degreeList');
      ul.innerHTML = '';
      const fl = filter.toLowerCase();
      const degrees = Object.keys(DEGREE_DATA).filter(d => d.toLowerCase().includes(fl));

      if (!degrees.length) {
        ul.innerHTML = `<li class="text-muted text-center py-3" style="font-size:0.85rem;">No degrees found</li>`;
        return;
      }

      degrees.forEach(deg => {
        const li = document.createElement('li');
        li.className = 'degree-item' + (deg === activeDegKey ? ' active-deg' : '');
        const isChecked = !!(degreeSelections[deg] && degreeSelections[deg].length);
        const regex = filter ? new RegExp(`(${filter.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi') : null;
        const hl = regex ? deg.replace(regex, '<strong>$1</strong>') : deg;
        li.innerHTML =
          `<input type="checkbox" ${isChecked ? 'checked' : ''}>`+
          `<span class="deg-name">${hl}</span>`+
          `<i class="bi bi-chevron-right deg-arrow"></i>`;

        // Checkbox toggle
        li.querySelector('input').addEventListener('change', function(e) {
          e.stopPropagation();
          if (this.checked) {
            degreeSelections[deg] = ['Any Specialization'];
          } else {
            delete degreeSelections[deg];
          }
          updateDegreeTags();
          renderDegreeList(document.getElementById('degreeSearchInput').value.trim());
          setActiveDeg(deg);
          document.getElementById('degreeDropdown').classList.remove('show');
        });

        // Row click = open specs
        li.addEventListener('click', function(e) {
          if (e.target.tagName === 'INPUT') return;
          setActiveDeg(deg);
        });

        ul.appendChild(li);
      });

      // Re-open spec panel if active degree still visible
      if (activeDegKey && degrees.includes(activeDegKey)) setActiveDeg(activeDegKey);
    }

    function setActiveDeg(deg) {
      activeDegKey = deg;
      document.querySelectorAll('.degree-item').forEach(li => {
        const name = li.querySelector('.deg-name');
        li.classList.toggle('active-deg', name && (name.textContent === deg || name.innerText === deg));
      });
      renderSpecPanel(deg);
    }

    function renderSpecPanel(deg) {
      const panel = document.getElementById('specPanel');
      panel.innerHTML = '';
      const specs = DEGREE_DATA[deg] || [];
      const selected = degreeSelections[deg] || [];

      const inner = document.createElement('div');
      inner.className = 'spec-panel-inner';

      specs.forEach(spec => {
        const div = document.createElement('div');
        const isChecked = selected.includes(spec);
        div.className = 'spec-item' + (isChecked ? ' checked-spec' : '');
        div.innerHTML = `<input type="checkbox" ${isChecked ? 'checked' : ''}><span>${spec}</span>`;

        const cb = div.querySelector('input');
        const toggle = function(e) {
          e.stopPropagation();
          if (!degreeSelections[deg]) degreeSelections[deg] = [];
          const arr = degreeSelections[deg];
          if (spec === 'Any Specialization') {
            degreeSelections[deg] = cb.checked ? ['Any Specialization'] : [];
          } else {
            // Deselect "Any Specialization" when specific chosen
            const ai = arr.indexOf('Any Specialization');
            if (ai !== -1) arr.splice(ai, 1);
            const si = arr.indexOf(spec);
            if (cb.checked && si === -1) arr.push(spec);
            else if (!cb.checked && si !== -1) arr.splice(si, 1);
          }
          if (!degreeSelections[deg].length) delete degreeSelections[deg];
          updateDegreeTags();
          renderDegreeList(document.getElementById('degreeSearchInput').value.trim());
          renderSpecPanel(deg);
        };
        cb.addEventListener('change', toggle);
        div.addEventListener('click', function(e) {
          if (e.target === cb) return;
          cb.checked = !cb.checked;
          toggle({ stopPropagation: () => {} });
        });

        inner.appendChild(div);
      });

      panel.appendChild(inner);
    }

    function updateDegreeTags() {
      const container = document.getElementById('selectedDegrees');
      const placeholder = document.getElementById('degreePlaceholder');
      container.innerHTML = '';
      const entries = Object.entries(degreeSelections);
      placeholder.style.display = entries.length ? 'none' : 'inline';

      entries.forEach(([deg, specs]) => {
        specs.forEach(spec => {
          const label = spec === 'Any Specialization' ? deg : `${deg} - ${spec}`;
          const badge = document.createElement('span');
          badge.className = 'perk-badge selected m-0';
          badge.innerHTML = `${label} <i class="bi bi-x text-primary" style="font-size:1.1rem;margin-left:4px;cursor:pointer;"></i>`;
          badge.querySelector('i').addEventListener('click', function(e) {
            e.stopPropagation();
            const arr = degreeSelections[deg];
            if (arr) {
              const i = arr.indexOf(spec);
              if (i !== -1) arr.splice(i, 1);
              if (!arr.length) delete degreeSelections[deg];
            }
            updateDegreeTags();
            renderDegreeList(document.getElementById('degreeSearchInput').value.trim());
            if (activeDegKey === deg) renderSpecPanel(deg);
          });
          container.appendChild(badge);
        });
      });
    }
    // =============================================
    // Screening Questions
    // =============================================
    let sqCounter = 0;
    const SQ_SUGGESTIONS = [
      "What's your current salary?",
      "What's your expected salary?",
      "What's your notice period?",
      "Are you comfortable with English?",
      "What kind of job are you comfortable with?",
      "Are you willing to attend in-person interview?"
    ];

    function openSQDrawer(prefill) {
      const cards = document.getElementById('sqQuestionCards');
      if (!cards.children.length) addNewSQCard(prefill);
      else if (prefill) addNewSQCard(prefill);
      renderSQDrawerSuggestions();
      document.getElementById('sqOverlay').classList.add('show');
      document.getElementById('sqDrawer').classList.add('show');
    }

    function closeSQDrawer() {
      document.getElementById('sqOverlay').classList.remove('show');
      document.getElementById('sqDrawer').classList.remove('show');
    }

    function addSuggestedQ(text) { openSQDrawer(text); }

    function addNewSQCard(prefill) {
      sqCounter++;
      const n = sqCounter;
      const card = document.createElement('div');
      card.className = 'sq-question-card';
      card.id = 'sqCard_' + n;
      card.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="sq-question-label">Question ${n}</span>
          <label class="sq-mandatory-wrap"><input type="checkbox" id="sqMand_${n}"> Mandatory</label>
        </div>
        <input type="text" class="sq-question-input" id="sqIn_${n}" placeholder="Enter your question here" value="${prefill ? prefill.replace(/"/g,'&quot;') : ''}">
        <div class="sq-err-msg" id="sqErr_${n}">Field can't be empty</div>
        <div class="sq-type-btns">
          <button class="sq-type-btn active" onclick="setSQType(${n},'single',this)">Single choice</button>
          <button class="sq-type-btn" onclick="setSQType(${n},'multiple',this)">Multiple choice</button>
          <button class="sq-type-btn" onclick="setSQType(${n},'short',this)">Short answer</button>
        </div>
        <div id="sqOpts_${n}">
          <div class="sq-option-row">
            <input type="radio" name="sqR_${n}" disabled>
            <input type="text" class="sq-option-input" placeholder="Option 1">
            <span class="sq-preferred-label">Preferred answer</span>
          </div>
          <div class="sq-option-row">
            <input type="radio" name="sqR_${n}" disabled>
            <input type="text" class="sq-option-input" placeholder="Option 2">
          </div>
          <button class="sq-add-option" onclick="sqAddOption(${n})"><i class="bi bi-plus"></i> Add another option</button>
        </div>
        <div class="sq-card-actions">
          <button class="sq-card-btn" onclick="sqDuplicate(${n})"><i class="bi bi-files"></i> Duplicate</button>
          <button class="sq-card-btn remove" onclick="sqRemove(${n})"><i class="bi bi-trash"></i> Remove</button>
        </div>`;

      const inp = card.querySelector('.sq-question-input');
      const err = card.querySelector('.sq-err-msg');
      inp.addEventListener('input', function() {
        if (this.value.trim()) { this.classList.remove('sq-error'); err.classList.remove('show'); }
      });
      document.getElementById('sqQuestionCards').appendChild(card);
      inp.focus();
    }

    function setSQType(n, type, btn) {
      btn.parentElement.querySelectorAll('.sq-type-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const opts = document.getElementById('sqOpts_' + n);
      opts.style.display = type === 'short' ? 'none' : 'block';
      opts.querySelectorAll('input[type="radio"],input[type="checkbox"]').forEach(i => {
        i.type = type === 'single' ? 'radio' : 'checkbox';
        if (type === 'single') i.name = 'sqR_' + n;
      });
    }

    function sqAddOption(n) {
      const opts = document.getElementById('sqOpts_' + n);
      const btn = opts.querySelector('.sq-add-option');
      const count = opts.querySelectorAll('.sq-option-row').length + 1;
      const row = document.createElement('div');
      row.className = 'sq-option-row';
      row.innerHTML = `<input type="radio" name="sqR_${n}" disabled><input type="text" class="sq-option-input" placeholder="Option ${count}">`;
      opts.insertBefore(row, btn);
    }

    function sqDuplicate(n) {
      const val = document.getElementById('sqIn_' + n).value;
      addNewSQCard(val || null);
    }

    function sqRemove(n) {
      const card = document.getElementById('sqCard_' + n);
      if (card) card.remove();
      document.querySelectorAll('.sq-question-label').forEach((lbl, i) => { lbl.textContent = 'Question ' + (i + 1); });
    }

    function renderSQDrawerSuggestions() {
      const c = document.getElementById('sqDrawerSuggestions');
      c.innerHTML = '';
      SQ_SUGGESTIONS.forEach(q => {
        const a = document.createElement('a');
        a.className = 'sq-suggestion-link';
        a.innerHTML = `<i class="bi bi-plus"></i> ${q}`;
        a.onclick = () => addNewSQCard(q);
        c.appendChild(a);
      });
    }

    function saveSQDrawer() {
      let valid = true;
      document.querySelectorAll('#sqQuestionCards .sq-question-input').forEach(inp => {
        if (!inp.value.trim()) {
          inp.classList.add('sq-error');
          inp.nextElementSibling.classList.add('show');
          valid = false;
        }
      });
      if (!valid) return;

      // Render added questions on main step3 page
      const container = document.getElementById('sqAddedQuestions');
      container.innerHTML = '';
      document.querySelectorAll('#sqQuestionCards .sq-question-input').forEach((inp, i) => {
        const text = inp.value.trim();
        if (!text) return;
        const item = document.createElement('div');
        item.className = 'sq-added-item';
        item.innerHTML = `<span><i class="bi bi-question-circle text-primary me-2"></i>${text}</span><i class="bi bi-pencil text-muted" style="cursor:pointer;" onclick="openSQDrawer(null)"></i>`;
        container.appendChild(item);
      });
      closeSQDrawer();
    }
    // =============================================
    // Job Description Editor
    // =============================================
    const JD_SAMPLES = [
      `<p><strong>Responsibilities</strong></p><ul><li>Achieve sales targets through effective lead generation and conversion strategies</li><li>Collaborate with cross-functional teams on product development and marketing initiatives</li><li>Manage client relationships and ensure high customer satisfaction</li></ul><p><strong>Requirements</strong></p><ul><li>Proven experience in sales or business development</li><li>Excellent communication and negotiation skills</li></ul>`,
      `<p><strong>Role Overview</strong></p><p>We are looking for a motivated professional to join our growing team and drive business outcomes.</p><p><strong>Key Responsibilities</strong></p><ul><li>Drive revenue growth through strategic prospecting</li><li>Build and maintain strong client relationships</li><li>Meet and exceed quarterly sales targets</li></ul>`,
      `<p><strong>About the Role</strong></p><ul><li>Lead and mentor a team of sales professionals</li><li>Develop and execute go-to-market strategies</li><li>Analyse market trends and identify growth opportunities</li><li>Collaborate with product and marketing teams</li></ul>`
    ];
    let jdSampleIdx = 0;

    function initJDEditor() {
      const ed = document.getElementById('jdEditor');
      if (ed && !ed.innerHTML.trim()) {
        ed.innerHTML = JD_SAMPLES[0];
        updateJDCount();
      }
    }

    function execJD(cmd) {
      document.getElementById('jdEditor').focus();
      document.execCommand(cmd, false, null);
    }

    function regenerateJD() {
      jdSampleIdx = (jdSampleIdx + 1) % JD_SAMPLES.length;
      const ed = document.getElementById('jdEditor');
      ed.innerHTML = JD_SAMPLES[jdSampleIdx];
      updateJDCount();
      ed.classList.add('jd-regen-flash');
      setTimeout(() => ed.classList.remove('jd-regen-flash'), 400);
    }

    function updateJDCount() {
      const text = (document.getElementById('jdEditor').innerText || '').trim();
      document.getElementById('jdCharCount').textContent = text.length;
    }

    document.getElementById('jdEditor').addEventListener('input', updateJDCount);
    document.getElementById('aboutCompany').addEventListener('input', function() {
      document.getElementById('aboutCharCount').textContent = this.value.length;
    });
    // =============================================
    // Communication Preferences
    // =============================================
    function setCPOption(allowCalls) {
      document.getElementById('cpYesBtn').classList.toggle('active', allowCalls);
      document.getElementById('cpYesBtn').classList.toggle('inactive', !allowCalls);
      document.getElementById('cpNoBtn').classList.toggle('active', !allowCalls);
      document.getElementById('cpNoBtn').classList.toggle('inactive', allowCalls);
      document.getElementById('cpCallSection').style.display = allowCalls ? 'block' : 'none';
    }

    function toggleCPDays(e) {
      e.stopPropagation();
      document.getElementById('cpDaysDropdown').classList.toggle('show');
    }

    // Update days button label dynamically
    ['dayMon','dayTue','dayWed','dayThu','dayFri','daySat','daySun'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.addEventListener('change', updateDaysLabel);
    });

    function updateDaysLabel() {
      const map = { dayMon:'Mon', dayTue:'Tue', dayWed:'Wed', dayThu:'Thu', dayFri:'Fri', daySat:'Sat', daySun:'Sun' };
      const selected = Object.entries(map).filter(([id]) => document.getElementById(id)?.checked).map(([,s]) => s);
      const btn = document.getElementById('cpDaysBtn');
      if (btn) btn.childNodes[0].textContent = selected.length ? selected.join(', ') + ' ' : 'No days ';
    }

    document.addEventListener('click', function(e) {
      const dd = document.getElementById('cpDaysDropdown');
      if (dd && !dd.contains(e.target) && !document.getElementById('cpDaysBtn')?.contains(e.target)) {
        dd.classList.remove('show');
      }
    });
    // =============================================
  </script>
</body>
</html>
