<?php
$pageTitle = 'How It Works – ROOTIFY';
$activeNav = 'how';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero py-5">
  <div class="container">
    <span class="rf-pill mb-3">Step-by-Step Care Journey</span>
    <h1 class="display-5 fw-bold mb-3">How ROOTIFY Works</h1>
    <p class="lead text-muted mb-0" style="max-width: 700px;">
      Seamless synchronization between your Android mobile app and web dashboard using one secure account.
    </p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <?php
      $steps = [
        ['01', 'Create Your Role Account', 'Register as a Patient or Doctor. Doctors enter medical credentials and undergo verification before accessing patient files.', 'bi-person-plus'],
        ['02', 'Complete the 13-Question Quiz', 'Answer 13 structured lifestyle, scalp, and history questions to receive an instant transparent score and risk tier.', 'bi-clipboard2-pulse'],
        ['03', 'Capture 4-Angle Scalp Photos', 'Upload Frontal, Left Lateral, Right Lateral, and Vertex photos from mobile camera or web to track longitudinal density.', 'bi-camera'],
        ['04', 'Track Serums & Consult Doctors', 'Log daily doctor-advised treatments in the Serum Calendar and book verified dermatologists with zero double-booking.', 'bi-calendar2-check'],
      ];
      foreach ($steps as [$num, $title, $desc, $icon]): ?>
        <div class="col-md-6 col-lg-3">
          <div class="rf-card rf-card-hover p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="fw-bold fs-4" style="color: var(--rf-primary);"><?= $num ?></span>
              <div class="rf-stat-icon"><i class="bi <?= $icon ?>"></i></div>
            </div>
            <h5 class="fw-bold"><?= $title ?></h5>
            <p class="small text-muted mb-0"><?= $desc ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
