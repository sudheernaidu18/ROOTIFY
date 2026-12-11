<?php
$activeNav = $activeNav ?? 'home';
$basePrefix = $basePrefix ?? '';
?>
<nav class="navbar navbar-expand-lg rf-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand rf-brand" href="<?= $basePrefix ?>index.php">
      <span class="rf-brand-mark"><i class="bi bi-flower1"></i></span>
      <span>ROOTIFY</span>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#rfPublicNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="rfPublicNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= $basePrefix ?>index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>" href="<?= $basePrefix ?>about.php">About Rootify</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'how' ? 'active' : '' ?>" href="<?= $basePrefix ?>how-it-works.php">How It Works</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'features' ? 'active' : '' ?>" href="<?= $basePrefix ?>features.php">Features</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'doctors' ? 'active' : '' ?>" href="<?= $basePrefix ?>doctors.php">Doctor Directory</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeNav === 'contact' ? 'active' : '' ?>" href="<?= $basePrefix ?>contact.php">Contact</a></li>
      </ul>
      <div class="d-flex gap-2 align-items-center" id="rfPublicAuthBtns">
        <a href="<?= $basePrefix ?>auth/login.php" class="btn btn-rf-outline btn-sm px-3">Login</a>
        <a href="<?= $basePrefix ?>auth/register.php" class="btn btn-rf-primary btn-sm px-3">Get Started</a>
      </div>
    </div>
  </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof RootifyAPI !== 'undefined' && RootifyAPI.getToken()) {
    const user = RootifyAPI.getUser();
    const wrap = document.getElementById('rfPublicAuthBtns');
    if (wrap && user) {
      const dash = user.role === 'doctor' ? '<?= $basePrefix ?>doctor/dashboard.php' : '<?= $basePrefix ?>patient/dashboard.php';
      wrap.innerHTML = `
        <a href="${dash}" class="btn btn-rf-primary btn-sm px-3"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
        <button onclick="RootifyAPI.logout()" class="btn btn-rf-beige btn-sm px-3">Logout</button>
      `;
    }
  }
});
</script>
