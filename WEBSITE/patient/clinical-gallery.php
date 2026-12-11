<?php
$portalRole = 'patient';
$activeMenu = 'gallery';
$pageTitle = 'Four-Angle Clinical Gallery – ROOTIFY';
$pageHeading = 'Four-Angle Clinical Hair Gallery';
include __DIR__ . '/../includes/portal_layout_start.php';
?>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <div class="rf-card p-4 h-100">
      <h5 class="fw-bold mb-3">Upload Clinical Scalp Photo</h5>
      <form id="galleryUploadForm" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label small fw-bold">Clinical Angle *</label>
          <select id="galAngle" name="angle" class="form-select" required>
            <option value="Frontal">Frontal View</option>
            <option value="Left Lateral">Left Lateral View</option>
            <option value="Right Lateral">Right Lateral View</option>
            <option value="Vertex">Vertex (Top View)</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Capture Date *</label>
          <input type="date" id="galDate" name="capture_date" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Select Image (JPG, PNG, WEBP, max 5MB) *</label>
          <input type="file" id="galFile" name="image" accept="image/jpeg,image/png,image/webp" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Notes (Lighting / Routine)</label>
          <input type="text" id="galNotes" name="notes" class="form-control" placeholder="e.g. Natural daylight, week 4">
        </div>
        <button type="submit" class="btn btn-rf-primary w-100" id="galUploadBtn"><i class="bi bi-cloud-upload me-1"></i> Upload Photo</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="rf-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Before &amp; Latest Angle Comparison</h5>
        <a href="progress-timeline.php" class="small fw-bold text-success">View Full Timeline &rarr;</a>
      </div>
      <div id="galleryComparisons" class="row g-3">
        <div class="col-12 text-muted small">Upload images across the four angles to compare progress over time.</div>
      </div>
    </div>
  </div>
</div>

<div class="rf-card p-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <h5 class="fw-bold mb-0">Date-Wise Clinical Photo Archive</h5>
    <div class="d-flex gap-2">
      <select id="galFilterAngle" class="form-select form-select-sm" onchange="loadGalleryImages()">
        <option value="">All 4 Angles</option>
        <option value="Frontal">Frontal</option>
        <option value="Left Lateral">Left Lateral</option>
        <option value="Right Lateral">Right Lateral</option>
        <option value="Vertex">Vertex</option>
      </select>
    </div>
  </div>
  <div id="galleryByDateWrap" class="d-grid gap-4">
    <div class="text-muted small">Loading gallery...</div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('galDate').value = new Date().toISOString().split('T')[0];
  loadGalleryImages();
});

document.getElementById('galleryUploadForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('galUploadBtn');
  btn.disabled = true;
  try {
    const fd = new FormData(e.target);
    await RootifyAPI.request('gallery/upload_image.php', {
      method: 'POST',
      body: fd,
    });
    RootifyAPI.showToast('Clinical photo uploaded!');
    e.target.reset();
    document.getElementById('galDate').value = new Date().toISOString().split('T')[0];
    await loadGalleryImages();
  } catch (err) {
    RootifyAPI.showToast(err.message, 'error');
  } finally {
    btn.disabled = false;
  }
});

async function loadGalleryImages() {
  try {
    const angle = encodeURIComponent(document.getElementById('galFilterAngle').value);
    const res = await RootifyAPI.request(`gallery/get_images.php?angle=${angle}`);
    const comps = res.data.comparisons || {};
    const compKeys = Object.keys(comps);

    document.getElementById('galleryComparisons').innerHTML = compKeys.length ? compKeys.map(k => {
      const c = comps[k];
      return `
        <div class="col-md-6">
          <div class="rf-card-beige p-3">
            <div class="fw-bold small mb-2">${RootifyAPI.escapeHtml(c.angle)} (${c.count} photo${c.count > 1 ? 's' : ''})</div>
            <div class="row g-2">
              <div class="col-6">
                <img src="${RootifyAPI.escapeHtml(c.earliest.image_url)}" class="w-100 rounded-3" style="height:105px;object-fit:cover;">
                <div class="text-muted mt-1" style="font-size:0.72rem;">First: ${RootifyAPI.escapeHtml(c.earliest.capture_date)}</div>
              </div>
              <div class="col-6">
                <img src="${RootifyAPI.escapeHtml(c.latest.image_url)}" class="w-100 rounded-3" style="height:105px;object-fit:cover;">
                <div class="text-success fw-bold mt-1" style="font-size:0.72rem;">Latest: ${RootifyAPI.escapeHtml(c.latest.capture_date)}</div>
              </div>
            </div>
          </div>
        </div>
      `;
    }).join('') : '<div class="col-12 text-muted small">No images uploaded yet.</div>';

    const groups = res.data.by_date || [];
    document.getElementById('galleryByDateWrap').innerHTML = groups.length ? groups.map(g => `
      <div>
        <h6 class="fw-bold text-success mb-2"><i class="bi bi-calendar-event me-1"></i>${RootifyAPI.escapeHtml(g.capture_date)}</h6>
        <div class="row g-3">
          ${g.images.map(img => `
            <div class="col-sm-6 col-md-4 col-lg-3">
              <div class="rf-card p-2 h-100 d-flex flex-column">
                <img src="${RootifyAPI.escapeHtml(img.image_url)}" class="rf-thumb mb-2" alt="${RootifyAPI.escapeHtml(img.angle)}">
                <div class="px-1 flex-grow-1">
                  <div class="fw-bold small">${RootifyAPI.escapeHtml(img.angle)} View</div>
                  <div class="text-muted small">${RootifyAPI.escapeHtml(img.notes || 'No notes')}</div>
                </div>
                <div class="p-1 pt-2 d-flex justify-content-end">
                  <button class="btn btn-sm btn-outline-danger" onclick="deleteGalleryImg(${img.id})"><i class="bi bi-trash"></i></button>
                </div>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    `).join('') : '<div class="text-muted small py-3 text-center">No photos found for the selected filter.</div>';
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}

async function deleteGalleryImg(id) {
  if (!confirm('Delete this clinical image permanently?')) return;
  try {
    await RootifyAPI.request('gallery/delete_image.php', { method: 'POST', body: { image_id: id } });
    RootifyAPI.showToast('Image deleted.');
    loadGalleryImages();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>

<?php include __DIR__ . '/../includes/portal_layout_end.php'; ?>
