<?php
$portalRole = 'patient';
$activeMenu = 'profile';
$pageTitle = 'Patient Profile – ROOTIFY';
$pageHeading = 'My Profile & Health Records';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="rf-card p-4 mb-4">
      <h5 class="fw-bold mb-3">Personal &amp; Medical Profile</h5>
      <form id="patientProfileForm">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-bold">Full Name</label>
            <input type="text" id="ppName" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold">Phone</label>
            <input type="text" id="ppPhone" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Age</label>
            <input type="number" id="ppAge" class="form-control" min="12" max="120">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Gender</label>
            <select id="ppGender" class="form-select">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
              <option value="Prefer not to say">Prefer not to say</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Blood Group</label>
            <input type="text" id="ppBlood" class="form-control" placeholder="e.g. B+">
          </div>
          <div class="col-12">
            <label class="form-label small fw-bold">Hair Wellness Goals</label>
            <input type="text" id="ppGoals" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label small fw-bold">Medical History</label>
            <textarea id="ppHistory" class="form-control" rows="2"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label small fw-bold">Allergies</label>
            <input type="text" id="ppAllergies" class="form-control">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-rf-primary">Save Profile Changes</button>
          </div>
        </div>
      </form>
    </div>

    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Change Password</h5>
      <form id="patientPasswordForm" class="d-grid gap-3">
        <div>
          <label class="form-label small fw-bold">Current Password</label>
          <input type="password" id="pwCurrent" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-bold">New Password (min 8 chars)</label>
          <input type="password" id="pwNew" class="form-control" minlength="8" required>
        </div>
        <div>
          <label class="form-label small fw-bold">Confirm New Password</label>
          <input type="password" id="pwConfirm" class="form-control" minlength="8" required>
        </div>
        <div>
          <button type="submit" class="btn btn-rf-outline">Update Password</button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="rf-card p-4 mb-4">
      <h5 class="fw-bold mb-3">Record Summaries</h5>
      <div class="row g-3" id="profileSummaryStats">
        <div class="col-6"><div class="rf-card-beige p-3"><div class="small text-muted">Assessments</div><h4 class="fw-bold mb-0" id="sumAssess">--</h4></div></div>
        <div class="col-6"><div class="rf-card-beige p-3"><div class="small text-muted">Clinical Photos</div><h4 class="fw-bold mb-0" id="sumPhotos">--</h4></div></div>
        <div class="col-6"><div class="rf-card-beige p-3"><div class="small text-muted">Appointments</div><h4 class="fw-bold mb-0" id="sumAppts">--</h4></div></div>
        <div class="col-6"><div class="rf-card-beige p-3"><div class="small text-muted">Active Serums</div><h4 class="fw-bold mb-0" id="sumTreat">--</h4></div></div>
      </div>
    </div>

    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Recent History Links</h5>
      <div class="d-grid gap-2">
        <a href="diagnostic-quiz.php" class="rf-card-beige p-3 d-flex justify-content-between text-dark">
          <span class="fw-semibold">Hair Assessment History</span><i class="bi bi-arrow-right"></i>
        </a>
        <a href="clinical-gallery.php" class="rf-card-beige p-3 d-flex justify-content-between text-dark">
          <span class="fw-semibold">Clinical Image History</span><i class="bi bi-arrow-right"></i>
        </a>
        <a href="appointments.php" class="rf-card-beige p-3 d-flex justify-content-between text-dark">
          <span class="fw-semibold">Appointment History</span><i class="bi bi-arrow-right"></i>
        </a>
        <a href="serum-calendar.php" class="rf-card-beige p-3 d-flex justify-content-between text-dark">
          <span class="fw-semibold">Treatment &amp; Serum History</span><i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <button class="btn btn-outline-danger w-100 mt-4" onclick="RootifyAPI.logout()">
        <i class="bi bi-box-arrow-right me-1"></i> Logout from ROOTIFY
      </button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadProfileData);

async function loadProfileData() {
  try {
    const [profRes, assessRes, imgRes, apptRes, compRes] = await Promise.all([
      RootifyAPI.request('auth/profile.php'),
      RootifyAPI.request('patient/assessment_history.php'),
      RootifyAPI.request('gallery/get_images.php'),
      RootifyAPI.request('appointments/appointment_history.php'),
      RootifyAPI.request('treatments/get_compliance.php'),
    ]);

    const u = profRes.data.user;
    const p = u.profile || {};
    document.getElementById('ppName').value = u.full_name || '';
    document.getElementById('ppPhone').value = u.phone || '';
    document.getElementById('ppAge').value = p.age || '';
    document.getElementById('ppGender').value = p.gender || 'Male';
    document.getElementById('ppBlood').value = p.blood_group || '';
    document.getElementById('ppGoals').value = p.hair_goals || '';
    document.getElementById('ppHistory').value = p.medical_history || '';
    document.getElementById('ppAllergies').value = p.allergies || '';

    document.getElementById('sumAssess').textContent = assessRes.data.total_count ?? 0;
    document.getElementById('sumPhotos').textContent = imgRes.data.total_count ?? 0;
    document.getElementById('sumAppts').textContent = apptRes.data.total_count ?? 0;
    document.getElementById('sumTreat').textContent = (compRes.data.treatments || []).length;
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

document.getElementById('patientProfileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('patient/update_profile.php', {
      method: 'POST',
      body: {
        full_name: document.getElementById('ppName').value.trim(),
        phone: document.getElementById('ppPhone').value.trim(),
        age: Number(document.getElementById('ppAge').value),
        gender: document.getElementById('ppGender').value,
        blood_group: document.getElementById('ppBlood').value.trim(),
        hair_goals: document.getElementById('ppGoals').value.trim(),
        medical_history: document.getElementById('ppHistory').value.trim(),
        allergies: document.getElementById('ppAllergies').value.trim(),
      },
    });
    RootifyAPI.showToast('Profile updated!');
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});

document.getElementById('patientPasswordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('auth/profile.php', {
      method: 'POST',
      body: {
        action: 'change_password',
        current_password: document.getElementById('pwCurrent').value,
        new_password: document.getElementById('pwNew').value,
        confirm_password: document.getElementById('pwConfirm').value,
      },
    });
    RootifyAPI.showToast('Password updated!');
    e.target.reset();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
