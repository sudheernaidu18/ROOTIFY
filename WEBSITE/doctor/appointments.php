<?php
$portalRole = 'doctor';
$activeMenu = 'appointments';
$pageTitle = 'Appointment Management – ROOTIFY';
$pageHeading = 'Appointment & Consultation Management';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h5 class="fw-bold mb-0">Booking Requests &amp; Consultations</h5>
    <select id="docApptFilter" class="form-select form-select-sm w-auto" onchange="loadDoctorAppointments()">
      <option value="">All Statuses</option>
      <option value="Pending">Pending</option>
      <option value="Approved">Approved</option>
      <option value="Completed">Completed</option>
      <option value="Rejected">Rejected</option>
      <option value="Cancelled">Cancelled</option>
    </select>
  </div>
  <div id="docApptList" class="d-grid gap-3">
    <div class="text-muted small">Loading appointments...</div>
  </div>
</div>

<!-- Complete Consultation Modal -->
<div class="modal fade" id="completeConsultModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 rounded-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold">Complete Consultation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="completeConsultForm">
        <input type="hidden" id="ccApptId">
        <div class="modal-body d-grid gap-3">
          <div>
            <label class="form-label small fw-bold">Clinical Summary *</label>
            <textarea id="ccSummary" class="form-control" rows="2" required></textarea>
          </div>
          <div>
            <label class="form-label small fw-bold">Scalp Observations</label>
            <textarea id="ccObs" class="form-control" rows="2"></textarea>
          </div>
          <div>
            <label class="form-label small fw-bold">Care Plan / Recommendations</label>
            <textarea id="ccPlan" class="form-control" rows="2"></textarea>
          </div>
          <div>
            <label class="form-label small fw-bold">Follow-Up Date</label>
            <input type="date" id="ccFollow" class="form-control">
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-rf-primary">Save &amp; Mark Completed</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadDoctorAppointments);

async function loadDoctorAppointments() {
  const st = encodeURIComponent(document.getElementById('docApptFilter').value);
  const box = document.getElementById('docApptList');
  try {
    const res = await RootifyAPI.request(`doctor/manage_appointments.php?status=${st}`);
    const list = res.data.appointments || [];
    box.innerHTML = list.length ? list.map(a => `
      <div class="rf-card-beige p-3">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="fw-bold">${RootifyAPI.escapeHtml(a.patient_name)}</span>
              ${RootifyAPI.riskBadge(a.patient_risk_tier)}
              ${RootifyAPI.statusBadge(a.status)}
            </div>
            <div class="small text-muted">${RootifyAPI.escapeHtml(a.appointment_date)} &bull; ${RootifyAPI.formatTime(a.start_time)} – ${RootifyAPI.formatTime(a.end_time)}</div>
            <div class="small mt-1"><strong>Reason:</strong> ${RootifyAPI.escapeHtml(a.reason || 'Consultation')}</div>
            ${a.clinical_summary ? `<div class="small bg-white p-2 rounded-3 mt-2 border"><strong>Summary:</strong> ${RootifyAPI.escapeHtml(a.clinical_summary)}</div>` : ''}
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="patient-details.php?patient_id=${a.patient_id}" class="btn btn-sm btn-rf-outline">View Patient</a>
            ${a.status === 'Pending' ? `
              <button class="btn btn-sm btn-rf-primary" onclick="updateDocAppt(${a.id}, 'Approved')">Approve</button>
              <button class="btn btn-sm btn-outline-danger" onclick="updateDocAppt(${a.id}, 'Rejected')">Reject</button>
            ` : ''}
            ${a.status === 'Approved' ? `
              <button class="btn btn-sm btn-rf-primary" onclick="openCompleteModal(${a.id})">Complete</button>
            ` : ''}
          </div>
        </div>
      </div>
    `).join('') : '<div class="text-muted small">No appointments found.</div>';
  } catch (e) {
    box.innerHTML = `<div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}

async function updateDocAppt(id, status) {
  try {
    await RootifyAPI.request('doctor/manage_appointments.php', {
      method: 'POST',
      body: { appointment_id: id, status },
    });
    RootifyAPI.showToast(`Appointment ${status}.`);
    loadDoctorAppointments();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

function openCompleteModal(id) {
  document.getElementById('ccApptId').value = id;
  new bootstrap.Modal(document.getElementById('completeConsultModal')).show();
}

document.getElementById('completeConsultForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('doctor/manage_appointments.php', {
      method: 'POST',
      body: {
        appointment_id: Number(document.getElementById('ccApptId').value),
        status: 'Completed',
        clinical_summary: document.getElementById('ccSummary').value.trim(),
        observations: document.getElementById('ccObs').value.trim(),
        care_plan: document.getElementById('ccPlan').value.trim(),
        follow_up_date: document.getElementById('ccFollow').value,
      },
    });
    bootstrap.Modal.getInstance(document.getElementById('completeConsultModal')).hide();
    e.target.reset();
    RootifyAPI.showToast('Consultation completed & saved!');
    loadDoctorAppointments();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
