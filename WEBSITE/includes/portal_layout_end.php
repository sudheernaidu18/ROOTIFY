    </main>
  </div>
</div>

<!-- Notifications Modal -->
<div class="modal fade" id="rfNotifModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content border-0 rounded-4">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Notifications</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="rfNotifList">
        <div class="text-muted small">Loading notifications...</div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-sm btn-rf-outline" onclick="markAllNotifsRead()">Mark All Read</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="../js/rootify-api.js"></script>
<script>
const PORTAL_ROLE = <?= json_encode($portalRole ?? 'patient') ?>;
const CURRENT_USER = RootifyAPI.requireAuth(PORTAL_ROLE);

if (CURRENT_USER) {
  document.getElementById('rfSidebarUserName').textContent = CURRENT_USER.full_name || 'User';
  document.getElementById('rfSidebarUserEmail').textContent = CURRENT_USER.email || '';
  loadPortalNotifications();
}

async function loadPortalNotifications() {
  try {
    const res = await RootifyAPI.request('notifications.php');
    const countEl = document.getElementById('rfNotifCount');
    const listEl = document.getElementById('rfNotifList');
    const unread = res.data.unread_count || 0;
    if (unread > 0) {
      countEl.textContent = unread;
      countEl.classList.remove('d-none');
    } else {
      countEl.classList.add('d-none');
    }
    const items = res.data.notifications || [];
    listEl.innerHTML = items.length ? items.map(n => `
      <div class="p-3 mb-2 rounded-3 ${Number(n.is_read) === 0 ? 'rf-card-soft' : 'bg-light'}">
        <div class="d-flex justify-content-between">
          <strong class="small">${RootifyAPI.escapeHtml(n.title)}</strong>
          <span class="text-muted" style="font-size:0.75rem;">${RootifyAPI.escapeHtml(n.created_at)}</span>
        </div>
        <div class="small text-muted mt-1">${RootifyAPI.escapeHtml(n.message)}</div>
      </div>
    `).join('') : '<div class="text-muted small py-3 text-center">No notifications yet.</div>';
  } catch { /* silent */ }
}

async function markAllNotifsRead() {
  try {
    await RootifyAPI.request('notifications.php', { method: 'POST', body: {} });
    loadPortalNotifications();
  } catch (e) {
    RootifyAPI.showToast(e.message, 'error');
  }
}
</script>
</body>
</html>
