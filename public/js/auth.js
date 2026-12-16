/* Authentication state is supplied by the PHP session in auth-bootstrap.php. */
function migrateLegacyAuthStorage() {
  try {
    localStorage.removeItem('todo_session');
    localStorage.removeItem('todo_remembered_email');
  } catch (error) {
    console.error('Unable to clear legacy TaskFlow browser session data:', error);
  }

  const user = window.TASKFLOW_AUTH;
  if (!user || user.isGuest) return;

  try {
    const rawUsers = localStorage.getItem('todo_users');
    if (rawUsers === null) return;

    const legacyUsers = JSON.parse(rawUsers);
    if (!Array.isArray(legacyUsers)) {
      throw new Error('Legacy account data must be an array.');
    }

    const legacyUser = legacyUsers.find((item) =>
      item && typeof item.email === 'string' &&
      item.email.toLowerCase() === user.email.toLowerCase()
    );

    if (legacyUser && legacyUser.id !== undefined) {
      migrateTaskOwnerIds(legacyUser.id, user.id);
      migrateCategoryOwnerIds(legacyUser.id, user.id);
      migrateCategoryOverrides(legacyUser.id, user.id);
    }

    localStorage.removeItem('todo_users');
  } catch (error) {
    console.error('Unable to migrate legacy TaskFlow account data:', error);
  }
}

function migrateTaskOwnerIds(previousId, currentId) {
  const rawTasks = localStorage.getItem('todo_tasks');
  if (rawTasks === null) return;

  const tasks = JSON.parse(rawTasks);
  if (!Array.isArray(tasks)) {
    throw new Error('Saved task data must be an array.');
  }

  let changed = false;
  tasks.forEach((task) => {
    if (task && String(task.userId) === String(previousId)) {
      task.userId = currentId;
      changed = true;
    }
  });
  if (changed) localStorage.setItem('todo_tasks', JSON.stringify(tasks));
}

function migrateCategoryOwnerIds(previousId, currentId) {
  const rawCategories = localStorage.getItem('todo_categories');
  if (rawCategories === null) return;

  const categories = JSON.parse(rawCategories);
  if (!Array.isArray(categories)) {
    throw new Error('Saved category data must be an array.');
  }

  let changed = false;
  categories.forEach((category) => {
    if (category && String(category.ownerId) === String(previousId)) {
      category.ownerId = currentId;
      changed = true;
    }
  });
  if (changed) localStorage.setItem('todo_categories', JSON.stringify(categories));
}

function migrateCategoryOverrides(previousId, currentId) {
  const rawOverrides = localStorage.getItem('todo_category_overrides');
  if (rawOverrides === null) return;

  const overrides = JSON.parse(rawOverrides);
  if (!overrides || typeof overrides !== 'object' || Array.isArray(overrides)) {
    throw new Error('Saved category overrides must be an object.');
  }

  if (overrides[previousId]) {
    overrides[currentId] = {
      ...overrides[previousId],
      ...(overrides[currentId] || {})
    };
    delete overrides[previousId];
    localStorage.setItem('todo_category_overrides', JSON.stringify(overrides));
  }
}

migrateLegacyAuthStorage();

function getCurrentUser() {
  const user = window.TASKFLOW_AUTH;
  return user && typeof user === 'object' ? { ...user } : null;
}

function getUsers() {
  const user = getCurrentUser();
  return user && !user.isGuest ? [user] : [];
}

function saveUsers() {
  if (typeof showToast === 'function') {
    showToast('Account changes must be made through the PHP account forms.', 'warning');
  }
}

function isLoggedIn() {
  return getCurrentUser() !== null;
}

function isGuest() {
  const user = getCurrentUser();
  return Boolean(user && user.isGuest);
}

function isAdmin() {
  const user = getCurrentUser();
  return Boolean(user && user.role === 'admin');
}

