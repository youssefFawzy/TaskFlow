<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="/TaskFlow/">
  <title>Sign up · TaskFlow</title>
  <link rel="stylesheet" href="public/css/main.css">
  <link rel="stylesheet" href="public/css/auth.css">
</head>
<body>

  <!-- Top bar navigation -->
  <header class="auth-nav">
    <a href="" class="brand" id="auth-nav-brand">
      <span class="brand-logo">
        <svg class="icon" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
      </span>
      <span>Task<span class="text-gradient">Flow</span></span>
    </a>
    <div class="flex items-center gap-3">
      <button class="btn-icon" id="theme-toggle" aria-label="Toggle theme">
        <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <a href="" class="btn btn-ghost btn-sm">Back home</a>
    </div>
  </header>

  <main class="auth-page">
    <div class="auth-card">
      <div class="auth-header">
        <a href="" class="auth-logo-badge" title="Go to homepage">
          <svg class="icon" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        </a>
        <h1>Create an account</h1>
        <p>Start organizing and prioritizing tasks in seconds</p>
      </div>

      <!-- Error alert box -->
      <div id="register-error" class="auth-alert auth-alert-error<?= empty($error) ? ' hidden' : '' ?>" role="alert"><?= htmlspecialchars((string) ($error ?? ''), ENT_QUOTES, 'UTF-8') ?></div>

      <!-- Registration Form -->
      <form id="register-form" class="form" method="post" action="register">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars((string) ($redirect ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
          <label class="label" for="reg-name">Full Name <span class="required">*</span></label>
          <div class="input-wrapper">
            <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
            <input 
              type="text" 
              id="reg-name" 
              name="name" 
              class="input" 
              placeholder="e.g. John Doe"
              value="<?= htmlspecialchars((string) ($name ?? ''), ENT_QUOTES, 'UTF-8') ?>"
              autocomplete="name" 
              minlength="2"
              maxlength="100"
              required
            >
          </div>
        </div>

        <div class="form-group">
          <label class="label" for="reg-email">Email Address <span class="required">*</span></label>
          <div class="input-wrapper">
            <svg class="icon" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/></svg>
            <input 
              type="email" 
              id="reg-email" 
              name="email" 
              class="input" 
              placeholder="name@example.com"
              value="<?= htmlspecialchars((string) ($email ?? ''), ENT_QUOTES, 'UTF-8') ?>"
              autocomplete="email" 
              maxlength="255"
              required
            >
          </div>
        </div>

        <div class="form-group">
          <label class="label" for="reg-password">Password <span class="required">*</span></label>
          <div class="input-wrapper password-wrapper">
            <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input 
              type="password" 
              id="reg-password" 
              name="password" 
              class="input" 
              placeholder="At least 8 characters"
              autocomplete="new-password" 
              minlength="8"
              maxlength="72"
              required
            >
            <button 
              type="button" 
              class="password-toggle-btn" 
              data-target="reg-password" 
              aria-label="Toggle password visibility"
            >
              <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>

          <!-- Password strength meter -->
          <div class="strength-meter" id="strength-meter">
            <div class="strength-bar-track" id="strength-bar">
              <span class="strength-segment"></span>
              <span class="strength-segment"></span>
              <span class="strength-segment"></span>
              <span class="strength-segment"></span>
            </div>
            <div class="strength-label">
              <span>Password strength</span>
              <span class="strength-text" id="strength-text">None</span>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label class="label" for="reg-confirm">Confirm Password <span class="required">*</span></label>
          <div class="input-wrapper password-wrapper">
            <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input 
              type="password" 
              id="reg-confirm" 
              name="confirm" 
              class="input" 
              placeholder="Re-enter your password" 
              autocomplete="new-password" 
              minlength="8"
              maxlength="72"
              required
            >
            <button 
              type="button" 
              class="password-toggle-btn" 
              data-target="reg-confirm" 
              aria-label="Toggle confirm password visibility"
            >
              <svg class="icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg mt-3" id="register-btn">
          <span>Create Account</span>
          <svg class="icon" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
      </form>

      <div class="auth-divider">or</div>

      <!-- Guest Continue -->
      <form method="post" action="guest">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars((string) ($redirect ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn btn-secondary btn-block" id="continue-guest-btn">
          <svg class="icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
          <span>Continue as guest</span>
        </button>
      </form>

      <div class="auth-footer">
        <p>Already have an account? <a href="login<?= !empty($redirect) ? '?redirect=' . rawurlencode($redirect) : '' ?>" id="link-to-login">Log in here</a></p>
      </div>
    </div>
  </main>

  <?php require dirname(__DIR__) . '/partials/auth-bootstrap.php'; ?>
  <script src="public/js/layout.js?v=20261214-1"></script>
  <script src="public/js/auth.js"></script>
</body>
</html>
