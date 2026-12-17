# Phase II Test Results

## Execution record

- Executed from the project root with XAMPP PHP CLI on 2026-12-17.
- Unit suite: 29 total, 29 passed, 0 failed.
- Integration suite: 20 total, 20 passed, 0 failed.
- Admin database suite: 3 total, 3 passed, 0 failed.
- Database configuration suite: 9 total, 9 passed, 0 failed.
- Overall: 61 total, 61 passed, 0 failed.
- The integration fixture tests use uniquely named records inside transactions. The parent suite rolls back its transaction; profile deletion request fixtures run in child PHP processes and their open transactions roll back when those processes exit.
- No SRS requirements document or requirement IDs were found in the repository. No SRS IDs are inferred below.

## Unit tests

| Test ID | Class or function | Scenario | Input / setup | Expected result | Actual result | Status | Testing type | Related SRS requirement ID |
|---|---|---|---|---|---|---|---|---|
| CAT-001 | `SortByCategory::sort` | Alphabetical, case-insensitive order | zebra(1), alpha(2), Middle(3) | IDs 2, 3, 1 | IDs 2, 3, 1 | PASS | Unit | Not provided |
| CAT-002 | `SortByCategory::sort` | Descending order keeps blanks last | Alpha(1), blank(2), Zebra(3), desc | IDs 3, 1, 2 | IDs 3, 1, 2 | PASS | Unit | Not provided |
| CAT-003 | `SortByCategory::sort` | Equal categories tie-break by ID | Work categories with IDs 8, 2, 4 | IDs 2, 4, 8 | IDs 2, 4, 8 | PASS | Unit | Not provided |
| CAT-004 | `SortByCategory::sort` | Empty and single-element arrays | `[]`; one Work task | Empty stays empty; single task unchanged | Both outcomes observed | PASS | Unit | Not provided |
| CAT-005 | `SortByCategory::sort` | Missing categories sort last and by ID | Alpha(1), null(8), blank(2) | IDs 1, 2, 8 | IDs 1, 2, 8 | PASS | Unit | Not provided |
| DDL-001 | `SortByDeadline::sort` | Earliest deadline first; missing last | Late(1), missing(2), early(3) | IDs 3, 1, 2 | IDs 3, 1, 2 | PASS | Unit | Not provided |
| DDL-002 | `SortByDeadline::sort` | Descending deadlines; missing stays last | Early(1), empty(2), late(3), desc | IDs 3, 1, 2 | IDs 3, 1, 2 | PASS | Unit | Not provided |
| DDL-003 | `SortByDeadline::sort` | Equal deadlines tie-break by ID | Same date at IDs 8, 2, 4 | IDs 2, 4, 8 | IDs 2, 4, 8 | PASS | Unit | Not provided |
| DDL-004 | `SortByDeadline::sort` | Empty and single-element arrays | `[]`; one undated task | Empty stays empty; single task unchanged | Both outcomes observed | PASS | Unit | Not provided |
| DDL-005 | `SortByDeadline::sort` | Missing deadlines tie-break by ID | null(8), empty(2), missing(4) | IDs 2, 4, 8 | IDs 2, 4, 8 | PASS | Unit | Not provided |
| PRI-001 | `SortByPriority::sort` | Default low-to-high order | High(1), low(2), medium(3) | IDs 2, 3, 1 | IDs 2, 3, 1 | PASS | Unit | Not provided |
| PRI-002 | `SortByPriority::sort` | Descending high-to-low order | Low(1), high(2), medium(3), desc | IDs 2, 3, 1 | IDs 2, 3, 1 | PASS | Unit | Not provided |
| PRI-003 | `SortByPriority::sort` | Equal priorities tie-break by ID | Medium tasks with IDs 8, 2, 4 | IDs 2, 4, 8 | IDs 2, 4, 8 | PASS | Unit | Not provided |
| PRI-004 | `SortByPriority::sort` | Empty and single-element arrays | `[]`; one high-priority task | Empty stays empty; single task unchanged | Both outcomes observed | PASS | Unit | Not provided |
| PRI-005 | `SortByPriority::sort` | Missing and unknown priorities | High(1), unknown(5), missing(3) | IDs 3, 5, 1 | IDs 3, 5, 1 | PASS | Unit | Not provided |
| VAL-001 | `Validator::email` | Valid email normalization | `'  USER.Name@Example.COM  '` | `'user.name@example.com'`; no errors | Normalized value returned; no errors | PASS | Unit | Not provided |
| VAL-002 | `Validator::email` | Invalid email rejected | `'person@'` | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-003 | `Validator::email` | Non-string email rejected | integer `42` | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-004 | `Validator::requiredString` | Empty required value rejected | whitespace-only string; trim on | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-005 | `Validator::requiredString` | Maximum length accepted | 100 ASCII characters; range 1–100 | Value accepted; no errors | Value accepted; no errors | PASS | Unit | Not provided |
| VAL-006 | `Validator::requiredString` | Over-maximum length rejected | 101 ASCII characters; maximum 100 | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-007 | `Validator::requiredString` | Unicode character length | Three `é` characters; range 3–3 | Value accepted; no errors | Value accepted; no errors | PASS | Unit | Not provided |
| VAL-008 | `Validator::requiredString` | Malformed UTF-8 rejected | Invalid byte `0xC3` | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-009 | `Validator::password` | Minimum password length accepted | 8 ASCII characters | Password returned; no errors | Password returned; no errors | PASS | Unit | Not provided |
| VAL-010 | `Validator::password` | Password below minimum rejected | 7 ASCII characters | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-011 | `Validator::password` | Maximum bcrypt byte limit accepted | 72 ASCII bytes | Password returned; no errors | Password returned; no errors | PASS | Unit | Not provided |
| VAL-012 | `Validator::password` | Password above bcrypt byte limit rejected | 73 ASCII bytes | null and validation error | null and validation error | PASS | Unit | Not provided |
| VAL-013 | `Validator::mustMatch` | Matching confirmation accepted | Identical non-empty password values | No validation error | No validation error | PASS | Unit | Not provided |
| VAL-014 | `Validator::mustMatch` | Mismatched confirmation rejected | Distinct password values | Validation error | Validation error | PASS | Unit | Not provided |