function requireLogin(allowGuest = true) {
  const user = getCurrentUser();
  if (!user || (!allowGuest && user.isGuest)) {
    const basePath = new URL(document.baseURI).pathname;
    const currentPath = window.location.pathname.startsWith(basePath)
      ? window.location.pathname.slice(basePath.length)
      : 'tasks';
    const redirect = encodeURIComponent(currentPath || 'tasks');
    window.location.href = appUrl(`login?redirect=${redirect}`);
    return false;
  }

  return true;
}

function requireAdmin() {
  if (!requireLogin(false)) return false;

  if (!isAdmin()) {
    if (typeof showToast === 'function') {
      showToast('Access denied: Administrator privileges required.', 'error');
    }
    window.setTimeout(() => {
      window.location.href = appUrl('tasks');
    }, 1000);
    return false;
  }

  return true;
}

function logoutUser() {
  const csrfToken = window.TASKFLOW_CSRF_TOKEN;
  if (!csrfToken) {
    console.error('Cannot log out: missing CSRF token.');
    return;
  }

  const form = document.createElement('form');
  form.method = 'post';
  form.action = appUrl('logout');

  const tokenInput = document.createElement('input');
  tokenInput.type = 'hidden';
  tokenInput.name = '_csrf';
  tokenInput.value = csrfToken;
  form.appendChild(tokenInput);
  document.body.appendChild(form);
  form.submit();
}

function syncSidebarUser() {
  const user = getCurrentUser();
  const avatarEl = document.getElementById('sidebar-avatar');
  const nameEl = document.getElementById('sidebar-user-name');
  const roleEl = document.getElementById('sidebar-user-role');
  const loginBtn = document.getElementById('sidebar-login-btn');

  if (!avatarEl || !nameEl || !roleEl) return;

  if (user && !user.isGuest) {
    avatarEl.textContent = (user.name || user.email || 'U').charAt(0).toUpperCase();
    nameEl.textContent = user.name || 'User';
    roleEl.textContent = user.role === 'admin' ? 'Administrator' : 'Member';

    if (loginBtn) {
      const logoutBtn = document.createElement('button');
      logoutBtn.type = 'button';
      logoutBtn.className = 'btn btn-secondary btn-block';
      logoutBtn.id = 'sidebar-logout-btn';
      logoutBtn.innerHTML = `${typeof icon === 'function' ? icon('logout') : '⎋'} Log out`;
      logoutBtn.addEventListener('click', logoutUser);
      loginBtn.parentNode.replaceChild(logoutBtn, loginBtn);
    }
  } else if (user && user.isGuest) {
    avatarEl.textContent = 'G';
    nameEl.textContent = 'Guest User';
    roleEl.textContent = 'Temporary session';
    if (loginBtn) {
      loginBtn.innerHTML = `${typeof icon === 'function' ? icon('login') : '→'} Log in`;
      loginBtn.href = appUrl('login');
    }
  } else {
    avatarEl.textContent = 'G';
    nameEl.textContent = 'Guest';
    roleEl.textContent = 'Not logged in';
  }

  const adminNav = document.getElementById('sidebar-admin-nav');
  if (adminNav) {
    adminNav.classList.toggle('hidden', !user || user.role !== 'admin');
  }
}

function checkPasswordStrength(password) {
  let score = 0;
  if (password.length >= 8) score++;
  if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
  if (/\d/.test(password)) score++;
  if (/[^a-zA-Z0-9]/.test(password)) score++;

  if (score <= 1) return { score: 1, label: 'Weak', className: 'strength-weak' };
  if (score === 2) return { score: 2, label: 'Fair', className: 'strength-fair' };
  if (score === 3) return { score: 3, label: 'Good', className: 'strength-good' };
  return { score: 4, label: 'Strong', className: 'strength-strong' };
}

