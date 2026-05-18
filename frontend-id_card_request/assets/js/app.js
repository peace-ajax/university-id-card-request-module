(() => {
  const STORAGE_KEYS = {
    token: 'portal_access_token',
    user: 'portal_user',
    role: 'portal_role',
  };

  function readMeta(name) {
    const meta = document.querySelector(`meta[name="${name}"]`);
    return meta ? meta.content : '';
  }

  function apiBase() {
    const raw = readMeta('api-base');
    return raw ? raw.replace(/\/$/, '') : '';
  }

  function normalizeRoleName(roleName) {
    const normalized = String(roleName || '').trim().toLowerCase();
    if (normalized === 'student affairs officer') return 'student_affairs';
    if (normalized === 'csis officer') return 'csis';
    return 'student';
  }

  function primaryRoleFromUser(user) {
    const roles = (user && user.roles) || [];
    for (const row of roles) {
      const roleName = row?.role?.role_name ?? row?.role_name ?? null;
      if (roleName) return normalizeRoleName(roleName);
    }
    return 'student';
  }

  function getStoredToken() {
    return sessionStorage.getItem(STORAGE_KEYS.token) || '';
  }

  function setStoredAuth({ token, user }) {
    if (token) sessionStorage.setItem(STORAGE_KEYS.token, token);
    if (user) sessionStorage.setItem(STORAGE_KEYS.user, JSON.stringify(user));
    if (user) sessionStorage.setItem(STORAGE_KEYS.role, primaryRoleFromUser(user));
  }

  function clearStoredAuth() {
    sessionStorage.removeItem(STORAGE_KEYS.token);
    sessionStorage.removeItem(STORAGE_KEYS.user);
    sessionStorage.removeItem(STORAGE_KEYS.role);
  }

  function currentTokenFallback() {
    // Prefer JS sessionStorage. Fallback to server-rendered meta for gradual migration.
    return getStoredToken() || readMeta('portal-token') || '';
  }

  window.PortalAuth = {
    keys: STORAGE_KEYS,
    getToken: currentTokenFallback,
    setAuth: setStoredAuth,
    clear: clearStoredAuth,
    getRole: () => sessionStorage.getItem(STORAGE_KEYS.role) || '',
    getUser: () => {
      const raw = sessionStorage.getItem(STORAGE_KEYS.user);
      if (!raw) return null;
      try {
        return JSON.parse(raw);
      } catch {
        return null;
      }
    },
    primaryRoleFromUser,
  };

  window.PortalApi = class PortalApi {
    constructor() {
      this.base = apiBase();
    }

    async request(path, { method = 'GET', json = null, formData = null, token = null } = {}) {
      const headers = { Accept: 'application/json' };
      const options = { method, headers };
      const authToken = token ?? currentTokenFallback();

      if (authToken) headers.Authorization = `Bearer ${authToken}`;

      if (json !== null) {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(json);
      } else if (formData !== null) {
        // Let the browser set the boundary for multipart/form-data
        options.body = formData;
      }

      const url = `${this.base}/${String(path).replace(/^\/+/, '')}`;
      const response = await fetch(url, options);
      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        const message = data?.message || `Request failed (${response.status}).`;
        const err = new Error(message);
        err.status = response.status;
        err.data = data;
        throw err;
      }

      return data;
    }

    get(path) {
      return this.request(path, { method: 'GET' });
    }

    post(path, json) {
      return this.request(path, { method: 'POST', json });
    }

    patch(path, json = {}) {
      return this.request(path, { method: 'PATCH', json });
    }

    upload(path, formData) {
      return this.request(path, { method: 'POST', formData });
    }
  };

  window.portalApi = () => new window.PortalApi();
})();

