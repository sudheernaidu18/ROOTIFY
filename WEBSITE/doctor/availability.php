<?php
$portalRole = 'doctor';
$activeMenu = 'availability';
$pageTitle = 'Availability Management – ROOTIFY';
$pageHeading = 'Appointment Slot Availability';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Publish New Slot</h5>
      <p class="small text-muted">Slots published here appear immediately in the Website and Android Patient Appointment Marketplace.</p>
      <form id="createSlotForm" class="d-grid gap-3">
        <div>
          <label class="form-label small fw-bold">Slot Date *</label>
          <input type="date" id="slDate" class="form-control" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-bold">Start Time *</label>
            <input type="time" id="slStart" class="form-control" value="10:00" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-bold">End Time *</label>
            <input type="time" id="slEnd" class="form-control" value="10:30" required>
          </div>
        </div>
        <div>
          <label class="form-label small fw-bold">Slot Notes</label>
          <input type="text" id="slNotes" class="form-control" placeholder="e.g. Video or In-Clinic Consultation">
        </div>
        <button type="submit" class="btn btn-rf-primary">Publish Slot</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">My Published Slots</h5>
      <div id="docSlotsList" class="d-grid gap-2">
        <div class="text-muted small">Loading slots...</div>
      </div>
    </div>
  </div>
</div>

<!-- Edit Slot Modal -->
<div class="modal fade" id="editSlotModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 rounded-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold">Edit Available Slot</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="editSlotForm">
        <input type="hidden" id="esId">
        <div class="modal-body d-grid gap-3">
          <div>
            <label class="form-label small fw-bold">Slot Date</label>
            <input type="date" id="esDate" class="form-control" required>
          </div>
          <div class="row g-2">
            <div class="col-6"><label class="form-label small fw-bold">Start</label><input type="time" id="esStart" class="form-control" required></div>
            <div class="col-6"><label class="form-label small fw-bold">End</label><input type="time" id="esEnd" class="form-control" required></div>
          </div>
          <div>
            <label class="form-label small fw-bold">Notes</label>
            <input type="text" id="esNotes" class="form-control">
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-rf-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const tmr = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
  document.getElementById('slDate').value = tmr;
  loadDoctorSlots();
});

document.getElementById('createSlotForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('doctor/manage_slots.php', {
      method: 'POST',
      body: {
        slot_date: document.getElementById('slDate').value,
        start_time: document.getElementById('slStart').value,
        end_time: document.getElementById('slEnd').value,
        slot_notes: document.getElementById('slNotes').value.trim(),
      },
    });
    RootifyAPI.showToast('Appointment slot published!');
    loadDoctorSlots();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});

async function loadDoctorSlots() {
  const box = document.getElementById('docSlotsList');
  try {
    const res = await RootifyAPI.request('doctor/manage_slots.php');
    const slots = res.data.slots || [];
    box.innerHTML = slots.length ? slots.map(s => `
      <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <div class="fw-bold">${RootifyAPI.escapeHtml(s.slot_date)} &bull; ${RootifyAPI.formatTime(s.start_time)} – ${RootifyAPI.formatTime(s.end_time)}</div>
          <div class="small text-muted">${RootifyAPI.escapeHtml(s.slot_notes || 'Standard Consultation')} ${s.patient_name ? `&bull; Booked by ${RootifyAPI.escapeHtml(s.patient_name)}` : ''}</div>
        </div>
        <div class="d-flex gap-2 align-items-center">
          ${s.is_booked
            ? `<span class="rf-badge rf-badge-completed">Booked (${RootifyAPI.escapeHtml(s.appointment_status || 'Active')})</span>`
            : `<span class="rf-badge rf-badge-low">Open</span>
               <button class="btn btn-sm btn-rf-outline" onclick='openEditSlot(${JSON.stringify(s)})'>Edit</button>
               <button class="btn btn-sm btn-outline-danger" onclick="deleteSlot(${s.id})">Delete</button>`}
        </div>
      </div>
    `).join('') : '<div class="text-muted small">No slots published yet.</div>';
  } catch (e) {
    box.innerHTML = `<div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}

function openEditSlot(s) {
  document.getElementById('esId').value = s.id;
  document.getElementById('esDate').value = s.slot_date;
  document.getElementById('esStart').value = RootifyAPI.formatTime(s.start_time);
  document.getElementById('esEnd').value = RootifyAPI.formatTime(s.end_time);
  document.getElementById('esNotes').value = s.slot_notes || '';
  new bootstrap.Modal(document.getElementById('editSlotModal')).show();
}

document.getElementById('editSlotForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('doctor/manage_slots.php', {
      method: 'PUT',
      body: {
        slot_id: Number(document.getElementById('esId').value),
        slot_date: document.getElementById('esDate').value,
        start_time: document.getElementById('esStart').value,
        end_time: document.getElementById('esEnd').value,
        slot_notes: document.getElementById('esNotes').value.trim(),
      },
    });
    bootstrap.Modal.getInstance(document.getElementById('editSlotModal')).hide();
    RootifyAPI.showToast('Slot updated!');
    loadDoctorSlots();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});

async function deleteSlot(id) {
  if (!confirm('Delete this unbooked slot?')) return;
  try {
    await RootifyAPI.request(`doctor/manage_slots.php?slot_id=${id}`, { method: 'DELETE' });
    RootifyAPI.showToast('Slot deleted.');
    loadDoctorSlots();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
