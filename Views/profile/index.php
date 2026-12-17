<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="/TaskFlow/">
  <title>Profile · TaskFlow</title>
  <link rel="stylesheet" href="public/css/main.css">
  <link rel="stylesheet" href="public/css/auth.css">
</head>
<body>

  <div class="app-layout">
    <aside id="sidebar" class="sidebar"></aside>
    <div class="app-main">
      <header id="topbar" class="topbar"></header>
      <main class="main-content">

        <div class="profile-container" id="profile-view">
          <?php if (!empty($error) || !empty($success)): ?>
            <div class="auth-alert <?= !empty($error) ? 'auth-alert-error' : 'auth-alert-success' ?>" role="status">
              <?= htmlspecialchars((string) ($error ?? $success), ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <!-- Guest Warning Banner (Visible only if viewing as guest) -->
          <div id="profile-guest-banner" class="guest-callout-banner hidden">
            <div class="guest-callout-content">
              <svg class="icon" viewBox="0 0 24 24"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/></svg>
              <div>
                <strong>You are currently browsing in Guest Mode</strong>
                <p class="text-sm text-muted mt-1">Guest tasks and sessions are temporary. Create a free account or log in to keep your tasks across devices.</p>
              </div>
            </div>
            <div class="flex gap-2">
              <a href="login" class="btn btn-secondary btn-sm">Log In</a>
              <a href="register" class="btn btn-primary btn-sm">Sign Up Free</a>
            </div>
          </div>

          <!-- 1. Profile Hero Card (#profile-info) -->
          <section class="profile-hero-card" id="profile-info">
            <div class="profile-user-info-row">
              <div class="profile-avatar-large" id="profile-avatar">U</div>
              <div class="profile-user-meta">
                <div class="flex items-center gap-2">
                  <h2 id="profile-name"><?= htmlspecialchars((string) ($profileUser['name'] ?? 'Guest User'), ENT_QUOTES, 'UTF-8') ?></h2>
                  <span class="badge badge-low" id="profile-role-badge"><?= ($profileUser['role'] ?? '') === 'admin' ? 'Administrator' : (($profileUser['isGuest'] ?? false) ? 'Guest' : 'Member') ?></span>
                </div>
                <p class="email" id="profile-email"><?= htmlspecialchars((string) ($profileUser['email'] ?? 'Guest session'), ENT_QUOTES, 'UTF-8') ?></p>
                <div class="profile-badges">
                  <span class="text-xs text-muted flex items-center gap-1">
                    <svg class="icon" viewBox="0 0 24 24" style="width: 14px; height: 14px;"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    Member since: <strong id="profile-joined-date"><?= !empty($profileUser['createdAt']) ? htmlspecialchars(date('M Y', strtotime($profileUser['createdAt'])), ENT_QUOTES, 'UTF-8') : '-' ?></strong>
                  </span>
                </div>
              </div>
            </div>

            <div class="profile-hero-actions">
              <a href="tasks" class="btn btn-secondary">
                <svg class="icon" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><path d="M3.5 6l1.5 1.5L7.5 5M3.5 12l1.5 1.5 2.5-2.5M3.5 18l1.5 1.5 2.5-2.5"/></svg>
                View My Tasks
              </a>
              <button type="button" class="btn btn-ghost" onclick="logoutUser()">
                <svg class="icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                Log out
              </button>
            </div>
          </section>

          <!-- 2. Profile Task Statistics (#profile-stats) -->
          <section class="card" id="profile-stats">
            <div class="card-header">
              <div class="flex items-center gap-2">
                <svg class="icon" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 6-6"/></svg>
                <h3 class="card-title">My Task Overview</h3>
              </div>
              <span class="badge badge-low">Live stats</span>
            </div>

            <div class="profile-stats-grid">
              <div class="stat-card card">
                <div class="stat-icon-wrapper info">
                  <svg class="icon" viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/></svg>
                </div>
                <span class="stat-label">Total Assigned</span>
                <strong class="stat-value" id="stat-profile-total">0</strong>
              </div>

              <div class="stat-card card">
                <div class="stat-icon-wrapper success">
                  <svg class="icon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
                </div>
                <span class="stat-label">Completed Tasks</span>
                <strong class="stat-value" id="stat-profile-completed">0</strong>
              </div>

              <div class="stat-card card">
                <div class="stat-icon-wrapper warning">
                  <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                </div>
                <span class="stat-label">Pending / In Progress</span>
                <strong class="stat-value" id="stat-profile-pending">0</strong>
              </div>

              <div class="stat-card card">
                <div class="stat-icon-wrapper info">
                  <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                </div>
                <span class="stat-label">Completion Rate</span>
                <strong class="stat-value" id="stat-profile-rate">0%</strong>
              </div>
            </div>
          </section>

          <!-- 3. Member Settings Sections (hidden for guest users) -->
          <div id="profile-member-sections" class="profile-settings-grid">

            <!-- Edit Name Card (#edit-profile-form) -->
            <section class="card">
              <div class="card-header">
                <div class="flex items-center gap-2">
                  <svg class="icon" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                  <h3 class="card-title">Edit Personal Details</h3>
                </div>
              </div>
              <p class="text-sm text-muted mb-4">Update how your name appears across the workspace and team boards.</p>

              <form id="edit-profile-form" class="form" method="post" action="profile">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                  <label class="label" for="edit-name-input">Display Name</label>
                  <div class="input-wrapper">
                    <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <input
                      type="text"
                      id="edit-name-input"
                      name="name"
                      class="input"
                      value="<?= htmlspecialchars((string) ($formValues['name'] ?? $profileUser['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                      required
                      minlength="2"
                      maxlength="100"
                    >
                  </div>
                </div>

                <div class="form-group">
                  <label class="label" for="edit-email-input">Email Address</label>
                  <div class="input-wrapper">
                    <svg class="icon" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/></svg>
                    <input
                      type="email"
                      id="edit-email-input"
                      name="email"
                      class="input"
                      value="<?= htmlspecialchars((string) ($formValues['email'] ?? $profileUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                      required
                      maxlength="255"
                    >
                  </div>
                </div>

                <button type="submit" class="btn btn-primary" id="save-name-btn">
                  <span>Save Changes</span>
                </button>
              </form>
            </section>

            <!-- Change Password Card (#change-password-form) -->
            <section class="card">
              <div class="card-header">
                <div class="flex items-center gap-2">
                  <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  <h3 class="card-title">Change Password</h3>
                </div>
              </div>
              <p class="text-sm text-muted mb-4">Ensure your account uses a strong and unique password.</p>

              <div id="password-change-error" class="auth-alert auth-alert-error hidden" role="alert"></div>

              <form id="change-password-form" class="form" method="post" action="profile">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                  <label class="label" for="current-password-input">Current Password</label>
                  <div class="input-wrapper password-wrapper">
                    <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="current-password-input" name="current_password" class="input" required maxlength="128" autocomplete="current-password">
                    <button type="button" class="password-toggle-btn" data-target="current-password-input" aria-label="Toggle password visibility">
                      <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                </div>

                <div class="form-group">
                  <label class="label" for="new-password-input">New Password</label>
                  <div class="input-wrapper password-wrapper">
                    <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="new-password-input" name="new_password" class="input" required minlength="8" maxlength="72" autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" data-target="new-password-input" aria-label="Toggle password visibility">
                      <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                </div>

                <div class="form-group">
                  <label class="label" for="confirm-new-password-input">Confirm New Password</label>
                  <div class="input-wrapper password-wrapper">
                    <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input type="password" id="confirm-new-password-input" name="confirm_password" class="input" required minlength="8" maxlength="72" autocomplete="new-password">
                    <button type="button" class="password-toggle-btn" data-target="confirm-new-password-input" aria-label="Toggle confirm password visibility">
                      <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary" id="save-password-btn">
                  <span>Update Password</span>
                </button>
              </form>
            </section>

            <?php if (($profileUser['role'] ?? '') !== 'admin'): ?>
            <!-- Danger Zone: Delete Account (#delete-account-btn) -->
            <section class="card danger-zone-card" style="grid-column: 1 / -1;">
              <div class="card-header">
                <div class="danger-zone-header">
                  <svg class="icon" viewBox="0 0 24 24"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/></svg>
                  <h3 class="card-title text-danger">Danger Zone</h3>
                </div>
              </div>
              <div class="flex justify-between items-center flex-wrap gap-4">
                <div>
                  <h4 style="font-size: var(--fs-base); font-weight: 600;">Delete this account</h4>
                  <p class="text-sm text-muted mt-1">Permanently delete your account and all associated data.</p>
                </div>
                <button type="button" class="btn btn-danger" id="delete-account-btn" onclick="openModal('delete-account-modal')">
                  <svg class="icon" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                  <span>Delete Account</span>
                </button>
              </div>
            </section>
            <?php endif; ?>

          </div>

        </div>

      </main>
    </div>
  </div>

  <?php if (($profileUser['role'] ?? '') !== 'admin'): ?>
  <div class="modal-overlay" id="delete-account-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
      <div class="modal-header">
        <div>
          <h3>Delete your account?</h3>
          <p class="text-sm text-muted">This action cannot be undone.</p>
        </div>
        <button type="button" class="btn-icon" data-close-modal aria-label="Close dialog">
          <svg class="icon" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <form class="form" method="post" action="profile">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="delete_account">
        <div class="modal-body">
          <p class="text-sm text-danger mb-4">
            Deleting your account permanently deletes all associated tasks, categories, and reminders.
          </p>
          <div class="form-group">
            <label class="label" for="delete-account-password">Current Password</label>
            <input
              type="password"
              id="delete-account-password"
              name="current_password"
              class="input"
              required
              maxlength="128"
              autocomplete="current-password"
            >
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
          <button type="submit" class="btn btn-danger">Permanently Delete Account</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="bg-glow" aria-hidden="true"></div>
  <?php require dirname(__DIR__) . '/partials/auth-bootstrap.php'; ?>
  <script src="public/js/layout.js?v=20261214-1"></script>
  <script src="public/js/auth.js"></script>
  <script>
    initPage('profile', 'Profile', 'Manage your account and view task stats');
  </script>
</body>
</html>
