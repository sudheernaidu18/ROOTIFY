<?php
$portalRole = 'patient';
$activeMenu = 'doctors';
$pageTitle = 'Doctor Directory – ROOTIFY';
$pageHeading = 'Verified Doctor Directory';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-3 p-md-4 mb-4">
  <div class="row g-3 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-bold">Search Doctor or Clinic</label>
      <input type="text" id="patDocSearch" class="form-control" placeholder="Name, specialization, clinic...">
    </div>
    <div class="col-md-5">
      <label class="form-label small fw-bold">Specialization</label>
      <input type="text" id="patDocSpec" class="form-control" placeholder="Trichology, Alopecia...">
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-rf-primary" onclick="loadPatDoctors()">Filter</button>
    </div>
  </div>
</div>

<div class="row g-4" id="patDoctorsGrid">
  <div class="col-12 text-muted small">Loading verified specialists...</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadPatDoctors);

async function loadPatDoctors() {
  const search = encodeURIComponent(document.getElementById('patDocSearch').value.trim());
  const spec = encodeURIComponent(document.getElementById('patDocSpec').value.trim());
  try {
    const res = await RootifyAPI.request(`appointments/get_doctors.php?search=${search}&specialization=${spec}`);
    const docs = res.data.doctors || [];
    const grid = document.getElementById('patDoctorsGrid');
    grid.innerHTML = docs.length ? docs.map(d => `
      <div class="col-md-6 col-xl-4">
        <div class="rf-card rf-card-hover p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div class="rf-stat-icon"><i class="bi bi-person-badge"></i></div>
            <span class="rf-badge rf-badge-approved"><i class="bi bi-patch-check-fill"></i> Verified</span>
          </div>
          <h5 class="fw-bold mb-1">${RootifyAPI.escapeHtml(d.full_name)}</h5>
          <div class="small text-success fw-semibold mb-1">${RootifyAPI.escapeHtml(d.specialization)}</div>
          <div class="small text-muted mb-2">${RootifyAPI.escapeHtml(d.qualification)} &bull; ${d.years_of_experience} yrs</div>
          <div class="small text-muted mb-2"><i class="bi bi-hospital me-1"></i>${RootifyAPI.escapeHtml(d.clinic_name)}</div>
          <p class="small text-muted flex-grow-1">${RootifyAPI.escapeHtml(d.bio || '')}</p>
          <div class="pt-3 border-top d-flex justify-content-between align-items-center">
            <span class="small fw-bold">₹${d.consultation_fee} &bull; ${d.available_slots_count} slots</span>
            <a href="appointments.php?doctor_id=${d.id}" class="btn btn-sm btn-rf-primary">Book Appointment</a>
          </div>
        </div>
      </div>
    `).join('') : '<div class="col-12 text-muted">No verified doctors found.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
