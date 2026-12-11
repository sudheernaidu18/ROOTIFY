<?php
$portalRole = 'patient';
$activeMenu = 'dashboard';
$pageTitle = 'Patient Dashboard – ROOTIFY';
$pageHeading = 'Patient Dashboard';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card-soft p-4 mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 rf-animate">
  <div>
    <h4 class="fw-bold mb-1" id="patWelcome">Welcome back!</h4>
    <div class="small text-muted" id="patProfileLine">Loading your hair wellness overview...</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="diagnostic-quiz.php" class="btn btn-rf-primary btn-sm"><i class="bi bi-clipboard2-pulse me-1"></i> Take / Retake Quiz</a>
    <a href="clinical-gallery.php" class="btn btn-rf-outline btn-sm"><i class="bi bi-camera me-1"></i> Upload Photo</a>
    <a href="serum-calendar.php" class="btn btn-rf-beige btn-sm"><i class="bi bi-check2-circle me-1"></i> Log Serum</a>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-bold">Hair Risk Tier</span>
        <div class="rf-stat-icon"><i class="bi bi-activity"></i></div>
      </div>
      <div id="dashRiskBadge" class="mb-2"><span class="rf-badge rf-badge-pending">Loading</span></div>
      <div class="small text-muted" id="dashRiskScore">Score: -- / 39</div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-bold">Treatment Compliance</span>
        <div class="rf-stat-icon"><i class="bi bi-calendar2-check"></i></div>
      </div>
      <h3 class="fw-bold mb-1" id="dashCompliancePct">--%</h3>
      <div class="small text-muted" id="dashStreakLine">Daily streak: -- days</div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-bold">Upcoming Appointments</span>
        <div class="rf-stat-icon"><i class="bi bi-hospital"></i></div>
      </div>
      <h3 class="fw-bold mb-1" id="dashApptCount">0</h3>
      <div class="small text-muted"><a href="appointments.php" class="text-success fw-semibold">Manage bookings &rarr;</a></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="rf-card-beige p-4 h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-bold">Daily Reminder</span>
        <div class="rf-stat-icon bg-white"><i class="bi bi-alarm"></i></div>
      </div>
      <div class="fw-bold mb-1" id="dashReminderTitle">All caught up!</div>
      <div class="small text-muted" id="dashReminderSub">No pending serums today.</div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Latest Progress Photo</h5>
        <a href="clinical-gallery.php" class="small fw-bold text-success">Open Gallery</a>
      </div>
      <div id="dashLatestPhoto">
        <div class="rf-card-beige p-4 text-center text-muted small">No clinical photos uploaded yet.</div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Upcoming Appointments</h5>
        <a href="doctors.php" class="btn btn-sm btn-rf-primary">Book New</a>
      </div>
      <div id="dashUpcomingAppts" class="d-grid gap-2">
        <div class="text-muted small">Loading appointments...</div>
      </div>
    </div>
  </div>
</div>

<div class="rf-card p-4 mt-4">
  <h5 class="fw-bold mb-3">Quick Module Navigation</h5>
  <div class="row g-3">
    <?php
    $quick = [
      ['Diagnostic Quiz', '13-question hair risk test', 'diagnostic-quiz.php', 'bi-clipboard2-pulse'],
      ['4-Angle Gallery', 'Capture & compare angles', 'clinical-gallery.php', 'bi-camera'],
      ['Progress Timeline', 'Full longitudinal journey', 'progress-timeline.php', 'bi-graph-up-arrow'],
      ['Serum Calendar', 'Daily streaks & compliance', 'serum-calendar.php', 'bi-calendar3'],
      ['Doctor Directory', 'Browse verified experts', 'doctors.php', 'bi-person-badge'],
      ['My Profile', 'Medical & account history', 'profile.php', 'bi-person-circle'],
    ];
    foreach ($quick as [$t, $s, $href, $ic]): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="<?= $href ?>" class="rf-card-beige rf-card-hover p-3 d-block text-dark h-100">
          <i class="bi <?= $ic ?> fs-4 text-success"></i>
          <div class="fw-bold small mt-2"><?= $t ?></div>
          <div class="text-muted" style="font-size: 0.75rem;"><?= $s ?></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadPatientDashboard);

async function loadPatientDashboard() {
  try {
    const res = await RootifyAPI.request('patient/patient_dashboard.php');
    const d = res.data;
    document.getElementById('patWelcome').textContent = d.welcome_message;
    const prof = d.patient?.profile;
    document.getElementById('patProfileLine').textContent = prof
      ? `Age ${prof.age} • ${prof.gender} • Goal: ${prof.hair_goals || 'Hair Wellness'}`
      : d.patient.email;

    if (d.latest_assessment) {
      document.getElementById('dashRiskBadge').innerHTML = RootifyAPI.riskBadge(d.latest_assessment.risk_tier);
      document.getElementById('dashRiskScore').textContent =
        `Score: ${d.latest_assessment.total_score} / ${d.latest_assessment.max_score}`;
    } else {
      document.getElementById('dashRiskBadge').innerHTML = RootifyAPI.riskBadge(null);
      document.getElementById('dashRiskScore').textContent = 'Take your first 13-question assessment';
    }

    const tc = d.treatment_compliance || {};
    document.getElementById('dashCompliancePct').textContent = `${tc.compliance_percentage ?? 0}%`;
    document.getElementById('dashStreakLine').textContent =
      `Streak: ${tc.daily_streak ?? 0} days (${tc.completed_days ?? 0}/${tc.scheduled_days ?? 0})`;

    const reminders = d.daily_reminders || [];
    if (reminders.length) {
      document.getElementById('dashReminderTitle').textContent = `${reminders.length} Pending Today`;
      document.getElementById('dashReminderSub').innerHTML =
        `${RootifyAPI.escapeHtml(reminders[0].treatment_name)} &bull; <a href="serum-calendar.php" class="text-success fw-bold">Mark Done</a>`;
    }

    const photoBox = document.getElementById('dashLatestPhoto');
    if (d.latest_image) {
      photoBox.innerHTML = `
        <img src="${RootifyAPI.escapeHtml(d.latest_image.image_url)}" class="rf-thumb mb-2" alt="Latest hair progress">
        <div class="d-flex justify-content-between small">
          <span class="fw-bold">${RootifyAPI.escapeHtml(d.latest_image.angle)} View</span>
          <span class="text-muted">${RootifyAPI.escapeHtml(d.latest_image.capture_date)}</span>
        </div>
      `;
    }

    const appts = d.upcoming_appointments || [];
    document.getElementById('dashApptCount').textContent = appts.length;
    const apptEl = document.getElementById('dashUpcomingAppts');
    apptEl.innerHTML = appts.length ? appts.map(a => `
      <div class="rf-card-beige p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <div class="fw-bold">${RootifyAPI.escapeHtml(a.doctor_name)}</div>
          <div class="small text-muted">${RootifyAPI.escapeHtml(a.appointment_date)} at ${RootifyAPI.formatTime(a.start_time)} &bull; ${RootifyAPI.escapeHtml(a.clinic_name)}</div>
        </div>
        <div>${RootifyAPI.statusBadge(a.status)}</div>
      </div>
    `).join('') : '<div class="text-muted small py-3 text-center">No upcoming appointments. <a href="doctors.php" class="text-success fw-bold">Browse doctors</a>.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
