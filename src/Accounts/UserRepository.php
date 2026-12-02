<?php
declare(strict_types=1);
namespace Course\Accounts;

use Course\Http\HttpError;

final class UserRepository
{
    public function __construct(private \PDO $pdo) {}
    private function user(array|false $row): ?User
    {
        return $row === false ? null : new User((int) $row['id'], $row['name'],
            $row['email'], $row['password_hash'], $row['role']);
    }
    public function find(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $this->user($stmt->fetch(\PDO::FETCH_ASSOC));
    }
    public function byEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        return $this->user($stmt->fetch(\PDO::FETCH_ASSOC));
    }
    public function create(string $name, string $email, string $hash, string $role = 'user'): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)'
        );
        try {
            $stmt->execute([
                'name' => $name,
                'email' => mb_strtolower(trim($email)),
                'password_hash' => $hash,
                'role' => $role,
            ]);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062 || str_contains($e->getMessage(), 'Duplicate')) {
                throw new HttpError(422, 'email_taken', 'Ошибка проверки данных', ['email' => 'Такой email уже зарегистрирован']);
            }
            throw $e;
        }
    }
}