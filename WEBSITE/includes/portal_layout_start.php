<?php
/**
 * Shared Portal Shell Start (Patient & Doctor Dashboards)
 * Expects: $portalRole ('patient'|'doctor'), $activeMenu, $pageTitle
 */
$basePrefix = '../';
$portalRole = $portalRole ?? 'patient';
$activeMenu = $activeMenu ?? 'dashboard';
include __DIR__ . '/head.php';

$patientNav = [
    ['key' => 'dashboard',   'label' => 'Dashboard',         'icon' => 'bi-grid-1x2',         'href' => 'dashboard.php'],
    ['key' => 'diagnostic',  'label' => 'Diagnostic Quiz',   'icon' => 'bi-clipboard2-pulse', 'href' => 'diagnostic-quiz.php'],
    ['key' => 'gallery',     'label' => 'Clinical Gallery',  'icon' => 'bi-camera',           'href' => 'clinical-gallery.php'],
    ['key' => 'timeline',    'label' => 'Progress Timeline', 'icon' => 'bi-graph-up-arrow',   'href' => 'progress-timeline.php'],
    ['key' => 'doctors',     'label' => 'Doctor Directory',  'icon' => 'bi-person-badge',     'href' => 'doctors.php'],
    ['key' => 'appointments','label' => 'Appointments',      'icon' => 'bi-calendar2-check',  'href' => 'appointments.php'],
    ['key' => 'serum',       'label' => 'Serum Calendar',    'icon' => 'bi-calendar3',        'href' => 'serum-calendar.php'],
    ['key' => 'profile',     'label' => 'My Profile',        'icon' => 'bi-person-circle',    'href' => 'profile.php'],
];

$doctorNav = [
    ['key' => 'dashboard',    'label' => 'Command Center',    'icon' => 'bi-speedometer2',      'href' => 'dashboard.php'],
    ['key' => 'patients',     'label' => 'Patient List',      'icon' => 'bi-people',            'href' => 'patients.php'],
    ['key' => 'details',      'label' => 'Patient Details',   'icon' => 'bi-file-medical',      'href' => 'patient-details.php'],
    ['key' => 'diagnostics',  'label' => 'Diagnostic Results','icon' => 'bi-clipboard2-data',   'href' => 'diagnostic-results.php'],
    ['key' => 'timeline',     'label' => 'Clinical Timeline', 'icon' => 'bi-images',            'href' => 'clinical-timeline.php'],
    ['key' => 'appointments', 'label' => 'Appointments',      'icon' => 'bi-calendar-check',    'href' => 'appointments.php'],
    ['key' => 'availability', 'label' => 'Availability Slots','icon' => 'bi-clock-history',     'href' => 'availability.php'],
    ['key' => 'profile',      'label' => 'Doctor Profile',    'icon' => 'bi-person-vcard',      'href' => 'profile.php'],
];

$navItems = $portalRole === 'doctor' ? $doctorNav : $patientNav;
?>
<div class="rf-shell">
  <aside class="rf-sidebar" id="rfSidebar">
    <div class="d-flex align-items-center justify-content-between mb-4 px-2">
      <a class="rf-brand" href="../index.php">
        <span class="rf-brand-mark"><i class="bi bi-flower1"></i></span>
        <span>ROOTIFY</span>
      </a>
      <button class="btn btn-sm btn-light d-lg-none" onclick="document.getElementById('rfSidebar').classList.remove('open')">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <div class="rf-card-beige p-3 mb-3">
      <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.7rem;">
        <?= $portalRole === 'doctor' ? 'Clinician Portal' : 'Patient Portal' ?>
      </div>
      <div class="fw-bold text-truncate mt-1" id="rfSidebarUserName">Loading...</div>
      <div class="small text-muted text-truncate" id="rfSidebarUserEmail"></div>
    </div>

    <nav class="flex-grow-1">
      <?php foreach ($navItems as $item): ?>
        <a class="rf-sidebar-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>" href="<?= $item['href'] ?>">
          <i class="bi <?= $item['icon'] ?>"></i>
          <span><?= $item['label'] ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="pt-3 border-top mt-3 d-grid gap-2">
      <a href="../index.php" class="btn btn-sm btn-rf-outline"><i class="bi bi-house me-1"></i> Public Website</a>
      <button class="btn btn-sm btn-rf-beige" onclick="RootifyAPI.logout()"><i class="bi bi-box-arrow-right me-1"></i> Logout</button>
    </div>
  </aside>

  <div class="rf-main">
    <header class="rf-topbar d-flex align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-rf-beige btn-sm d-lg-none" onclick="document.getElementById('rfSidebar').classList.add('open')">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <h5 class="mb-0 fw-bold"><?= htmlspecialchars($pageHeading ?? 'Dashboard') ?></h5>
          <div class="small text-muted d-none d-sm-block">Your Hair Journey, Your Confidence.</div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="rf-pill d-none d-md-inline-flex"><i class="bi bi-shield-check"></i> Connected to Shared API</span>
        <button class="btn btn-sm btn-rf-beige position-relative" id="rfNotifBtn" data-bs-toggle="modal" data-bs-target="#rfNotifModal">
          <i class="bi bi-bell"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="rfNotifCount">0</span>
        </button>
      </div>
    </header>
    <main class="rf-content">
