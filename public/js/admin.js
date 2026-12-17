/* =========================================================================
   ADMIN DASHBOARD MODULE (js/admin.js)
   TaskFlow · Member 5 — Feature 2: Admin Dashboard
   Pure Canvas Charts · User Analytics · Activity Reports
   ========================================================================= */

let adminUsers = [];
let adminReportRows = [];
let adminDashboardData = null;
let adminCurrentUserId = null;
const adminBasePath = new URL(document.baseURI).pathname.replace(/\/$/, '');
const adminEndpoint = (path) => `${adminBasePath}/admin/${path}`;

async function adminRequest(path, options = {}) {
  const response = await fetch(adminEndpoint(path), { credentials: 'same-origin', ...options,
    headers: { ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }), ...(options.headers || {}) } });
  const data = response.headers.get('content-type')?.includes('application/json') ? await response.json() : {};
  if (!response.ok) throw new Error(data.error || 'The admin request failed.');
  return data;
}

function adminForm(values) {
  const form = new URLSearchParams(values);
  form.set('_csrf', window.TASKFLOW_ADMIN_CSRF || '');
  return form;
}

function adminToast(message, type = 'error') {
  if (typeof showToast === 'function') showToast(message, type); else window.alert(message);
}

/* =========================================================================
   1. MAIN INITIALIZATION
   ========================================================================= */
function initAdminDashboard() {
  initDashboardEvents();
  loadAdminDashboard().catch(error => adminToast(error.message));
  initReportSection();
}

async function loadAdminDashboard() {
  const data = await adminRequest('dashboard');
  adminDashboardData = data.dashboard;
  adminUsers = data.users;
  adminCurrentUserId = String(data.currentUserId);
  renderDashboardStats(); renderAdminCharts();
  renderUsersTable(document.getElementById('user-search')?.value || '');
}

/* =========================================================================
   2. STAT CARDS (#admin-stats)
   ========================================================================= */
function renderDashboardStats() {
  const dashboard = adminDashboardData;
  if (!dashboard) return;

  // 1. Total Users (#total-users)
  const totalUsersEl = document.getElementById('total-users');
  if (totalUsersEl) {
    totalUsersEl.textContent = dashboard.users.total;
  }

  // 2. Active Users in last 7 days (#active-users)
  const activeUsersEl = document.getElementById('active-users');
  if (activeUsersEl) {
    activeUsersEl.textContent = dashboard.users.active;
  }

  // 3. Total Tasks (#total-tasks)
  const totalTasksEl = document.getElementById('total-tasks');
  if (totalTasksEl) {
    totalTasksEl.textContent = dashboard.tasks.total;
  }

  // 4. Completion Rate (%) (#completion-rate)
  const rate = dashboard.tasks.total ? Math.round((dashboard.tasks.completed / dashboard.tasks.total) * 100) : 0;
  const completionRateEl = document.getElementById('completion-rate');
  if (completionRateEl) {
    completionRateEl.textContent = `${rate}%`;
  }
}

/* =========================================================================
   3. PURE CANVAS CHARTS (#charts) - NO LIBRARIES
   ========================================================================= */

/** Helper to handle retina / HiDPI crispness */
function setupCanvasDPI(canvas) {
  const dpr = window.devicePixelRatio || 1;
  const rect = canvas.getBoundingClientRect();
  const width = rect.width || canvas.parentElement.clientWidth || 300;
  const height = rect.height || canvas.parentElement.clientHeight || 220;

  canvas.width = Math.floor(width * dpr);
  canvas.height = Math.floor(height * dpr);

  const ctx = canvas.getContext('2d');
  ctx.resetTransform?.();
  ctx.scale(dpr, dpr);
  return { ctx, width, height };
}

/** Theme colors for canvas */
function getCanvasThemeColors() {
  const isDark = document.documentElement.getAttribute('data-theme') !== 'light';
  return {
    textColor: isDark ? '#cbd5e1' : '#334155',
    subtextColor: isDark ? '#94a3b8' : '#64748b',
    gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.08)',
    fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
  };
}

/**
 * Chart 1: Status & Completion Bar Chart (<canvas id="completion-chart">)
 */
