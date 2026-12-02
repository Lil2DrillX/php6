<?php
declare(strict_types=1);
namespace Course\Accounts;

use Course\Http\HttpError;
use Course\Http\Response;
use Course\Security\AccountSession;

final class Auth
{
    public function __construct(private UserRepository $users) {}
    public function current(): ?User
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !is_string($userId)) {
            return null;
        }
        $id = filter_var($userId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return null;
        }
        $user = $this->users->find($id);
        if ($user === null) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }
    public function login(string $email, string $password): bool
    {
        $user = $this->users->byEmail($email);
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            return false;
        }
        AccountSession::renew();
        $_SESSION['user_id'] = $user->id;
        return true;
    }
    public function logout(): void
    {
        AccountSession::finish();
    }
    public function guard(bool $admin = false): User|Response
    {
        $user = $this->current();
        if ($user === null) {
            return Response::redirect('/login');
        }
        if ($admin && $user->role !== 'admin') {
            throw new HttpError(403, 'forbidden', 'Доступ запрещён');
        }
        return $user;
    }
}