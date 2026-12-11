<?php
$pageTitle = 'Choose Account Role – ROOTIFY';
$activeNav = '';
$basePrefix = '../';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/public_navbar.php';
?>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <span class="rf-pill mb-2">Role Selection</span>
      <h1 class="display-5 fw-bold">Join ROOTIFY</h1>
      <p class="text-muted">Select your role to begin registration. One account works across Web and Android.</p>
    </div>

    <div class="row justify-content-center g-4">
      <div class="col-md-5">
        <div class="rf-card rf-card-hover p-4 p-md-5 h-100 d-flex flex-column">
          <div class="rf-stat-icon mb-3"><i class="bi bi-person-heart"></i></div>
          <h3 class="fw-bold">I am a Patient</h3>
          <p class="text-muted small flex-grow-1">
            Take the 13-question hair diagnostic assessment, upload 4-angle clinical scalp photos, track daily serums in the Serum Calendar, and book verified dermatologists.
          </p>
          <a href="register-patient.php" class="btn btn-rf-primary w-100 mt-3">Register as Patient</a>
        </div>
      </div>

      <div class="col-md-5">
        <div class="rf-card-beige rf-card-hover p-4 p-md-5 h-100 d-flex flex-column">
          <div class="rf-stat-icon mb-3 bg-white"><i class="bi bi-hospital"></i></div>
          <h3 class="fw-bold">I am a Doctor</h3>
          <p class="text-muted small flex-grow-1">
            Publish consultation slots, verify your medical credentials, review authorized patients' 4-angle timelines and diagnostic answers, and manage appointments.
          </p>
          <a href="register-doctor.php" class="btn btn-rf-outline w-100 mt-3">Register as Doctor</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
