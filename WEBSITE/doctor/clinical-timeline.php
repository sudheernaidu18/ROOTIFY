<?php
$portalRole = 'doctor';
$activeMenu = 'timeline';
$pageTitle = 'Clinical Image Timeline – ROOTIFY';
$pageHeading = 'Clinical Hair Progress Timeline';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div class="d-flex align-items-center gap-2">
    <label class="small fw-bold mb-0">Authorized Patient:</label>
    <select id="ctPatientSelect" class="form-select form-select-sm w-auto" onchange="loadDoctorTimeline(this.value)"></select>
  </div>
</div>

<div id="ctContent">
  <div class="text-muted small">Loading patient timeline...</div>
</div>

<script>
const CT_PRE = new URLSearchParams(window.location.search).get('patient_id');

document.addEventListener('DOMContentLoaded', async () => {
  try {
    const res = await RootifyAPI.request('doctor/get_patients.php');
    const list = res.data.patients || [];
    const sel = document.getElementById('ctPatientSelect');
    if (!list.length) {
      document.getElementById('ctContent').innerHTML = '<div class="alert alert-info">No authorized patients available.</div>';
      return;
    }
    sel.innerHTML = list.map(p => `<option value="${p.id}">#${p.id} – ${RootifyAPI.escapeHtml(p.full_name)}</option>`).join('');
    const chosen = CT_PRE && list.some(p => String(p.id) === String(CT_PRE)) ? CT_PRE : list[0].id;
    sel.value = chosen;
    loadDoctorTimeline(chosen);
  } catch (e) {
    document.getElementById('ctContent').innerHTML = `<div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
});

async function loadDoctorTimeline(pid) {
  const box = document.getElementById('ctContent');
  box.innerHTML = '<div class="text-muted small">Loading clinical timeline...</div>';
  try {
    const res = await RootifyAPI.request(`doctor/get_patient_timeline.php?patient_id=${pid}`);
    const d = res.data;
    const comps = d.angle_comparisons || {};
    const keys = Object.keys(comps);

    box.innerHTML = `
      <div class="row g-4 mb-4">
        <div class="col-md-4"><div class="rf-card p-4 h-100">
          <div class="small text-muted fw-bold">Initial Assessment</div>
          ${d.initial_assessment ? `<div class="mt-2">${RootifyAPI.riskBadge(d.initial_assessment.risk_tier)}</div><div class="fw-bold mt-1">${d.initial_assessment.total_score}/${d.initial_assessment.max_score}</div>` : '<div class="text-muted small mt-2">None</div>'}
        </div></div>
        <div class="col-md-4"><div class="rf-card p-4 h-100">
          <div class="small text-muted fw-bold">Latest Assessment</div>
          ${d.latest_assessment ? `<div class="mt-2">${RootifyAPI.riskBadge(d.latest_assessment.risk_tier)}</div><div class="fw-bold mt-1">${d.latest_assessment.total_score}/${d.latest_assessment.max_score}</div>` : '<div class="text-muted small mt-2">None</div>'}
        </div></div>
        <div class="col-md-4"><div class="rf-card-soft p-4 h-100">
          <div class="small text-muted fw-bold">Serum Compliance</div>
          <h3 class="fw-bold mb-0 mt-1">${d.treatment_compliance?.compliance_percentage ?? 0}%</h3>
          <div class="small text-muted">Streak: ${d.treatment_compliance?.daily_streak ?? 0} days</div>
        </div></div>
      </div>

      <div class="rf-card p-4 mb-4">
        <h5 class="fw-bold mb-3">Multi-Date Image Comparison (Baseline vs Latest per Angle)</h5>
        <div class="row g-3">
          ${keys.length ? keys.map(k => {
            const c = comps[k];
            return `
              <div class="col-md-6">
                <div class="rf-card-beige p-3">
                  <div class="fw-bold mb-2">${RootifyAPI.escapeHtml(c.angle)} View</div>
                  <div class="row g-2">
                    <div class="col-6">
                      <img src="${RootifyAPI.escapeHtml(c.baseline.image_url)}" class="w-100 rounded-3" style="height:145px;object-fit:cover;">
                      <div class="small text-muted mt-1">Baseline: ${RootifyAPI.escapeHtml(c.baseline.capture_date)}</div>
                    </div>
                    <div class="col-6">
                      <img src="${RootifyAPI.escapeHtml(c.latest.image_url)}" class="w-100 rounded-3" style="height:145px;object-fit:cover;">
                      <div class="small text-success fw-bold mt-1">Latest: ${RootifyAPI.escapeHtml(c.latest.capture_date)}</div>
                    </div>
                  </div>
                </div>
              </div>
            `;
          }).join('') : '<div class="col-12 text-muted small">No clinical photographs uploaded yet.</div>'}
        </div>
      </div>

      <div class="rf-card p-4">
        <h5 class="fw-bold mb-3">Unified Clinical Timeline</h5>
        <div class="d-grid gap-3">
          ${(d.timeline_events || []).map(ev => `
            <div class="rf-card-beige p-3">
              <div class="d-flex justify-content-between mb-1">
                <strong>${RootifyAPI.escapeHtml(ev.title)}</strong>
                <span class="badge bg-white text-dark border">${RootifyAPI.escapeHtml(ev.date)}</span>
              </div>
              <div class="small text-muted">${RootifyAPI.escapeHtml(ev.summary)}</div>
              ${ev.images ? `<div class="d-flex flex-wrap gap-2 mt-2">${ev.images.map(im => `
                <img src="${RootifyAPI.escapeHtml(im.image_url)}" class="rounded-3 border" style="width:78px;height:78px;object-fit:cover;">
              `).join('')}</div>` : ''}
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
