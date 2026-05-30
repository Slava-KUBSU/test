<?php
/**
 * Единая точка входа (Front Controller)
 * Маршрутизирует запросы к нужным обработчикам
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/api/contact.php';

// Заголовки CORS (для разработки)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Обработка preflight-запроса OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Определяем метод и путь
$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Нормализуем путь (убираем базовый префикс, если сайт в подпапке)
$basePath = defined('BASE_PATH') ? BASE_PATH : '';
$path = '/' . ltrim(substr($path, strlen($basePath)), '/');

// --- Маршрутизатор ---

// POST /api/contact  — создать запись (анонимный пользователь)
if ($method === 'POST' && $path === '/api/contact') {
    ContactController::create();
    exit;
}

// PUT /api/contact/{id}  — обновить запись (авторизованный пользователь)
if ($method === 'PUT' && preg_match('#^/api/contact/(\d+)$#', $path, $m)) {
    ContactController::update((int)$m[1]);
    exit;
}

// GET /api/contact/{id}  — получить свой профиль (авторизованный)
if ($method === 'GET' && preg_match('#^/api/contact/(\d+)$#', $path, $m)) {
    ContactController::get((int)$m[1]);
    exit;
}

// Всё остальное — 404
jsonResponse(['error' => 'Маршрут не найден'], 404);