document.addEventListener('DOMContentLoaded', () => {
  const api = window.portalApi ? window.portalApi() : null;
  const portalProfileMeta = document.querySelector('meta[name="portal-profile"]')?.content || '';
  const path = window.location.pathname || '';
  const isLoginPage = path.endsWith('/login.php') || path.endsWith('\\login.php') || path.endsWith('login.php');

  // Basic auth guard for JS-heavy mode: if no token is present, bounce to login.
  // (Keeps PHP pages as a shell while auth is handled in the browser.)
  if (!isLoginPage) {
    const token = window.PortalAuth?.getToken?.() || '';
    if (!token) {
      window.location.href = 'login.php';
      return;
    }
  }

  function readPortalProfile() {
    if (!portalProfileMeta) return {};
    try {
      return JSON.parse(portalProfileMeta) || {};
    } catch {
      return {};
    }
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  function formatPortalDatetime(dateTime) {
    if (!dateTime) return 'Pending';
    const date = new Date(dateTime);
    if (Number.isNaN(date.getTime())) return 'Pending';
    return date.toLocaleString(undefined, { year: 'numeric', month: 'short', day: '2-digit', hour: 'numeric', minute: '2-digit' });
  }

  // Login submission is intentionally handled by PHP to establish server session auth.

  // Logout: clear stored token for JS-heavy sessions.
  const logoutLink = document.querySelector('a[href$="logout.php"]');
  if (logoutLink) {
    logoutLink.addEventListener('click', () => {
      window.PortalAuth?.clear?.();
    });
  }

  // Notifications panel (JS refresh): keeps the UI looking correct while moving data loading to the API.
  async function refreshNotifications() {
    if (!api) return;
    const panel = document.querySelector('[data-notifications-panel]');
    if (!panel) return;

    const profile = readPortalProfile();
    const recipientId = profile?.reg_number;
    if (!recipientId) return;

    try {
      const result = await api.get(`notifications?recipient_id=${encodeURIComponent(String(recipientId))}`);
      const notifications = Array.isArray(result?.data) ? result.data : [];
      const list = panel.querySelector('[data-notifications-list]');
      const empty = panel.querySelector('[data-notifications-empty]');

      if (notifications.length === 0) {
        if (list) list.remove();
        if (empty) {
          empty.textContent = 'No portal notifications at the moment.';
        } else {
          const div = document.createElement('div');
          div.className = 'empty-state';
          div.setAttribute('data-notifications-empty', '');
          div.textContent = 'No portal notifications at the moment.';
          panel.appendChild(div);
        }
        return;
      }

      if (empty) empty.remove();

      const container = list || (() => {
        const div = document.createElement('div');
        div.className = 'notification-list';
        div.setAttribute('data-notifications-list', '');
        panel.appendChild(div);
        return div;
      })();

      container.innerHTML = notifications.slice(0, 4).map((n) => {
        return `
          <div class="notification-item">
            <div class="notification-item__title">${escapeHtml(n?.subject || 'Portal update')}</div>
            <div class="notification-item__body">${escapeHtml(n?.body || '')}</div>
            <div class="notification-item__time">${escapeHtml(formatPortalDatetime(n?.created_at || ''))}</div>
          </div>
        `;
      }).join('');
    } catch {
      // Keep existing server-rendered panel if API refresh fails.
    }
  }

  // Application queues (JS refresh): progressively replace PHP-rendered lists.
  function renderApplicationItems(applications) {
    return applications.map((a) => {
      const ref = a?.reference_number || '';
      const type = a?.application_type ? String(a.application_type).replaceAll('_', ' ') : '';
      const submittedAt = a?.submitted_at || '';
      const status = a?.status || '';
      return `
        <div class="queue-item">
          <div class="queue-item__title">${escapeHtml(ref)}</div>
          <div class="queue-item__body">${escapeHtml(type)} | ${escapeHtml(formatPortalDatetime(submittedAt))}</div>
          <div style="margin-top: 8px;"><span class="status-pill status-pill--${escapeHtml(String(status).replaceAll('_', '-'))}">${escapeHtml(String(status).replaceAll('_', ' '))}</span></div>
        </div>
      `;
    }).join('');
  }

  async function refreshStudentHistory() {
    if (!api) return;
    const container = document.querySelector('[data-student-application-history]');
    if (!container) return;

    const profile = readPortalProfile();
    const matric = profile?.matric_number;
    if (!matric) return;

    try {
      const result = await api.get(`applications?matric=${encodeURIComponent(String(matric))}`);
      const applications = Array.isArray(result?.data) ? result.data : [];
      if (applications.length === 0) return;
      container.innerHTML = renderApplicationItems(applications);
    } catch {
      // Keep server-rendered content.
    }
  }

  async function refreshReviewQueue() {
    if (!api) return;
    const container = document.querySelector('[data-review-queue]');
    if (!container) return;

    try {
      const result = await api.get('applications?status=submitted');
      const applications = Array.isArray(result?.data) ? result.data : [];
      if (applications.length === 0) return;
      // This queue uses <a> links in PHP; for now keep the current links if present.
      container.innerHTML = applications.map((a) => {
        const id = a?.application_id ?? 0;
        const name = `${a?.student?.user?.first_name || ''} ${a?.student?.user?.last_name || ''}`.trim();
        const matric = a?.student?.matric_number || '';
        const type = a?.application_type ? String(a.application_type).replaceAll('_', ' ') : '';
        return `
          <a class="queue-item" href="administration.php?page=review-dashboard&application_id=${encodeURIComponent(String(id))}">
            <div class="queue-item__title">${escapeHtml(name)}</div>
            <div class="queue-item__body">${escapeHtml(matric)} | ${escapeHtml(type)} | ${escapeHtml(formatPortalDatetime(a?.submitted_at || ''))}</div>
          </a>
        `;
      }).join('');
    } catch {
      // Keep server-rendered content.
    }
  }

  async function refreshProductionQueue() {
    if (!api) return;
    const container = document.querySelector('[data-production-queue]');
    if (!container) return;

    try {
      const [paid, ready] = await Promise.all([
        api.get('applications?status=paid').catch(() => ({ data: [] })),
        api.get('applications?status=ready_for_pickup').catch(() => ({ data: [] })),
      ]);
      const applications = [...(Array.isArray(paid?.data) ? paid.data : []), ...(Array.isArray(ready?.data) ? ready.data : [])];
      if (applications.length === 0) return;
      container.innerHTML = applications.map((a) => {
        const id = a?.application_id ?? 0;
        const ref = a?.reference_number || '';
        const name = `${a?.student?.user?.first_name || ''} ${a?.student?.user?.last_name || ''}`.trim();
        const matric = a?.student?.matric_number || '';
        const status = a?.status || 'paid';
        return `
          <a class="queue-item" href="administration.php?page=production-queue&application_id=${encodeURIComponent(String(id))}">
            <div class="queue-item__title">${escapeHtml(ref)}</div>
            <div class="queue-item__body">${escapeHtml(name)}<br>${escapeHtml(matric)}</div>
            <div style="margin-top: 8px;"><span class="status-pill status-pill--${escapeHtml(String(status).replaceAll('_', '-'))}">${escapeHtml(String(status).replaceAll('_', ' '))}</span></div>
          </a>
        `;
      }).join('');
    } catch {
      // Keep server-rendered content.
    }
  }

  // Form actions: progressively switch from PHP postbacks to direct API calls.
  async function handleApiFormSubmit(form) {
    if (!api) return false;
    const formData = new FormData(form);
    const action = String(formData.get('action') || '');
    const redirectTo = String(formData.get('redirect_to') || window.location.href);

    const profile = readPortalProfile();

    function numberValue(name) {
      const value = formData.get(name);
      const n = Number(value);
      return Number.isFinite(n) ? n : 0;
    }

    try {
      if (action === 'student_cancel_application') {
        const applicationId = numberValue('application_id');
        await api.patch(`applications/${applicationId}/cancel`, {});
      } else if (action === 'student_record_payment') {
        const applicationId = numberValue('application_id');
        const feeAmount = Number(formData.get('fee_amount') || 0);
        const paymentMethod = String(formData.get('payment_method') || 'paystack_card');
        await api.post('payments', {
          application_id: applicationId,
          fee_amount: feeAmount,
          payment_method: paymentMethod,
          gateway_transaction_id: `FRONTEND-${Date.now()}`,
        });
      } else if (action === 'student_acknowledge_pickup') {
        const applicationId = numberValue('application_id');
        await api.post('acknowledgements', {
          application_id: applicationId,
          matric_number: String(profile?.matric_number || ''),
          method: 'portal',
        });
      } else if (action === 'affairs_approve') {
        const applicationId = numberValue('application_id');
        const approvedFee = Number(formData.get('approved_fee') || 0);
        const staffId = String(profile?.staff_id || '');
        if (!staffId) throw new Error('Staff ID missing for approve action.');
        await api.patch(`applications/${applicationId}/approve`, {
          reviewed_by: staffId,
          approved_fee: approvedFee,
        });
      } else if (action === 'affairs_reject') {
        const applicationId = numberValue('application_id');
        const reason = String(formData.get('rejection_reason') || '').trim();
        const staffId = String(profile?.staff_id || '');
        if (!staffId) throw new Error('Staff ID missing for reject action.');
        await api.patch(`applications/${applicationId}/reject`, {
          reviewed_by: staffId,
          rejection_reason: reason,
        });
      } else if (action === 'csis_mark_ready') {
        const applicationId = numberValue('application_id');
        const staffId = String(profile?.staff_id || '');
        if (!staffId) throw new Error('Staff ID missing for pickup scheduling.');
        await api.patch(`applications/${applicationId}/ready-for-pickup`, {
          set_by: staffId,
          pickup_date: String(formData.get('pickup_date') || ''),
          time_window_start: `${String(formData.get('time_window_start') || '')}:00`,
          time_window_end: `${String(formData.get('time_window_end') || '')}:00`,
          pickup_location: numberValue('pickup_location'),
          collection_instructions: String(formData.get('collection_instructions') || ''),
        });
      } else if (action === 'csis_close_case') {
        const applicationId = numberValue('application_id');
        const staffId = String(profile?.staff_id || '');
        if (!staffId) throw new Error('Staff ID missing for close action.');
        await api.patch(`applications/${applicationId}/close`, {
          closed_by: staffId,
        });
      } else if (action === 'student_submit_application') {
        const matric = String(profile?.matric_number || formData.get('matric_number') || '');
        const applicationType = String(formData.get('application_type') || '');

        const passportPhoto = formData.get('passport_photo');
        if (!(passportPhoto instanceof File) || passportPhoto.size === 0) {
          throw new Error('Passport photo is required.');
        }

        // --- NEW BASE64 LOGIC STARTS HERE ---
        
        // 1. Helper function to convert File to Base64 string
        const toBase64 = file => new Promise((resolve, reject) => {
          const reader = new FileReader();
          reader.readAsDataURL(file);
          reader.onload = () => resolve(reader.result);
          reader.onerror = error => reject(error);
      });

      const photoBase64 = await toBase64(passportPhoto);

      // 2. Upload using the JSON endpoint that worked in Postman
      let photoPath = null;
      try {
          const photoRes = await api.post('applications/upload-photo', {
              image_data: photoBase64
          });
          
          if (photoRes.success) {
              photoPath = photoRes.data; // This is the '/uploads/...' path from your backend
          } else {
              throw new Error(photoRes.message || 'Photo upload failed.');
          }
      } catch (err) {
          throw new Error('Failed to process photo: ' + err.message);
      }

      await api.post('applications', {
        matric_number: matric,
        application_type: applicationType,
        photo_path: photoPath,
        photo_size_bytes: passportPhoto.size,
        photo_mime_type: passportPhoto.type,
        document_type: String(formData.get('document_type') || '') || null,
        document_path: null,
        document_size_bytes: null,
        document_mime_type: null,
      });
      } else {
        return false;
      }

      window.location.href = redirectTo;
      return true;
    } catch (err) {
      window.alert(err?.message || 'Action failed.');
      return true;
    }
  }

  if (api) {
    document.querySelectorAll('form[data-api-action]').forEach((form) => {
      form.addEventListener('submit', async (event) => {
        event.preventDefault(); // fires synchronously, stops PHP submission entirely
        await handleApiFormSubmit(form);
      });
    });
  }

  // Kick off progressive refreshes.
  refreshNotifications();
  refreshStudentHistory();
  refreshReviewQueue();
  refreshProductionQueue();

  
  // --- NEW PHOTO VIEWER LOGIC ---
  const photoModal = document.createElement('div');
  photoModal.className = 'photo-modal';
  photoModal.innerHTML = '<span class="close-modal">&times;</span><img src="" alt="View">';
  document.body.appendChild(photoModal);

  document.addEventListener('click', (e) => {
      if (e.target.tagName === 'IMG' && (e.target.closest('.summary-photo') || e.target.closest('.meta-list') || e.target.closest('.comparison-card'))) {
          photoModal.querySelector('img').src = e.target.src;
          photoModal.style.display = 'flex';
      }
  });

  photoModal.querySelector('.close-modal').onclick = () => photoModal.style.display = 'none';
  // --- END PHOTO VIEWER LOGIC ---

  // --- EXISTING PREVIEW LOGIC ---
  const photoInput = document.querySelector('[data-preview-input]');
  const previewTarget = document.querySelector('[data-preview-target]');

  if (photoInput && previewTarget) {
    photoInput.addEventListener('change', (event) => {
      const [file] = event.target.files || [];

      if (!file) {
        previewTarget.innerHTML = '<span>No file selected</span>';
        return;
      }

      const reader = new FileReader();
      reader.onload = () => {
        previewTarget.innerHTML = `<img src="${reader.result}" alt="Passport preview">`;
      };
      reader.readAsDataURL(file);
    });
  }

  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      const message = element.getAttribute('data-confirm') || 'Are you sure?';

      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });
});

