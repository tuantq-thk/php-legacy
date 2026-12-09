<?php

declare(strict_types=1);

use App\Router;
use App\Config;
use App\Controllers\User\ContactController;
use App\Controllers\User\RegistrationController;
use App\Database;
use App\Mail\Mailer;
use App\Auth;
use App\Csrf;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\ParticipantRepository;
use App\Validation\ParticipantValidator;
use function App\Routes\registerWebRoutes;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/Routes/web.php';
require dirname(__DIR__) . '/src/Routes/admin.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectSame(mixed $expected, mixed $actual, string $message): void
{
    expect($expected === $actual, $message);
}

/** @param array<string, string> $environment @param array<string, string> $post @return array{body: string, status: int} */
function runEntrypoint(array $environment, string $method = 'GET', string $uri = '/', array $post = []): array
{
    $requestSetup = '$_SERVER[\'REQUEST_METHOD\']=' . var_export($method, true) . ';'
        . '$_SERVER[\'REQUEST_URI\']=' . var_export($uri, true) . ';';
    if ($post !== []) {
        $requestSetup = "require " . var_export(dirname(__DIR__) . '/vendor/autoload.php', true) . ";"
            . "session_id('php-legacy-entrypoint-smoke');session_start();"
            . '$csrf = new App\\Csrf();'
            . '$_POST = ' . var_export($post, true) . ';'
            . '$_POST[\'_csrf\'] = $csrf->token();'
            . 'session_write_close();'
            . "\$_SERVER['HTTP_ACCEPT']='application/json';\$_SERVER['HTTP_X_REQUESTED_WITH']='fetch';"
            . $requestSetup;
    }
    $requestSetup .= 'require ' . var_export(dirname(__DIR__) . '/public/index.php', true) . ';'
        . 'echo "\\n__HTTP_STATUS__" . (http_response_code() ?: 200) . "\\n";';
    $command = ['env'];
    foreach ($environment as $key => $value) {
        $command[] = escapeshellarg($key . '=' . $value);
    }
    $command[] = escapeshellarg(PHP_BINARY);
    $command[] = '-r';
    $command[] = escapeshellarg($requestSetup);
    $output = [];
    $exitCode = 1;
    exec(implode(' ', $command) . ' 2>&1', $output, $exitCode);
    expectSame(0, $exitCode, 'Entrypoint subprocess should exit successfully');

    $result = implode("\n", $output);
    expect((bool) preg_match('/\n__HTTP_STATUS__(\d+)\n?$/', $result, $matches), 'Entrypoint should emit an HTTP status marker');
    $marker = "\n__HTTP_STATUS__" . $matches[1];

    return [
        'body' => substr($result, 0, -strlen($marker)),
        'status' => (int) $matches[1],
    ];
}

