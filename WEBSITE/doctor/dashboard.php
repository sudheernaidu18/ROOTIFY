<?php
$portalRole = 'doctor';
$activeMenu = 'dashboard';
$pageTitle = 'Doctor Dashboard – ROOTIFY';
$pageHeading = 'Doctor Command Center';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div id="docPendingBanner" class="alert alert-warning d-none mb-4 rounded-4">
  <h6 class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i> Account Verification Pending</h6>
  <div class="small">Your clinician credentials are awaiting approval. Patient medical records, diagnostics, and consultation management are restricted until your verification status is approved.</div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-2">
    <div class="rf-card p-3 h-100">
      <div class="small text-muted fw-bold">Platform Patients</div>
      <h3 class="fw-bold mb-0 mt-1" id="dmTotalPat">0</h3>
    </div>
  </div>
  <div class="col-6 col-lg-2">
    <div class="rf-card p-3 h-100">
      <div class="small text-muted fw-bold">Assigned Patients</div>
      <h3 class="fw-bold mb-0 mt-1" id="dmAuthPat">0</h3>
    </div>
  </div>
  <div class="col-6 col-lg-2">
    <div class="rf-card-beige p-3 h-100">
      <div class="small text-muted fw-bold">New Requests</div>
      <h3 class="fw-bold mb-0 mt-1 text-warning" id="dmPending">0</h3>
    </div>
  </div>
  <div class="col-6 col-lg-2">
    <div class="rf-card p-3 h-100">
      <div class="small text-muted fw-bold">Today's Visits</div>
      <h3 class="fw-bold mb-0 mt-1" id="dmToday">0</h3>
    </div>
  </div>
  <div class="col-6 col-lg-2">
    <div class="rf-card p-3 h-100">
      <div class="small text-muted fw-bold">Upcoming</div>
      <h3 class="fw-bold mb-0 mt-1" id="dmUpcoming">0</h3>
    </div>
  </div>
  <div class="col-6 col-lg-2">
    <div class="rf-card-soft p-3 h-100">
      <div class="small text-muted fw-bold">Completed</div>
      <h3 class="fw-bold mb-0 mt-1 text-success" id="dmCompleted">0</h3>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="rf-card p-4 h-100">
      <h5 class="fw-bold mb-3">Patient Hair Risk Distribution</h5>
      <canvas id="docRiskChart" height="200"></canvas>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="rf-card p-4 h-100">
      <h5 class="fw-bold mb-3">Appointment Status Overview</h5>
      <canvas id="docApptChart" height="200"></canvas>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Pending Consultation Requests</h5>
        <a href="appointments.php" class="small fw-bold text-success">Manage All</a>
      </div>
      <div id="docPendingList" class="d-grid gap-2">
        <div class="text-muted small">Loading...</div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Upcoming Consultations</h5>
        <a href="availability.php" class="btn btn-sm btn-rf-outline">Publish Slots</a>
      </div>
      <div id="docUpcomingList" class="d-grid gap-2">
        <div class="text-muted small">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
let riskChart = null;
let apptChart = null;

document.addEventListener('DOMContentLoaded', loadDoctorDashboard);

async function loadDoctorDashboard() {
  try {
    const res = await RootifyAPI.request('doctor/doctor_dashboard.php');
    const d = res.data;
    if (d.restricted) {
      document.getElementById('docPendingBanner').classList.remove('d-none');
      return;
    }

    const m = d.metrics || {};
    document.getElementById('dmTotalPat').textContent = m.total_patients ?? 0;
    document.getElementById('dmAuthPat').textContent = m.authorized_patients ?? 0;
    document.getElementById('dmPending').textContent = m.pending_requests ?? 0;
    document.getElementById('dmToday').textContent = m.todays_appointments ?? 0;
    document.getElementById('dmUpcoming').textContent = m.upcoming_appointments ?? 0;
    document.getElementById('dmCompleted').textContent = m.completed_consultations ?? 0;

    // Pending requests list
    const pend = d.pending_requests_list || [];
    document.getElementById('docPendingList').innerHTML = pend.length ? pend.map(a => `
      <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <div class="fw-bold">${RootifyAPI.escapeHtml(a.patient_name)}</div>
          <div class="small text-muted">${RootifyAPI.escapeHtml(a.appointment_date)} at ${RootifyAPI.formatTime(a.start_time)} &bull; ${RootifyAPI.escapeHtml(a.reason || '')}</div>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-sm btn-rf-primary" onclick="quickApptAction(${a.id}, 'Approved')">Approve</button>
          <button class="btn btn-sm btn-outline-danger" onclick="quickApptAction(${a.id}, 'Rejected')">Reject</button>
        </div>
      </div>
    `).join('') : '<div class="text-muted small">No pending requests.</div>';

    // Upcoming schedule
    const up = d.upcoming_schedule || [];
    document.getElementById('docUpcomingList').innerHTML = up.length ? up.map(a => `
      <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <div class="fw-bold">${RootifyAPI.escapeHtml(a.patient_name)}</div>
          <div class="small text-muted">${RootifyAPI.escapeHtml(a.appointment_date)} &bull; ${RootifyAPI.formatTime(a.start_time)} – ${RootifyAPI.formatTime(a.end_time)}</div>
        </div>
        <div class="d-flex gap-2 align-items-center">
          ${RootifyAPI.statusBadge(a.status)}
          <a href="patient-details.php?patient_id=${a.patient_id}" class="btn btn-sm btn-rf-outline">Record</a>
        </div>
      </div>
    `).join('') : '<div class="text-muted small">No upcoming consultations.</div>';

    // Charts
    const riskData = d.charts?.patient_risk_distribution || { Low: 0, Moderate: 0, High: 0 };
    if (riskChart) riskChart.destroy();
    riskChart = new Chart(document.getElementById('docRiskChart'), {
      type: 'doughnut',
      data: {
        labels: ['Low Risk', 'Moderate Risk', 'High Risk'],
        datasets: [{
          data: [riskData.Low || 0, riskData.Moderate || 0, riskData.High || 0],
          backgroundColor: ['#1F7A53', '#C67F1B', '#B4372E'],
        }],
      },
    });

    const stData = d.charts?.appointment_statuses || {};
    const stLabels = Object.keys(stData);
    if (apptChart) apptChart.destroy();
    apptChart = new Chart(document.getElementById('docApptChart'), {
      type: 'bar',
      data: {
        labels: stLabels.length ? stLabels : ['No Data'],
        datasets: [{
          label: 'Appointments',
          data: stLabels.length ? stLabels.map(k => stData[k]) : [0],
          backgroundColor: '#1B4D3E',
          borderRadius: 8,
        }],
      },
      options: { plugins: { legend: { display: false } } },
    });
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function quickApptAction(id, status) {
  try {
    await RootifyAPI.request('doctor/manage_appointments.php', {
      method: 'POST',
      body: { appointment_id: id, status },
    });
    RootifyAPI.showToast(`Appointment ${status}!`);
    loadDoctorDashboard();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
