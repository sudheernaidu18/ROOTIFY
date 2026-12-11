<?php
$pageTitle = 'Hair Wellness Features – ROOTIFY';
$activeNav = 'features';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero py-5">
  <div class="container">
    <span class="rf-pill mb-3">Platform Capabilities</span>
    <h1 class="display-5 fw-bold mb-3">Hair Wellness Features</h1>
    <p class="lead text-muted mb-0" style="max-width: 720px;">
      Explore every module built into the ROOTIFY Android application and responsive website.
    </p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="rf-card p-4 h-100">
          <span class="rf-badge rf-badge-approved mb-3">For Patients</span>
          <ul class="list-unstyled d-grid gap-3 mb-0">
            <li><strong>Personalized Patient Dashboard:</strong> Risk tier, latest progress photo, compliance %, upcoming appointments, and daily reminders.</li>
            <li><strong>AI Hair Diagnostic Engine:</strong> 13-question rule-based assessment with score breakdown, history, and retake capability.</li>
            <li><strong>Four-Angle Clinical Gallery:</strong> Frontal, Left Lateral, Right Lateral, and Vertex date-wise uploads &amp; comparisons.</li>
            <li><strong>Appointment Marketplace:</strong> Browse verified doctors, check live slots, book safely, and track Pending/Approved/Completed status.</li>
            <li><strong>Serum Calendar:</strong> Gamified daily treatment tracking with streak counter and exact monthly compliance formula.</li>
          </ul>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="rf-card-beige p-4 h-100">
          <span class="rf-badge rf-badge-completed mb-3">For Verified Doctors</span>
          <ul class="list-unstyled d-grid gap-3 mb-0">
            <li><strong>Doctor Command Center:</strong> Live metrics, pending requests, today's consultations, and interactive distribution charts.</li>
            <li><strong>Authorized Patient Management:</strong> Search assigned patients by name or ID and inspect full clinical profiles.</li>
            <li><strong>Clinical Timeline:</strong> Unified view of diagnostic scores, four-angle before/after images, compliance, and consultation notes.</li>
            <li><strong>Availability &amp; Slot Control:</strong> Publish, edit, and delete unbooked slots—immediately visible on Android &amp; web.</li>
            <li><strong>Appointment Workflow:</strong> Approve, reject, or complete appointments with clinical summary and care plan notes.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
