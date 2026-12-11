/**
 * ROOTIFY - Shared Frontend API Client & UI Utilities
 * Communicates with the shared PHP REST API backend used by both Website & Android App.
 */

const RootifyAPI = (() => {
  const STORAGE_TOKEN = 'rootify_jwt_token';
  const STORAGE_USER = 'rootify_user_data';

  function resolveApiBase() {
    const path = window.location.pathname.replace(/\\/g, '/');
    const idx = path.indexOf('/WEBSITE/');
    if (idx !== -1) {
      return window.location.origin + path.substring(0, idx) + '/BACKEND/api';
    }
    return window.location.origin + '/ROOTIFY/BACKEND/api';
  }

  function resolveWebsiteRoot() {
    const path = window.location.pathname.replace(/\\/g, '/');
    const idx = path.indexOf('/WEBSITE/');
    if (idx !== -1) {
      return path.substring(0, idx) + '/WEBSITE';
    }
    return '/ROOTIFY/WEBSITE';
  }

  const API_BASE = resolveApiBase();
  const WEB_ROOT = resolveWebsiteRoot();

  function getToken() {
    return localStorage.getItem(STORAGE_TOKEN) || '';
  }

  function getUser() {
    try {
      const raw = localStorage.getItem(STORAGE_USER);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  function setAuth(token, user) {
    if (token) localStorage.setItem(STORAGE_TOKEN, token);
    if (user) localStorage.setItem(STORAGE_USER, JSON.stringify(user));
  }

  function clearAuth() {
    localStorage.removeItem(STORAGE_TOKEN);
    localStorage.removeItem(STORAGE_USER);
  }

  async function request(endpoint, options = {}) {
    const url = `${API_BASE}/${endpoint.replace(/^\//, '')}`;
    const headers = new Headers(options.headers || {});
    const token = getToken();
    if (token) {
      headers.set('Authorization', `Bearer ${token}`);
    }

    let body = options.body;
    if (body && !(body instanceof FormData) && typeof body === 'object') {
      headers.set('Content-Type', 'application/json');
      body = JSON.stringify(body);
    }

    const res = await fetch(url, {
      method: options.method || 'GET',
      headers,
      body,
    });

    let json = null;
    try {
      json = await res.json();
    } catch {
      throw new Error(`Unexpected server response (HTTP ${res.status})`);
    }

    if (res.status === 401 && !options.skipAuthRedirect) {
      clearAuth();
      window.location.href = `${WEB_ROOT}/auth/login.php`;
      throw new Error(json.message || 'Session expired');
    }

    if (!res.ok || !json.success) {
      const err = new Error(json.message || `Request failed (${res.status})`);
      err.status = res.status;
      err.errors = json.errors || {};
      throw err;
    }

    return json;
  }

  function requireAuth(expectedRole) {
    const token = getToken();
    const user = getUser();
    if (!token || !user) {
      window.location.href = `${WEB_ROOT}/auth/login.php`;
      return null;
    }
    if (expectedRole && user.role !== expectedRole) {
      window.location.href = user.role === 'doctor'
        ? `${WEB_ROOT}/doctor/dashboard.php`
        : `${WEB_ROOT}/patient/dashboard.php`;
      return null;
    }
    return user;
  }

  async function logout() {
    try {
      await request('auth/logout.php', { method: 'POST', skipAuthRedirect: true });
    } catch {
      // ignore network error during logout
    }
    clearAuth();
    window.location.href = `${WEB_ROOT}/auth/login.php`;
  }

  function showToast(message, type = 'success') {
    let container = document.getElementById('rf-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'rf-toast-container';
      container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      container.style.zIndex = '1090';
      document.body.appendChild(container);
    }

    const bgClass = type === 'error'
      ? 'bg-danger text-white'
      : type === 'warning'
        ? 'bg-warning text-dark'
        : 'text-white';
    const style = type === 'success' ? 'background-color: #1B4D3E;' : '';

    const el = document.createElement('div');
    el.className = `toast align-items-center border-0 shadow ${bgClass}`;
    if (style) el.setAttribute('style', style);
    el.setAttribute('role', 'alert');
    el.innerHTML = `
      <div class="d-flex">
        <div class="toast-body fw-semibold">${escapeHtml(message)}</div>
        <button type="button" class="btn-close ${type === 'warning' ? '' : 'btn-close-white'} me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    `;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 3800 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function riskBadge(tier) {
    const t = String(tier || '').toLowerCase();
    if (t === 'low') return '<span class="rf-badge rf-badge-low"><i class="bi bi-shield-check"></i> Low Risk</span>';
    if (t === 'moderate') return '<span class="rf-badge rf-badge-moderate"><i class="bi bi-exclamation-circle"></i> Moderate Risk</span>';
    if (t === 'high') return '<span class="rf-badge rf-badge-high"><i class="bi bi-exclamation-triangle"></i> High Risk</span>';
    return '<span class="rf-badge rf-badge-pending">Not Assessed</span>';
  }

  function statusBadge(status) {
    const s = String(status || 'Pending');
    const cls = `rf-badge-${s.toLowerCase()}`;
    return `<span class="rf-badge ${cls}">${escapeHtml(s)}</span>`;
  }

  function formatTime(t) {
    if (!t) return '';
    return String(t).substring(0, 5);
  }

  return {
    API_BASE,
    WEB_ROOT,
    getToken,
    getUser,
    setAuth,
    clearAuth,
    request,
    requireAuth,
    logout,
    showToast,
    escapeHtml,
    riskBadge,
    statusBadge,
    formatTime,
  };
})();
