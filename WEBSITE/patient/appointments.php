<?php
$portalRole = 'patient';
$activeMenu = 'appointments';
$pageTitle = 'Appointment Booking – ROOTIFY';
$pageHeading = 'Appointment Marketplace & History';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <div class="rf-card p-4 h-100">
      <h5 class="fw-bold mb-3">Book an Available Slot</h5>
      <div class="mb-3">
        <label class="form-label small fw-bold">Select Verified Doctor</label>
        <select id="apptDoctorSelect" class="form-select" onchange="loadDoctorSlots()">
          <option value="">All Verified Doctors</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-bold">Reason / Concern</label>
        <input type="text" id="apptReason" class="form-control" placeholder="e.g. Crown thinning review & 4-angle photo check">
      </div>
      <div class="small text-muted mb-2 fw-bold">Available Slots (Click to Book)</div>
      <div id="availableSlotsList" class="d-grid gap-2" style="max-height: 320px; overflow-y: auto;">
        <div class="text-muted small">Loading available slots...</div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">My Appointments</h5>
        <select id="apptStatusFilter" class="form-select form-select-sm w-auto" onchange="loadMyAppointments()">
          <option value="">All Statuses</option>
          <option value="Pending">Pending</option>
          <option value="Approved">Approved</option>
          <option value="Completed">Completed</option>
          <option value="Rejected">Rejected</option>
          <option value="Cancelled">Cancelled</option>
        </select>
      </div>
      <div id="myAppointmentsList" class="d-grid gap-3">
        <div class="text-muted small">Loading appointment history...</div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  await loadDoctorsDropdown();
  const params = new URLSearchParams(window.location.search);
  const preDoc = params.get('doctor_id');
  if (preDoc) document.getElementById('apptDoctorSelect').value = preDoc;
  await Promise.all([loadDoctorSlots(), loadMyAppointments()]);
});

async function loadDoctorsDropdown() {
  try {
    const res = await RootifyAPI.request('appointments/get_doctors.php');
    const sel = document.getElementById('apptDoctorSelect');
    (res.data.doctors || []).forEach(d => {
      const opt = document.createElement('option');
      opt.value = d.id;
      opt.textContent = `${d.full_name} (${d.specialization})`;
      sel.appendChild(opt);
    });
  } catch (e) { /* silent */ }
}

async function loadDoctorSlots() {
  const docId = document.getElementById('apptDoctorSelect').value;
  try {
    const res = await RootifyAPI.request(`appointments/get_available_slots.php?doctor_id=${docId}`);
    const slots = res.data.slots || [];
    const wrap = document.getElementById('availableSlotsList');
    wrap.innerHTML = slots.length ? slots.map(s => `
      <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center gap-2">
        <div>
          <div class="fw-bold small">${RootifyAPI.escapeHtml(s.doctor_name)}</div>
          <div class="small text-muted">${RootifyAPI.escapeHtml(s.slot_date)} &bull; ${RootifyAPI.formatTime(s.start_time)} – ${RootifyAPI.formatTime(s.end_time)}</div>
          <div class="text-muted" style="font-size:0.75rem;">${RootifyAPI.escapeHtml(s.slot_notes || s.clinic_name)}</div>
        </div>
        <button class="btn btn-sm btn-rf-primary" onclick="bookSlot(${s.id})">Book</button>
      </div>
    `).join('') : '<div class="text-muted small py-3 text-center">No available slots for this selection.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function bookSlot(slotId) {
  const reason = document.getElementById('apptReason').value.trim();
  try {
    await RootifyAPI.request('appointments/book_appointment.php', {
      method: 'POST',
      body: { slot_id: slotId, reason },
    });
    RootifyAPI.showToast('Appointment requested! Awaiting doctor approval.');
    await Promise.all([loadDoctorSlots(), loadMyAppointments()]);
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function loadMyAppointments() {
  const status = encodeURIComponent(document.getElementById('apptStatusFilter').value);
  try {
    const res = await RootifyAPI.request(`appointments/appointment_history.php?status=${status}`);
    const list = res.data.appointments || [];
    const wrap = document.getElementById('myAppointmentsList');
    wrap.innerHTML = list.length ? list.map(a => `
      <div class="rf-card-beige p-3">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div>
            <div class="fw-bold">${RootifyAPI.escapeHtml(a.doctor_name)} <span class="small fw-normal text-muted">(${RootifyAPI.escapeHtml(a.specialization)})</span></div>
            <div class="small text-muted">${RootifyAPI.escapeHtml(a.appointment_date)} &bull; ${RootifyAPI.formatTime(a.start_time)} – ${RootifyAPI.formatTime(a.end_time)}</div>
            <div class="small mt-1"><strong>Reason:</strong> ${RootifyAPI.escapeHtml(a.reason || 'Consultation')}</div>
            ${a.doctor_notes ? `<div class="small text-success mt-1"><strong>Doctor Notes:</strong> ${RootifyAPI.escapeHtml(a.doctor_notes)}</div>` : ''}
            ${a.clinical_summary ? `<div class="small bg-white p-2 rounded-3 mt-2 border"><strong>Consultation Summary:</strong> ${RootifyAPI.escapeHtml(a.clinical_summary)}</div>` : ''}
          </div>
          <div class="d-flex flex-column align-items-end gap-2">
            ${RootifyAPI.statusBadge(a.status)}
            ${['Pending', 'Approved'].includes(a.status)
              ? `<button class="btn btn-sm btn-outline-danger" onclick="cancelAppt(${a.id})">Cancel</button>`
              : ''}
          </div>
        </div>
      </div>
    `).join('') : '<div class="text-muted small py-3 text-center">No appointments found.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function cancelAppt(id) {
  if (!confirm('Cancel this appointment and release the slot?')) return;
  try {
    await RootifyAPI.request('appointments/update_appointment.php', {
      method: 'POST',
      body: { appointment_id: id, status: 'Cancelled' },
    });
    RootifyAPI.showToast('Appointment cancelled.');
    await Promise.all([loadDoctorSlots(), loadMyAppointments()]);
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
