<?php
$pageTitle = 'Login – ROOTIFY';
$activeNav = '';
$basePrefix = '../';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/public_navbar.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="rf-card p-4 p-md-5 rf-animate">
          <div class="text-center mb-4">
            <span class="rf-pill mb-2">Welcome Back</span>
            <h2 class="fw-bold mb-1">Sign In to ROOTIFY</h2>
            <p class="small text-muted mb-0">Use the same account across Android &amp; Web</p>
          </div>

          <div id="loginError" class="alert alert-danger d-none small"></div>

          <form id="loginForm">
            <div class="mb-3">
              <label class="form-label small fw-bold">Account Role (Optional)</label>
              <select class="form-select" id="loginRole">
                <option value="">Auto-detect Role</option>
                <option value="patient">Patient</option>
                <option value="doctor">Doctor</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold">Email Address</label>
              <input type="email" id="loginEmail" class="form-control" required placeholder="patient@rootify.com">
            </div>
            <div class="mb-4">
              <label class="form-label small fw-bold">Password</label>
              <input type="password" id="loginPassword" class="form-control" required placeholder="Enter password">
            </div>
            <button type="submit" class="btn btn-rf-primary w-100 py-2" id="loginBtn">Sign In</button>
          </form>

          <div class="rf-card-beige p-3 mt-4 small">
            <div class="fw-bold mb-1">Sample Seeded Demo Accounts (Password: <code>password</code>)</div>
            <div class="d-flex flex-wrap gap-2 mt-2">
              <button type="button" class="btn btn-sm btn-outline-success" onclick="fillDemo('patient@rootify.com', 'patient')">Fill Patient Demo</button>
              <button type="button" class="btn btn-sm btn-outline-dark" onclick="fillDemo('doctor@rootify.com', 'doctor')">Fill Verified Doctor Demo</button>
            </div>
          </div>

          <div class="text-center small mt-4">
            New to ROOTIFY? <a href="register.php" class="fw-bold text-success">Create an Account</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
function fillDemo(email, role) {
  document.getElementById('loginEmail').value = email;
  document.getElementById('loginPassword').value = 'password';
  document.getElementById('loginRole').value = role;
}

document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const errBox = document.getElementById('loginError');
  const btn = document.getElementById('loginBtn');
  errBox.classList.add('d-none');
  btn.disabled = true;
  btn.textContent = 'Signing in...';

  try {
    const res = await RootifyAPI.request('auth/login.php', {
      method: 'POST',
      skipAuthRedirect: true,
      body: {
        email: document.getElementById('loginEmail').value.trim(),
        password: document.getElementById('loginPassword').value,
        role: document.getElementById('loginRole').value,
      },
    });
    RootifyAPI.setAuth(res.data.token, res.data.user);
    window.location.href = res.data.user.role === 'doctor'
      ? '../doctor/dashboard.php'
      : '../patient/dashboard.php';
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('d-none');
    btn.disabled = false;
    btn.textContent = 'Sign In';
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