function setupPasswordToggles() {
  document.querySelectorAll('.password-toggle-btn').forEach((button) => {
    if (button.dataset.initialized) return;
    button.dataset.initialized = 'true';

    button.addEventListener('click', (event) => {
      event.preventDefault();
      const input = document.getElementById(button.dataset.target);
      if (!input) return;

      const showPassword = input.type === 'password';
      input.type = showPassword ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(showPassword));
      button.innerHTML = showPassword
        ? '<svg class="icon" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
        : '<svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    });
  });
}

function setupLoginPage() {
  if (!document.getElementById('login-form')) return;
  setupPasswordToggles();
}

function setupRegisterPage() {
  const form = document.getElementById('register-form');
  if (!form) return;

  const passwordInput = document.getElementById('reg-password');
  const confirmInput = document.getElementById('reg-confirm');
  const strengthMeter = document.getElementById('strength-meter');
  const strengthText = document.getElementById('strength-text');
  const errorBox = document.getElementById('register-error');

  setupPasswordToggles();

  if (passwordInput && strengthMeter && strengthText) {
    passwordInput.addEventListener('input', () => {
      const strength = checkPasswordStrength(passwordInput.value);
      strengthMeter.className = `strength-meter ${strength.className}`;
      strengthText.textContent = strength.label;
    });
  }

  form.addEventListener('submit', (event) => {
    if (!passwordInput || !confirmInput || passwordInput.value === confirmInput.value) return;

    event.preventDefault();
    if (errorBox) {
      errorBox.textContent = 'Passwords do not match. Please re-enter.';
      errorBox.classList.remove('hidden');
    }
  });
}

function setupProfilePage() {
  const profileContainer = document.getElementById('profile-view');
  if (!profileContainer || !requireLogin(true)) return;

  const user = getCurrentUser();
  if (!user) return;

  const isUserGuest = Boolean(user.isGuest);
  const avatar = document.getElementById('profile-avatar');
  const roleBadge = document.getElementById('profile-role-badge');
  const joinedDate = document.getElementById('profile-joined-date');
  const guestBanner = document.getElementById('profile-guest-banner');
  const memberSections = document.getElementById('profile-member-sections');

  if (avatar) avatar.textContent = (user.name || 'G').charAt(0).toUpperCase();
  if (roleBadge) {
    roleBadge.className = user.role === 'admin'
      ? 'badge badge-high'
      : (isUserGuest ? 'badge badge-medium' : 'badge badge-low');
    roleBadge.textContent = user.role === 'admin' ? 'Admin' : (isUserGuest ? 'Guest' : 'Member');
  }
  if (joinedDate) {
    joinedDate.textContent = isUserGuest
      ? 'Active now'
      : new Date(user.createdAt).toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
  }

  if (guestBanner) guestBanner.classList.toggle('hidden', !isUserGuest);
  if (memberSections) memberSections.classList.toggle('hidden', isUserGuest);

  loadProfileStats(user.id);
  setupPasswordToggles();
}

function loadProfileStats(userId) {
  let tasks = [];
  try {
    const raw = localStorage.getItem('todo_tasks');
    if (raw) {
      const parsed = JSON.parse(raw);
      if (Array.isArray(parsed)) tasks = parsed;
    }
  } catch (error) {
    console.error('Unable to read TaskFlow task statistics:', error);
  }

  const userTasks = tasks.filter((task) =>
    task.userId === userId || (!task.userId && userId === 'guest')
  );
  const total = userTasks.length;
  const completed = userTasks.filter((task) => task.status === 'completed').length;
  const pending = total - completed;
  const rate = total > 0 ? Math.round((completed / total) * 100) : 0;

  const totalEl = document.getElementById('stat-profile-total');
  const completedEl = document.getElementById('stat-profile-completed');
  const pendingEl = document.getElementById('stat-profile-pending');
  const rateEl = document.getElementById('stat-profile-rate');

  if (totalEl) totalEl.textContent = total;
  if (completedEl) completedEl.textContent = completed;
  if (pendingEl) pendingEl.textContent = pending;
  if (rateEl) rateEl.textContent = `${rate}%`;
}

function setupStandaloneThemeToggle() {
  if (typeof applyTheme === 'function') applyTheme();
}

document.addEventListener('DOMContentLoaded', () => {
  setupStandaloneThemeToggle();
  syncSidebarUser();
  setupLoginPage();
  setupRegisterPage();
  setupProfilePage();
});
