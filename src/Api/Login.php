<?php
declare(strict_types=1);
namespace Course\Api;
use Course\Accounts\UserRepository;
use Course\Http\{Request, Response, HttpError};
final class Login
{
    public function __construct(private UserRepository $users, private Tokens $tokens) {}
    public function __invoke(Request $request): Response
    {
        $data = Json::object($request);
        $allowedKeys = ['email', 'password'];
        $extraKeys = array_diff(array_keys($data), $allowedKeys);
        $missingKeys = array_diff($allowedKeys, array_keys($data));

        $errors = [];
        if ($extraKeys !== [] || $missingKeys !== []) {
            foreach ($extraKeys as $key) {
                $errors[(string) $key] = 'Недопустимое поле';
            }
            if (!array_key_exists('email', $data)) {
                $errors['email'] = 'Укажите email';
            }
            if (!array_key_exists('password', $data)) {
                $errors['password'] = 'Укажите пароль';
            }
        }

        $emailRaw = $data['email'] ?? null;
        $passwordRaw = $data['password'] ?? null;

        if (!is_string($emailRaw) || $emailRaw === '') {
            $errors['email'] ??= 'Укажите email';
        } elseif (strlen($emailRaw) > 254) {
            $errors['email'] = 'Email не должен превышать 254 байта';
        }

        if (!is_string($passwordRaw) || $passwordRaw === '') {
            $errors['password'] ??= 'Укажите пароль';
        } elseif (strlen($passwordRaw) > 72) {
            $errors['password'] = 'Пароль не должен превышать 72 байта';
        }

        if ($errors !== []) {
            throw new HttpError(422, 'validation_failed', 'Ошибка проверки данных', $errors);
        }

        $email = strtolower(trim((string) $emailRaw));
        $password = (string) $passwordRaw;

        $user = $this->users->byEmail($email);
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            throw new HttpError(401, 'invalid_credentials', 'Неверный email или пароль');
        }

        $token = $this->tokens->issue($user->id);

        return Json::response([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 900,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ], 200);
    }
}