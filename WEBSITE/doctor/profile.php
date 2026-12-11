<?php
$portalRole = 'doctor';
$activeMenu = 'profile';
$pageTitle = 'Doctor Profile – ROOTIFY';
$pageHeading = 'Clinician Profile & Verification';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="rf-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Professional Details</h5>
        <span id="dpVerifBadge"></span>
      </div>
      <form id="docProfileForm">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-bold">Full Name</label><input type="text" id="dpName" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label small fw-bold">Phone</label><input type="text" id="dpPhone" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label small fw-bold">Qualification</label><input type="text" id="dpQual" class="form-control" required></div>
          <div class="col-md-6"><label class="form-label small fw-bold">Specialization</label><input type="text" id="dpSpec" class="form-control" required></div>
          <div class="col-md-4"><label class="form-label small fw-bold">Experience (Years)</label><input type="number" id="dpExp" class="form-control" min="0"></div>
          <div class="col-md-4"><label class="form-label small fw-bold">Consultation Fee (₹)</label><input type="number" id="dpFee" class="form-control" min="0"></div>
          <div class="col-md-4"><label class="form-label small fw-bold">License #</label><input type="text" id="dpLic" class="form-control" disabled></div>
          <div class="col-12"><label class="form-label small fw-bold">Clinic Name</label><input type="text" id="dpClinic" class="form-control" required></div>
          <div class="col-12"><label class="form-label small fw-bold">Clinic Address</label><input type="text" id="dpAddr" class="form-control"></div>
          <div class="col-12"><label class="form-label small fw-bold">Clinical Bio</label><textarea id="dpBio" class="form-control" rows="3"></textarea></div>
          <div class="col-12"><button type="submit" class="btn btn-rf-primary">Save Doctor Profile</button></div>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="rf-card p-4 mb-4">
      <h5 class="fw-bold mb-3">Profile Photo</h5>
      <div class="d-flex align-items-center gap-3 mb-3">
        <img id="dpImgPreview" src="" class="rounded-circle border d-none" style="width:72px;height:72px;object-fit:cover;">
        <div class="small text-muted" id="dpVerifNotes">Verification review notes appear here.</div>
      </div>
      <form id="docPhotoForm" enctype="multipart/form-data" class="d-flex gap-2">
        <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm" required>
        <button type="submit" class="btn btn-sm btn-rf-outline">Upload</button>
      </form>
    </div>

    <div class="rf-card p-4">
      <h5 class="fw-bold mb-3">Change Password</h5>
      <form id="docPasswordForm" class="d-grid gap-2">
        <input type="password" id="dpPwCurr" class="form-control" placeholder="Current password" required>
        <input type="password" id="dpPwNew" class="form-control" placeholder="New password (min 8 chars)" minlength="8" required>
        <input type="password" id="dpPwConf" class="form-control" placeholder="Confirm new password" minlength="8" required>
        <button type="submit" class="btn btn-rf-outline mt-1">Update Password</button>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', loadDocProfile);

async function loadDocProfile() {
  try {
    const res = await RootifyAPI.request('doctor/doctor_profile.php');
    const doc = res.data.doctor;
    const p = doc.profile || {};
    document.getElementById('dpName').value = doc.full_name || '';
    document.getElementById('dpPhone').value = doc.phone || '';
    document.getElementById('dpQual').value = p.qualification || '';
    document.getElementById('dpSpec').value = p.specialization || '';
    document.getElementById('dpExp').value = p.years_of_experience ?? 0;
    document.getElementById('dpFee').value = p.consultation_fee ?? 500;
    document.getElementById('dpLic').value = p.license_number || 'Pending';
    document.getElementById('dpClinic').value = p.clinic_name || '';
    document.getElementById('dpAddr').value = p.clinic_address || '';
    document.getElementById('dpBio').value = p.bio || '';
    document.getElementById('dpVerifBadge').innerHTML = RootifyAPI.statusBadge(p.verification_status || 'pending');
    document.getElementById('dpVerifNotes').textContent = p.reviewer_notes || 'Credential review record.';
    if (doc.profile_image_url) {
      const img = document.getElementById('dpImgPreview');
      img.src = doc.profile_image_url;
      img.classList.remove('d-none');
    }
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

document.getElementById('docProfileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('doctor/doctor_profile.php', {
      method: 'POST',
      body: {
        full_name: document.getElementById('dpName').value.trim(),
        phone: document.getElementById('dpPhone').value.trim(),
        qualification: document.getElementById('dpQual').value.trim(),
        specialization: document.getElementById('dpSpec').value.trim(),
        years_of_experience: Number(document.getElementById('dpExp').value),
        consultation_fee: Number(document.getElementById('dpFee').value),
        clinic_name: document.getElementById('dpClinic').value.trim(),
        clinic_address: document.getElementById('dpAddr').value.trim(),
        bio: document.getElementById('dpBio').value.trim(),
      },
    });
    RootifyAPI.showToast('Doctor profile updated!');
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});

document.getElementById('docPhotoForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('auth/profile.php', { method: 'POST', body: new FormData(e.target) });
    RootifyAPI.showToast('Profile image updated!');
    loadDocProfile();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  }
});

document.getElementById('docPasswordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    await RootifyAPI.request('auth/profile.php', {
      method: 'POST',
      body: {
        action: 'change_password',
        current_password: document.getElementById('dpPwCurr').value,
        new_password: document.getElementById('dpPwNew').value,
        confirm_password: document.getElementById('dpPwConf').value,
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
