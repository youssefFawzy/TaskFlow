# TaskFlow

TaskFlow is a traditional PHP MVC project for XAMPP. The root `index.php` is the front controller; application routes are handled by controllers, models use PDO/MySQL, and the existing pages are PHP views.

## Run with XAMPP

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Place the project at `D:\xampp\htdocs\TaskFlow` (or in the equivalent `htdocs\TaskFlow` directory on your computer).
3. If the `taskflow` database has not been initialized, open phpMyAdmin, select **Import**, and import `Database/schema.sql`. Import it only once for a new database. If the tables already exist, skip this step; do not drop or recreate the database.
4. Configure the root `.env` file with your database connection and administrator settings. The local development defaults are `localhost:3306`, database `taskflow`, and user `root`. The `.env` file is excluded from Git. TaskFlow uses `Africa/Cairo` for application dates by default and aligns the MySQL session timezone with it; set `APP_TIMEZONE` only when deploying in another timezone.
5. Open **PowerShell** in the project directory and run the administrator seeder:

   ```powershell
   & 'D:\xampp\php\php.exe' '.\Database\seed.php'
   ```

   The seeder is CLI-only and idempotent. It creates the administrator account configured by `ADMIN_EMAIL` and `ADMIN_PASSWORD` only if that email is unused; it does not change an existing account's role or password. If the command reports that the email already exists, review that account rather than expecting the seeder to promote it.
6. Visit [http://localhost/TaskFlow/](http://localhost/TaskFlow/).

### Development administrator

- Name: `TaskFlow Admin`
- Email: configured with `ADMIN_EMAIL` in `.env`
- Role: `admin` (active)

These are **local-development credentials only**. Never use them in production. Choose a unique administrator password in `.env`, change it before sharing a development instance, and replace/remove the default account and seeding procedure before production deployment. The seeder hashes the password with `password_hash()` before insertion.

## MVC foundation for team modules

- **Models:** Extend `BaseModel` and use its protected `fetchOne()`, `fetchAll()`, and `execute()` helpers. They execute prepared statements using named parameters. The base constructor gets the shared PDO connection from `Database::getInstance()->getConnection()`. Do not create a separate PDO connection in each model.
- **Authentication and authorization:** Use `Auth::currentUser()` to get the active account, `Auth::requireLogin()` to require a user or guest session, and `Auth::requireAdmin()` for administrator-only controllers. Guest sessions have the ID `guest`; they are not database user IDs. Authorization must still be enforced by PHP controllers, not only JavaScript.
- **Validation:** Use `Validator` on submitted values before model operations. For example, `requiredString()`, `email()`, `password()`, and `mustMatch()` return validated values or record an error; inspect `hasErrors()` and display `firstError()`.
- **CSRF:** Include `Auth::csrfToken()` in state-changing forms and verify submitted tokens with `Auth::verifyCsrf()` in POST actions.
- **Routing and views:** Register routes in the root `index.php`, keep request handling in controllers, and render PHP files under `Views/` through the shared `Controller`.

The schema in `Database/schema.sql` includes users, tasks, categories, and reminders. Task creation, listing, editing, deletion, completion, and priority handling are connected to the database. Category creation and management are stored per account; administrators can view all categories. Task lists support account-scoped search, category/priority/status filters, and pluggable priority, deadline, and category sorting strategies. The calendar loads account-scoped tasks by deadline range. Task forms keep one active reminder per task; due reminders are delivered once in-app, with a visible-page check each minute.

## Categories and task sorting

Each category row stores its creator in `categories.user_id`. Regular accounts list and manage only their own categories, while administrators can list and manage all categories. The database's `(user_id, name)` unique key allows different accounts to use the same category name while preventing duplicates for one account.

Tasks store `category_id`, and task queries join only categories owned by the task's user. Deleting a category sets its tasks' `category_id` to `NULL`, so those tasks remain and become uncategorized.

The task controller accepts only the `deadline`, `priority`, and `category` sort keys. It maps these keys to concrete strategy classes; request values are never used as SQL or class names. Search and filters run on the already user-scoped task collection, and the selected strategy orders the filtered results. Missing deadlines and categories remain at the end in either sort direction.

```mermaid
classDiagram
    class TaskSortStrategy {
        <<interface>>
        +sort(tasks, direction) array
    }
    class SortByDeadline
    class SortByPriority
    class SortByCategory
    class TaskController {
        +index()
        -taskFilters()
        -filterTasks(tasks, filters)
    }
    TaskSortStrategy <|.. SortByDeadline
    TaskSortStrategy <|.. SortByPriority
    TaskSortStrategy <|.. SortByCategory
    TaskController --> TaskSortStrategy : selects from allowlist
```

## Calendar and reminders

Calendar requests pass a validated date range to `CalendarController`. `Task::findByDeadlineRangeForUser()` returns only tasks owned by the authenticated account and joins each task's own category. Guest tasks remain in the guest session and are never queried as database accounts.

Reminders are linked to tasks. Reminder reads and writes join through the task owner, preventing users from reading, creating, replacing, or delivering another account's reminders. Each task has at most one active reminder. Updating a task replaces its unsent reminder in the same database transaction as the task save. Completing or deleting a task removes or cascades its pending reminders.

```mermaid
flowchart TD
    A[Signed-in page loads or remains open] --> B[POST reminders/check with CSRF token]
    B --> C{Authenticated account?}
    C -- No / guest --> D[Return no reminders]
    C -- Yes --> E[Lock this user's due, unsent reminders]
    E --> F{Task still incomplete?}
    F -- No --> G[Keep it out of notifications]
    F -- Yes --> H[Mark selected reminders sent in transaction]
    H --> I[Return due reminders]
    I --> J[Show one in-app toast per due task]
    J --> K[Later checks cannot deliver those rows again]
```

Reminder checks run when a page opens and once per minute while an authenticated page is visible. Delivery is in-app and does not require a background scheduler. The calendar accepts at most 63 inclusive dates per request; invalid or oversized ranges are rejected.

The month and selected-day panels use the database range endpoint. Priority dots mark tasks on each day, and overdue tasks also receive a red indicator. The day panel renders shared task cards that show overdue status and preserve task edit/toggle actions. Upcoming tasks link to the task edit form.

## Run the automated tests

All automated test scripts are CLI-only and use plain PHP; no PHPUnit or Composer dependencies are required.

1. For the database-backed tests, start **MySQL** in the XAMPP Control Panel and configure `.env` for the TaskFlow development/test database. The database must use InnoDB tables. The integration suite inserts uniquely named fixtures inside a transaction and rolls the transaction back, including account deletion; it does not persist test changes.
2. Open PowerShell in `D:\xampp\htdocs\TaskFlow` and run the complete suite:

   ```powershell
   $php = 'D:\xampp\php\php.exe'
   $tests = @(
     '.\tests\run_unit_tests.php',
     '.\tests\integration_test.php',
     '.\tests\admin_test.php',
     '.\tests\test_db.php'
   )
   foreach ($test in $tests) {
     & $php $test
     if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
   }
   ```

`run_unit_tests.php` runs the MySQL-independent tests for `Validator` and the three task sorting strategies. `integration_test.php`, `admin_test.php`, and `test_db.php` require the configured MySQL database; the latter also verifies the `taskflow` schema and an active administrator. Results and known test scope are recorded in [docs/test-results.md](./docs/test-results.md).
