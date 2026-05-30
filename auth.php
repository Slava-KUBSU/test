<?php
/**
 * Простая авторизация через HTTP Basic Auth
 * Логин и пароль проверяются по базе данных
 */

declare(strict_types=1);

class Auth
{
    /**
     * Возвращает запись пользователя, если авторизация прошла успешно, иначе null
     */
    public static function attempt(): ?array
    {
        $login    = $_SERVER['PHP_AUTH_USER'] ?? null;
        $password = $_SERVER['PHP_AUTH_PW']   ?? null;

        // Поддержка заголовка Authorization: Basic ... при использовании FastCGI/nginx
        if ($login === null && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $encoded = substr($_SERVER['HTTP_AUTHORIZATION'], 6); // убираем "Basic "
            [$login, $password] = explode(':', base64_decode($encoded), 2);
        }

        if ($login === null || $password === null) {
            return null;
        }

        $stmt = DB::get()->prepare('SELECT * FROM contacts WHERE login = ?');
        $stmt->execute([trim($login)]);
        $user = $stmt->fetch();

        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        return $user;
    }

    /**
     * Требует авторизацию; при провале отправляет 401 и завершает скрипт
     */
    public static function require(): array
    {
        $user = self::attempt();
        if ($user === null) {
            header('WWW-Authenticate: Basic realm="ToolMaster API"');
            jsonResponse(['error' => 'Необходима авторизация'], 401);
        }
        return $user;
    }
}
