<?php
$portalRole = 'doctor';
$activeMenu = 'diagnostics';
$pageTitle = 'Diagnostic Results – ROOTIFY';
$pageHeading = 'Patient Diagnostic Results (13 Questions)';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div class="d-flex align-items-center gap-2">
    <label class="small fw-bold mb-0">Authorized Patient:</label>
    <select id="drPatientSelect" class="form-select form-select-sm w-auto" onchange="loadDiagResults(this.value)"></select>
  </div>
</div>

<div id="drContainer" class="d-grid gap-4">
  <div class="text-muted small">Loading diagnostic results...</div>
</div>

<script>
const DR_PRE = new URLSearchParams(window.location.search).get('patient_id');

document.addEventListener('DOMContentLoaded', async () => {
  try {
    const res = await RootifyAPI.request('doctor/get_patients.php');
    const list = res.data.patients || [];
    const sel = document.getElementById('drPatientSelect');
    if (!list.length) {
      document.getElementById('drContainer').innerHTML = '<div class="alert alert-info">No authorized patients available.</div>';
      return;
    }
    sel.innerHTML = list.map(p => `<option value="${p.id}">#${p.id} – ${RootifyAPI.escapeHtml(p.full_name)}</option>`).join('');
    const chosen = DR_PRE && list.some(p => String(p.id) === String(DR_PRE)) ? DR_PRE : list[0].id;
    sel.value = chosen;
    loadDiagResults(chosen);
  } catch (e) {
    document.getElementById('drContainer').innerHTML = `<div class="alert alert-warning">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
});

async function loadDiagResults(pid) {
  const box = document.getElementById('drContainer');
  box.innerHTML = '<div class="text-muted small">Loading...</div>';
  try {
    const res = await RootifyAPI.request(`doctor/get_patient_details.php?patient_id=${pid}`);
    const assessments = res.data.assessments || [];
    if (!assessments.length) {
      box.innerHTML = '<div class="rf-card p-4 text-muted">This patient has not completed the 13-question diagnostic quiz yet.</div>';
      return;
    }
    box.innerHTML = assessments.map((a, idx) => `
      <div class="rf-card p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <div>
            <h5 class="fw-bold mb-0">${idx === 0 ? 'Latest Assessment' : 'Historical Assessment'} (${RootifyAPI.escapeHtml(a.assessed_at)})</h5>
            <div class="small text-muted">${RootifyAPI.escapeHtml(a.explanation)}</div>
          </div>
          <div class="text-end">
            ${RootifyAPI.riskBadge(a.risk_tier)}
            <div class="fw-bold mt-1">${a.total_score} / ${a.max_score} pts</div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>#</th><th>Factor</th><th>Patient Answer</th><th>Points</th></tr></thead>
            <tbody>
              ${(a.answers || []).map(ans => `
                <tr>
                  <td>${ans.question_number}</td>
                  <td class="fw-semibold">${RootifyAPI.escapeHtml(ans.question_text)}</td>
                  <td>${RootifyAPI.escapeHtml(ans.option_label)}</td>
                  <td><span class="badge bg-light text-dark border">${ans.score_points} / 3</span></td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `).join('');
  } catch (e) {
    box.innerHTML = `<div class="alert alert-danger">${RootifyAPI.escapeHtml(e.message)}</div>`;
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
