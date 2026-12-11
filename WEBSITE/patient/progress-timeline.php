<?php
$portalRole = 'patient';
$activeMenu = 'timeline';
$pageTitle = 'Hair Progress Timeline – ROOTIFY';
$pageHeading = 'Visual Hair Progress Timeline';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="rf-card p-4 h-100">
      <div class="small text-muted fw-bold mb-1">Initial Assessment</div>
      <div id="tlInitial" class="small text-muted">No baseline yet</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="rf-card p-4 h-100">
      <div class="small text-muted fw-bold mb-1">Latest Assessment</div>
      <div id="tlLatest" class="small text-muted">No follow-up yet</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="rf-card-soft p-4 h-100">
      <div class="small text-muted fw-bold mb-1">Treatment Compliance</div>
      <h3 class="fw-bold mb-0" id="tlCompliance">--%</h3>
      <div class="small text-muted" id="tlStreak">Streak: -- days</div>
    </div>
  </div>
</div>

<div class="rf-card p-4 mb-4">
  <h5 class="fw-bold mb-3">Four-Angle Baseline vs Latest Comparison</h5>
  <div id="tlAngleCompare" class="row g-3">
    <div class="col-12 text-muted small">Loading comparison photos...</div>
  </div>
</div>

<div class="rf-card p-4">
  <h5 class="fw-bold mb-3">Chronological Care Milestones</h5>
  <div id="tlEventsList" class="d-grid gap-3">
    <div class="text-muted small">Loading timeline...</div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadPatientTimeline);

async function loadPatientTimeline() {
  try {
    const res = await RootifyAPI.request('doctor/get_patient_timeline.php');
    const d = res.data;

    if (d.initial_assessment) {
      document.getElementById('tlInitial').innerHTML = `
        <div class="mb-1">${RootifyAPI.riskBadge(d.initial_assessment.risk_tier)}</div>
        <div class="fw-bold">${d.initial_assessment.total_score}/${d.initial_assessment.max_score}</div>
        <div class="text-muted">${RootifyAPI.escapeHtml(d.initial_assessment.assessed_at)}</div>
      `;
    }
    if (d.latest_assessment) {
      document.getElementById('tlLatest').innerHTML = `
        <div class="mb-1">${RootifyAPI.riskBadge(d.latest_assessment.risk_tier)}</div>
        <div class="fw-bold">${d.latest_assessment.total_score}/${d.latest_assessment.max_score}</div>
        <div class="text-muted">${RootifyAPI.escapeHtml(d.latest_assessment.assessed_at)}</div>
      `;
    }

    const tc = d.treatment_compliance || {};
    document.getElementById('tlCompliance').textContent = `${tc.compliance_percentage ?? 0}%`;
    document.getElementById('tlStreak').textContent =
      `Streak: ${tc.daily_streak ?? 0} days (${tc.completed_days ?? 0}/${tc.scheduled_days ?? 0})`;

    const comps = d.angle_comparisons || {};
    const keys = Object.keys(comps);
    document.getElementById('tlAngleCompare').innerHTML = keys.length ? keys.map(k => {
      const c = comps[k];
      return `
        <div class="col-md-6">
          <div class="rf-card-beige p-3">
            <div class="fw-bold mb-2">${RootifyAPI.escapeHtml(c.angle)} View</div>
            <div class="row g-2">
              <div class="col-6">
                <img src="${RootifyAPI.escapeHtml(c.baseline.image_url)}" class="w-100 rounded-3" style="height:140px;object-fit:cover;">
                <div class="small text-muted mt-1">Baseline: ${RootifyAPI.escapeHtml(c.baseline.capture_date)}</div>
              </div>
              <div class="col-6">
                <img src="${RootifyAPI.escapeHtml(c.latest.image_url)}" class="w-100 rounded-3" style="height:140px;object-fit:cover;">
                <div class="small text-success fw-bold mt-1">Latest: ${RootifyAPI.escapeHtml(c.latest.capture_date)}</div>
              </div>
            </div>
          </div>
        </div>
      `;
    }).join('') : '<div class="col-12 text-muted small">Upload 4-angle photos to see side-by-side comparisons.</div>';

    const events = d.timeline_events || [];
    document.getElementById('tlEventsList').innerHTML = events.length ? events.map(ev => `
      <div class="rf-card-beige p-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
          <span class="fw-bold">${RootifyAPI.escapeHtml(ev.title)}</span>
          <span class="badge bg-white text-dark border">${RootifyAPI.escapeHtml(ev.date)}</span>
        </div>
        <div class="small text-muted">${RootifyAPI.escapeHtml(ev.summary)}</div>
        ${ev.images ? `<div class="d-flex flex-wrap gap-2 mt-2">${ev.images.map(im => `
          <img src="${RootifyAPI.escapeHtml(im.image_url)}" class="rounded-3 border" style="width:76px;height:76px;object-fit:cover;" title="${RootifyAPI.escapeHtml(im.angle)}">
        `).join('')}</div>` : ''}
      </div>
    `).join('') : '<div class="text-muted small">No timeline milestones recorded yet.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
