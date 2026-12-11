<?php
$pageTitle = 'Patient Registration – ROOTIFY';
$activeNav = '';
$basePrefix = '../';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/public_navbar.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7">
        <div class="rf-card p-4 p-md-5 rf-animate">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
              <span class="rf-pill mb-2">Patient Account</span>
              <h2 class="fw-bold mb-0">Create Patient Profile</h2>
            </div>
            <a href="register.php" class="btn btn-sm btn-rf-beige">Switch Role</a>
          </div>

          <div id="patRegErr" class="alert alert-danger d-none small"></div>

          <form id="patientRegForm">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-bold">Full Name *</label>
                <input type="text" id="pName" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Email Address *</label>
                <input type="email" id="pEmail" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Phone Number *</label>
                <input type="text" id="pPhone" class="form-control" required placeholder="+91-9876543210">
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-bold">Age *</label>
                <input type="number" id="pAge" class="form-control" min="12" max="120" required>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-bold">Gender *</label>
                <select id="pGender" class="form-select" required>
                  <option value="">Select</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                  <option value="Prefer not to say">Prefer not to say</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Password (min 8 chars) *</label>
                <input type="password" id="pPassword" class="form-control" minlength="8" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Confirm Password *</label>
                <input type="password" id="pConfirm" class="form-control" minlength="8" required>
              </div>
              <div class="col-12 pt-2">
                <button type="submit" class="btn btn-rf-primary w-100 py-2" id="pSubmitBtn">Register Patient Account</button>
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
document.getElementById('patientRegForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const errEl = document.getElementById('patRegErr');
  const btn = document.getElementById('pSubmitBtn');
  errEl.classList.add('d-none');
  btn.disabled = true;

  try {
    const res = await RootifyAPI.request('auth/register.php', {
      method: 'POST',
      skipAuthRedirect: true,
      body: {
        role: 'patient',
        full_name: document.getElementById('pName').value.trim(),
        email: document.getElementById('pEmail').value.trim(),
        phone: document.getElementById('pPhone').value.trim(),
        age: Number(document.getElementById('pAge').value),
        gender: document.getElementById('pGender').value,
        password: document.getElementById('pPassword').value,
        confirm_password: document.getElementById('pConfirm').value,
      },
    });
    RootifyAPI.setAuth(res.data.token, res.data.user);
    window.location.href = '../patient/dashboard.php';
  } catch (err) {
    errEl.textContent = err.message;
    errEl.classList.remove('d-none');
    btn.disabled = false;
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
