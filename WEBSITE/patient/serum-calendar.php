<?php
$portalRole = 'patient';
$activeMenu = 'serum';
$pageTitle = 'Serum Calendar – ROOTIFY';
$pageHeading = 'Serum Calendar – Treatment Tracker';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-disclaimer mb-4">
  <i class="bi bi-info-circle-fill text-success me-2"></i>
  <strong>Doctor-Guided Schedule:</strong> ROOTIFY does not prescribe medicines or dosages automatically. Enter only the serums and routines instructed by your qualified dermatologist.
</div>

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="rf-card p-4 h-100">
      <div class="small text-muted fw-bold">Monthly Compliance</div>
      <h2 class="fw-bold mb-1" id="calCompliancePct">0%</h2>
      <div class="small text-muted" id="calComplianceFormula">0 completed / 0 scheduled days</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="rf-card-soft p-4 h-100">
      <div class="small text-muted fw-bold">Daily Streak</div>
      <h2 class="fw-bold mb-1" id="calStreak">0 Days</h2>
      <div class="small text-muted">Consecutive days completed</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="rf-card-beige p-4 h-100 d-flex flex-column justify-content-between">
      <div>
        <div class="small text-muted fw-bold">Add Doctor-Advised Routine</div>
        <div class="small text-muted">Track serums, topical care, or scalp washes</div>
      </div>
      <button class="btn btn-rf-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#addTreatmentModal">
        <i class="bi bi-plus-circle me-1"></i> Add Serum / Treatment
      </button>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">Monthly Calendar</h5>
        <input type="month" id="calMonthPicker" class="form-control form-control-sm w-auto" onchange="loadSerumCalendar()">
      </div>
      <div class="rf-calendar-grid mb-2">
        <div class="rf-cal-head">Sun</div>
        <div class="rf-cal-head">Mon</div>
        <div class="rf-cal-head">Tue</div>
        <div class="rf-cal-head">Wed</div>
        <div class="rf-cal-head">Thu</div>
        <div class="rf-cal-head">Fri</div>
        <div class="rf-cal-head">Sat</div>
      </div>
      <div class="rf-calendar-grid" id="calDaysGrid"></div>
      <div class="d-flex flex-wrap gap-3 small mt-3 text-muted">
        <span><span class="badge bg-success-subtle text-success border">Completed</span> Marked done</span>
        <span><span class="badge bg-danger-subtle text-danger border">Missed</span> Unlogged past day</span>
        <span><span class="badge" style="background:var(--rf-beige);color:var(--rf-text);border:1px solid #E2D5B7;">Scheduled</span> Upcoming</span>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="rf-card p-4 mb-4">
      <h5 class="fw-bold mb-3">Active Treatments (Today's Check-In)</h5>
      <div id="activeTreatmentsList" class="d-grid gap-3">
        <div class="text-muted small">Loading treatments...</div>
      </div>
    </div>
    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Weekly Progress</h5>
      <canvas id="weeklyProgressChart" height="170"></canvas>
    </div>
  </div>
</div>

<!-- Add Treatment Modal -->
<div class="modal fade" id="addTreatmentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content border-0 rounded-4">
      <div class="modal-header border-0">
        <h5 class="modal-title fw-bold">Add Doctor-Advised Treatment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="addTreatmentForm">
        <div class="modal-body d-grid gap-3">
          <div>
            <label class="form-label small fw-bold">Treatment / Serum Name *</label>
            <input type="text" id="trName" class="form-control" required placeholder="e.g. Peptide Scalp Serum">
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label small fw-bold">Advised By Doctor</label>
              <input type="text" id="trDoc" class="form-control" placeholder="Dr. Name">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Daily Reminder Time</label>
              <input type="time" id="trTime" class="form-control" value="21:30" required>
            </div>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label small fw-bold">Start Date *</label>
              <input type="date" id="trStart" class="form-control" required>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Frequency / Day</label>
              <input type="number" id="trFreq" class="form-control" min="1" max="4" value="1">
            </div>
          </div>
          <div>
            <label class="form-label small fw-bold">Doctor Instructions</label>
            <textarea id="trInst" class="form-control" rows="2" placeholder="Usage instructions from your clinician"></textarea>
          </div>
        </div>
        <div class="modal-footer border-0">
          <button type="submit" class="btn btn-rf-primary">Save Schedule</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let weeklyChart = null;

document.addEventListener('DOMContentLoaded', () => {
  const now = new Date();
  document.getElementById('calMonthPicker').value = now.toISOString().slice(0, 7);
  document.getElementById('trStart').value = now.toISOString().slice(0, 10);
  loadSerumCalendar();
});

async function loadSerumCalendar() {
  const month = document.getElementById('calMonthPicker').value;
  try {
    const res = await RootifyAPI.request(`treatments/get_calendar.php?month=${month}`);
    const d = res.data;
    document.getElementById('calCompliancePct').textContent = `${d.compliance_percentage}%`;
    document.getElementById('calComplianceFormula').textContent =
      `${d.completed_days} completed / ${d.scheduled_days} scheduled days`;
    document.getElementById('calStreak').textContent = `${d.daily_streak} Days`;

    // Render calendar grid with leading weekday offset
    const firstDayWeekday = new Date(`${month}-01T00:00:00`).getDay();
    let html = '';
    for (let i = 0; i < firstDayWeekday; i++) {
      html += '<div class="rf-cal-day empty"></div>';
    }
    (d.calendar_days || []).forEach(cd => {
      const icon = cd.status === 'completed' ? '<i class="bi bi-check-circle-fill"></i>'
        : cd.status === 'missed' ? '<i class="bi bi-x-circle"></i>'
        : cd.status === 'scheduled' ? '<i class="bi bi-clock"></i>' : '';
      html += `<div class="rf-cal-day ${cd.status}"><span>${cd.day}</span><span style="font-size:0.75rem;">${icon}</span></div>`;
    });
    document.getElementById('calDaysGrid').innerHTML = html;

    // Render active treatments
    const today = new Date().toISOString().slice(0, 10);
    const list = d.treatments || [];
    document.getElementById('activeTreatmentsList').innerHTML = list.length ? list.map(t => `
      <div class="rf-card-beige p-3">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div>
            <div class="fw-bold">${RootifyAPI.escapeHtml(t.treatment_name)}</div>
            <div class="small text-muted">Time: ${RootifyAPI.formatTime(t.schedule_time)} &bull; Compliance: ${t.compliance_pct}%</div>
            <div class="text-muted" style="font-size:0.75rem;">${RootifyAPI.escapeHtml(t.instructions || '')}</div>
          </div>
          <div class="d-flex flex-column gap-1 align-items-end">
            ${t.today_status === 'completed'
              ? '<span class="rf-badge rf-badge-low">Done Today</span>'
              : `<button class="btn btn-sm btn-rf-primary" onclick="markTreatment(${t.id}, '${today}', 'completed')">Mark Done</button>`}
            <button class="btn btn-sm btn-link text-danger p-0 small" onclick="deactivateTreatment(${t.id})">Remove</button>
          </div>
        </div>
      </div>
    `).join('') : '<div class="text-muted small">No active treatments added yet.</div>';

    // Weekly Progress Chart
    const wp = d.weekly_progress || [];
    const ctx = document.getElementById('weeklyProgressChart');
    if (weeklyChart) weeklyChart.destroy();
    weeklyChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: wp.map(w => w.label),
        datasets: [{
          label: 'Compliance %',
          data: wp.map(w => w.compliance_pct),
          backgroundColor: '#1B4D3E',
          borderRadius: 8,
        }],
      },
      options: {
        scales: { y: { beginAtZero: true, max: 100 } },
        plugins: { legend: { display: false } },
      },
    });
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function markTreatment(treatmentId, dateStr, status) {
  try {
    await RootifyAPI.request('treatments/mark_completed.php', {
      method: 'POST',
      body: { treatment_id: treatmentId, log_date: dateStr, status },
    });
    RootifyAPI.showToast('Daily treatment marked completed!');
    loadSerumCalendar();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function deactivateTreatment(treatmentId) {
  if (!confirm('Remove this treatment from active daily tracking?')) return;
  try {
    await RootifyAPI.request('treatments/add_treatment.php', {
      method: 'POST',
      body: { action: 'deactivate', treatment_id: treatmentId },
    });
    RootifyAPI.showToast('Treatment removed.');
    loadSerumCalendar();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

document.getElementById('addTreatmentForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('treatments/add_treatment.php', {
      method: 'POST',
      body: {
        treatment_name: document.getElementById('trName').value.trim(),
        prescribed_by: document.getElementById('trDoc').value.trim(),
        schedule_time: document.getElementById('trTime').value,
        start_date: document.getElementById('trStart').value,
        frequency_per_day: Number(document.getElementById('trFreq').value),
        instructions: document.getElementById('trInst').value.trim(),
      },
    });
    bootstrap.Modal.getInstance(document.getElementById('addTreatmentModal')).hide();
    e.target.reset();
    RootifyAPI.showToast('Treatment schedule added!');
    loadSerumCalendar();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