## Application integration tests

| Test ID | Class or function | Scenario | Input / setup | Expected result | Actual result | Status | Testing type | Related SRS requirement ID |
|---|---|---|---|---|---|---|---|---|
| IT-ACCOUNT-001 | `User::deleteAccount` / schema cascades | Delete account removes owned data | Disposable user, category, task, reminder, inside outer transaction | All four fixture row types absent before rollback | All fixture rows absent; transaction rolled back | PASS | Integration | Not provided |
| IT-ACCOUNT-002 | `ProfileController::update` / `delete_account` | Wrong current password | Isolated member, valid CSRF, incorrect password | Account remains; current-password error flashed | Present marker and expected error; child transaction rolled back | PASS | Integration | Not provided |
| IT-ACCOUNT-003 | `ProfileController::update` / `delete_account` | Invalid CSRF | Isolated member, invalid token | Account remains; CSRF error flashed | Present marker and expected error; child transaction rolled back | PASS | Integration | Not provided |
| IT-ACCOUNT-004 | `ProfileController::update` / `delete_account` | Guest deletion denied | Guest session against isolated fixture | Request redirects; account remains | Present marker; child transaction rolled back | PASS | Integration | Not provided |
| IT-ACCOUNT-005 | `ProfileController::update` / `delete_account` | Admin self-deletion denied | Isolated admin with valid password and CSRF | Account remains; admin-specific error flashed | Present marker and expected error; child transaction rolled back | PASS | Integration | Not provided |
| IT-ACCOUNT-006 | `ProfileController::update` / `delete_account` | Valid account deletion | Isolated member with related data, correct password and CSRF | Account and dependent rows absent in request transaction | Deleted marker; child transaction rolled back | PASS | Integration | Not provided |
| IT-AUTH-001 | `Auth::currentUser` / `User::findById` | Valid account/session identity | Fixture password hash and `Auth::login(ownerId, user)` | Password verifies and session resolves to owner | Password verified; session resolved to fixture owner | PASS | Integration | Not provided |
| IT-AUTH-002 | `AuthController::authenticate` | Invalid password rejected | Existing fixture email, wrong password, valid CSRF | HTTP 422; no authenticated session | HTTP 422; no user authenticated | PASS | Integration | Not provided |
| IT-AUTH-003 | `AuthController::authenticate` | Valid credentials authenticate and redirect | Isolated user, valid CSRF token, correct email and password | Authenticated role=user session before redirect; fixture transaction rolls back | Authenticated user session observed; fixture process rolled back | PASS | Integration | Not provided |
| IT-CAT-001 | `CategoryController::create/update/delete` | Owner category CRUD | Authenticated owner, valid CSRF and category fields | Each operation succeeds; deleted category absent | All endpoints succeeded; category absent | PASS | Integration | Not provided |
| IT-CAT-002 | `Category::findVisibleTo` / `Task::categoryBelongsToUser` | Categories are account-scoped | Owner lists own and other fixture category IDs | Own category visible/owned; other category not visible/owned | Only owner category visible and recognized as owned | PASS | Integration | Not provided |
| IT-CRUD-001 | `Task::toggleCompletionForUser` / `Task::deleteForUser` | Task completion and deletion | Fixture task; toggle twice; delete as both users | Pending→completed→pending; cross-owner delete denied; owner delete succeeds | Toggle and ownership-aware deletion behaved as expected | PASS | Integration | Not provided |
| IT-OWN-001 | `Task::findForUser/updateForUser/deleteForUser` | Task operations enforce owner ID | Query and mutate owner task as owner and other user | Owner succeeds; cross-account access/mutation denied | Owner operations succeeded; cross-account operations did not alter task | PASS | Integration | Not provided |
| IT-OWN-002 | `CategoryController::delete` | Cross-account category deletion denied | Other user session, valid CSRF, owner category ID | HTTP 404; category remains | HTTP 404; category remains unchanged | PASS | Integration | Not provided |
| IT-REM-001 | `Reminder::replacePendingForTaskForUser` / `findPendingForTaskForUser` | Reminder creation ownership | Owner schedules reminder; other user attempts replacement | Owner reminder remains; cross-owner replacement false | Owner reminder persisted; cross-owner replacement denied | PASS | Integration | Not provided |
| IT-REM-002 | `Reminder::claimDueForUser` / `deletePendingForTaskForUser` | Reminder claim-once and pending deletion | Claim due reminder twice; add and remove pending reminder | First claim returns one; second none; pending reminder removed | Reminder claimed once; pending reminder removed | PASS | Integration | Not provided |
| IT-ADMIN-001 | `AdminController::dashboard` / `Auth::requireAdmin` | Admin-only endpoint authorization | Call as regular fixture and admin fixture | Regular user 403; admin gets successful JSON | Regular user 403; admin dashboard JSON succeeded | PASS | Integration | Not provided |
| IT-ADMIN-002 | `AdminController::updateUser` / `User::updateByAdmin` | Admin cannot change existing password via direct request | Valid admin request includes an extra password field | User details update; stored password hash unchanged | Details updated; original hash remained byte-for-byte unchanged | PASS | Integration | Not provided |
| IT-ADMIN-003 | `AdminController::createUser` / `User::createByAdmin` | Admin can still set password for new account | Admin create request with password | Account created with verifiable password hash | New account and verifiable hash observed | PASS | Integration | Not provided |
| IT-ADMIN-004 | `AdminController::updateUser` | Admin update requires valid CSRF | Invalid token and changed user name | HTTP 419; stored details unchanged | HTTP 419; stored details unchanged | PASS | Integration | Not provided |

