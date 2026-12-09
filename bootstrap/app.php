<?php

declare(strict_types=1);

use App\Auth;
use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\AdminParticipantController;
use App\Controllers\User\ContactController;
use App\Controllers\User\RegistrationController;
use App\Csrf;
use App\Database;
use App\Mail\Mailer;
use App\Repositories\ParticipantRepository;
use App\Router;
use App\Validation\ParticipantValidator;
use App\View;
use function App\Routes\registerAdminRoutes;
use function App\Routes\registerWebRoutes;

$baseDirectory = dirname(__DIR__);

return static function () use ($baseDirectory): void {
    $autoloadPath = $baseDirectory . '/vendor/autoload.php';

    try {
        if (!is_file($autoloadPath)) {
            throw new RuntimeException('Composer autoload is unavailable.');
        }

        require $autoloadPath;
        require $baseDirectory . '/src/Routes/web.php';
        require $baseDirectory . '/src/Routes/admin.php';
    } catch (Throwable) {
        http_response_code(503);
        echo '503 Service Unavailable';
        return;
    }

    $view = new View($baseDirectory . '/src/Views');

    try {
        $config = require $baseDirectory . '/config/config.php';
        $view = new View($baseDirectory . '/src/Views', (string) ($config['app']['name'] ?? 'PHP thuần'));
        $participants = new ParticipantRepository(Database::connection($config['database']));
        $csrf = new Csrf();
        $validator = new ParticipantValidator();
        $auth = new Auth($config['admin']);
        $router = new Router(
            static fn (): string => $view->render('errors/404', [], 'Không tìm thấy trang'),
            static fn (): string => '405 Method Not Allowed'
        );

        registerWebRoutes(
            $router,
            new RegistrationController($participants, $csrf, $view, $validator),
            new ContactController(new Mailer($config['mail']), $csrf, $view),
            $csrf
        );
        registerAdminRoutes(
            $router,
            new AdminAuthController($auth, $csrf, $view),
            new AdminParticipantController($participants, $csrf, $view, $validator),
            $auth,
            $csrf
        );

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
    } catch (Throwable) {
        http_response_code(503);
        try {
            echo $view->render('errors/503', [], 'Dịch vụ tạm thời chưa sẵn sàng');
        } catch (Throwable) {
            echo '503 Service Unavailable';
        }
    }
};
