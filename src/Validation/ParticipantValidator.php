<?php

declare(strict_types=1);

namespace App\Validation;

final class ParticipantValidator
{
    /** @param array<string, mixed> $input @return array{name: string, email: string} */
    public function normalize(array $input): array
    {
        return [
            'name' => trim((string) ($input['name'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
        ];
    }

    /** @param array{name: string, email: string} $data */
    public function validate(array $data): string
    {
        if ($data['name'] === '' || $data['email'] === '') {
            return 'Vui lòng nhập họ tên và email.';
        }
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'Email không hợp lệ.';
        }
        if (mb_strlen($data['name']) > 120 || mb_strlen($data['email']) > 255) {
            return 'Họ tên hoặc email vượt quá độ dài cho phép.';
        }

        return '';
    }
}
