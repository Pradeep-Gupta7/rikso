<?php
// Include shared database connection
require_once 'includes/db.php';

$pageTitle  = 'Contact';
$activePage = 'contact';

// Handle form submission
$submitted = false;
$errorMsg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name    = htmlspecialchars(trim($_POST['name'] ?? ''));
  $email   = htmlspecialchars(trim($_POST['email'] ?? ''));
  $message = htmlspecialchars(trim($_POST['message'] ?? ''));

  if ($pdo) {
    try {
      $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
      $stmt->execute([$name, $email, $message]);
      $submitted = true;
    } catch (\PDOException $e) {
      $errorMsg = "Database error: Could not save message. " . $e->getMessage();
    }
  } else {
    // Graceful fallback if database connection is not configured/active
    $submitted = true;
  }
}

include 'includes/header.php';
?>

<section class="section-padding">
  <div class="container-rikso" style="max-width:56rem;">
    <div class="text-center mb-5 rk-fade-up">
      <h1 class="font-heading fw-bold mb-3" style="font-size:clamp(2rem,5vw,3rem);">
        Let's Transform Your <span class="gradient-text">Hiring</span>
      </h1>
    </div>

    <div class="row g-5">
      <!-- Contact Info -->
      <div class="col-md-5 rk-fade-up">
        <div class="d-flex align-items-center gap-3 mb-4">
          <div class="rk-icon-box-sm">
            <i class="bi bi-envelope-fill"></i>
          </div>
          <div>
            <p class="text-muted-fg mb-0" style="font-size:0.875rem;">Email</p>
            <p class="fw-medium mb-0">support@rikso.com</p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-3">
          <div class="rk-icon-box-sm">
            <i class="bi bi-telephone-fill"></i>
          </div>
          <div>
            <p class="text-muted-fg mb-0" style="font-size:0.875rem;">Phone</p>
            <p class="fw-medium mb-0">+91 XXXXX XXXXX</p>
          </div>
        </div>
      </div>

      <!-- Form -->
      <div class="col-md-7 rk-fade-up rk-delay-1">
        <?php if ($errorMsg): ?>
          <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <div><?php echo htmlspecialchars($errorMsg); ?></div>
          </div>
        <?php endif; ?>

        <?php if ($submitted && !$errorMsg): ?>
          <div class="rk-success-box" id="successBox">
            <i class="bi bi-check-circle-fill text-accent mb-3" style="font-size:2rem;"></i>
            <p class="font-heading fw-semibold mb-0" style="font-size:1.125rem;">Thank you! We'll be in touch soon.</p>
          </div>
        <?php else: ?>
          <form method="POST" action="contact.php" id="riksoContactForm" data-php-action="true">
            <div class="mb-3">
              <input type="text" name="name" class="rk-form-control" placeholder="Your Name" required>
            </div>
            <div class="mb-3">
              <input type="email" name="email" class="rk-form-control" placeholder="Email Address" required>
            </div>
            <div class="mb-3">
              <textarea name="message" class="rk-form-control" rows="4" placeholder="Tell us about your hiring needs..." style="resize:none;"></textarea>
            </div>
            <button type="submit" class="btn btn-cta w-100">
              Contact Us <i class="bi bi-send-fill ms-1"></i>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
