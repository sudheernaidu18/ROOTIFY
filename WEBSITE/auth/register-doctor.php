<?php
$pageTitle = 'Doctor Registration – ROOTIFY';
$activeNav = '';
$basePrefix = '../';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/public_navbar.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="rf-card p-4 p-md-5 rf-animate">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <span class="rf-pill mb-2">Clinician Onboarding</span>
              <h2 class="fw-bold mb-0">Register as a Doctor</h2>
            </div>
            <a href="register.php" class="btn btn-sm btn-rf-beige">Switch Role</a>
          </div>

          <div class="rf-disclaimer small mb-4">
            <i class="bi bi-shield-lock-fill me-1 text-success"></i>
            New doctor accounts enter <strong>Pending Verification</strong> status. You can log in immediately to review your profile, while patient medical record access unlocks once approved.
          </div>

          <div id="docRegErr" class="alert alert-danger d-none small"></div>

          <form id="doctorRegForm">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-bold">Full Name *</label>
                <input type="text" id="dName" class="form-control" required placeholder="Dr. Full Name">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Email Address *</label>
                <input type="email" id="dEmail" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Phone Number *</label>
                <input type="text" id="dPhone" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Medical Qualification *</label>
                <input type="text" id="dQual" class="form-control" required placeholder="e.g. MD Dermatology, DDVL">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Specialization *</label>
                <input type="text" id="dSpec" class="form-control" required placeholder="e.g. Clinical Trichology">
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-bold">Years of Experience *</label>
                <input type="number" id="dExp" class="form-control" min="0" max="70" required>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-bold">Medical License #</label>
                <input type="text" id="dLicense" class="form-control" placeholder="Optional">
              </div>
              <div class="col-md-12">
                <label class="form-label small fw-bold">Clinic Name *</label>
                <input type="text" id="dClinic" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Password (min 8 chars) *</label>
                <input type="password" id="dPassword" class="form-control" minlength="8" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Confirm Password *</label>
                <input type="password" id="dConfirm" class="form-control" minlength="8" required>
              </div>
              <div class="col-12 pt-2">
                <button type="submit" class="btn btn-rf-primary w-100 py-2" id="dSubmitBtn">Submit Doctor Registration</button>
              </div>
            </div>
          </form>

          <div class="text-center small mt-4">
            Already registered? <a href="login.php" class="fw-bold text-success">Sign In</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.getElementById('doctorRegForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const errEl = document.getElementById('docRegErr');
  const btn = document.getElementById('dSubmitBtn');
  errEl.classList.add('d-none');
  btn.disabled = true;

  try {
    const res = await RootifyAPI.request('auth/register.php', {
      method: 'POST',
      skipAuthRedirect: true,
      body: {
        role: 'doctor',
        full_name: document.getElementById('dName').value.trim(),
        email: document.getElementById('dEmail').value.trim(),
        phone: document.getElementById('dPhone').value.trim(),
        qualification: document.getElementById('dQual').value.trim(),
        specialization: document.getElementById('dSpec').value.trim(),
        years_of_experience: Number(document.getElementById('dExp').value),
        license_number: document.getElementById('dLicense').value.trim(),
        clinic_name: document.getElementById('dClinic').value.trim(),
        password: document.getElementById('dPassword').value,
        confirm_password: document.getElementById('dConfirm').value,
      },
    });
    RootifyAPI.setAuth(res.data.token, res.data.user);
    window.location.href = '../doctor/dashboard.php';
  } catch (err) {
    errEl.textContent = err.message;
    errEl.classList.remove('d-none');
    btn.disabled = false;
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
