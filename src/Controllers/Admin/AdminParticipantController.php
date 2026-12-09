<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Csrf;
use App\Repositories\ParticipantRepository;
use App\Validation\ParticipantValidator;
use App\View;
use RuntimeException;

final class AdminParticipantController
{
    public function __construct(private ParticipantRepository $participants, private Csrf $csrf, private View $view, private ParticipantValidator $validator)
    {
    }

    public function index(): string
    {
        $participants = $this->participants->all();
        $csrf = $this->csrf->token();
        return $this->view->render('admin/participants/index', compact('participants', 'csrf'), 'Quản trị người tham gia');
    }

    public function createForm(): string
    {
        return $this->form('Thêm người tham gia', '/admin/participants/create');
    }

    public function create(): string
    {
        return $this->save(null);
    }

    public function editForm(): string
    {
        $participant = $this->findFromQuery();
        if ($participant === null) {
            http_response_code(404);
            return $this->view->render('errors/404', [], 'Không tìm thấy người tham gia');
        }

        return $this->form('Sửa người tham gia', '/admin/participants/edit?id=' . (int) $participant['id'], $participant);
    }

    public function update(): string
    {
        $participant = $this->findFromQuery();
        if ($participant === null) {
            http_response_code(404);
            return $this->view->render('errors/404', [], 'Không tìm thấy người tham gia');
        }

        return $this->save((int) $participant['id']);
    }

    public function delete(): string
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1 || $this->participants->find($id) === null) {
            http_response_code(404);
            return $this->view->render('errors/404', [], 'Không tìm thấy người tham gia');
        }

        $this->participants->delete($id);
        return $this->redirect('/admin');
    }

    private function save(?int $id): string
    {
        $data = $this->validator->normalize($_POST);
        $error = $this->validator->validate($data);
        if ($error === '') {
            try {
                if ($id === null) {
                    $this->participants->create($data);
                } else {
                    $this->participants->update($id, $data);
                }
                return $this->redirect('/admin');
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }

        return $this->form($id === null ? 'Thêm người tham gia' : 'Sửa người tham gia', $id === null ? '/admin/participants/create' : '/admin/participants/edit?id=' . $id, $data, $error);
    }

    /** @param array<string, mixed>|null $data */
    private function form(string $title, string $action, ?array $data = null, string $error = ''): string
    {
        $data ??= ['name' => '', 'email' => ''];
        $csrf = $this->csrf->token();
        return $this->view->render('admin/participants/form', compact('title', 'action', 'data', 'error', 'csrf'), $title);
    }

    /** @return array<string, mixed>|null */
    private function findFromQuery(): ?array
    {
        $id = (int) ($_GET['id'] ?? 0);
        return $id > 0 ? $this->participants->find($id) : null;
    }

    private function redirect(string $location): string
    {
        http_response_code(302);
        header('Location: ' . $location);
        return '';
    }
}
