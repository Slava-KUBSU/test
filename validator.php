<?php
/**
 * Валидация полей формы
 * Логика идентична фронтенду (имя, телефон, email, сообщение)
 */

declare(strict_types=1);

class Validator
{
    private array $errors = [];

    // ---- правила ----

    public function required(string $field, mixed $value): static
    {
        if ($value === null || trim((string)$value) === '') {
            $this->errors[$field] = 'Поле обязательно для заполнения';
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min): static
    {
        if (!isset($this->errors[$field]) && mb_strlen(trim($value)) < $min) {
            $this->errors[$field] = "Минимальная длина — {$min} символа(ов)";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max): static
    {
        if (!isset($this->errors[$field]) && mb_strlen(trim($value)) > $max) {
            $this->errors[$field] = "Максимальная длина — {$max} символов";
        }
        return $this;
    }

    public function email(string $field, string $value): static
    {
        if (!isset($this->errors[$field]) && !filter_var(trim($value), FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Некорректный email';
        }
        return $this;
    }

    /**
     * Телефон: принимаем +7 (999) 123-45-67 и схожие форматы
     */
    public function phone(string $field, string $value): static
    {
        $clean = preg_replace('/[\s\-\(\)]/', '', trim($value));
        if (!isset($this->errors[$field]) && !preg_match('/^(\+7|8)\d{10}$/', $clean)) {
            $this->errors[$field] = 'Некорректный номер телефона (пример: +7 (999) 123-45-67)';
        }
        return $this;
    }

    // ---- результат ----

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Валидируем данные формы и сразу возвращаем ошибки или null
     */
    public static function validateContact(array $data, bool $requireAll = true): ?array
    {
        $v = new self();

        if ($requireAll || array_key_exists('name', $data)) {
            $v->required('name', $data['name'] ?? null)
              ->minLength('name', $data['name'] ?? '', 2)
              ->maxLength('name', $data['name'] ?? '', 50);
        }

        if ($requireAll || array_key_exists('phone', $data)) {
            $v->required('phone', $data['phone'] ?? null)
              ->phone('phone', $data['phone'] ?? '');
        }

        if ($requireAll || array_key_exists('email', $data)) {
            $v->required('email', $data['email'] ?? null)
              ->email('email', $data['email'] ?? '');
        }

        if (array_key_exists('message', $data) && $data['message'] !== null) {
            $v->minLength('message', $data['message'], 10)
              ->maxLength('message', $data['message'], 500);
        }

        return $v->passes() ? null : $v->errors();
    }
}
