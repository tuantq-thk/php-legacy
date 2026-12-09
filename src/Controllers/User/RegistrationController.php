<?php

declare(strict_types=1);

namespace App\Controllers\User;

use App\Csrf;
use App\Repositories\ParticipantRepository;
use App\Validation\ParticipantValidator;
use App\View;
use RuntimeException;

final class RegistrationController
{
    public function __construct(private ParticipantRepository $participants, private Csrf $csrf, private View $view, private ParticipantValidator $validator)
    {
    }

    public function show(): string
    {
        return $this->render();
    }

    public function submit(): string
    {
        $data = $this->validator->normalize($_POST);
        $error = $this->validator->validate($data);
        if ($error !== '') {
            return $this->respondError($data, $error);
        }

        try {
            $this->participants->create($data);
        } catch (RuntimeException $exception) {
            return $this->respondError($data, $exception->getMessage());
        }

        if ($this->expectsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            return json_encode(['ok' => true, 'message' => 'Đăng ký thành công. Cảm ơn bạn đã tham gia.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        http_response_code(302);
        header('Location: /?success=1');
        return '';
    }

    /** @param array{name: string, email: string} $data */
    private function respondError(array $data, string $error): string
    {
        if ($this->expectsJson()) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            return json_encode(['ok' => false, 'message' => $error], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        http_response_code(422);
        return $this->render($data, $error);
    }

    /** @param array{name: string, email: string} $data */
    private function render(array $data = ['name' => '', 'email' => ''], string $error = ''): string
    {
        $csrf = $this->csrf->token();
        $success = isset($_GET['success']) ? 'Đăng ký thành công. Cảm ơn bạn đã tham gia.' : '';
        return $this->view->render('home', compact('csrf', 'data', 'error', 'success'), 'Đăng ký tham gia');
    }

    private function expectsJson(): bool
    {
        return str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
            || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'fetch';
    }
}
