<?php
$pageTitle = 'Doctor Directory – ROOTIFY';
$activeNav = 'doctors';
$basePrefix = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/public_navbar.php';
?>

<section class="rf-hero py-5">
  <div class="container">
    <span class="rf-pill mb-3">Verified Specialists</span>
    <h1 class="display-5 fw-bold mb-2">Doctor Directory</h1>
    <p class="text-muted mb-0">Browse verified dermatologists &amp; trichology specialists and inspect live available appointment slots.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="rf-card p-3 p-md-4 mb-4">
      <div class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label small fw-bold">Search Doctor or Clinic</label>
          <input type="text" id="dirSearch" class="form-control" placeholder="e.g. Ananya, Alopecia, Mumbai">
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-bold">Specialization Filter</label>
          <input type="text" id="dirSpec" class="form-control" placeholder="e.g. Trichology, Dermatology">
        </div>
        <div class="col-md-2 d-grid">
          <button class="btn btn-rf-primary" onclick="loadPublicDoctors()"><i class="bi bi-search me-1"></i> Search</button>
        </div>
      </div>
    </div>

    <div class="row g-4" id="publicDoctorsGrid">
      <div class="col-12 text-muted">Loading verified doctors...</div>
    </div>
  </div>
</section>

<!-- Slots Preview Modal -->
<div class="modal fade" id="publicSlotsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content border-0 rounded-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold" id="publicSlotsTitle">Available Appointment Slots</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="publicSlotsBody">Loading...</div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadPublicDoctors);

async function loadPublicDoctors() {
  const grid = document.getElementById('publicDoctorsGrid');
  const search = encodeURIComponent(document.getElementById('dirSearch').value.trim());
  const spec = encodeURIComponent(document.getElementById('dirSpec').value.trim());
  try {
    const res = await RootifyAPI.request(`appointments/get_doctors.php?search=${search}&specialization=${spec}`, { skipAuthRedirect: true });
    const docs = res.data.doctors || [];
    if (!docs.length) {
      grid.innerHTML = '<div class="col-12"><div class="rf-card p-4 text-center text-muted">No verified doctors matched your search criteria.</div></div>';
      return;
    }
    grid.innerHTML = docs.map(d => `
      <div class="col-md-6 col-lg-4">
        <div class="rf-card rf-card-hover p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div class="rf-stat-icon"><i class="bi bi-person-badge"></i></div>
            <span class="rf-badge rf-badge-approved"><i class="bi bi-patch-check-fill"></i> Verified</span>
          </div>
          <h5 class="fw-bold mb-1">${RootifyAPI.escapeHtml(d.full_name)}</h5>
          <div class="small text-success fw-semibold mb-2">${RootifyAPI.escapeHtml(d.specialization)}</div>
          <div class="small text-muted mb-2">${RootifyAPI.escapeHtml(d.qualification)}</div>
          <div class="small text-muted mb-2"><i class="bi bi-briefcase me-1"></i>${d.years_of_experience} years experience &bull; Fee: ₹${d.consultation_fee}</div>
          <div class="small text-muted mb-3"><i class="bi bi-geo-alt me-1"></i>${RootifyAPI.escapeHtml(d.clinic_name)}</div>
          <p class="small text-muted flex-grow-1">${RootifyAPI.escapeHtml(d.bio || '')}</p>
          <div class="pt-3 border-top d-flex justify-content-between align-items-center">
            <span class="small fw-bold text-success">${d.available_slots_count} Open Slots</span>
            <button class="btn btn-sm btn-rf-primary" onclick="viewDoctorSlots(${d.id}, '${RootifyAPI.escapeHtml(d.full_name)}')">View Slots</button>
          </div>
        </div>
      </div>
    `).join('');
  } catch (e) {
    grid.innerHTML = `<div class="col-12"><div class="alert alert-danger">${RootifyAPI.escapeHtml(e.message)}</div></div>`;
  }
}

async function viewDoctorSlots(doctorId, doctorName) {
  document.getElementById('publicSlotsTitle').textContent = `Available Slots – ${doctorName}`;
  const body = document.getElementById('publicSlotsBody');
  body.innerHTML = 'Loading available slots...';
  new bootstrap.Modal(document.getElementById('publicSlotsModal')).show();

  try {
    const res = await RootifyAPI.request(`appointments/get_available_slots.php?doctor_id=${doctorId}`, { skipAuthRedirect: true });
    const slots = res.data.slots || [];
    if (!slots.length) {
      body.innerHTML = '<div class="text-muted py-3 text-center">No open slots currently published by this doctor.</div>';
      return;
    }
    const isPatient = RootifyAPI.getUser()?.role === 'patient';
    body.innerHTML = `<div class="row g-3">${slots.map(s => `
      <div class="col-md-6">
        <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-bold">${RootifyAPI.escapeHtml(s.slot_date)}</div>
            <div class="small text-muted">${RootifyAPI.formatTime(s.start_time)} – ${RootifyAPI.formatTime(s.end_time)}</div>
            <div class="small text-muted">${RootifyAPI.escapeHtml(s.slot_notes || '')}</div>
          </div>
          ${isPatient
            ? `<a href="patient/appointments.php?doctor_id=${doctorId}" class="btn btn-sm btn-rf-primary">Book</a>`
            : `<a href="auth/login.php" class="btn btn-sm btn-rf-outline">Login to Book</a>`
          }
        </div>
      </div>
    `).join('')}</div>`;
  } catch (e) {
    body.innerHTML = `<div class="alert alert-danger">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
