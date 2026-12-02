<?php
declare(strict_types=1);
namespace Course\Accounts;

use Course\Http\HttpError;

final class Registration
{
    /** @return array{name:string,email:string,password:string} */
    public static function validate(array $input): array
    {
        $fields = [];

        $name = $input['name'] ?? null;
        if (!is_string($name)) {
            $name = '';
        }
        $name = trim($name);
        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $fields['name'] = 'Имя должно содержать от 2 до 80 символов';
        }

        $email = $input['email'] ?? null;
        if (!is_string($email)) {
            $email = '';
        }
        $email = mb_strtolower(trim($email));
        if ($email === '' || mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $fields['email'] = 'Введите корректный email';
        }

        $password = $input['password'] ?? null;
        if (!is_string($password)) {
            $password = '';
        }
        if (strlen($password) < 6 || strlen($password) > 72) {
            $fields['password'] = 'Пароль должен содержать от 6 до 72 символов';
        }

        if ($fields !== []) {
            throw new HttpError(422, 'validation_failed', 'Ошибка проверки данных', $fields);
        }

        return [
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ];
    }
}