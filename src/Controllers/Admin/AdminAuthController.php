<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Auth;
use App\Csrf;
use App\View;

final class AdminAuthController
{
    public function __construct(private Auth $auth, private Csrf $csrf, private View $view)
    {
    }

    public function loginForm(): string
    {
        return $this->view->render('admin/login', ['csrf' => $this->csrf->token()], 'Đăng nhập quản trị');
    }

    public function login(): string
    {
        if (!$this->auth->attempt(trim((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''))) {
            http_response_code(401);
            return $this->view->render('admin/login', [
                'csrf' => $this->csrf->token(),
                'error' => 'Tên đăng nhập hoặc mật khẩu chưa đúng.',
                'username' => trim((string) ($_POST['username'] ?? '')),
            ], 'Đăng nhập quản trị');
        }

        http_response_code(302);
        header('Location: /admin');
        return '';
    }

    public function logout(): string
    {
        $this->auth->logout();
        http_response_code(302);
        header('Location: /admin/login');
        return '';
    }
}
