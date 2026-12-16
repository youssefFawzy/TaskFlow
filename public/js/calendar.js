let calendarMonth = new Date(new Date().getFullYear(), new Date().getMonth(), 1);
let selectedCalendarDate = toCalendarDate(new Date());
let calendarTasks = [];
let calendarRequestId = 0;
const calendarTaskCache = new Map();

function initCalendarPage() {
  if (!requireLogin(true)) return;

  document.getElementById('prev-month')?.addEventListener('click', () => changeCalendarMonth(-1));
  document.getElementById('next-month')?.addEventListener('click', () => changeCalendarMonth(1));
  document.getElementById('today-btn')?.addEventListener('click', goToToday);

  const jumpInput = document.getElementById('calendar-quick-jump');
  jumpInput?.addEventListener('change', (event) => {
    const value = event.currentTarget.value;
    if (!value || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return;
    const parsed = parseCalendarDate(value);
    calendarMonth = new Date(parsed.getFullYear(), parsed.getMonth(), 1);
    selectedCalendarDate = value;
    renderCalendarPage();
  });

  initMonthYearSelectors();
  document.getElementById('calendar-grid')?.addEventListener('click', selectCalendarDay);
  renderCalendarPage();
}

function initMonthYearSelectors() {
  const monthSelect = document.getElementById('quick-month-select');
  const yearSelect = document.getElementById('quick-year-select');
  if (yearSelect) {
    const currentYear = new Date().getFullYear();
    yearSelect.innerHTML = '';
    for (let year = currentYear - 3; year <= currentYear + 6; year++) {
      const option = document.createElement('option');
      option.value = year;
      option.textContent = year;
      yearSelect.appendChild(option);
    }
    yearSelect.addEventListener('change', () => {
      calendarMonth = new Date(Number(yearSelect.value), calendarMonth.getMonth(), 1);
      renderCalendarPage();
    });
  }
  monthSelect?.addEventListener('change', () => {
    calendarMonth = new Date(calendarMonth.getFullYear(), Number(monthSelect.value), 1);
    renderCalendarPage();
  });
}

function changeCalendarMonth(amount) {
  calendarMonth = new Date(calendarMonth.getFullYear(), calendarMonth.getMonth() + amount, 1);
  renderCalendarPage();
}

function goToToday() {
  const today = new Date();
  calendarMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  selectedCalendarDate = toCalendarDate(today);
  renderCalendarPage();
}

function selectCalendarDay(event) {
  const dayButton = event.target.closest('[data-calendar-date]');
  if (!dayButton) return;
  selectedCalendarDate = dayButton.dataset.calendarDate;
  renderCalendarGrid(calendarTasks);
  renderDayPanel(calendarTasks);
}

async function loadCalendarTasks() {
  const year = calendarMonth.getFullYear();
  const month = calendarMonth.getMonth();
  const startDate = toCalendarDate(new Date(year, month, 1));
  const endDate = toCalendarDate(new Date(year, month + 1, 0));
  const cacheKey = `${startDate}:${endDate}`;
  if (calendarTaskCache.has(cacheKey)) return calendarTaskCache.get(cacheKey);

  const parameters = new URLSearchParams({ start: startDate, end: endDate });
  const response = await fetch(`${appUrl('calendar/tasks')}?${parameters}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error('The server returned an unreadable calendar response.');
  }
  if (!response.ok || !Array.isArray(result.tasks)) {
    throw new Error(result.error || 'Calendar tasks could not be loaded.');
  }

  calendarTaskCache.set(cacheKey, result.tasks);
  return result.tasks;
}

async function renderCalendarPage() {
  const requestId = ++calendarRequestId;
  const monthSelect = document.getElementById('quick-month-select');
  const yearSelect = document.getElementById('quick-year-select');
  const jumpInput = document.getElementById('calendar-quick-jump');
  if (monthSelect) monthSelect.value = String(calendarMonth.getMonth());
  if (yearSelect) yearSelect.value = String(calendarMonth.getFullYear());
  if (jumpInput) jumpInput.value = selectedCalendarDate;

  try {
    calendarTasks = await loadCalendarTasks();
    if (requestId !== calendarRequestId) return;
    renderCalendarGrid(calendarTasks);
    renderDayPanel(calendarTasks);
    renderUpcomingTasks(calendarTasks);
  } catch (error) {
    if (requestId !== calendarRequestId) return;
    console.error('Unable to load calendar tasks:', error);
    document.getElementById('calendar-grid').innerHTML =
      '<p class="calendar-empty text-muted">Calendar tasks could not be loaded. Refresh the page and try again.</p>';
    document.getElementById('day-panel').innerHTML = '';
    document.getElementById('upcoming-list').innerHTML = '';
    if (typeof showToast === 'function') showToast(error.message, 'error');
  }
}

function renderCalendarGrid(tasks) {
  const grid = document.getElementById('calendar-grid');
  if (!grid) return;

  const year = calendarMonth.getFullYear();
  const month = calendarMonth.getMonth();
  const monthTitle = calendarMonth.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
  document.getElementById('month-title').textContent = monthTitle;
  grid.setAttribute('aria-label', monthTitle);

  const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  const firstWeekday = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const today = toCalendarDate(new Date());
  const cells = weekdays.map(day => `<div class="calendar-weekday" role="columnheader">${day}</div>`);
  for (let blank = 0; blank < firstWeekday; blank++) {
    cells.push('<div class="calendar-day calendar-day-blank" role="gridcell" aria-hidden="true"></div>');
  }

  for (let day = 1; day <= daysInMonth; day++) {
    const dateKey = toCalendarDate(new Date(year, month, day));
    const dayTasks = tasks.filter(task => taskDate(task) === dateKey);
    const overdueCount = dayTasks.filter(isCalendarTaskOverdue).length;
    const dots = dayTasks.slice(0, 4).map(task =>
      `<i class="priority-dot ${getCalendarPriority(task)}" aria-hidden="true"></i>`
    ).join('') + (overdueCount ? '<i class="priority-dot overdue" aria-hidden="true"></i>' : '');
    const dayName = parseCalendarDate(dateKey).toLocaleDateString('en-US', {
      weekday: 'long', month: 'long', day: 'numeric', year: 'numeric'
    });
    const classes = [
      'calendar-day',
      dateKey === today ? 'is-today' : '',
      dateKey === selectedCalendarDate ? 'is-selected' : '',
      dayTasks.length ? 'has-tasks' : '',
      overdueCount ? 'has-overdue' : ''
    ].filter(Boolean).join(' ');

    cells.push(`
      <button type="button" class="${classes}" role="gridcell" data-calendar-date="${dateKey}"
              aria-label="${dayName}, ${dayTasks.length} ${dayTasks.length === 1 ? 'task' : 'tasks'}${overdueCount ? `, ${overdueCount} overdue` : ''}"
              aria-pressed="${dateKey === selectedCalendarDate}">
        <span class="calendar-day-number">${day}</span>
        <span class="calendar-day-dots">${dots}</span>
      </button>`);
  }
  grid.innerHTML = cells.join('');
}

function renderDayPanel(tasks) {
  const panel = document.getElementById('day-panel');
  const countElement = document.getElementById('day-task-count');
  const titleElement = document.getElementById('day-panel-title');
  if (!panel) return;

  const selectedTasks = tasks.filter(task => taskDate(task) === selectedCalendarDate);
  const selectedDate = parseCalendarDate(selectedCalendarDate);
  const dateLabel = selectedDate.toLocaleDateString('en-US', { month: 'long', day: 'numeric' });
  if (titleElement) {
    titleElement.textContent = selectedCalendarDate === toCalendarDate(new Date())
      ? 'Tasks for today'
      : `Tasks for ${dateLabel}`;
  }
  if (countElement) countElement.textContent = `${selectedTasks.length} ${selectedTasks.length === 1 ? 'task' : 'tasks'}`;

  panel.innerHTML = selectedTasks.length
    ? selectedTasks.sort((a, b) => new Date(a.deadline) - new Date(b.deadline)).map(createTaskCard).join('')
    : '<p class="calendar-empty text-muted">No tasks due on this day.</p>';
}

function renderUpcomingTasks(tasks) {
  const upcomingList = document.getElementById('upcoming-list');
  if (!upcomingList) return;

  const now = new Date();
  const end = new Date(now.getTime() + 7 * 24 * 60 * 60 * 1000);
  const upcoming = tasks
    .filter(task => task.status !== 'completed')
    .filter(task => {
      const deadline = parseTaskDateTime(task.deadline);
      return deadline >= now && deadline <= end;
    })
    .sort((a, b) => parseTaskDateTime(a.deadline) - parseTaskDateTime(b.deadline));

  upcomingList.innerHTML = upcoming.length
    ? upcoming.map(task => `
        <a class="upcoming-task" href="tasks/edit?id=${encodeURIComponent(task.id)}">
          <span class="upcoming-priority ${getCalendarPriority(task)}"></span>
          <span class="upcoming-task-info">
            <strong>${escapeHTML(task.title || 'Untitled task')}</strong>
            <small>${escapeHTML(formatDate(task.deadline))}</small>
          </span>
          ${icon('arrow')}
        </a>`).join('')
    : '<p class="calendar-empty text-muted">No upcoming deadlines in the next 7 days.</p>';
}

function taskDate(task) {
  if (!task || !task.deadline) return '';
  return toCalendarDate(parseTaskDateTime(task.deadline));
}

function parseTaskDateTime(value) {
  return new Date(String(value || '').replace(' ', 'T'));
}

function isCalendarTaskOverdue(task) {
  if (!task.deadline || task.status === 'completed') return false;
  const deadline = parseTaskDateTime(task.deadline);
  return !Number.isNaN(deadline.getTime()) && deadline < new Date();
}

function getCalendarPriority(task) {
  return ['high', 'medium', 'low'].includes(task.priority) ? task.priority : 'low';
}

function toCalendarDate(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function parseCalendarDate(value) {
  const [year, month, day] = value.split('-').map(Number);
  return new Date(year, month - 1, day);
}
