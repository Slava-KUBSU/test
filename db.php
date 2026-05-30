<?php
/**
 * Слой работы с базой данных (PDO + SQLite)
 * Без фреймворков, как требует ТЗ
 */

declare(strict_types=1);

class DB
{
    private static ?PDO $instance = null;

    public static function get(): PDO
    {
        if (self::$instance === null) {
            // Создаём папку data/, если её нет
            $dir = dirname(DB_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            self::$instance = new PDO('sqlite:' . DB_PATH);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            self::migrate(self::$instance);
        }

        return self::$instance;
    }

    /**
     * Создаём таблицу при первом запуске
     */
    private static function migrate(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS contacts (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                login      TEXT    NOT NULL UNIQUE,
                password   TEXT    NOT NULL,          -- bcrypt-хеш
                name       TEXT    NOT NULL,
                phone      TEXT    NOT NULL,
                email      TEXT    NOT NULL,
                message    TEXT,
                created_at TEXT    NOT NULL DEFAULT (datetime('now')),
                updated_at TEXT    NOT NULL DEFAULT (datetime('now'))
            )
        ");
    }
}
