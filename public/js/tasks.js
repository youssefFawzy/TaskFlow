let taskView = 'list';
let taskSearchTimer = null;

function initTasksPage() {
  const filters = window.TASKFLOW_FILTERS || {};
  const search = document.getElementById('search-input');
  const category = document.getElementById('filter-category');
  const formControls = ['filter-priority', 'filter-status', 'sort-by', 'sort-order'];

  search.value = filters.q || '';
  populateCategoryFilter(filters.category || category.dataset.selected || 'all');
  formControls.forEach((id) => {
    const control = document.getElementById(id);
    if (filters[id === 'sort-by' ? 'sort' : (id === 'sort-order' ? 'direction' : id.replace('filter-', ''))]) {
      control.value = filters[id === 'sort-by' ? 'sort' : (id === 'sort-order' ? 'direction' : id.replace('filter-', ''))];
    }
    control.addEventListener('change', submitTaskFilters);
  });

  category.addEventListener('change', submitTaskFilters);
  search.addEventListener('input', () => {
    window.clearTimeout(taskSearchTimer);
    taskSearchTimer = window.setTimeout(submitTaskFilters, 300);
  });
  document.getElementById('view-toggle').addEventListener('click', toggleTaskView);
  renderTasksPage();
}

function populateCategoryFilter(selectedCategory = 'all') {
  const select = document.getElementById('filter-category');
  const categories = Array.isArray(window.TASKFLOW_CATEGORIES) ? window.TASKFLOW_CATEGORIES : [];
  select.innerHTML = '<option value="all">All categories</option>' + categories.map((category) =>
    `<option value="${escapeTaskHTML(category.id)}">${escapeTaskHTML(category.icon ? `${category.icon} ` : '')}${escapeTaskHTML(category.name)}</option>`
  ).join('');
  select.value = String(selectedCategory);
}

function submitTaskFilters() {
  const parameters = new URLSearchParams();
  const values = {
    q: document.getElementById('search-input').value.trim(),
    category: document.getElementById('filter-category').value,
    priority: document.getElementById('filter-priority').value,
    status: document.getElementById('filter-status').value,
    sort: document.getElementById('sort-by').value,
    direction: document.getElementById('sort-order').value
  };

  Object.entries(values).forEach(([key, value]) => {
    if (value && value !== 'all') parameters.set(key, value);
  });
  window.location.assign(`${appUrl('tasks')}?${parameters.toString()}`);
}

function taskRows() {
  return Array.isArray(window.TASKFLOW_TASKS) ? window.TASKFLOW_TASKS : [];
}

function renderTasksPage() {
  const tasks = taskRows();
  const stats = window.TASKFLOW_STATS || { total: tasks.length, completed: 0, pending: 0, overdue: 0 };
  updateTaskStats(stats);

  const taskList = document.getElementById('task-list');
  const emptyState = document.getElementById('empty-state');
  taskList.classList.toggle('is-grid', taskView === 'grid');
  taskList.innerHTML = tasks.map(createTaskCard).join('');
  document.getElementById('task-result-count').textContent = `${tasks.length} ${tasks.length === 1 ? 'task' : 'tasks'}`;
  emptyState.classList.toggle('hidden', tasks.length > 0);

  const noTasksExist = Number(stats.total) === 0;
  document.getElementById('empty-state-title').textContent = noTasksExist ? 'No tasks yet' : 'No matching tasks';
  document.getElementById('empty-state-message').textContent = noTasksExist
    ? 'Add your first task and it will show up here.'
    : 'Try changing your search or filters.';
  document.getElementById('empty-state-add').classList.toggle('hidden', !noTasksExist);
}

function updateTaskStats(stats) {
  document.getElementById('stat-total').textContent = String(stats.total ?? 0);
  document.getElementById('stat-completed').textContent = String(stats.completed ?? 0);
  document.getElementById('stat-pending').textContent = String(stats.pending ?? 0);
  document.getElementById('stat-overdue').textContent = String(stats.overdue ?? 0);
}

function toggleTaskView() {
  taskView = taskView === 'list' ? 'grid' : 'list';
  const button = document.getElementById('view-toggle');
  button.setAttribute('aria-pressed', taskView === 'grid' ? 'true' : 'false');
  button.lastChild.textContent = taskView === 'grid' ? ' List view' : ' Grid view';
  renderTasksPage();
}
