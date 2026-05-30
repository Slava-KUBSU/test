<?php
/**
 * Конфигурация приложения
 */

// Базовый путь (если сайт лежит в подпапке, например '/toolmaster')
define('BASE_PATH', '');

// Путь к файлу базы данных SQLite
define('DB_PATH', __DIR__ . '/data/contacts.sqlite');

// Длина генерируемого пароля
define('PASSWORD_LENGTH', 10);

// Максимальное время жизни сессии авторизации (секунды)
define('SESSION_LIFETIME', 3600);

// Вспомогательная функция: отправить JSON-ответ и завершить скрипт
function jsonResponse(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