function drawCompletionChart() {
  const canvas = document.getElementById('completion-chart');
  if (!canvas) return;

  const { ctx, width, height } = setupCanvasDPI(canvas);
  const theme = getCanvasThemeColors();

  if (!adminDashboardData) return;
  const tasks = adminDashboardData.tasks;

  const now = new Date();
  const completed = tasks.completed;
  const pending = tasks.pending + tasks.in_progress;
  const overdue = tasks.overdue;

  const data = [
    { label: 'Completed', count: completed, color: '#10b981' },
    { label: 'Pending', count: pending, color: '#5684f4' },
    { label: 'Overdue', count: overdue, color: '#ef4444' }
  ];

  ctx.clearRect(0, 0, width, height);

  const paddingBottom = 38;
  const paddingTop = 28;
  const paddingLeft = 36;
  const paddingRight = 16;
  const chartHeight = height - paddingTop - paddingBottom;
  const chartWidth = width - paddingLeft - paddingRight;

  const maxVal = Math.max(5, Math.ceil(Math.max(...data.map(d => d.count), 1) * 1.25));

  // Draw Horizontal Grid lines
  const gridSteps = 4;
  ctx.lineWidth = 1;
  ctx.font = `11px ${theme.fontFamily}`;
  ctx.fillStyle = theme.subtextColor;
  ctx.textAlign = 'right';

  for (let i = 0; i <= gridSteps; i++) {
    const val = Math.round((maxVal / gridSteps) * i);
    const y = paddingTop + chartHeight - (chartHeight * (val / maxVal));

    ctx.strokeStyle = theme.gridColor;
    ctx.beginPath();
    ctx.moveTo(paddingLeft, y);
    ctx.lineTo(width - paddingRight, y);
    ctx.stroke();

    ctx.fillText(String(val), paddingLeft - 8, y + 4);
  }

  // Draw Bars
  const barCount = data.length;
  const barWidth = Math.min(54, (chartWidth / barCount) * 0.45);
  const step = chartWidth / barCount;

  data.forEach((item, idx) => {
    const x = paddingLeft + (idx * step) + (step - barWidth) / 2;
    const barH = (item.count / maxVal) * chartHeight;
    const y = paddingTop + chartHeight - barH;

    // Bar fill with rounded top
    ctx.fillStyle = item.color;
    drawRoundedTopRect(ctx, x, y, barWidth, barH, 6);

    // Value on top
    ctx.fillStyle = theme.textColor;
    ctx.font = `bold 12px ${theme.fontFamily}`;
    ctx.textAlign = 'center';
    ctx.fillText(String(item.count), x + barWidth / 2, Math.max(16, y - 6));

    // Label on bottom
    ctx.fillStyle = theme.subtextColor;
    ctx.font = `500 11px ${theme.fontFamily}`;
    ctx.fillText(item.label, x + barWidth / 2, height - 12);
  });
}

function drawRoundedTopRect(ctx, x, y, width, height, radius) {
  if (height <= 0) return;
  const r = Math.min(radius, width / 2, height);
  ctx.beginPath();
  ctx.moveTo(x, y + height);
  ctx.lineTo(x, y + r);
  ctx.quadraticCurveTo(x, y, x + r, y);
  ctx.lineTo(x + width - r, y);
  ctx.quadraticCurveTo(x + width, y, x + width, y + r);
  ctx.lineTo(x + width, y + height);
  ctx.closePath();
  ctx.fill();
}

/**
 * Chart 2: Category Donut Chart (<canvas id="category-chart">)
 */
