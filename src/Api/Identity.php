<?php
declare(strict_types=1);
namespace Course\Api;
use Course\Accounts\{User, UserRepository};
use Course\Http\{Request, HttpError};
final class Identity
{
    public function __construct(private UserRepository $users, private Tokens $tokens) {}
    public function require(Request $request, bool $admin = false): User
    {
        $authHeader = $request->header('Authorization');
        if (!is_string($authHeader) || $authHeader === '') {
            throw new HttpError(401, 'unauthorized', 'Требуется токен Bearer', [], ['WWW-Authenticate' => 'Bearer']);
        }

        if (!preg_match('/^Bearer\s+(\S+)$/i', trim($authHeader), $matches)) {
            throw new HttpError(401, 'unauthorized', 'Некорректный заголовок Authorization', [], ['WWW-Authenticate' => 'Bearer']);
        }

        $token = $matches[1];
        $subject = $this->tokens->subject($token);

        $userId = is_int($subject) ? $subject : (ctype_digit((string) $subject) ? (int) $subject : 0);
        if ($userId <= 0) {
            throw new HttpError(
                401,
                'invalid_token',
                'Некорректный идентификатор пользователя в токене',
                [],
                ['WWW-Authenticate' => 'Bearer error="invalid_token"']
            );
        }

        $user = $this->users->find($userId);
        if ($user === null) {
            throw new HttpError(
                401,
                'invalid_token',
                'Пользователь больше не существует',
                [],
                ['WWW-Authenticate' => 'Bearer error="invalid_token"']
            );
        }

        if ($admin && $user->role !== 'admin') {
            throw new HttpError(403, 'forbidden', 'Недостаточно прав');
        }

        return $user;
    }
}