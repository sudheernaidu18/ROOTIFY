<?php
$portalRole = 'doctor';
$activeMenu = 'patients';
$pageTitle = 'Authorized Patients – ROOTIFY';
$pageHeading = 'Patient Management';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-3 p-md-4 mb-4">
  <div class="row g-2 align-items-end">
    <div class="col-md-9">
      <label class="form-label small fw-bold">Search Assigned Patients by Name, Email, or Patient ID</label>
      <input type="text" id="patSearchInput" class="form-control" placeholder="e.g. Aarav or 1">
    </div>
    <div class="col-md-3 d-grid">
      <button class="btn btn-rf-primary" onclick="loadAuthorizedPatients()"><i class="bi bi-search me-1"></i> Search</button>
    </div>
  </div>
</div>

<div class="row g-4" id="docPatientsGrid">
  <div class="col-12 text-muted small">Loading authorized patients...</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadAuthorizedPatients);

async function loadAuthorizedPatients() {
  const q = encodeURIComponent(document.getElementById('patSearchInput').value.trim());
  const grid = document.getElementById('docPatientsGrid');
  try {
    const res = await RootifyAPI.request(`doctor/get_patients.php?search=${q}`);
    const list = res.data.patients || [];
    grid.innerHTML = list.length ? list.map(p => `
      <div class="col-md-6 col-xl-4">
        <div class="rf-card rf-card-hover p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <div class="small text-muted">Patient #${p.id}</div>
              <h5 class="fw-bold mb-0">${RootifyAPI.escapeHtml(p.full_name)}</h5>
            </div>
            ${RootifyAPI.riskBadge(p.latest_risk_tier)}
          </div>
          <div class="small text-muted mb-2">${p.age ?? '--'} yrs &bull; ${RootifyAPI.escapeHtml(p.gender || '--')} &bull; ${RootifyAPI.escapeHtml(p.phone)}</div>
          <div class="rf-card-beige p-2 px-3 small mb-3">
            <div><strong>Compliance:</strong> ${p.compliance_percentage ?? 0}%</div>
            <div><strong>Clinical Photos:</strong> ${p.total_images ?? 0}</div>
            <div><strong>Last Visit:</strong> ${RootifyAPI.escapeHtml(p.last_appointment_date || '--')}</div>
          </div>
          <div class="mt-auto d-flex flex-wrap gap-2">
            <a href="patient-details.php?patient_id=${p.id}" class="btn btn-sm btn-rf-primary flex-grow-1">Profile</a>
            <a href="diagnostic-results.php?patient_id=${p.id}" class="btn btn-sm btn-rf-outline">Diagnostics</a>
            <a href="clinical-timeline.php?patient_id=${p.id}" class="btn btn-sm btn-rf-beige">Timeline</a>
          </div>
        </div>
      </div>
    `).join('') : '<div class="col-12"><div class="rf-card p-4 text-center text-muted">No authorized patients found. Patients appear here once they book a consultation with you.</div></div>';
  } catch (e) {
    grid.innerHTML = `<div class="col-12"><div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div></div>`;
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
