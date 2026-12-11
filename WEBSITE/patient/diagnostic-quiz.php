<?php
$portalRole = 'patient';
$activeMenu = 'diagnostic';
$pageTitle = 'Hair Diagnostic Quiz – ROOTIFY';
$pageHeading = 'AI Hair Diagnostic Engine (13 Questions)';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="rf-disclaimer mb-4">
  <i class="bi bi-exclamation-circle-fill text-success me-2"></i>
  <strong>Preliminary Assessment Disclaimer:</strong> This is a transparent rule-based hair wellness risk assessment, <strong>not a medical diagnosis</strong>. Patients should always consult a qualified dermatologist for clinical evaluation.
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="rf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">13-Point Diagnostic Questionnaire</h5>
        <span class="rf-pill" id="quizProgress">0 / 13 Answered</span>
      </div>
      <form id="diagnosticQuizForm">
        <div id="quizQuestionsContainer" class="d-grid gap-3">
          <div class="text-muted small">Loading 13 diagnostic questions from backend...</div>
        </div>
        <div class="mt-4 d-flex gap-2">
          <button type="submit" class="btn btn-rf-primary px-4" id="quizSubmitBtn">Calculate Risk Score &amp; Save</button>
          <button type="reset" class="btn btn-rf-beige">Reset Form</button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="rf-card p-4 mb-4 d-none" id="latestResultCard">
      <h5 class="fw-bold mb-3">Assessment Result</h5>
      <div class="mb-2" id="resTierBadge"></div>
      <h2 class="fw-bold mb-2" id="resScoreText">-- / 39</h2>
      <p class="small text-muted" id="resExplanation"></p>
      <div class="rf-card-soft p-3 small mb-3" id="resRecommendations"></div>
      <div class="small text-muted" id="resDisclaimer"></div>
    </div>

    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Previous Assessments</h5>
      <div id="assessmentHistoryList" class="d-grid gap-2">
        <div class="text-muted small">Loading history...</div>
      </div>
    </div>
  </div>
</div>

<script>
let QUIZ_QUESTIONS = [];

document.addEventListener('DOMContentLoaded', async () => {
  await Promise.all([loadQuestions(), loadAssessmentHistory()]);
});

async function loadQuestions() {
  try {
    const res = await RootifyAPI.request('patient/submit_assessment.php');
    QUIZ_QUESTIONS = res.data.questions || [];
    const wrap = document.getElementById('quizQuestionsContainer');
    wrap.innerHTML = QUIZ_QUESTIONS.map(q => `
      <div class="rf-card-beige p-3">
        <div class="fw-bold mb-2">${q.number}. ${RootifyAPI.escapeHtml(q.question)}</div>
        <div class="row g-2">
          ${q.options.map(opt => `
            <div class="col-md-6">
              <label class="d-flex align-items-center gap-2 bg-white p-2 rounded-3 border cursor-pointer small h-100">
                <input type="radio" name="q_${q.number}" value="${RootifyAPI.escapeHtml(opt.key)}" required onchange="updateQuizCount()">
                <span>${RootifyAPI.escapeHtml(opt.label)}</span>
              </label>
            </div>
          `).join('')}
        </div>
      </div>
    `).join('');
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

function updateQuizCount() {
  let answered = 0;
  QUIZ_QUESTIONS.forEach(q => {
    if (document.querySelector(`input[name="q_${q.number}"]:checked`)) answered++;
  });
  document.getElementById('quizProgress').textContent = `${answered} / ${QUIZ_QUESTIONS.length} Answered`;
}

document.getElementById('diagnosticQuizForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const answers = [];
  for (const q of QUIZ_QUESTIONS) {
    const checked = document.querySelector(`input[name="q_${q.number}"]:checked`);
    if (!checked) {
      RootifyAPI.showToast(`Please answer question ${q.number}.`, 'warning');
      return;
    }
    answers.push({ question_number: q.number, selected_option: checked.value });
  }

  const btn = document.getElementById('quizSubmitBtn');
  btn.disabled = true;
  try {
    const res = await RootifyAPI.request('patient/submit_assessment.php', {
      method: 'POST',
      body: { answers },
    });
    showAssessmentResult(res.data);
    RootifyAPI.showToast('Diagnostic assessment saved!');
    await loadAssessmentHistory();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  } finally {
    btn.disabled = false;
  }
});

function showAssessmentResult(d) {
  const card = document.getElementById('latestResultCard');
  card.classList.remove('d-none');
  document.getElementById('resTierBadge').innerHTML = RootifyAPI.riskBadge(d.risk_tier);
  document.getElementById('resScoreText').textContent = `${d.total_score} / ${d.max_score}`;
  document.getElementById('resExplanation').textContent = d.explanation;
  document.getElementById('resRecommendations').innerHTML = `<strong>Wellness Guidance:</strong> ${RootifyAPI.escapeHtml(d.recommendations)}`;
  document.getElementById('resDisclaimer').textContent = d.disclaimer || '';
}

async function loadAssessmentHistory() {
  try {
    const res = await RootifyAPI.request('patient/assessment_history.php');
    const items = res.data.assessments || [];
    const el = document.getElementById('assessmentHistoryList');
    if (items.length && document.getElementById('latestResultCard').classList.contains('d-none')) {
      showAssessmentResult(items[0]);
    }
    el.innerHTML = items.length ? items.map(a => `
      <div class="rf-card-beige p-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          ${RootifyAPI.riskBadge(a.risk_tier)}
          <span class="fw-bold small">${a.total_score}/${a.max_score}</span>
        </div>
        <div class="small text-muted">${RootifyAPI.escapeHtml(a.assessed_at)}</div>
      </div>
    `).join('') : '<div class="text-muted small">No previous assessments yet.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
