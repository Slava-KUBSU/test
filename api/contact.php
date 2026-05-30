<?php
/**
 * Контроллер контактной формы
 *
 * POST /api/contact        — создать запись (анонимный пользователь)
 * PUT  /api/contact/{id}   — обновить запись (авторизованный пользователь)
 * GET  /api/contact/{id}   — получить профиль (авторизованный пользователь)
 */

declare(strict_types=1);

class ContactController
{
    // ------------------------------------------------------------------
    // POST /api/contact
    // ------------------------------------------------------------------
    public static function create(): void
    {
        // Принимаем JSON или form-data
        $data = self::parseInput();

        // Валидация — все поля обязательны
        $errors = Validator::validateContact($data, requireAll: true);
        if ($errors !== null) {
            jsonResponse(['errors' => $errors], 422);
        }

        // Генерируем уникальный логин и пароль
        $login    = self::generateLogin($data['name']);
        $rawPass  = self::generatePassword();
        $hashPass = password_hash($rawPass, PASSWORD_BCRYPT);

        $db = DB::get();

        try {
            $stmt = $db->prepare("
                INSERT INTO contacts (login, password, name, phone, email, message)
                VALUES (:login, :password, :name, :phone, :email, :message)
            ");
            $stmt->execute([
                ':login'    => $login,
                ':password' => $hashPass,
                ':name'     => trim($data['name']),
                ':phone'    => trim($data['phone']),
                ':email'    => strtolower(trim($data['email'])),
                ':message'  => isset($data['message']) ? trim($data['message']) : null,
            ]);

            $id = (int)$db->lastInsertId();

        } catch (PDOException $e) {
            // Уникальность логина нарушена (маловероятно, но обрабатываем)
            if (str_contains($e->getMessage(), 'UNIQUE')) {
                $login = $login . '_' . $id ?? rand(100, 999);
                jsonResponse(['error' => 'Попробуйте ещё раз — коллизия логина'], 500);
            }
            jsonResponse(['error' => 'Ошибка базы данных'], 500);
        }

        // Возвращаем логин, пароль и адрес профиля
        jsonResponse([
            'id'       => $id,
            'login'    => $login,
            'password' => $rawPass,          // отдаём один раз в открытом виде
            'profile'  => "/api/contact/{$id}",
            'message'  => 'Запрос принят! Сохраните логин и пароль.',
        ], 201);
    }

    // ------------------------------------------------------------------
    // PUT /api/contact/{id}
    // ------------------------------------------------------------------
    public static function update(int $id): void
    {
        // Проверяем авторизацию
        $user = Auth::require();

        // Авторизованный пользователь может редактировать только свой профиль
        if ($user['id'] !== $id) {
            jsonResponse(['error' => 'Нет доступа к чужому профилю'], 403);
        }

        $data = self::parseInput();

        if (empty($data)) {
            jsonResponse(['error' => 'Нет данных для обновления'], 400);
        }

        // Запрещаем менять логин и пароль через PUT
        unset($data['login'], $data['password'], $data['id']);

        // Валидация только переданных полей (requireAll = false)
        $errors = Validator::validateContact($data, requireAll: false);
        if ($errors !== null) {
            jsonResponse(['errors' => $errors], 422);
        }

        // Формируем динамический SET
        $allowed = ['name', 'phone', 'email', 'message'];
        $set     = [];
        $params  = [':id' => $id];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = "{$field} = :{$field}";
                $params[":{$field}"] = trim((string)($data[$field] ?? ''));
            }
        }

        if (empty($set)) {
            jsonResponse(['error' => 'Нет допустимых полей для обновления'], 400);
        }

        $set[] = "updated_at = datetime('now')";
        $sql   = 'UPDATE contacts SET ' . implode(', ', $set) . ' WHERE id = :id';

        DB::get()->prepare($sql)->execute($params);

        // Возвращаем обновлённую запись (без пароля)
        $updated = self::fetchPublic($id);
        jsonResponse(['message' => 'Данные обновлены', 'contact' => $updated]);
    }

    // ------------------------------------------------------------------
    // GET /api/contact/{id}
    // ------------------------------------------------------------------
    public static function get(int $id): void
    {
        $user = Auth::require();

        if ($user['id'] !== $id) {
            jsonResponse(['error' => 'Нет доступа к чужому профилю'], 403);
        }

        $contact = self::fetchPublic($id);
        if (!$contact) {
            jsonResponse(['error' => 'Запись не найдена'], 404);
        }

        jsonResponse(['contact' => $contact]);
    }

    // ------------------------------------------------------------------
    // Вспомогательные методы
    // ------------------------------------------------------------------

    /**
     * Читает входящие данные: поддерживает JSON и application/x-www-form-urlencoded
     */
    private static function parseInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        // form-data или urlencoded
        if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            // PHP не парсит PUT автоматически
            parse_str(file_get_contents('php://input'), $parsed);
            return $parsed;
        }

        return $_POST;
    }

    /**
     * Генерирует уникальный логин на основе имени
     */
    private static function generateLogin(string $name): string
    {
        // Транслитерация русских букв
        $translit = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo',
            'ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m',
            'н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u',
            'ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch',
            'ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        ];

        $lower  = mb_strtolower(trim($name));
        $latin  = strtr($lower, $translit);
        $slug   = preg_replace('/[^a-z0-9]/', '', $latin);
        $slug   = $slug ?: 'user';
        $suffix = substr(bin2hex(random_bytes(3)), 0, 5); // 5 случайных hex-символов

        return $slug . '_' . $suffix;
    }

    /**
     * Генерирует случайный пароль заданной длины
     */
    private static function generatePassword(): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
        $len   = PASSWORD_LENGTH;
        $pass  = '';
        for ($i = 0; $i < $len; $i++) {
            $pass .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $pass;
    }

    /**
     * Возвращает запись без поля password
     */
    private static function fetchPublic(int $id): array|false
    {
        $stmt = DB::get()->prepare(
            'SELECT id, login, name, phone, email, message, created_at, updated_at FROM contacts WHERE id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
