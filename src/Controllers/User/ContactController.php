<?php

declare(strict_types=1);

namespace App\Controllers\User;

use App\Csrf;
use App\Mail\Mailer;
use App\View;
use RuntimeException;

final class ContactController
{
    public function __construct(private Mailer $mailer, private Csrf $csrf, private View $view)
    {
    }

    public function show(): string
    {
        return $this->render();
    }

    public function submit(): string
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $message === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->render($name, $email, $message, 'Vui lòng nhập tên, email hợp lệ và lời nhắn.');
        }

        try {
            $this->mailer->sendContact($name, $email, $message);
        } catch (RuntimeException) {
            return $this->render($name, $email, $message, 'Không thể gửi email lúc này. Vui lòng thử lại sau.');
        }

        return $this->render('', '', '', '', 'Đã gửi lời nhắn thành công.');
    }

    private function render(
        string $name = '',
        string $email = '',
        string $message = '',
        string $error = '',
        string $success = ''
    ): string {
        $csrf = $this->csrf->token();
        return $this->view->render('contact', compact('csrf', 'name', 'email', 'message', 'error', 'success'), 'Liên hệ');
    }
}
