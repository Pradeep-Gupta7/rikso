/* ============================================================
   Rikso — Auth Panels Logic
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {
  // Setup tabs for all auth pages
  setupTabs('employer');
  setupTabs('cand');
  setupTabs('rec');

  // Password toggle
  document.querySelectorAll('.auth-pw-toggle').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const input = e.currentTarget.previousElementSibling;
      const icon = e.currentTarget.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
      }
    });
  });

  // Password strength meter
  document.querySelectorAll('input[type="password"]').forEach(input => {
    input.addEventListener('input', (e) => {
      const pw = e.target.value;
      const strengthContainer = e.target.closest('.auth-field').querySelector('.auth-pw-strength');
      if (!strengthContainer) return;

      const bar = strengthContainer.querySelector('.auth-pw-bar-fill');
      const label = strengthContainer.querySelector('.auth-pw-label');
      
      if (pw.length === 0) {
        bar.style.width = '0%';
        label.textContent = 'Password strength';
        return;
      }

      let strength = 0;
      if (pw.length >= 8) strength += 25;
      if (pw.match(/[a-z]+/)) strength += 25;
      if (pw.match(/[A-Z]+/)) strength += 25;
      if (pw.match(/[0-9]+/)) strength += 25;

      bar.style.width = `${strength}%`;
      
      if (strength <= 25) {
        bar.style.background = '#dc3545';
        label.textContent = 'Weak';
      } else if (strength <= 50) {
        bar.style.background = '#ffc107';
        label.textContent = 'Fair';
      } else if (strength <= 75) {
        bar.style.background = '#17a2b8';
        label.textContent = 'Good';
      } else {
        bar.style.background = '#28a745';
        label.textContent = 'Strong';
      }
    });
  });

  // Candidate Resume Upload Simulator
  const candFile = document.getElementById('cand-resume-file');
  if (candFile) {
    candFile.addEventListener('change', function(e) {
      if (this.files && this.files[0]) {
        const file = this.files[0];
        document.getElementById('cand-file-name').textContent = file.name;
        document.querySelector('#cand-upload-zone .auth-upload-btn').style.display = 'none';
        document.querySelector('#cand-upload-zone p').style.display = 'none';
        document.querySelector('#cand-upload-zone .auth-upload-formats').style.display = 'none';
        document.getElementById('cand-file-preview').style.display = 'flex';
        
        // Simulate AI parsing delay
        setTimeout(() => {
          document.getElementById('cand-ai-box').style.display = 'block';
          const tags = ['JavaScript', 'React', 'PHP', 'Node.js', 'Bootstrap', 'Agile'];
          const tagsContainer = document.getElementById('cand-ai-tags');
          tagsContainer.innerHTML = '';
          tags.forEach(tag => {
            const span = document.createElement('span');
            span.className = 'auth-ai-tag';
            span.textContent = tag;
            tagsContainer.appendChild(span);
          });
        }, 800);
      }
    });

    document.getElementById('cand-file-remove').addEventListener('click', (e) => {
      e.stopPropagation();
      candFile.value = '';
      document.querySelector('#cand-upload-zone .auth-upload-btn').style.display = 'inline-block';
      document.querySelector('#cand-upload-zone p').style.display = 'block';
      document.querySelector('#cand-upload-zone .auth-upload-formats').style.display = 'block';
      document.getElementById('cand-file-preview').style.display = 'none';
      document.getElementById('cand-ai-box').style.display = 'none';
    });
    
    // Auto fill name/email on step 3 based on step 1
    const candNameInput = document.getElementById('cand-signup-name');
    const candEmailInput = document.getElementById('cand-signup-email');
    if(candNameInput) candNameInput.addEventListener('input', e => document.getElementById('cand-preview-name').textContent = e.target.value || 'Your Name');
    if(candEmailInput) candEmailInput.addEventListener('input', e => document.getElementById('cand-preview-email').textContent = e.target.value || 'email@example.com');
  }

  // Recruiter KYC Upload
  const recKycFile = document.getElementById('rec-kyc-file');
  if (recKycFile) {
    recKycFile.addEventListener('change', function(e) {
      if (this.files && this.files[0]) {
        document.getElementById('rec-kyc-file-name').textContent = this.files[0].name;
        document.querySelector('#rec-kyc-upload-zone .auth-upload-btn').style.display = 'none';
        document.getElementById('rec-kyc-preview').style.display = 'flex';
      }
    });

    document.getElementById('rec-kyc-remove').addEventListener('click', (e) => {
      e.stopPropagation();
      recKycFile.value = '';
      document.querySelector('#rec-kyc-upload-zone .auth-upload-btn').style.display = 'inline-block';
      document.getElementById('rec-kyc-preview').style.display = 'none';
    });

    // Show/hide GST based on recruiter type
    const recType = document.getElementById('rec-type');
    if (recType) {
      recType.addEventListener('change', function() {
        const agencySection = document.getElementById('rec-agency-section');
        if (this.value.includes('Agency') || this.value.includes('Firm')) {
          agencySection.style.display = 'block';
        } else {
          agencySection.style.display = 'none';
        }
      });
    }
  }

});

// Setup Login/Signup Tabs
function setupTabs(prefix) {
  const loginTab = document.getElementById(`${prefix}-login-tab`);
  const signupTab = document.getElementById(`${prefix}-signup-tab`);
  const loginForm = document.getElementById(`${prefix}-login-form`);
  const signupForm = document.getElementById(`${prefix}-signup-form`);

  if (!loginTab || !signupTab) return;

  loginTab.addEventListener('click', () => {
    loginTab.classList.add('active');
    signupTab.classList.remove('active');
    loginForm.style.display = 'block';
    signupForm.style.display = 'none';
  });

  signupTab.addEventListener('click', () => {
    signupTab.classList.add('active');
    loginTab.classList.remove('active');
    signupForm.style.display = 'block';
    loginForm.style.display = 'none';
  });
}

// Next Step Functions for Multi-step forms
window.empNextStep = function(step) {
  updateSteps('emp', step, 3);
};

window.candNextStep = function(step) {
  updateSteps('cand', step, 3);
};

window.recNextStep = function(step) {
  updateSteps('rec', step, 3);
};

function updateSteps(prefix, targetStep, totalSteps) {
  // Update indicator dots and lines
  for (let i = 1; i <= totalSteps; i++) {
    const stepEl = document.querySelector(`.auth-step[data-step="${i}"]`);
    if (!stepEl) continue;

    if (i < targetStep) {
      stepEl.classList.remove('active');
      stepEl.classList.add('completed');
    } else if (i === targetStep) {
      stepEl.classList.add('active');
      stepEl.classList.remove('completed');
    } else {
      stepEl.classList.remove('active');
      stepEl.classList.remove('completed');
    }

    // Lines
    if (i < totalSteps) {
      const lineEls = document.querySelectorAll('.auth-step-line');
      if (lineEls.length >= i) {
        if (i < targetStep) {
          lineEls[i-1].classList.add('filled');
        } else {
          lineEls[i-1].classList.remove('filled');
        }
      }
    }
  }

  // Update content sections
  for (let i = 1; i <= totalSteps; i++) {
    const contentEl = document.getElementById(`${prefix}-step-${i}`);
    if (!contentEl) continue;
    
    if (i === targetStep) {
      contentEl.classList.add('active');
    } else {
      contentEl.classList.remove('active');
    }
  }
}
