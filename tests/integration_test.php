<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__);
require_once $projectRoot . '/config/database.php';
require_once $projectRoot . '/Models/BaseModel.php';
require_once $projectRoot . '/Models/User.php';
require_once $projectRoot . '/Models/Task.php';
require_once $projectRoot . '/Models/Category.php';
require_once $projectRoot . '/Models/Reminder.php';
require_once $projectRoot . '/Models/Report.php';
require_once $projectRoot . '/core/Auth.php';
require_once $projectRoot . '/core/Validator.php';
require_once $projectRoot . '/core/Controller.php';
require_once $projectRoot . '/Controllers/AuthController.php';
require_once $projectRoot . '/Controllers/CategoryController.php';
require_once $projectRoot . '/Controllers/AdminController.php';

function integrationResult(
    array &$results,
    string $id,
    string $target,
    string $scenario,
    string $input,
    string $expected,
    callable $run
): void {
    try {
        $result = $run();
        $passed = is_array($result) && ($result['passed'] ?? false) === true;
        $actual = is_array($result) && is_string($result['actual'] ?? null)
            ? $result['actual']
            : 'Test did not return an actual result.';
    } catch (Throwable $exception) {
        $passed = false;
        $actual = 'Exception: ' . get_class($exception) . ': ' . $exception->getMessage();
    }

    $results[] = [
        'id' => $id,
        'target' => $target,
        'scenario' => $scenario,
        'input' => $input,
        'expected' => $expected,
        'actual' => $actual,
        'passed' => $passed,
    ];
}

function callController(callable $action): array
{
    http_response_code(200);
    ob_start();
    $action();
    $body = (string) ob_get_clean();
    return [http_response_code(), $body];
}

function runTestFixtureProcess(array $arguments): array
{
    $command = array_merge([PHP_BINARY], $arguments);
    $pipes = [];
    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        dirname(__DIR__)
    );
    if (!is_resource($process)) {
        return ['exit' => 1, 'output' => 'Unable to start child test process.'];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    $output = (string) $stdout . (string) $stderr;
    return [
        'exit' => $exitCode,
        'output' => trim($output),
    ];
}

function runProfileDeletionScenario(string $scenario): array
{
    $result = runTestFixtureProcess([__DIR__ . '/fixtures/profile_delete_request.php', $scenario]);
    preg_match('/PROFILE_DELETE_RESULT=([^\r\n]+)/', $result['output'], $matches);
    $resultParts = isset($matches[1]) ? explode('|ERROR=', $matches[1], 2) : [];
    $error = isset($resultParts[1]) ? base64_decode($resultParts[1], true) : false;

    return [
        'exit' => $result['exit'],
        'marker' => $resultParts[0] ?? null,
        'error' => $error === false ? null : $error,
        'output' => $result['output'],
    ];
}

function recordAuthenticationSuccessTest(array &$results): void
{
    integrationResult(
        $results,
        'IT-AUTH-003',
        'AuthController::authenticate',
        'Valid credentials authenticate and redirect the user',
        'Isolated user, valid CSRF token, correct email and password',
        'Controller authenticates the fixture as role=user before redirect; transaction rolls back',
        static function (): array {
            $result = runTestFixtureProcess([__DIR__ . '/fixtures/authenticate_request.php']);
            preg_match('/AUTH_RESULT=([^\r\n]+)/', $result['output'], $matches);
            $marker = $matches[1] ?? null;
            $passed = $result['exit'] === 0
                && is_string($marker)
                && preg_match('/^user:\d+$/', $marker) === 1;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Valid login produced an authenticated user session; fixture process rolled back.'
                    : 'Login fixture returned exit=' . $result['exit']
                        . ', marker=' . var_export($marker, true)
                        . ', output=' . $result['output'],
            ];
        }
    );
}

