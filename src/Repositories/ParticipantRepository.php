<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use PDOException;
use RuntimeException;

final class ParticipantRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT id, name, email, created_at, updated_at
             FROM participants ORDER BY id DESC'
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, created_at, updated_at
             FROM participants WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $participant = $statement->fetch();

        return $participant === false ? null : $participant;
    }

    /** @param array{name: string, email: string} $data */
    public function create(array $data): int
    {
        $data['email'] = strtolower(trim($data['email']));
        $now = date('c');
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO participants (name, email, created_at, updated_at)
                 VALUES (:name, :email, :created_at, :updated_at)'
            );
            $statement->execute($data + ['created_at' => $now, 'updated_at' => $now]);
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new RuntimeException('Email đã được đăng ký.', 0, $exception);
            }
            throw new RuntimeException('Không thể lưu người tham gia.', 0, $exception);
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array{name: string, email: string} $data */
    public function update(int $id, array $data): void
    {
        $data['email'] = strtolower(trim($data['email']));
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        try {
            $statement = $this->pdo->prepare(
                'UPDATE participants
                 SET name = :name, email = :email, updated_at = :updated_at
                 WHERE id = :id'
            );
            $statement->execute($data);
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new RuntimeException('Email đã được đăng ký.', 0, $exception);
            }
            throw new RuntimeException('Không thể cập nhật người tham gia.', 0, $exception);
        }
    }

    public function delete(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM participants WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function isUniqueViolation(PDOException $exception): bool
    {
        return $exception->getCode() === '23000'
            || str_contains(strtolower($exception->getMessage()), 'unique');
    }
}
