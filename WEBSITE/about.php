<?php
$pageTitle = 'About Rootify – Hair Wellness Ecosystem';
$activeNav = 'about';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero py-5">
  <div class="container">
    <span class="rf-pill mb-3">Our Clinical Philosophy</span>
    <h1 class="display-5 fw-bold mb-3">Built for Honest, Structured Hair Wellness</h1>
    <p class="lead text-muted mb-0" style="max-width: 720px;">
      ROOTIFY bridges everyday habit consistency with evidence-informed dermatological consultations, eliminating guesswork and fragmented records.
    </p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-6">
        <div class="rf-card p-4 h-100">
          <h4 class="fw-bold mb-3">Why ROOTIFY Exists</h4>
          <p class="text-muted">Hair wellness journeys span months, not days. Patients often struggle to evaluate whether shedding is improving, forget daily serum schedules, or arrive at clinic visits without baseline photographs.</p>
          <p class="text-muted mb-0">ROOTIFY provides standardized four-angle photography, transparent 13-question wellness scoring, and a unified treatment calendar shared safely with verified doctors.</p>
        </div>
      </div>
      <div class="col-md-6">
        <div class="rf-card-beige p-4 h-100">
          <h4 class="fw-bold mb-3">Clinical Boundaries &amp; Ethics</h4>
          <ul class="text-muted d-grid gap-2 mb-0">
            <li><strong>No Automated Prescriptions:</strong> ROOTIFY never prescribes medications or dosages automatically. All treatments in the Serum Calendar are entered by patients based on their doctor's guidance.</li>
            <li><strong>Preliminary Assessment Disclaimer:</strong> The 13-question diagnostic quiz offers transparent risk awareness, not a clinical diagnosis.</li>
            <li><strong>Verified Clinician Gate:</strong> Doctors must be approved before accessing authorized patient records.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