function drawCategoryChart() {
  const canvas = document.getElementById('category-chart');
  if (!canvas) return;

  const { ctx, width, height } = setupCanvasDPI(canvas);
  const theme = getCanvasThemeColors();

  if (!adminDashboardData) return;
  const categories = adminDashboardData.categories;
  const colors = ['#5684f4','#ee60b7','#f5c342','#32c98f','#38bdf8','#ef4444'];
  const catCounts = Object.fromEntries(categories.map(c => [c.name, Number(c.total)]));
  const slices = categories.map((c,i) => ({label:c.name,count:Number(c.total),color:colors[i%colors.length]})).filter(s=>s.count>0);

  ctx.clearRect(0, 0, width, height);

  const total = categories.reduce((sum,category)=>sum+Number(category.total),0);
  const centerX = width / 2;
  const centerY = height / 2;
  const outerRadius = Math.min(centerX, centerY) - 20;
  const innerRadius = outerRadius * 0.58;

  if (total === 0 || slices.length === 0) {
    ctx.strokeStyle = theme.gridColor;
    ctx.lineWidth = 14;
    ctx.beginPath();
    ctx.arc(centerX, centerY, outerRadius - 10, 0, Math.PI * 2);
    ctx.stroke();

    ctx.fillStyle = theme.subtextColor;
    ctx.font = `12px ${theme.fontFamily}`;
    ctx.textAlign = 'center';
    ctx.fillText('No tasks yet', centerX, centerY + 4);
    return;
  }

  let startAngle = -Math.PI / 2;

  slices.forEach(slice => {
    const sliceAngle = (slice.count / total) * (Math.PI * 2);
    const endAngle = startAngle + sliceAngle;

    ctx.beginPath();
    ctx.arc(centerX, centerY, outerRadius, startAngle, endAngle, false);
    ctx.arc(centerX, centerY, innerRadius, endAngle, startAngle, true);
    ctx.closePath();
    ctx.fillStyle = slice.color;
    ctx.fill();

    startAngle = endAngle;
  });

  // Center Text
  ctx.fillStyle = theme.textColor;
  ctx.font = `bold 20px ${theme.fontFamily}`;
  ctx.textAlign = 'center';
  ctx.fillText(String(total), centerX, centerY + 3);

  ctx.fillStyle = theme.subtextColor;
  ctx.font = `11px ${theme.fontFamily}`;
  ctx.fillText('Total Tasks', centerX, centerY + 18);

  // Update Legend HTML
  const legendEl = document.getElementById('category-chart-legend');
  if (legendEl) {
    legendEl.innerHTML = categories.map((cat,index) => {
      const count = catCounts[cat.name] || 0;
      return `
        <div class="chart-legend-item">
          <span class="chart-legend-dot" style="background:${colors[index%colors.length]}"></span>
          <span>${escapeHTML(cat.name)}: <strong>${count}</strong></span>
        </div>`;
    }).join('');
  }
}

/**
 * Chart 3: Priority Donut Chart (<canvas id="priority-chart">)
 */
function drawPriorityChart() {
  const canvas = document.getElementById('priority-chart');
  if (!canvas) return;

  const { ctx, width, height } = setupCanvasDPI(canvas);
  const theme = getCanvasThemeColors();

  if (!adminDashboardData) return;
  const tasks = adminDashboardData.tasks;

  const high = Number(tasks.high_priority || 0);
  const medium = Number(tasks.medium_priority || 0);
  const low = Number(tasks.low_priority || 0);

  const total = high + medium + low;
  const slices = [
    { label: 'High', count: high, color: '#ef4444' },
    { label: 'Medium', count: medium, color: '#f59e0b' },
    { label: 'Low', count: low, color: '#10b981' }
  ];

  ctx.clearRect(0, 0, width, height);

  const centerX = width / 2;
  const centerY = height / 2;
  const outerRadius = Math.min(centerX, centerY) - 20;
  const innerRadius = outerRadius * 0.58;

  if (total === 0) {
    ctx.strokeStyle = theme.gridColor;
    ctx.lineWidth = 14;
    ctx.beginPath();
    ctx.arc(centerX, centerY, outerRadius - 10, 0, Math.PI * 2);
    ctx.stroke();

    ctx.fillStyle = theme.subtextColor;
    ctx.font = `12px ${theme.fontFamily}`;
    ctx.textAlign = 'center';
    ctx.fillText('No tasks yet', centerX, centerY + 4);
    return;
  }

  let startAngle = -Math.PI / 2;

  slices.forEach(slice => {
    if (slice.count <= 0) return;
    const sliceAngle = (slice.count / total) * (Math.PI * 2);
    const endAngle = startAngle + sliceAngle;

    ctx.beginPath();
    ctx.arc(centerX, centerY, outerRadius, startAngle, endAngle, false);
    ctx.arc(centerX, centerY, innerRadius, endAngle, startAngle, true);
    ctx.closePath();
    ctx.fillStyle = slice.color;
    ctx.fill();

    startAngle = endAngle;
  });

  // Center Text
  ctx.fillStyle = theme.textColor;
  ctx.font = `bold 18px ${theme.fontFamily}`;
  ctx.textAlign = 'center';
  ctx.fillText(`${high} High`, centerX, centerY + 2);

  ctx.fillStyle = theme.subtextColor;
  ctx.font = `11px ${theme.fontFamily}`;
  ctx.fillText('Priority Level', centerX, centerY + 18);

  // Update Legend HTML
  const legendEl = document.getElementById('priority-chart-legend');
  if (legendEl) {
    legendEl.innerHTML = slices.map(s => `
      <div class="chart-legend-item">
        <span class="chart-legend-dot" style="background:${s.color}"></span>
        <span>${s.label}: <strong>${s.count}</strong></span>
      </div>`).join('');
  }
}