$tempDirectory = sys_get_temp_dir() . '/php-legacy-smoke-' . bin2hex(random_bytes(4));
expect(mkdir($tempDirectory, 0700, true), 'Temporary database directory should be created');
$envPath = $tempDirectory . '/.env';
file_put_contents($envPath, "APP_ENV=testing\nAPP_NAME=From env file\nDB_DATABASE=storage/test.sqlite\nMAIL_PORT=2525\n");
$loadedConfig = Config::load($envPath);
expectSame('testing', $loadedConfig['app']['environment'], '.env app setting should load');
expectSame(2525, $loadedConfig['mail']['port'], '.env mail port should be typed');
expectSame('PHP thuần', Config::load(dirname(__DIR__) . '/.env.example')['app']['name'], '.env.example should be parseable');
expectSame('sandbox.smtp.mailtrap.io', Config::load(dirname(__DIR__) . '/.env.example')['mail']['host'], 'Mailtrap host should be documented by example config');
try {
    Config::load($tempDirectory . '/missing.env');
    throw new RuntimeException('Missing .env should fail');
} catch (RuntimeException $exception) {
    expectSame('Environment configuration is unavailable.', $exception->getMessage(), 'Missing .env should be rejected');
}
expect(mkdir($tempDirectory . '/storage', 0700, true), 'Temporary storage directory should be created');
$pdo = Database::connection($loadedConfig['database']);
Database::migrate($pdo);
$columns = $pdo->query('PRAGMA table_info(participants)')->fetchAll();
expectSame(['id', 'name', 'email', 'phone', 'notes', 'created_at', 'updated_at'], array_column($columns, 'name'), 'Participants schema should be migrated');
$participants = new ParticipantRepository($pdo);
$validator = new ParticipantValidator();
$participantData = [
    'name' => 'Nguyễn Văn A',
    'email' => 'a@example.com',
];
$participantId = $participants->create($participantData);
expectSame($participantData['email'], $participants->find($participantId)['email'], 'Participant should be created');
expectSame(1, count($participants->all()), 'Participant list should contain created row');
try {
    $participants->create($participantData);
    throw new RuntimeException('Duplicate email should fail');
} catch (RuntimeException $exception) {
    expectSame('Email đã được đăng ký.', $exception->getMessage(), 'Duplicate email should be handled safely');
}
$caseInsensitiveId = $participants->create(['name' => 'Case One', 'email' => 'User@Example.com']);
expectSame('user@example.com', $participants->find($caseInsensitiveId)['email'], 'Repository should normalize stored emails');
try {
    $participants->create(['name' => 'Case Two', 'email' => 'user@example.com']);
    throw new RuntimeException('Case-only duplicate email should fail');
} catch (RuntimeException $exception) {
    expectSame('Email đã được đăng ký.', $exception->getMessage(), 'Case-only duplicate email should be handled safely');
}
$updatedData = array_merge($participantData, ['name' => 'Nguyễn Văn B']);
$participants->update($participantId, $updatedData);
expectSame('Nguyễn Văn B', $participants->find($participantId)['name'], 'Participant should be updated');
$participants->delete($participantId);
expectSame(null, $participants->find($participantId), 'Participant should be deleted');

$legacyPath = $tempDirectory . '/storage/legacy-duplicates.sqlite';
$legacyPdo = Database::connection(['driver' => 'sqlite', 'path' => $legacyPath]);
$legacyPdo->exec('CREATE TABLE participants (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT NOT NULL DEFAULT "", notes TEXT NOT NULL DEFAULT "", created_at TEXT NOT NULL, updated_at TEXT NOT NULL)');
$legacyPdo->exec("INSERT INTO participants (name, email, created_at, updated_at) VALUES ('Legacy A', 'Legacy@Example.com', 'now', 'now'), ('Legacy B', 'legacy@example.com', 'now', 'now')");
try {
    Database::migrate($legacyPdo);
    throw new RuntimeException('Migration should surface case-only duplicates');
} catch (RuntimeException $exception) {
    expectSame('Database migration found participant emails that differ only by case.', $exception->getMessage(), 'Migration should surface legacy case-only duplicates safely');
}
expectSame(2, (int) $legacyPdo->query('SELECT COUNT(*) FROM participants')->fetchColumn(), 'Migration should not delete legacy duplicates');

$registration = new RegistrationController($participants, new Csrf(), new App\View(dirname(__DIR__) . '/src/Views', 'Smoke app'), $validator);
$_POST = ['name' => 'Nguyễn Văn C', 'email' => 'c@example.com'];
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'fetch';
$jsonResponse = json_decode($registration->submit(), true,  flags: JSON_THROW_ON_ERROR);
expectSame(true, $jsonResponse['ok'], 'Fetch registration should return a successful JSON response');
expectSame('c@example.com', $participants->all()[0]['email'], 'Fetch registration should persist name and email');
unset($_POST['name'], $_POST['email'], $_SERVER['HTTP_ACCEPT'], $_SERVER['HTTP_X_REQUESTED_WITH']);