function recordProfileDeletionTests(array &$results): void
{
    $cases = [
        [
            'id' => 'IT-ACCOUNT-002',
            'scenario' => 'wrong-password',
            'title' => 'Incorrect current password does not delete the account',
            'expectedMarker' => 'present',
            'expectedError' => 'The current password is incorrect.',
            'expected' => 'Account remains and the current-password error is flashed.',
        ],
        [
            'id' => 'IT-ACCOUNT-003',
            'scenario' => 'bad-csrf',
            'title' => 'Invalid CSRF token does not delete the account',
            'expectedMarker' => 'present',
            'expectedError' => 'Your session expired. Please try again.',
            'expected' => 'Account remains and the CSRF error is flashed.',
        ],
        [
            'id' => 'IT-ACCOUNT-004',
            'scenario' => 'guest',
            'title' => 'Guest session cannot delete an account',
            'expectedMarker' => 'present',
            'expectedError' => '',
            'expected' => 'Guest request is redirected before deletion; account remains.',
        ],
        [
            'id' => 'IT-ACCOUNT-005',
            'scenario' => 'admin',
            'title' => 'Administrator cannot delete its own account from profile',
            'expectedMarker' => 'present',
            'expectedError' => 'Administrator accounts cannot be deleted from the profile page.',
            'expected' => 'Account remains and the admin-specific error is flashed.',
        ],
        [
            'id' => 'IT-ACCOUNT-006',
            'scenario' => 'valid',
            'title' => 'Valid member password deletes account and all dependent data',
            'expectedMarker' => 'deleted',
            'expectedError' => '',
            'expected' => 'Account, category, task, and reminder are absent in the request transaction.',
        ],
    ];

    foreach ($cases as $test) {
        integrationResult(
            $results,
            $test['id'],
            'ProfileController::update / delete_account',
            $test['title'],
            $test['scenario'] . ' request with isolated fixture records',
            $test['expected'],
            static function () use ($test): array {
                $result = runProfileDeletionScenario($test['scenario']);
                $passed = $result['exit'] === 0
                    && $result['marker'] === $test['expectedMarker']
                    && $result['error'] === $test['expectedError'];
                return [
                    'passed' => $passed,
                    'actual' => $passed
                        ? 'Child request reported PROFILE_DELETE_RESULT=' . $result['marker']
                            . ' with the expected validation state; its transaction was rolled back at process exit.'
                        : 'Child request returned exit=' . $result['exit']
                            . ', marker=' . var_export($result['marker'], true)
                            . ', error=' . var_export($result['error'], true)
                            . ', output=' . $result['output'],
                ];
            }
        );
    }
}

function fixtureTaskData(int $categoryId, string $title): array
{
    return [
        'category_id' => $categoryId,
        'title' => $title,
        'description' => 'Created by the rollback-protected integration suite.',
        'priority' => 'medium',
        'status' => 'pending',
        'deadline' => '2030-06-01 10:00:00',
    ];
}

$results = [];
$connection = null;
$transactionStarted = false;
$sessionStarted = false;