/** Render all charts */
function renderAdminCharts() {
  drawCompletionChart();
  drawCategoryChart();
  drawPriorityChart();
}

/* =========================================================================
   4. USERS TABLE SECTION (#users-table)
   ========================================================================= */
function renderUsersTable(filterQuery = '') {
  const tbody = document.getElementById('users-table-body');
  const countEl = document.getElementById('users-count-badge');
  if (!tbody) return;

  if (!adminDashboardData) return;
  const users = adminUsers;

  const query = (filterQuery || '').trim().toLowerCase();

  const filteredUsers = users.filter(u => {
    if (!query) return true;
    const nameMatch = (u.name || '').toLowerCase().includes(query);
    const emailMatch = (u.email || '').toLowerCase().includes(query);
    const roleMatch = (u.role || '').toLowerCase().includes(query);
    return nameMatch || emailMatch || roleMatch;
  });

  if (countEl) {
    countEl.textContent = `${filteredUsers.length} ${filteredUsers.length === 1 ? 'user' : 'users'}`;
  }

  if (filteredUsers.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="7" class="table-empty-state">
          <svg class="icon" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
          <p><strong>No users found</strong> matching "${escapeHTML(filterQuery)}"</p>
        </td>
      </tr>`;
    return;
  }

  const currentUser = {id:adminCurrentUserId};

  tbody.innerHTML = filteredUsers.map(user => {
    // Tasks for this user
    const totalT = Number(user.task_count);
    const completedT = Number(user.completed_count);
    const pct = totalT > 0 ? Math.round((completedT / totalT) * 100) : 0;

    // Registered date
    let regDate = 'N/A';
    if (user.created_at) {
      const d = new Date(user.created_at);
      regDate = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Last Login date
    const lastLogin = Number(user.is_active) ? '<span class="text-success font-semibold">Active account</span>' : '<span class="text-muted">Inactive</span>';

    const initial = (user.name || user.email || 'U').charAt(0).toUpperCase();
    const roleBadge = user.role === 'admin'
      ? '<span class="badge badge-high">Admin</span>'
      : '<span class="badge badge-low">Member</span>';

    const isSelf = currentUser && String(currentUser.id) === String(user.id);

    return `
      <tr data-user-id="${user.id}">
        <td>
          <div class="user-cell">
            <span class="user-table-avatar">${escapeHTML(initial)}</span>
            <div class="user-cell-meta">
              <span class="user-cell-name">${escapeHTML(user.name || 'Unnamed')}</span>
              <span class="user-cell-email">${escapeHTML(user.email)}</span>
            </div>
          </div>
        </td>
        <td>${roleBadge}<br><span class="text-xs ${Number(user.is_active) ? 'text-success' : 'text-muted'}">${Number(user.is_active) ? 'Active' : 'Inactive'}</span></td>
        <td>${escapeHTML(regDate)}</td>
        <td>${lastLogin}</td>
        <td><strong>${totalT}</strong> <span class="text-muted text-xs">tasks</span></td>
        <td>
          <div class="progress-pill">
            <div class="progress-track">
              <div class="progress-bar-fill" style="width: ${pct}%;"></div>
            </div>
            <span class="progress-percent">${pct}%</span>
          </div>
        </td>
        <td class="text-right">
          <div class="table-actions">
            <button type="button" class="btn btn-secondary btn-sm view-user-tasks-btn" data-user-id="${user.id}" data-user-name="${escapeHTML(user.name || user.email)}" title="View Tasks">
              <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              Tasks
            </button>
            <button type="button" class="btn btn-ghost btn-sm edit-user-btn" data-user-id="${user.id}" title="Edit User Account">
              <svg class="icon" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
              Edit
            </button>
            <button type="button" class="btn btn-ghost btn-sm toggle-user-btn" data-user-id="${user.id}" data-active="${Number(user.is_active)?'0':'1'}" ${isSelf?'disabled':''}>${Number(user.is_active)?'Deactivate':'Activate'}</button>
            <button type="button" class="btn btn-ghost btn-sm delete-user-btn" data-user-id="${user.id}" data-user-name="${escapeHTML(user.name || user.email)}" ${isSelf ? 'disabled title="Cannot delete your active account"' : 'title="Delete User"'} style="${isSelf ? 'opacity: 0.4; cursor: not-allowed;' : 'color: var(--danger);'}">
              <svg class="icon" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
              Delete
            </button>
          </div>
        </td>
      </tr>`;
  }).join('');

  // Attach click listeners to "View Tasks" buttons
  tbody.querySelectorAll('.view-user-tasks-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const uid = btn.dataset.userId;
      const uname = btn.dataset.userName;
      openUserTasksModal(uid, uname);
    });
  });

  // Attach click listeners to "Edit User" buttons
  tbody.querySelectorAll('.edit-user-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const uid = btn.dataset.userId;
      openEditUserModal(uid);
    });
  });

  // Attach click listeners to "Delete User" buttons
  tbody.querySelectorAll('.delete-user-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const uid = btn.dataset.userId;
      const uname = btn.dataset.userName;
      await handleDeleteUser(uid, uname);
    });
  });
  tbody.querySelectorAll('.toggle-user-btn').forEach(btn => btn.addEventListener('click', async () => {
    try { await adminRequest('users/active',{method:'POST',body:adminForm({id:btn.dataset.userId,active:btn.dataset.active})}); await loadAdminDashboard(); }
    catch(error){adminToast(error.message);}
  }));
}

/** User detail modal */
function openUserTasksModal(userId, userName) {
  const modalTitle = document.getElementById('user-tasks-modal-title');
  const modalBody = document.getElementById('user-tasks-modal-content');
  if (modalTitle) modalTitle.textContent = `Tasks for ${userName}`;
  if (modalBody) modalBody.innerHTML = '<p class="text-muted text-center py-4">Loading tasks…</p>';
  if (typeof openModal === 'function') openModal('user-tasks-modal');
  adminRequest(`tasks?user_id=${encodeURIComponent(userId)}`).then(({tasks}) => {
    if (modalTitle) modalTitle.textContent = `Tasks for ${userName} (${tasks.length})`;
    if (!modalBody) return;
    if (tasks.length === 0) {
      modalBody.innerHTML = `<p class="text-muted text-center py-4">This user has not created any tasks yet.</p>`;
    } else {
      modalBody.innerHTML = `
        <div class="user-tasks-modal-list">
          ${tasks.map(t => {
            const isDone = t.status === 'completed';
            const cat = t.category || 'General';
            const prio = (t.priority || 'medium').toUpperCase();
            return `
              <div class="user-task-row ${isDone ? 'completed' : ''}">
                <div class="user-task-info">
                  <span class="user-task-status-icon ${isDone ? 'done' : 'pending'}">${isDone ? '✓' : '○'}</span>
                  <div>
                    <strong style="${isDone ? 'text-decoration: line-through; opacity: 0.7;' : ''}">${escapeHTML(t.title)}</strong>
                    <div class="text-xs text-muted flex gap-2 mt-1">
                      <span>Category: ${escapeHTML(cat)}</span>
                      <span>•</span>
                      <span>Priority: ${escapeHTML(prio)}</span>
                      ${t.deadline ? `<span>• Due: ${formatDate(t.deadline)}</span>` : ''}
                    </div>
                  </div>
                </div>
                <span class="badge ${isDone ? 'badge-low' : 'badge-medium'}">${t.status}</span>
              </div>`;
          }).join('')}
        </div>`;
    }
  }).catch(error => { if (modalBody) modalBody.textContent = error.message; });
}

/** Open edit user modal with pre-populated values */
function openEditUserModal(userId) {
  const user = adminUsers.find(u => String(u.id) === String(userId));
  if (!user) {
    if (typeof showToast === 'function') {
      showToast('User account not found.', 'error');
    }
    return;
  }

  const idInput = document.getElementById('edit-user-id');
  const nameInput = document.getElementById('edit-user-name');
  const emailInput = document.getElementById('edit-user-email');
  const roleSelect = document.getElementById('edit-user-role');
  const passInput = document.getElementById('edit-user-password');

  if (idInput) idInput.value = user.id;
  if (nameInput) nameInput.value = user.name || '';
  if (emailInput) emailInput.value = user.email || '';
  if (roleSelect) roleSelect.value = user.role || 'user';
  if (passInput) passInput.value = '';

  if (typeof openModal === 'function') {
    openModal('edit-user-modal');
  }
}

/** Delete a user and cascade their tasks */
async function handleDeleteUser(userId, userName) {
  const currentUser = typeof getCurrentUser === 'function' ? getCurrentUser() : null;
  if (currentUser && String(currentUser.id) === String(userId)) {
    if (typeof showToast === 'function') {
      showToast('You cannot delete your own active administrator account.', 'warning');
    }
    return;
  }

  const targetUser = adminUsers.find(u => String(u.id) === String(userId));
  if (!targetUser) {
    if (typeof showToast === 'function') {
      showToast('User account not found.', 'error');
    }
    return;
  }

  const confirmed = typeof confirmDialog === 'function'
    ? await confirmDialog(
        'Delete user account?',
        `Are you sure you want to permanently delete "${targetUser.name || targetUser.email}" and all their tasks? This action cannot be undone.`,
        true
      )
    : confirm(`Delete "${targetUser.name || targetUser.email}" and all their tasks?`);

  if (!confirmed) return;

  try { await adminRequest('users/delete',{method:'POST',body:adminForm({id:userId})}); adminToast(`User "${targetUser.name}" and their data were deleted.`,'success'); await loadAdminDashboard(); }
  catch(error){adminToast(error.message);}
}


/* =========================================================================
   5. REPORT SECTION (#report-section) & CSV EXPORT
   ========================================================================= */
function initReportSection() {
  const startInput = document.getElementById('report-start-date');
  const endInput = document.getElementById('report-end-date');
  const exportBtn = document.getElementById('export-csv-btn');
  const summaryText = document.getElementById('report-summary-text');

  if (!startInput || !endInput || !exportBtn) return;

  // Default to Last 30 Days
  const today = new Date();
  const past30 = new Date();
  past30.setDate(today.getDate() - 30);

  endInput.value = today.toISOString().split('T')[0];
  startInput.value = past30.toISOString().split('T')[0];

  function updateSummary() {
    if (startInput.value && endInput.value && startInput.value > endInput.value) {
      if (summaryText) summaryText.textContent = 'The start date must be on or before the end date.';
      return;
    }
    if (summaryText) summaryText.textContent = 'Loading report totals…';
    const query = new URLSearchParams();
    if (startInput.value) query.set('from', startInput.value);
    if (endInput.value) query.set('to', endInput.value);
    adminRequest(`report?${query}`).then(data => {
      adminReportRows = data.rows;
      if (summaryText) summaryText.innerHTML = `Date filter matches <strong>${data.count}</strong> tasks from <strong>${data.accounts}</strong> accounts.`;
    }).catch(error => { if (summaryText) summaryText.textContent = error.message; });
  }

  startInput.addEventListener('change', updateSummary);
  endInput.addEventListener('change', updateSummary);

  // Preset Buttons
  document.querySelectorAll('[data-report-preset]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-report-preset]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      const preset = btn.dataset.reportPreset;
      const now = new Date();
      endInput.value = now.toISOString().split('T')[0];

      if (preset === '7days') {
        const d = new Date();
        d.setDate(now.getDate() - 7);
        startInput.value = d.toISOString().split('T')[0];
      } else if (preset === '30days') {
        const d = new Date();
        d.setDate(now.getDate() - 30);
        startInput.value = d.toISOString().split('T')[0];
      } else if (preset === 'all') {
        startInput.value = '';
      }
      updateSummary();
    });
  });

  // Export CSV Handler (#export-csv-btn)
  exportBtn.addEventListener('click', () => {
    exportCSVReport(startInput.value, endInput.value);
  });

  updateSummary();
}

/**
 * Generates and triggers download of CSV report
 */
function exportCSVReport(startDateStr, endDateStr) {
  const query = new URLSearchParams();
  if (startDateStr) query.set('from', startDateStr);
  if (endDateStr) query.set('to', endDateStr);
  adminRequest(`report?${query}`).then(data => downloadReportCsv(data.rows)).catch(error => adminToast(error.message));
}

function downloadReportCsv(matchedTasks) {

  if (matchedTasks.length === 0) {
    if (typeof showToast === 'function') {
      showToast('No tasks found within the selected date range to export.', 'warning');
    }
    return;
  }

  // Build CSV content
  const headers = [
    'Task ID',
    'Title',
    'Category',
    'Priority',
    'Status',
    'Created At',
    'Deadline',
    'Completed At',
    'Assigned User Name',
    'Assigned User Email'
  ];

  function escapeCSV(str) {
    const val = String(str ?? '');
    if (val.includes(',') || val.includes('"') || val.includes('\n')) {
      return `"${val.replace(/"/g, '""')}"`;
    }
    return val;
  }

  const rows = [headers.join(',')];

  matchedTasks.forEach(t => {
    const row = [
      escapeCSV(t.id),
      escapeCSV(t.title),
      escapeCSV(t.category || 'General'),
      escapeCSV(t.priority || 'Medium'),
      escapeCSV(t.status || 'pending'),
      escapeCSV(t.created_at || ''),
      escapeCSV(t.deadline || ''),
      escapeCSV(t.completed_at || ''),
      escapeCSV(t.user_name || 'Member'),
      escapeCSV(t.user_email || '')
    ];
    rows.push(row.join(','));
  });

  const csvString = rows.join('\r\n');
  const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  const dateStamp = new Date().toISOString().split('T')[0];
  a.download = `taskflow-admin-report-${dateStamp}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);

  if (typeof showToast === 'function') {
    showToast(`Exported ${matchedTasks.length} tasks to CSV successfully!`, 'success');
  }
}

/* =========================================================================
   6. EVENT LISTENERS & RESIZE
   ========================================================================= */
function initDashboardEvents() {
  // Live user search (#user-search)
  const searchInput = document.getElementById('user-search');
  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      renderUsersTable(e.target.value);
    });
  }

  // Open Create User Modal (#create-user-btn)
  const createUserBtn = document.getElementById('create-user-btn');
  if (createUserBtn) {
    createUserBtn.addEventListener('click', () => {
      const form = document.getElementById('create-user-form');
      if (form) form.reset();
      const roleSelect = document.getElementById('new-user-role');
      if (roleSelect) roleSelect.value = 'user';
      if (typeof openModal === 'function') {
        openModal('create-user-modal');
      }
    });
  }

  // Handle Create User Form submission (#create-user-form)
  const createUserForm = document.getElementById('create-user-form');
  if (createUserForm) {
    createUserForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const values={name:document.getElementById('new-user-name').value,email:document.getElementById('new-user-email').value,password:document.getElementById('new-user-password').value,role:document.getElementById('new-user-role').value};
      try { await adminRequest('users/create',{method:'POST',body:adminForm(values)}); closeModal('create-user-modal'); createUserForm.reset(); adminToast('Account created.','success'); await loadAdminDashboard(); }
      catch(error){adminToast(error.message);}
    });
  }

  // Handle Edit User Form submission (#edit-user-form)
  const editUserForm = document.getElementById('edit-user-form');
  if (editUserForm) {
    editUserForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const values={id:document.getElementById('edit-user-id').value,name:document.getElementById('edit-user-name').value,email:document.getElementById('edit-user-email').value,password:document.getElementById('edit-user-password').value,role:document.getElementById('edit-user-role').value};
      try { await adminRequest('users/update',{method:'POST',body:adminForm(values)}); closeModal('edit-user-modal'); editUserForm.reset(); adminToast('Account updated.','success'); await loadAdminDashboard(); }
      catch(error){adminToast(error.message);}
    });
  }

  // Refresh Button
  const refreshBtn = document.getElementById('refresh-admin-btn');
  if (refreshBtn) {
    refreshBtn.addEventListener('click', async () => {
      try { await loadAdminDashboard(); adminToast('Dashboard refreshed.','info'); } catch(error){adminToast(error.message);}
    });
  }

  // Re-draw canvas charts on window resize
  let resizeTimer = null;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
      renderAdminCharts();
    }, 150);
  });

  // Re-draw canvas charts when theme changes
  const themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      setTimeout(renderAdminCharts, 50);
    });
  }
}
