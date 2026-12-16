function initForm() {
  const title = document.getElementById('task-title');
  const description = document.getElementById('task-description');
  const deadline = document.getElementById('task-deadline');
  const reminder = document.getElementById('task-reminder');
  const counter = document.getElementById('char-counter');

  [title, description, deadline, reminder].forEach((field) => {
    if (field) {
      field.addEventListener('input', updateTaskPreview);
      field.addEventListener('change', updateTaskPreview);
    }
  });
  document.querySelectorAll('input[name="priority"]').forEach((field) => {
    field.addEventListener('change', () => {
      syncPriorityCards();
      updateTaskPreview();
    });
  });
  if (description && counter) {
    description.addEventListener('input', () => {
      counter.textContent = `${description.value.length} / 500`;
    });
    counter.textContent = `${description.value.length} / 500`;
  }
  syncPriorityCards();
  updateTaskPreview();
}

function syncPriorityCards() {
  document.querySelectorAll('.priority-card').forEach((card) => {
    const radio = card.querySelector('input[name="priority"]');
    card.classList.toggle('selected', Boolean(radio && radio.checked));
  });
}

function updateTaskPreview() {
  const title = document.getElementById('task-title');
  const description = document.getElementById('task-description');
  const deadline = document.getElementById('task-deadline');
  const reminder = document.getElementById('task-reminder');
  const priority = document.querySelector('input[name="priority"]:checked');
  const titlePreview = document.getElementById('preview-title');
  const descriptionPreview = document.getElementById('preview-description');
  const priorityPreview = document.getElementById('preview-priority');
  const deadlinePreview = document.getElementById('preview-deadline');
  const reminderPreview = document.getElementById('reminder-preview');

  if (!titlePreview) return;
  titlePreview.textContent = title.value.trim() || 'Task title';
  descriptionPreview.textContent = description.value;
  descriptionPreview.hidden = !description.value;
  const selectedPriority = priority ? priority.value : 'medium';
  priorityPreview.textContent = selectedPriority[0].toUpperCase() + selectedPriority.slice(1);
  priorityPreview.className = `badge badge-${selectedPriority}`;
  deadlinePreview.textContent = deadline.value ? new Date(deadline.value).toLocaleString() : '';
  if (reminderPreview && reminder) {
    reminderPreview.textContent = reminder.value
      ? `TaskFlow will notify you at ${new Date(reminder.value).toLocaleString()}.`
      : 'Leave blank if you do not want a reminder.';
  }
}
