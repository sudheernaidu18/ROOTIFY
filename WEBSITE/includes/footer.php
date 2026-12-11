<?php
$basePrefix = $basePrefix ?? '';
?>
<footer class="rf-footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="rf-brand-mark"><i class="bi bi-flower1"></i></span>
          <span class="fw-bold fs-4 text-white">ROOTIFY</span>
        </div>
        <p class="small mb-2">Your Hair Journey, Your Confidence.</p>
        <p class="small opacity-75">A clinical-grade hair wellness ecosystem connecting patients and verified trichology specialists across web and Android.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="text-white fw-bold mb-3">Platform</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= $basePrefix ?>about.php">About Rootify</a></li>
          <li><a href="<?= $basePrefix ?>how-it-works.php">How It Works</a></li>
          <li><a href="<?= $basePrefix ?>features.php">Wellness Features</a></li>
          <li><a href="<?= $basePrefix ?>doctors.php">Doctor Directory</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6 class="text-white fw-bold mb-3">Portals</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= $basePrefix ?>auth/login.php">Patient & Doctor Login</a></li>
          <li><a href="<?= $basePrefix ?>auth/register-patient.php">Patient Registration</a></li>
          <li><a href="<?= $basePrefix ?>auth/register-doctor.php">Doctor Registration</a></li>
          <li><a href="<?= $basePrefix ?>contact.php">Contact Support</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6 class="text-white fw-bold mb-3">Clinical Notice</h6>
        <p class="small opacity-75 mb-0">ROOTIFY provides preliminary risk scoring and wellness tracking, not a medical diagnosis. Always consult a qualified dermatologist for clinical evaluation.</p>
      </div>
    </div>
    <hr class="border-light opacity-25 my-4">
    <div class="d-flex flex-column flex-md-row justify-content-between small opacity-75">
      <span>&copy; <?= date('Y') ?> ROOTIFY – Hair Wellness Ecosystem.</span>
      <span>Unified PHP REST API + MySQL + Bootstrap 5 + Android</span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $basePrefix ?>js/rootify-api.js"></script>
</body>
</html>
