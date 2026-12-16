<?php
$escape = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$task = $task ?? [];
$isEditing = (bool) ($isEditing ?? false);
$deadlineValue = $task['deadline_local'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="/TaskFlow/">
  <title><?= $isEditing ? 'Edit Task' : 'Add Task' ?> · TaskFlow</title>
  <link rel="stylesheet" href="public/css/main.css">
  <link rel="stylesheet" href="public/css/task-form.css">
  <link rel="stylesheet" href="public/css/task-card.css">
</head>
<body>
  <div class="app-layout">
    <aside id="sidebar" class="sidebar"></aside>
    <div class="app-main">
      <header id="topbar" class="topbar"></header>
      <main class="main-content">
        <div class="page-header">
          <div>
            <h1 class="page-title"><?= $isEditing ? 'Edit Task' : 'Add New Task' ?></h1>
            <p class="page-subtitle"><?= $isEditing ? 'Update your task details' : 'Create a task to stay on track' ?></p>
          </div>
        </div>

        <div class="task-form-layout">
          <div class="task-form-panel">
            <?php if (!empty($task['form_error'])): ?>
              <div class="auth-alert auth-alert-error" role="alert"><?= $escape($task['form_error']) ?></div>
            <?php endif; ?>
            <form id="task-form" class="form" action="tasks/save" method="post">
              <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
              <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= $escape($task['id']) ?>">
              <?php endif; ?>

              <div class="form-section">
                <p class="form-section-title">Task Details</p>
                <div class="form-group">
                  <label class="label" for="task-title">Title <span class="required">*</span></label>
                  <input class="input" type="text" id="task-title" name="title" maxlength="255"
                         value="<?= $escape($task['title'] ?? '') ?>" autocomplete="off" required>
                </div>
                <div class="form-group">
                  <label class="label" for="task-description">Description</label>
                  <textarea class="textarea" id="task-description" name="description" maxlength="500"
                            rows="4"><?= $escape($task['description'] ?? '') ?></textarea>
                  <span class="char-counter" id="char-counter">0 / 500</span>
                </div>
              </div>

              <div class="form-section">
                <p class="form-section-title">Deadline</p>
                <div class="form-group">
                  <label class="label" for="task-deadline">Date and time <span class="required">*</span></label>
                  <input class="input" type="datetime-local" id="task-deadline" name="deadline"
                         value="<?= $escape($deadlineValue) ?>" required>
                </div>
                <?php if (empty($isGuest)): ?>
                  <div class="form-group">
                    <label class="label" for="task-reminder">Remind me at</label>
                    <input class="input" type="datetime-local" id="task-reminder" name="remind_at"
                           value="<?= $escape($reminderAt ?? '') ?>">
                    <span class="hint-text" id="reminder-preview" aria-live="polite">Leave blank if you do not want a reminder.</span>
                  </div>
                <?php else: ?>
                  <p class="hint-text">Sign in to save persistent task reminders.</p>
                <?php endif; ?>
              </div>

              <div class="form-section">
                <p class="form-section-title">Priority</p>
                <div class="priority-selector">
                  <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $value => $label): ?>
                    <label class="priority-card<?= ($task['priority'] ?? 'medium') === $value ? ' selected' : '' ?>" data-priority="<?= $value ?>">
                      <input type="radio" name="priority" value="<?= $value ?>"<?= ($task['priority'] ?? 'medium') === $value ? ' checked' : '' ?>>
                      <span class="priority-dot"></span><span class="priority-label"><?= $label ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="form-section">
                <p class="form-section-title">Organisation</p>
                <div class="form-row">
                  <div class="form-group">
                    <label class="label" for="task-category">Category</label>
                    <select class="select" id="task-category" name="category_id">
                      <option value="">Uncategorized</option>
                      <?php foreach (($categories ?? []) as $category): ?>
                        <option value="<?= $escape($category['id']) ?>"<?= (string) ($task['category_id'] ?? '') === (string) $category['id'] ? ' selected' : '' ?>>
                          <?= $escape(trim(($category['icon'] ?? '') . ' ' . $category['name'])) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <?php if ($isEditing): ?>
                    <div class="form-group">
                      <label class="label" for="task-status">Status</label>
                      <select class="select" id="task-status" name="status">
                        <?php foreach (['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed'] as $value => $label): ?>
                          <option value="<?= $value ?>"<?= ($task['status'] ?? 'pending') === $value ? ' selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php else: ?>
                    <input type="hidden" name="status" value="pending">
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Save changes' : 'Add task' ?></button>
                <a href="tasks" class="btn btn-secondary">Cancel</a>
                <?php if ($isEditing): ?>
                  <button type="submit" class="btn btn-danger" formaction="tasks/delete" formmethod="post" formnovalidate
                          onclick="return confirm('Delete this task permanently?')">Delete</button>
                <?php endif; ?>
              </div>
            </form>
          </div>

          <aside class="preview-panel" aria-live="polite">
            <p class="preview-heading">Live Preview</p>
            <div class="task-card" id="task-preview">
              <div class="task-card-header"><div class="task-card-title-area"><p class="task-card-title" id="preview-title"><?= $escape($task['title'] ?? 'Task title') ?></p></div></div>
              <p class="task-card-description" id="preview-description"><?= $escape($task['description'] ?? '') ?></p>
              <div class="task-card-meta"><span class="badge badge-medium" id="preview-priority"><?= ucfirst($escape($task['priority'] ?? 'medium')) ?></span><span class="task-card-deadline" id="preview-deadline"></span></div>
            </div>
          </aside>
        </div>
      </main>
    </div>
  </div>
  <div class="bg-glow" aria-hidden="true"></div>
  <?php require dirname(__DIR__) . '/partials/auth-bootstrap.php'; ?>
  <script src="public/js/layout.js?v=20261214-1"></script>
  <script src="public/js/auth.js"></script>
  <script src="public/js/task-form.js?v=20261214-2"></script>
  <script>initPage('task-form', '<?= $isEditing ? 'Edit Task' : 'Add Task' ?>'); initForm();</script>
</body>
</html>