$webRouter = new Router();
registerWebRoutes($webRouter, $registration, new ContactController(new Mailer([]), new Csrf(), new App\View(dirname(__DIR__) . '/src/Views')), new Csrf());
http_response_code(200);
ob_start();
$webRouter->dispatch('GET', '/register');
$compatibilityRedirect = (string) ob_get_clean();
expectSame('', $compatibilityRedirect, 'Legacy register route should only redirect');
expectSame(302, http_response_code(), 'Legacy register route should redirect to the index');
unset($pdo);

$entrypointEnvironment = [
    'APP_ENV_FILE' => $envPath,
    'APP_NAME' => 'Smoke app',
    'DB_DATABASE' => $tempDirectory . '/storage/test.sqlite',
    'REQUEST_METHOD' => 'GET',
    'REQUEST_URI' => '/',
];
$registerPage = runEntrypoint($entrypointEnvironment);
expectSame(200, $registerPage['status'], 'Index should return HTTP 200');
expect(str_contains($registerPage['body'], 'Đăng ký tham gia'), 'Entrypoint should render register view');
expect(str_contains($registerPage['body'], 'name="name"'), 'Index should render the name field');
expect(str_contains($registerPage['body'], 'name="email"'), 'Index should render the email field');
expect(!str_contains($registerPage['body'], 'name="phone"'), 'Index should not render the legacy phone field');
expect(str_contains($registerPage['body'], 'Smoke app'), 'System environment should override .env values');

$adminLoginPage = runEntrypoint($entrypointEnvironment, 'GET', '/admin/login');
expectSame(200, $adminLoginPage['status'], 'Admin login should return HTTP 200');
expect(str_contains($adminLoginPage['body'], 'Đăng nhập quản trị'), 'Entrypoint should render admin login');

$jsonRegistration = runEntrypoint($entrypointEnvironment, 'POST', '/', [
    'name' => 'Entrypoint User',
    'email' => 'entrypoint@example.com',
]);
expectSame(200, $jsonRegistration['status'], 'JSON registration should return HTTP 200');
expect(str_contains($jsonRegistration['body'], '"ok":true'), 'Entrypoint should handle JSON registration');

$entrypointEnvironment['REQUEST_URI'] = '/does-not-exist';
$notFoundPage = runEntrypoint($entrypointEnvironment, 'GET', '/does-not-exist');
expectSame(404, $notFoundPage['status'], 'Entrypoint 404 should return HTTP 404');
expect(str_contains($notFoundPage['body'], 'Trang này không tồn tại'), 'Entrypoint should render the 404 view');

$entrypointEnvironment['DB_DATABASE'] = $tempDirectory . '/missing/test.sqlite';
$serviceUnavailablePage = runEntrypoint($entrypointEnvironment);
expectSame(503, $serviceUnavailablePage['status'], 'Entrypoint 503 should return HTTP 503');
expect(str_contains($serviceUnavailablePage['body'], 'Dịch vụ tạm thời chưa sẵn sàng'), 'Entrypoint should render the 503 view');

$missingEnvPage = runEntrypoint([
    'APP_ENV_FILE' => $tempDirectory . '/missing.env',
    'REQUEST_METHOD' => 'GET',
    'REQUEST_URI' => '/',
], 'GET', '/');
expectSame(503, $missingEnvPage['status'], 'Missing .env should return HTTP 503');
expect(str_contains($missingEnvPage['body'], 'Dịch vụ tạm thời chưa sẵn sàng'), 'Missing .env should render the 503 view');

try {
    Database::connection(['driver' => 'sqlite', 'path' => $tempDirectory . '/missing/test.sqlite']);
    throw new RuntimeException('Unavailable storage should fail safely');
} catch (RuntimeException $exception) {
    expectSame('Database storage is unavailable.', $exception->getMessage(), 'Storage errors should be safe');
}

unlink($envPath);
unlink($tempDirectory . '/storage/test.sqlite');
unlink($legacyPath);
rmdir($tempDirectory . '/storage');
rmdir($tempDirectory);

$router = new Router();
$router->get('/', static fn (): string => 'home');
$router->post('/contact', static fn (): string => 'contact');

