<?php
$pageTitle = 'ROOTIFY – Your Hair Journey, Your Confidence';
$activeNav = 'home';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 rf-animate">
        <span class="rf-pill mb-3"><i class="bi bi-stars"></i> Digital Hair Clinic Ecosystem</span>
        <h1 class="display-4 fw-bold mb-3" style="color: var(--rf-primary-dark);">
          Your Hair Journey, Your Confidence.
        </h1>
        <p class="lead text-muted mb-4">
          ROOTIFY connects science-backed 13-point hair wellness screening, four-angle clinical scalp photography,
          daily serum compliance tracking, and verified trichology consultations in one unified web &amp; Android platform.
        </p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="auth/register-patient.php" class="btn btn-rf-primary btn-lg px-4">
            <i class="bi bi-clipboard2-pulse me-2"></i>Start Hair Assessment
          </a>
          <a href="doctors.php" class="btn btn-rf-outline btn-lg px-4">
            <i class="bi bi-person-badge me-2"></i>Browse Verified Doctors
          </a>
        </div>
        <div class="rf-disclaimer small">
          <i class="bi bi-info-circle-fill me-1 text-success"></i>
          <strong>Preliminary Guidance Only:</strong> ROOTIFY's AI-inspired risk engine provides preliminary wellness scoring, not a medical diagnosis. Always consult a qualified dermatologist for clinical evaluation.
        </div>
      </div>
      <div class="col-lg-6">
        <div class="rf-card p-4 p-md-5 rf-animate">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
              <div class="small text-muted fw-semibold">ROOTIFY CLINICAL OVERVIEW</div>
              <h4 class="fw-bold mb-0">Unified Patient &amp; Doctor Care</h4>
            </div>
            <span class="rf-badge rf-badge-low">Live Sync</span>
          </div>
          <div class="row g-3">
            <div class="col-6">
              <div class="rf-card-soft p-3 h-100">
                <div class="rf-stat-icon mb-2 bg-white"><i class="bi bi-clipboard2-check"></i></div>
                <div class="fw-bold">13-Point Quiz</div>
                <div class="small text-muted">Transparent Low / Moderate / High risk scoring</div>
              </div>
            </div>
            <div class="col-6">
              <div class="rf-card-beige p-3 h-100">
                <div class="rf-stat-icon mb-2 bg-white"><i class="bi bi-camera"></i></div>
                <div class="fw-bold">4-Angle Gallery</div>
                <div class="small text-muted">Frontal, Left, Right &amp; Vertex timeline</div>
              </div>
            </div>
            <div class="col-6">
              <div class="rf-card-beige p-3 h-100">
                <div class="rf-stat-icon mb-2 bg-white"><i class="bi bi-calendar3"></i></div>
                <div class="fw-bold">Serum Calendar</div>
                <div class="small text-muted">Daily streaks &amp; monthly compliance %</div>
              </div>
            </div>
            <div class="col-6">
              <div class="rf-card-soft p-3 h-100">
                <div class="rf-stat-icon mb-2 bg-white"><i class="bi bi-calendar2-heart"></i></div>
                <div class="fw-bold">Marketplace</div>
                <div class="small text-muted">Double-booking protected doctor slots</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <span class="rf-pill mb-2">Core Ecosystem</span>
      <h2 class="fw-bold">Designed for Patients &amp; Verified Dermatologists</h2>
      <p class="text-muted mx-auto" style="max-width: 660px;">
        Every action taken on Android or Website syncs instantaneously with the shared PHP REST API and MySQL database.
      </p>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="rf-card rf-card-hover p-4 h-100">
          <div class="rf-stat-icon mb-3"><i class="bi bi-activity"></i></div>
          <h5 class="fw-bold">AI Hair Diagnostic Engine</h5>
          <p class="text-muted small mb-0">Evaluates family history, duration, shedding severity, sleep, stress, nutrition, scalp health, and lifestyle across 13 structured questions with full score transparency.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="rf-card rf-card-hover p-4 h-100">
          <div class="rf-stat-icon mb-3"><i class="bi bi-images"></i></div>
          <h5 class="fw-bold">Four-Angle Clinical Gallery</h5>
          <p class="text-muted small mb-0">Standardized Frontal, Left Lateral, Right Lateral, and Vertex image tracking organized chronologically so you and your doctor can compare real progress.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="rf-card rf-card-hover p-4 h-100">
          <div class="rf-stat-icon mb-3"><i class="bi bi-shield-lock"></i></div>
          <h5 class="fw-bold">Verified Doctor Access</h5>
          <p class="text-muted small mb-0">Doctors undergo credential verification before accessing authorized patient diagnostic scores, timelines, and consultation records.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5 bg-white border-top border-bottom">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
      <div>
        <span class="rf-pill mb-2">Clinical Specialists</span>
        <h2 class="fw-bold mb-0">Verified Trichology &amp; Dermatology Doctors</h2>
      </div>
      <a href="doctors.php" class="btn btn-rf-outline">View Full Directory</a>
    </div>
    <div class="row g-4" id="homeDoctorsGrid">
      <div class="col-12 text-muted small">Loading verified doctors from ROOTIFY backend...</div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  const grid = document.getElementById('homeDoctorsGrid');
  try {
    const res = await RootifyAPI.request('appointments/get_doctors.php', { skipAuthRedirect: true });
    const docs = (res.data.doctors || []).slice(0, 3);
    if (!docs.length) {
      grid.innerHTML = '<div class="col-12 text-muted">No verified doctors available right now.</div>';
      return;
    }
    grid.innerHTML = docs.map(d => `
      <div class="col-md-4">
        <div class="rf-card rf-card-hover p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div class="rf-stat-icon"><i class="bi bi-person-badge"></i></div>
            <span class="rf-badge rf-badge-approved"><i class="bi bi-patch-check-fill"></i> Verified</span>
          </div>
          <h5 class="fw-bold mb-1">${RootifyAPI.escapeHtml(d.full_name)}</h5>
          <div class="small text-success fw-semibold mb-2">${RootifyAPI.escapeHtml(d.specialization)}</div>
          <div class="small text-muted mb-2">${RootifyAPI.escapeHtml(d.qualification)} &bull; ${d.years_of_experience} yrs exp</div>
          <div class="small text-muted mb-3"><i class="bi bi-hospital me-1"></i>${RootifyAPI.escapeHtml(d.clinic_name)}</div>
          <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top">
            <span class="small fw-bold">${d.available_slots_count} Open Slots</span>
            <a href="doctors.php" class="btn btn-sm btn-rf-primary">Book Slot</a>
          </div>
        </div>
      </div>
    `).join('');
  } catch (err) {
    grid.innerHTML = `<div class="col-12"><div class="alert alert-warning mb-0">Start XAMPP Apache &amp; MySQL and import <code>BACKEND/database.sql</code> to load live doctors (${RootifyAPI.escapeHtml(err.message)}).</div></div>`;
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