## Existing database checks

| Test ID | Class or function | Scenario | Input / setup | Expected result | Actual result | Status | Testing type | Related SRS requirement ID |
|---|---|---|---|---|---|---|---|---|
| ADM-001 | `Report::dashboard` | Dashboard aggregate report shape | Query configured database | User/task totals and categories are present | Aggregate values present | PASS | Integration | Not provided |
| ADM-002 | `User::findAllWithTaskStats` | Admin user listing contains task stats | Query configured database | Result is an array; rows expose task_count when present | User listing returned task statistics | PASS | Integration | Not provided |
| ADM-003 | `Database::getConnection` | Admin test schema selection | `SELECT DATABASE()` | Selected schema is `taskflow` | `taskflow` selected | PASS | Integration | Not provided |
| TDB-001 | `.env` loading | Environment file is readable and DB name configured | Project `.env` | Required configuration present | Configuration present | PASS | Environment / database | Not provided |
| TDB-002 | `Database::getConnection` | PDO connects to MySQL | Configured XAMPP MySQL service | Connection succeeds | Connection succeeded | PASS | Environment / database | Not provided |
| TDB-003 | `Database::getConnection` | Correct database selected | `SELECT DATABASE()` | Database is `taskflow` | `taskflow` selected | PASS | Environment / database | Not provided |
| TDB-004 | `Database::getInstance` | Database singleton consistency | Retrieve singleton and PDO connection twice | Same singleton and PDO instance | Same singleton and PDO instance observed | PASS | Environment / database | Not provided |
| TDB-005 | Schema | Users table exists | Query information_schema | `users` table found | Table found | PASS | Environment / database | Not provided |
| TDB-006 | Schema | Tasks table exists | Query information_schema | `tasks` table found | Table found | PASS | Environment / database | Not provided |
| TDB-007 | Schema | Categories table exists | Query information_schema | `categories` table found | Table found | PASS | Environment / database | Not provided |
| TDB-008 | Schema | Reminders table exists | Query information_schema | `reminders` table found | Table found | PASS | Environment / database | Not provided |
| TDB-009 | Schema / admin seed | Active administrator exists | Query active admin row | At least one active admin found | Active administrator found | PASS | Environment / database | Not provided |
