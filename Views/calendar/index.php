<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="/TaskFlow/">
  <title>Calendar · TaskFlow</title>
  <link rel="stylesheet" href="public/css/main.css">
  <link rel="stylesheet" href="public/css/task-card.css">
  <link rel="stylesheet" href="public/css/calendar.css">
</head>
<body>

  <div class="app-layout">
    <aside id="sidebar" class="sidebar"></aside>
    <div class="app-main">
      <header id="topbar" class="topbar"></header>
      <main class="main-content">
        <section class="page-header">
          <div>
            <h1 class="page-title">Calendar</h1>
            <p class="page-subtitle">See the deadlines coming up for your tasks.</p>
          </div>
          <div class="calendar-header-actions">
            <!-- User filter for admin -->
            <div id="calendar-user-filter-wrapper" class="calendar-user-filter-wrapper" style="display: none;">
              <label for="calendar-user-filter" class="text-xs text-muted" style="white-space: nowrap;">User Tasks:</label>
              <select id="calendar-user-filter" class="select select-sm" style="min-width: 170px;">
                <option value="all">All Users (Admin View)</option>
              </select>
            </div>
            <a class="btn btn-primary" href="tasks/create">Add task</a>
          </div>
        </section>

        <section class="calendar-layout">
          <div class="card calendar-card">
            <div class="calendar-header" id="calendar-header">
              <div class="calendar-title-group">
                <div class="calendar-dropdown-selectors">
                  <h2 id="month-title" class="sr-only"></h2>
                  <select id="quick-month-select" class="select select-sm month-select-dropdown" aria-label="Select month">
                    <option value="0">January</option>
                    <option value="1">February</option>
                    <option value="2">March</option>
                    <option value="3">April</option>
                    <option value="4">May</option>
                    <option value="5">June</option>
                    <option value="6">July</option>
                    <option value="7">August</option>
                    <option value="8">September</option>
                    <option value="9">October</option>
                    <option value="10">November</option>
                    <option value="11">December</option>
                  </select>
                  <select id="quick-year-select" class="select select-sm year-select-dropdown" aria-label="Select year">
                    <!-- Populated dynamically via /js/calendar.js -->
                  </select>
                </div>
                <p class="text-muted text-sm mt-1">Select a day or jump directly to any date.</p>
              </div>

              <div class="calendar-nav-controls">
                <!-- Jump to Day Native Picker -->
                <div class="calendar-jump-wrapper" title="Jump directly to any day">
                  <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                  <input type="date" id="calendar-quick-jump" class="calendar-jump-input" title="Jump to any date">
                </div>

                <div class="calendar-nav">
                  <button class="btn btn-secondary btn-sm" type="button" id="today-btn">Today</button>
                  <button class="btn-icon" type="button" id="prev-month" aria-label="Previous month" title="Previous month">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                  </button>
                  <button class="btn-icon" type="button" id="next-month" aria-label="Next month" title="Next month">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                  </button>
                </div>
              </div>
            </div>


            <div class="calendar-grid" id="calendar-grid" role="grid" aria-label="Monthly calendar"></div>
            <div class="calendar-legend" aria-label="Priority legend">
              <span><i class="priority-dot high"></i> High priority</span>
              <span><i class="priority-dot medium"></i> Medium priority</span>
              <span><i class="priority-dot low"></i> Low priority</span>
            </div>
          </div>

          <aside class="calendar-side">
            <section class="card day-panel">
              <div class="card-header">
                <h2 class="card-title" id="day-panel-title">Tasks for today</h2>
                <span class="badge badge-primary no-dot" id="day-task-count">0 tasks</span>
              </div>
              <div class="calendar-task-list" id="day-panel" aria-live="polite"></div>
            </section>
            <section class="card upcoming-panel" id="upcoming">
              <div class="card-header">
                <h2 class="card-title">Upcoming deadlines</h2>
                <span class="text-xs text-muted">Next 7 days</span>
              </div>
              <div class="upcoming-list" id="upcoming-list" aria-live="polite"></div>
            </section>
          </aside>
        </section>
      </main>
    </div>
  </div>

  <div class="bg-glow" aria-hidden="true"></div>
  <?php require dirname(__DIR__) . '/partials/auth-bootstrap.php'; ?>
  <script src="public/js/layout.js"></script>
  <script src="public/js/auth.js"></script>
  <script src="public/js/category-data.js"></script>
  <script src="public/js/task-actions.js"></script>
  <script src="public/js/calendar.js"></script>
  <script>
    initPage('calendar', 'Calendar', 'See your deadlines');
    initCalendarPage();
  </script>
</body>
</html>
