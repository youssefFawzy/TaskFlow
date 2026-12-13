# TaskFlow

TaskFlow is a traditional PHP MVC project for XAMPP. The root `index.php` is the front controller; application routes are handled by controllers, models use PDO/MySQL, and the existing pages are PHP views.

## Run with XAMPP

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Place the project at `D:\xampp\htdocs\TaskFlow` (or in the equivalent `htdocs\TaskFlow` directory on your computer).
3. If the `taskflow` database has not been initialized, open phpMyAdmin, select **Import**, and import `Database/schema.sql`. Import it only once for a new database. If the tables already exist, skip this step; do not drop or recreate the database.
4. The default local connection settings are `localhost:3306`, database `taskflow`, user `root`, and an empty password. To override them, set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in the PHP process environment.
5. Open **PowerShell** in the project directory and run the administrator seeder:

   ```powershell
   $env:TASKFLOW_ADMIN_SEED_PASSWORD = 'TaskFlow@123'
   & 'D:\xampp\php\php.exe' '.\Database\seed.php'
   Remove-Item Env:TASKFLOW_ADMIN_SEED_PASSWORD
   ```

   The seeder is CLI-only and idempotent. It creates `admin@taskflow.com` only if that email is unused; it does not change an existing account's role or password. If the command reports that the email already exists, review that account rather than expecting the seeder to promote it.
6. Visit [http://localhost/TaskFlow/](http://localhost/TaskFlow/).

### Development administrator

- Name: `TaskFlow Admin`
- Email: `admin@taskflow.com`
- Password: `TaskFlow@123`
- Role: `admin` (active)

These are shared **local-development credentials only**. Never use them in production. Change the password before sharing a development instance, and replace/remove the default account and seeding procedure before production deployment. The password is supplied to the CLI seeder through `TASKFLOW_ADMIN_SEED_PASSWORD`; it is hashed with `password_hash()` before insertion.

## MVC foundation for team modules

- **Models:** Extend `BaseModel` and use its protected `fetchOne()`, `fetchAll()`, and `execute()` helpers. They execute prepared statements using named parameters. The base constructor gets the shared PDO connection from `Database::getInstance()->getConnection()`. Do not create a separate PDO connection in each model.
- **Authentication and authorization:** Use `Auth::currentUser()` to get the active account, `Auth::requireLogin()` to require a user or guest session, and `Auth::requireAdmin()` for administrator-only controllers. Guest sessions have the ID `guest`; they are not database user IDs. Authorization must still be enforced by PHP controllers, not only JavaScript.
- **Validation:** Use `Validator` on submitted values before model operations. For example, `requiredString()`, `email()`, `password()`, and `mustMatch()` return validated values or record an error; inspect `hasErrors()` and display `firstError()`.
- **CSRF:** Include `Auth::csrfToken()` in state-changing forms and verify submitted tokens with `Auth::verifyCsrf()` in POST actions.
- **Routing and views:** Register routes in the root `index.php`, keep request handling in controllers, and render PHP files under `Views/` through the shared `Controller`.

The existing schema in `Database/schema.sql` includes users, tasks, categories, and reminders. Task management, categories, calendar, reminders, sorting, and admin reports remain outside this backend foundation.
