<?php
$portalRole = 'doctor';
$activeMenu = 'details';
$pageTitle = 'Patient Details – ROOTIFY';
$pageHeading = 'Patient Clinical Profile';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div class="d-flex align-items-center gap-2">
    <label class="small fw-bold mb-0">Select Authorized Patient:</label>
    <select id="pdPatientSelect" class="form-select form-select-sm w-auto" onchange="switchPatientDetails()"></select>
  </div>
  <div class="d-flex gap-2" id="pdQuickLinks"></div>
</div>

<div id="pdContent">
  <div class="text-muted small">Select an authorized patient to inspect clinical profile, diagnostics, gallery, and compliance.</div>
</div>

<script>
let SELECTED_PATIENT_ID = new URLSearchParams(window.location.search).get('patient_id');

document.addEventListener('DOMContentLoaded', async () => {
  await populateDoctorPatientSelect('pdPatientSelect', SELECTED_PATIENT_ID, (pid) => {
    SELECTED_PATIENT_ID = pid;
    loadPatientDetails(pid);
  });
});

async function populateDoctorPatientSelect(selectId, preselectId, onReady) {
  try {
    const res = await RootifyAPI.request('doctor/get_patients.php');
    const patients = res.data.patients || [];
    const sel = document.getElementById(selectId);
    if (!patients.length) {
      sel.innerHTML = '<option value="">No authorized patients</option>';
      return;
    }
    sel.innerHTML = patients.map(p => `<option value="${p.id}">#${p.id} – ${RootifyAPI.escapeHtml(p.full_name)}</option>`).join('');
    const chosen = preselectId && patients.some(p => String(p.id) === String(preselectId)) ? preselectId : patients[0].id;
    sel.value = chosen;
    onReady(chosen);
  } catch (e) {
    document.getElementById('pdContent').innerHTML = `<div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}

function switchPatientDetails() {
  const pid = document.getElementById('pdPatientSelect').value;
  if (pid) loadPatientDetails(pid);
}

async function loadPatientDetails(pid) {
  document.getElementById('pdQuickLinks').innerHTML = `
    <a href="diagnostic-results.php?patient_id=${pid}" class="btn btn-sm btn-rf-outline">Diagnostic Answers</a>
    <a href="clinical-timeline.php?patient_id=${pid}" class="btn btn-sm btn-rf-primary">Clinical Timeline</a>
  `;
  const box = document.getElementById('pdContent');
  box.innerHTML = '<div class="text-muted small">Loading patient clinical record...</div>';
  try {
    const res = await RootifyAPI.request(`doctor/get_patient_details.php?patient_id=${pid}`);
    const d = res.data;
    const p = d.patient;
    const la = d.latest_assessment;
    const tc = d.treatment_compliance || {};
    const imgs = d.clinical_images || [];
    const appts = d.appointments || [];

    box.innerHTML = `
      <div class="row g-4 mb-4">
        <div class="col-lg-4">
          <div class="rf-card p-4 h-100">
            <h5 class="fw-bold mb-2">${RootifyAPI.escapeHtml(p.full_name)}</h5>
            <div class="small text-muted mb-3">ID #${p.id} &bull; ${p.age ?? '--'} yrs &bull; ${RootifyAPI.escapeHtml(p.gender || '--')}</div>
            <div class="small d-grid gap-2">
              <div><strong>Email:</strong> ${RootifyAPI.escapeHtml(p.email)}</div>
              <div><strong>Phone:</strong> ${RootifyAPI.escapeHtml(p.phone)}</div>
              <div><strong>Blood Group:</strong> ${RootifyAPI.escapeHtml(p.blood_group || 'N/A')}</div>
              <div><strong>Hair Goals:</strong> ${RootifyAPI.escapeHtml(p.hair_goals || 'N/A')}</div>
              <div><strong>Medical History:</strong> ${RootifyAPI.escapeHtml(p.medical_history || 'None reported')}</div>
              <div><strong>Allergies:</strong> ${RootifyAPI.escapeHtml(p.allergies || 'None reported')}</div>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="rf-card p-4 h-100">
            <h5 class="fw-bold mb-2">Latest Hair Diagnostic</h5>
            ${la ? `
              <div class="mb-2">${RootifyAPI.riskBadge(la.risk_tier)}</div>
              <h3 class="fw-bold mb-2">${la.total_score} / ${la.max_score}</h3>
              <p class="small text-muted mb-2">${RootifyAPI.escapeHtml(la.explanation)}</p>
              <a href="diagnostic-results.php?patient_id=${p.id}" class="small fw-bold text-success">Inspect all 13 answers &rarr;</a>
            ` : '<div class="text-muted small">No assessments submitted yet.</div>'}
          </div>
        </div>
        <div class="col-lg-4">
          <div class="rf-card-soft p-4 h-100">
            <h5 class="fw-bold mb-2">Treatment Compliance</h5>
            <h2 class="fw-bold mb-1">${tc.compliance_percentage ?? 0}%</h2>
            <div class="small text-muted mb-3">${tc.completed_days ?? 0}/${tc.scheduled_days ?? 0} days &bull; Streak: ${tc.daily_streak ?? 0} days</div>
            <div class="small d-grid gap-1">
              ${(tc.treatments || []).map(t => `<div class="bg-white p-2 rounded-3 border"><strong>${RootifyAPI.escapeHtml(t.treatment_name)}</strong> (${t.compliance_pct}%)</div>`).join('') || '<div class="text-muted">No active treatments logged.</div>'}
            </div>
          </div>
        </div>
      </div>

      <div class="rf-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Four-Angle Clinical Gallery (${imgs.length})</h5>
        <div class="row g-3">
          ${imgs.length ? imgs.map(im => `
            <div class="col-6 col-md-3">
              <div class="rf-card-beige p-2">
                <img src="${RootifyAPI.escapeHtml(im.image_url)}" class="rf-thumb mb-2">
                <div class="small fw-bold">${RootifyAPI.escapeHtml(im.angle)} View</div>
                <div class="small text-muted">${RootifyAPI.escapeHtml(im.capture_date)}</div>
              </div>
            </div>
          `).join('') : '<div class="col-12 text-muted small">No clinical photos uploaded by this patient.</div>'}
        </div>
      </div>

      <div class="rf-card p-4">
        <h5 class="fw-bold mb-3">Appointment &amp; Consultation History</h5>
        <div class="d-grid gap-2">
          ${appts.map(a => `
            <div class="rf-card-beige p-3">
              <div class="d-flex justify-content-between">
                <strong>${RootifyAPI.escapeHtml(a.appointment_date)} (${RootifyAPI.formatTime(a.start_time)})</strong>
                ${RootifyAPI.statusBadge(a.status)}
              </div>
              <div class="small text-muted mt-1">${RootifyAPI.escapeHtml(a.reason || '')}</div>
              ${a.clinical_summary ? `<div class="small bg-white p-2 rounded-3 mt-2 border"><strong>Summary:</strong> ${RootifyAPI.escapeHtml(a.clinical_summary)}</div>` : ''}
            </div>
          `).join('')}
        </div>
      </div>
    `;
  } catch (e) {
    box.innerHTML = `<div class="alert alert-danger">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
