<?php
$pageTitle = 'Contact ROOTIFY';
$activeNav = 'contact';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero py-5">
  <div class="container">
    <span class="rf-pill mb-3">Support &amp; Clinic Onboarding</span>
    <h1 class="display-5 fw-bold mb-2">Contact ROOTIFY</h1>
    <p class="text-muted mb-0">Questions about patient care tracking, doctor verification, or technical setup? Reach our support desk.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="rf-card p-4 p-md-5">
          <h4 class="fw-bold mb-3">Send Us a Message</h4>
          <form id="contactForm">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-bold">Full Name</label>
                <input type="text" class="form-control" required placeholder="Your full name">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Email Address</label>
                <input type="email" class="form-control" required placeholder="you@example.com">
              </div>
              <div class="col-12">
                <label class="form-label small fw-bold">Inquiry Type</label>
                <select class="form-select">
                  <option>Patient Wellness Support</option>
                  <option>Doctor Verification Status</option>
                  <option>Clinic Partnership</option>
                  <option>Technical Feedback</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-bold">Message</label>
                <textarea class="form-control" rows="4" required placeholder="How can our team assist you?"></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-rf-primary px-4">Submit Inquiry</button>
              </div>
            </div>
          </form>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="rf-card-beige p-4 h-100">
          <h4 class="fw-bold mb-3">Clinic Support Desk</h4>
          <p class="small text-muted mb-3">Our clinical onboarding and technical team assists patients and dermatologists across India and global partners.</p>
          <div class="d-grid gap-3 small">
            <div><i class="bi bi-envelope-fill text-success me-2"></i> support@rootify.com</div>
            <div><i class="bi bi-telephone-fill text-success me-2"></i> +91 80 4123 9000</div>
            <div><i class="bi bi-geo-alt-fill text-success me-2"></i> 42 Indiranagar 100ft Road, Bengaluru</div>
          </div>
          <hr class="my-4">
          <div class="rf-disclaimer small mb-0">
            <strong>Emergency Note:</strong> For acute allergic reactions or sudden severe scalp pain, please visit an urgent dermatology clinic in person.
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.getElementById('contactForm').addEventListener('submit', (e) => {
  e.preventDefault();
  RootifyAPI.showToast('Thank you! Your inquiry has been noted by ROOTIFY support.');
  e.target.reset();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