ob_start();
$router->dispatch('GET', '/');
$home = (string) ob_get_clean();
expectSame('home', $home, 'GET / should dispatch home route');

ob_start();
$router->dispatch('POST', '/contact');
$contact = (string) ob_get_clean();
expectSame('contact', $contact, 'POST /contact should dispatch contact route');

http_response_code(200);
ob_start();
$router->dispatch('GET', '/missing');
$missing = (string) ob_get_clean();
expectSame('404 Not Found', $missing, 'Unknown route should return 404 body');
expectSame(404, http_response_code(), 'Unknown route should set 404 status');

http_response_code(200);
ob_start();
$router->dispatch('PUT', '/contact');
$methodNotAllowed = (string) ob_get_clean();
expectSame('405 Method Not Allowed', $methodNotAllowed, 'Known path with unsupported method should return 405');
expectSame(405, http_response_code(), 'Unsupported method should set 405 status');

if (session_status() !== PHP_SESSION_NONE) {
    session_write_close();
}
session_id('php-legacy-smoke-' . bin2hex(random_bytes(4)));
$auth = new Auth([
    'username' => 'admin',
    'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
]);
$csrf = new Csrf();
expect(!$auth->attempt('admin', 'wrong'), 'Wrong admin password should fail');
expect(!$auth->check(), 'Failed login should not authenticate');
expect($auth->attempt('admin', 'secret'), 'Valid admin credentials should authenticate');
expect($auth->check(), 'Successful login should authenticate');

$authMiddleware = new AuthMiddleware($auth);
$csrfMiddleware = new CsrfMiddleware($csrf);
$_POST = [];
ob_start();
$csrfDenied = $csrfMiddleware->handle(static fn (): string => 'mutated');
$csrfOutput = (string) ob_get_clean();
expectSame('419 Page Expired', $csrfDenied, 'Invalid CSRF token should be rejected');
expectSame('', $csrfOutput, 'CSRF rejection should not run the handler');

$token = $csrf->token();
$_POST['_csrf'] = $token;
expectSame('mutated', $csrfMiddleware->handle(static fn (): string => 'mutated'), 'Valid CSRF token should run the handler');
unset($_POST);

$auth->logout();
expect(!$auth->check(), 'Logout should clear authentication');
http_response_code(200);
ob_start();
$authDenied = $authMiddleware->handle(static fn (): string => 'protected');
ob_end_clean();
expectSame('', $authDenied, 'Unauthenticated middleware should not run protected handler');
expectSame(302, http_response_code(), 'Unauthenticated access should redirect to login');

try {
    (new Mailer([]))->sendContact('Name', 'name@example.com', 'Message');
    throw new RuntimeException('Missing SMTP config should fail');
} catch (RuntimeException $exception) {
    expectSame('SMTP configuration is incomplete.', $exception->getMessage(), 'Missing SMTP config should be reported');
    expect(!str_contains($exception->getMessage(), 'password'), 'SMTP error should not expose credentials');
}

$validConfig = [
    'host' => 'smtp.example.com',
    'username' => 'user',
    'password' => 'secret',
    'from_address' => 'from@example.com',
    'to_address' => 'to@example.com',
];

foreach ([0, 65536, []] as $invalidPort) {
    try {
        (new Mailer($validConfig + ['port' => $invalidPort]))->sendContact('Name', 'name@example.com', 'Message');
        throw new RuntimeException('Invalid SMTP port should fail');
    } catch (RuntimeException $exception) {
        expectSame('SMTP configuration is invalid.', $exception->getMessage(), 'Invalid SMTP port should be rejected');
    }
}

foreach (['plain', []] as $invalidEncryption) {
    try {
        (new Mailer($validConfig + ['encryption' => $invalidEncryption]))->sendContact('Name', 'name@example.com', 'Message');
        throw new RuntimeException('Invalid SMTP encryption should fail');
    } catch (RuntimeException $exception) {
        expectSame('SMTP configuration is invalid.', $exception->getMessage(), 'Invalid SMTP encryption should be rejected');
    }
}

echo "Smoke test passed\n";
