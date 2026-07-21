/* ============================================================
   Rikso — Custom JavaScript
   Scroll Animations & Form Handling
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // ---- Scroll-triggered Fade-Up Animations ----
  const animatedEls = document.querySelectorAll('.rk-fade-up');

  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('rk-visible');
          observer.unobserve(entry.target);
        }
      });
    }, {
      threshold: 0.1,
      rootMargin: '0px 0px -40px 0px'
    });

    animatedEls.forEach(el => observer.observe(el));
  } else {
    // Fallback: show everything immediately
    animatedEls.forEach(el => el.classList.add('rk-visible'));
  }

  // ---- Contact Form Handling ----
  const contactForm = document.getElementById('riksoContactForm');
  const formContainer = document.getElementById('formContainer');
  const successBox = document.getElementById('successBox');

  if (contactForm) {
    contactForm.addEventListener('submit', (e) => {
      // If the form has a PHP action, let it submit naturally
      // For client-side demo, prevent default and show success
      if (contactForm.dataset.phpAction !== 'true') {
        e.preventDefault();
        if (formContainer) formContainer.style.display = 'none';
        if (successBox) successBox.style.display = 'block';
      }
    });
  }

  // ---- Navbar Active Link Highlight ----
  const currentPage = window.location.pathname.split('/').pop() || 'index.php';
  const navLinks = document.querySelectorAll('.rikso-navbar .nav-link');

  navLinks.forEach(link => {
    const href = link.getAttribute('href');
    if (href === currentPage || (currentPage === '' && href === 'index.php')) {
      link.classList.add('active');
    }
  });

  // ---- Close mobile navbar on link click ----
  const navCollapse = document.getElementById('riksoNavCollapse');
  if (navCollapse) {
    const mobileLinks = navCollapse.querySelectorAll('.nav-link');
    mobileLinks.forEach(link => {
      link.addEventListener('click', () => {
        const bsCollapse = bootstrap.Collapse.getInstance(navCollapse);
        if (bsCollapse) bsCollapse.hide();
      });
    });
  }
});
