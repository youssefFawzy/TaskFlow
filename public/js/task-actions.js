function escapeTaskHTML(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[character]);
}

function isOverdue(task) {
  if (!task.deadline || task.status === 'completed') return false;
  const deadline = new Date(String(task.deadline).replace(' ', 'T'));
  return !Number.isNaN(deadline.getTime()) && deadline < new Date();
}

function taskDeadlineLabel(value) {
  if (!value) return '';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return '';
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function createTaskCard(task) {
  const id = Number(task.id);
  const isCompleted = task.status === 'completed';
  const overdue = isOverdue(task);
  const priority = ['low', 'medium', 'high'].includes(task.priority) ? task.priority : 'medium';
  const category = task.category_name
    ? `${task.category_icon ? `${task.category_icon} ` : ''}${task.category_name}`
    : 'Uncategorized';
  const categoryColor = /^#[0-9a-f]{6}$/i.test(String(task.category_color || ''))
    ? task.category_color
    : 'var(--primary)';
  const deadline = taskDeadlineLabel(task.deadline);
  const csrf = escapeTaskHTML(window.TASKFLOW_CSRF_TOKEN || '');
  const statusLabel = task.status === 'in_progress' ? 'In progress' : (isCompleted ? 'Completed' : 'Pending');

  return `
    <article class="task-card ${isCompleted ? 'completed' : ''}" id="card-${id}"
             data-id="${id}" data-priority="${priority}" data-category="${escapeTaskHTML(task.category_id ?? '')}"
             data-status="${escapeTaskHTML(task.status)}">
      <div class="task-card-header">
        <form action="tasks/toggle" method="post" class="task-toggle-form">
          <input type="hidden" name="_csrf" value="${csrf}">
          <input type="hidden" name="id" value="${id}">
          <button class="task-card-checkbox" type="submit" aria-label="${isCompleted ? 'Mark as pending' : 'Mark as complete'}">${icon('check')}</button>
        </form>
        <div class="task-card-title-area"><p class="task-card-title">${escapeTaskHTML(task.title || 'Untitled task')}</p></div>
        <div class="task-card-actions">
          <a href="tasks/edit?id=${id}" class="btn-icon btn-edit" aria-label="Edit task">${icon('edit')}</a>
          <form action="tasks/delete" method="post" onsubmit="return confirm('Delete this task permanently?')">
            <input type="hidden" name="_csrf" value="${csrf}">
            <input type="hidden" name="id" value="${id}">
            <button class="btn-icon btn-delete" type="submit" aria-label="Delete task">${icon('trash')}</button>
          </form>
        </div>
      </div>
      ${task.description ? `<p class="task-card-description">${escapeTaskHTML(task.description)}</p>` : ''}
      <div class="task-card-meta">
        <span class="badge badge-${priority}">${escapeTaskHTML(priority[0].toUpperCase() + priority.slice(1))}</span>
        <span class="tag" style="--tag-color:${categoryColor}">${escapeTaskHTML(category)}</span>
        <span class="badge badge-info">${statusLabel}</span>
        ${deadline ? `<span class="task-card-deadline ${overdue ? 'overdue' : ''}">${overdue ? 'Overdue · ' : ''}${escapeTaskHTML(deadline)}</span>` : ''}
      </div>
    </article>`;
}