try {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_cookies', '0');
        session_start();
        $sessionStarted = true;
    }

    $connection = Database::getInstance()->getConnection();
    $tableEngines = $connection->query(
        "SELECT table_name, engine
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('users', 'tasks', 'categories', 'reminders')"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (['users', 'tasks', 'categories', 'reminders'] as $table) {
        if (strtolower((string) ($tableEngines[$table] ?? '')) !== 'innodb') {
            throw new RuntimeException(
                'Integration tests require transactional InnoDB tables; no fixtures were written.'
            );
        }
    }

    $connection->beginTransaction();
    $transactionStarted = true;

    $suffix = bin2hex(random_bytes(6));
    $plainPassword = 'IntegrationTestPass123!';
    $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
        throw new RuntimeException('Unable to prepare a test password hash.');
    }

    $users = new User();
    $ownerId = $users->create('TaskFlow Test Owner', 'owner-' . $suffix . '@example.invalid', $passwordHash);
    $otherId = $users->create('TaskFlow Test Other', 'other-' . $suffix . '@example.invalid', $passwordHash);
    $adminId = $users->createByAdmin(
        'TaskFlow Test Admin',
        'admin-' . $suffix . '@example.invalid',
        $passwordHash,
        'admin'
    );

    recordProfileDeletionTests($results);
    recordAuthenticationSuccessTest($results);

    $categories = new Category();
    $ownerCategoryId = $categories->createForUser($ownerId, 'Test Work ' . $suffix, 'briefcase', '#5684f4');
    $otherCategoryId = $categories->createForUser($otherId, 'Other Work ' . $suffix, 'briefcase', '#5684f4');

    $tasks = new Task();
    $taskId = $tasks->createForUser($ownerId, fixtureTaskData($ownerCategoryId, 'TaskFlow test task ' . $suffix));
    $otherTaskId = $tasks->createForUser(
        $otherId,
        fixtureTaskData($otherCategoryId, 'TaskFlow other task ' . $suffix)
    );

    integrationResult(
        $results,
        'IT-AUTH-001',
        'Auth::currentUser / User::findById',
        'Valid account credentials map to the authenticated session user',
        'Test account email and its password hash; Auth::login(ownerId, user)',
        'Password verifies and currentUser returns the fixture owner ID and role=user',
        static function () use ($ownerId, $plainPassword): array {
            $stored = (new User())->findById($ownerId);
            Auth::login($ownerId, 'user');
            $current = Auth::currentUser();
            $passed = $stored !== null
                && password_verify($plainPassword, $stored['password'])
                && $current !== null
                && (int) $current['id'] === $ownerId
                && $current['role'] === 'user';
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Password verified; session resolved to the fixture owner.'
                    : 'Credential verification or session resolution failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-AUTH-002',
        'AuthController::authenticate',
        'Invalid password is rejected without creating an authenticated session',
        'Valid fixture email, incorrect password, valid session CSRF token',
        'HTTP 422 response; no authenticated user session',
        static function () use ($ownerId, $suffix): array {
            $_SESSION = [];
            Auth::resetCurrentUserCache();
            $_POST = [
                '_csrf' => Auth::csrfToken(),
                'email' => 'owner-' . $suffix . '@example.invalid',
                'password' => 'DefinitelyNotTheTestPassword',
            ];
            [$status, $body] = callController(static function (): void {
                (new AuthController())->authenticate();
            });
            $passed = $status === 422
                && Auth::currentUser() === null
                && strpos($body, 'email or password is incorrect') !== false;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Controller returned 422 and no user was authenticated.'
                    : 'Invalid credentials were not rejected as expected.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-CAT-001',
        'CategoryController::create / update / delete',
        'Owner can create, edit, and delete a category through authenticated endpoints',
        'Owner session, valid CSRF, category fields, and the created category ID',
        'All three actions return success and the final category is absent',
        static function () use ($suffix, $ownerId): array {
            Auth::login($ownerId, 'user');
            $csrf = Auth::csrfToken();
            $_SERVER['REQUEST_METHOD'] = 'POST';

            $_POST = [
                '_csrf' => $csrf,
                'name' => 'Controller Category ' . $suffix,
                'icon' => 'briefcase',
                'color' => '#5684f4',
            ];
            [$createStatus, $createBody] = callController(static function (): void {
                (new CategoryController())->create();
            });
            $created = json_decode($createBody, true);
            $categoryId = is_array($created) ? (int) ($created['id'] ?? 0) : 0;
            if ($createStatus !== 200 || $categoryId < 1) {
                return ['passed' => false, 'actual' => 'Category create endpoint did not return an ID.'];
            }

            $_POST = [
                '_csrf' => $csrf,
                'id' => (string) $categoryId,
                'name' => 'Edited Category ' . $suffix,
                'icon' => 'check',
                'color' => '#32c98f',
            ];
            [$updateStatus, $updateBody] = callController(static function (): void {
                (new CategoryController())->update();
            });
            $updated = json_decode($updateBody, true);

            $_POST = ['_csrf' => $csrf, 'id' => (string) $categoryId];
            [$deleteStatus, $deleteBody] = callController(static function (): void {
                (new CategoryController())->delete();
            });
            $deleted = json_decode($deleteBody, true);
            $passed = $updateStatus === 200
                && ($updated['success'] ?? false) === true
                && $deleteStatus === 200
                && ($deleted['success'] ?? false) === true
                && (new Category())->findById($categoryId) === null;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Create, update, and delete endpoints succeeded; category is absent.'
                    : 'One or more category CRUD endpoint assertions failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-OWN-001',
        'Task::findForUser / Task::updateForUser / Task::deleteForUser',
        'Task reads and writes are restricted to the owning account',
        'Owner task ID queried and mutated as owner and as another fixture account',
        'Owner can read/update/delete; another account cannot read, update, or delete it',
        static function () use ($taskId, $ownerId, $otherId, $otherCategoryId): array {
            $tasks = new Task();
            $ownerCanRead = $tasks->findForUser($taskId, $ownerId) !== null;
            $otherCannotRead = $tasks->findForUser($taskId, $otherId) === null;
            $data = fixtureTaskData(
                (int) $tasks->findForUser($taskId, $ownerId)['category_id'],
                'Updated owned task'
            );
            $ownerCanUpdate = $tasks->updateForUser($taskId, $ownerId, $data);
            $otherCannotUpdate = !$tasks->updateForUser(
                $taskId,
                $otherId,
                fixtureTaskData($otherCategoryId, 'Unauthorized update')
            );
            $otherCannotDelete = !$tasks->deleteForUser($taskId, $otherId);
            $stillExists = $tasks->findForUser($taskId, $ownerId) !== null;
            return [
                'passed' => $ownerCanRead && $otherCannotRead && $ownerCanUpdate
                    && $otherCannotUpdate && $otherCannotDelete && $stillExists,
                'actual' => $ownerCanRead && $otherCannotRead && $ownerCanUpdate
                    && $otherCannotUpdate && $otherCannotDelete && $stillExists
                    ? 'Owner operations succeeded; cross-account operations did not expose or alter the task.'
                    : 'Task ownership assertions failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-CRUD-001',
        'Task::toggleCompletionForUser / Task::deleteForUser',
        'Task completion toggle and owner deletion work',
        'Toggle owner task twice, then delete it as a different account and its owner',
        'Task changes pending→completed→pending; cross-owner delete fails; owner delete succeeds',
        static function () use ($otherTaskId, $otherId, $ownerId): array {
            $tasks = new Task();
            $completed = $tasks->toggleCompletionForUser($otherTaskId, $otherId)
                && ($tasks->findForUser($otherTaskId, $otherId)['status'] ?? null) === 'completed';
            $pending = $tasks->toggleCompletionForUser($otherTaskId, $otherId)
                && ($tasks->findForUser($otherTaskId, $otherId)['status'] ?? null) === 'pending';
            $crossOwnerDenied = !$tasks->deleteForUser($otherTaskId, $ownerId)
                && $tasks->findForUser($otherTaskId, $otherId) !== null;
            $ownerDelete = $tasks->deleteForUser($otherTaskId, $otherId)
                && $tasks->findForUser($otherTaskId, $otherId) === null;
            return [
                'passed' => $completed && $pending && $crossOwnerDenied && $ownerDelete,
                'actual' => $completed && $pending && $crossOwnerDenied && $ownerDelete
                    ? 'Toggle and ownership-aware deletion behaved as expected.'
                    : 'Task toggle or delete assertions failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-OWN-002',
        'CategoryController::delete',
        'A user cannot delete another account’s category',
        'Other user session, valid CSRF, owner category ID',
        'HTTP 404 and the owner category remains',
        static function () use ($ownerCategoryId, $otherId): array {
            Auth::login($otherId, 'user');
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = ['_csrf' => Auth::csrfToken(), 'id' => (string) $ownerCategoryId];
            [$status, $body] = callController(static function (): void {
                (new CategoryController())->delete();
            });
            $categoryRemains = (new Category())->findById($ownerCategoryId) !== null;
            $passed = $status === 404 && $categoryRemains
                && (json_decode($body, true)['error'] ?? '') === 'Category not found.';
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Cross-account delete returned 404; category remains unchanged.'
                    : 'Cross-account category deletion was not denied as expected.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-CAT-002',
        'Category::findVisibleTo / Task::categoryBelongsToUser',
        'Category listings and category ownership checks remain account-scoped',
        'List owner categories and check both fixture category IDs as owner',
        'Owner category visible and owned; other account category not visible or owned',
        static function () use ($ownerId, $otherId, $ownerCategoryId, $otherCategoryId): array {
            $categories = new Category();
            $visible = $categories->findVisibleTo($ownerId, false);
            $visibleIds = array_map('intval', array_column($visible, 'id'));
            $taskModel = new Task();
            $passed = in_array($ownerCategoryId, $visibleIds, true)
                && !in_array($otherCategoryId, $visibleIds, true)
                && $taskModel->categoryBelongsToUser($ownerCategoryId, $ownerId)
                && !$taskModel->categoryBelongsToUser($otherCategoryId, $ownerId);
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Only the owner category was visible and recognized as owned.'
                    : 'Category ownership assertions failed.',
            ];
        }
    );

    $reminderTaskId = $tasks->createForUser(
        $ownerId,
        fixtureTaskData($ownerCategoryId, 'Reminder test task ' . $suffix)
    );
    integrationResult(
        $results,
        'IT-REM-001',
        'Reminder::replacePendingForTaskForUser / findPendingForTaskForUser',
        'Reminder creation is limited to the task owner',
        'Owner schedules reminder; other account attempts replacement for same task',
        'Owner reminder exists; cross-owner replacement returns false and does not replace it',
        static function () use ($reminderTaskId, $ownerId, $otherId): array {
            $reminders = new Reminder();
            $created = $reminders->replacePendingForTaskForUser(
                $reminderTaskId,
                $ownerId,
                '2030-05-01 09:00:00'
            );
            $crossOwner = $reminders->replacePendingForTaskForUser(
                $reminderTaskId,
                $otherId,
                '2030-05-02 09:00:00'
            );
            $pending = $reminders->findPendingForTaskForUser($reminderTaskId, $ownerId);
            $passed = $created && !$crossOwner && $pending !== null
                && $pending['remind_at'] === '2030-05-01 09:00:00';
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Owner reminder persisted; cross-owner replacement was denied.'
                    : 'Reminder creation or ownership checks failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-REM-002',
        'Reminder::claimDueForUser / deletePendingForTaskForUser',
        'Due reminders are claimed once and pending reminders can be removed',
        'Claim due reminder twice; create another pending reminder and delete it',
        'First claim returns one reminder, second returns none, pending delete removes the reminder',
        static function () use ($reminderTaskId, $ownerId): array {
            $reminders = new Reminder();
            $firstClaim = $reminders->claimDueForUser($ownerId, '2031-01-01 00:00:00');
            $secondClaim = $reminders->claimDueForUser($ownerId, '2031-01-01 00:00:00');
            $reminders->replacePendingForTaskForUser($reminderTaskId, $ownerId, '2030-06-01 09:00:00');
            $reminders->deletePendingForTaskForUser($reminderTaskId, $ownerId);
            $pending = $reminders->findPendingForTaskForUser($reminderTaskId, $ownerId);
            $passed = count($firstClaim) === 1 && $secondClaim === [] && $pending === null;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Due reminder was claimed once and subsequent pending reminder was removed.'
                    : 'Reminder claim or pending-delete assertions failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-ADMIN-001',
        'AdminController::dashboard / Auth::requireAdmin',
        'Admin dashboard rejects regular users and accepts an administrator',
        'Call dashboard under owner and admin sessions',
        'Regular user receives 403; admin receives a successful JSON dashboard',
        static function () use ($ownerId, $adminId): array {
            Auth::login($ownerId, 'user');
            [$userStatus] = callController(static function (): void {
                (new AdminController())->dashboard();
            });

            Auth::login($adminId, 'admin');
            [$adminStatus, $adminBody] = callController(static function (): void {
                (new AdminController())->dashboard();
            });
            $adminPayload = json_decode($adminBody, true);
            $passed = $userStatus === 403
                && $adminStatus === 200
                && ($adminPayload['success'] ?? false) === true;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Regular user received 403; administrator received dashboard JSON.'
                    : 'Administrator authorization assertions failed.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-ADMIN-002',
        'AdminController::updateUser / User::updateByAdmin',
        'Direct password input on admin user update does not change the stored password hash',
        'Admin POST with valid CSRF, user details, and an extra password field',
        'Account details update; password hash remains byte-for-byte unchanged',
        static function () use ($ownerId, $adminId, $suffix, $passwordHash): array {
            Auth::login($adminId, 'admin');
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = [
                '_csrf' => Auth::csrfToken(),
                'id' => (string) $ownerId,
                'name' => 'Admin Edited Owner',
                'email' => 'owner-' . $suffix . '@example.invalid',
                'role' => 'user',
                'password' => 'AdministratorAttemptedPassword1!',
            ];
            [$status, $body] = callController(static function (): void {
                (new AdminController())->updateUser();
            });
            $payload = json_decode($body, true);
            $stored = (new User())->findById($ownerId);
            $passed = $status === 200
                && ($payload['success'] ?? false) === true
                && $stored !== null
                && hash_equals($passwordHash, $stored['password'])
                && !password_verify('AdministratorAttemptedPassword1!', $stored['password'])
                && $stored['name'] === 'Admin Edited Owner';
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'User details changed while the original password remained valid.'
                    : 'Admin update modified the password or failed to update account details.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-ADMIN-003',
        'AdminController::createUser / User::createByAdmin',
        'Admin account creation still stores a hash for the supplied password',
        'Admin POST with valid CSRF and a new-account password',
        'New account exists and password verifies against its stored hash',
        static function () use ($adminId, $suffix): array {
            Auth::login($adminId, 'admin');
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = [
                '_csrf' => Auth::csrfToken(),
                'name' => 'Admin Created Fixture',
                'email' => 'created-' . $suffix . '@example.invalid',
                'password' => 'NewAccountPassword123!',
                'role' => 'user',
            ];
            [$status, $body] = callController(static function (): void {
                (new AdminController())->createUser();
            });
            $payload = json_decode($body, true);
            $created = (new User())->findByEmail('created-' . $suffix . '@example.invalid');
            $passed = $status === 200
                && ($payload['success'] ?? false) === true
                && $created !== null
                && password_verify('NewAccountPassword123!', $created['password']);
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Admin-created account exists with a verifiable password hash.'
                    : 'Admin account creation did not preserve the new-account password workflow.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-ADMIN-004',
        'AdminController::updateUser CSRF authorization',
        'Admin user updates reject an invalid CSRF token',
        'Admin update request with an invalid CSRF token and changed name',
        'HTTP 419 and stored user details remain unchanged',
        static function () use ($ownerId, $adminId, $suffix): array {
            Auth::login($adminId, 'admin');
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_POST = [
                '_csrf' => 'invalid-token',
                'id' => (string) $ownerId,
                'name' => 'Must Not Be Saved',
                'email' => 'owner-' . $suffix . '@example.invalid',
                'role' => 'user',
            ];
            [$status] = callController(static function (): void {
                (new AdminController())->updateUser();
            });
            $stored = (new User())->findById($ownerId);
            $passed = $status === 419
                && $stored !== null
                && $stored['name'] === 'Admin Edited Owner';
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Invalid CSRF token returned 419 and did not update user details.'
                    : 'Invalid CSRF request was not rejected as expected.',
            ];
        }
    );

    integrationResult(
        $results,
        'IT-ACCOUNT-001',
        'User::deleteAccount / schema cascades',
        'Deleting a fixture account removes its categories, tasks, and reminders',
        'Disposable test user with one category, task, and reminder; deletion inside transaction',
        'User and all owned dependent rows are absent before transaction rollback',
        static function () use ($suffix, $passwordHash): array {
            $users = new User();
            $email = 'delete-' . $suffix . '@example.invalid';
            $userId = $users->create('Disposable Delete Fixture', $email, $passwordHash);
            $categories = new Category();
            $categoryId = $categories->createForUser($userId, 'Delete Fixture', 'trash', '#ef4444');
            $taskId = (new Task())->createForUser(
                $userId,
                fixtureTaskData($categoryId, 'Delete cascade fixture')
            );
            (new Reminder())->replacePendingForTaskForUser($taskId, $userId, '2030-06-01 09:00:00');
            $users->deleteAccount($userId);

            $connection = Database::getInstance()->getConnection();
            $statement = $connection->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM users WHERE id = :user_id) AS user_count,
                    (SELECT COUNT(*) FROM categories WHERE user_id = :category_owner_id) AS category_count,
                    (SELECT COUNT(*) FROM tasks WHERE user_id = :task_owner_id) AS task_count,
                    (SELECT COUNT(*) FROM reminders WHERE task_id = :task_id) AS reminder_count'
            );
            $statement->execute([
                'user_id' => $userId,
                'category_owner_id' => $userId,
                'task_owner_id' => $userId,
                'task_id' => $taskId,
            ]);
            $counts = $statement->fetch();
            $passed = is_array($counts)
                && (int) $counts['user_count'] === 0
                && (int) $counts['category_count'] === 0
                && (int) $counts['task_count'] === 0
                && (int) $counts['reminder_count'] === 0;
            return [
                'passed' => $passed,
                'actual' => $passed
                    ? 'Deleted fixture user and all fixture-owned dependent rows were absent.'
                    : 'Account deletion did not remove all expected dependent rows.',
            ];
        }
    );

} catch (Throwable $exception) {
    $results[] = [
        'id' => 'IT-SETUP',
        'target' => 'Integration fixture setup',
        'scenario' => 'Prepare isolated fixture data in a rollback-protected transaction',
        'input' => 'Current configured MySQL database',
        'expected' => 'Fixture setup completes without touching persistent account data',
        'actual' => 'Exception: ' . get_class($exception) . ': ' . $exception->getMessage(),
        'passed' => false,
    ];
} finally {
    if ($connection instanceof PDO && $transactionStarted && $connection->inTransaction()) {
        $connection->rollBack();
    }
    if ($sessionStarted && session_status() === PHP_SESSION_ACTIVE) {
        Auth::logout();
    }
}

foreach ($results as $result) {
    printf(
        "%s %s - %s | expected: %s | actual: %s\n",
        $result['passed'] ? 'PASS' : 'FAIL',
        $result['id'],
        $result['target'] . ': ' . $result['scenario'],
        $result['expected'],
        $result['actual']
    );
}

$passedCount = count(array_filter($results, static fn (array $result): bool => $result['passed']));
$totalCount = count($results);
$failedCount = $totalCount - $passedCount;
printf(
    "\nTotal tests: %d\nPassed tests: %d\nFailed tests: %d\n",
    $totalCount,
    $passedCount,
    $failedCount
);

exit($failedCount === 0 && $totalCount > 0 ? 0 : 1);
