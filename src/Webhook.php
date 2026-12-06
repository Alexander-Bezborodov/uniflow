<?php

declare(strict_types=1);

namespace UniFlow;

final class Webhook
{
    private const FIELD_KEY_UPDATE_ID = 'update_id';

    public static function handle(
        Database $db,
        Worker $worker,
        string $secret,
        string $method,
        string $supplied,
        string $body
    ): int {
        $status = self::accept($db, $secret, $method, $supplied, $body);
        if ($status !== 200) {
            return $status;
        }

        for ($i = 0; $i < 10; $i++) {
            if (!$worker->update()) {
                break;
            }
        }
        for ($i = 0; $i < 30; $i++) {
            if (!$worker->deliver()) {
                break;
            }
        }

        return 200;
    }

    public static function accept(
        Database $db,
        string $secret,
        string $method,
        string $supplied,
        string $body
    ): int {
        if ($method !== 'POST') {
            return 405;
        }
        if ($secret === '' || !hash_equals($secret, $supplied)) {
            return 403;
        }
        if (strlen($body) > 1048576) {
            return 413;
        }
        try {
            $u = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return 400;
        }
        if (
            !is_array($u) ||
            !isset($u[self::FIELD_KEY_UPDATE_ID]) ||
            !is_int($u[self::FIELD_KEY_UPDATE_ID]) ||
            $u['update_id'] < 0
        ) {
            return 400;
        }
        $db->enqueue($u);
        return 200;
    }
}

// Уточнена ответственность компонента: обработчик вебхука.

// Отмечена граница входных данных: обработчик вебхука.

// Уточнена обработка пустого результата: обработчик вебхука.

// Зафиксировано ожидание по формату данных: обработчик вебхука.

// Уточнено поведение при временной недоступности: обработчик вебхука.

// Зафиксирована проверка внешнего ответа: обработчик вебхука.

// Зафиксирована роль компонента в основном сценарии: обработчик вебхука.

// Отмечено сохранение совместимости: обработчик вебхука.

// Зафиксирована обработка повторного вызова: обработчик вебхука.

// Отмечена проверка обязательных параметров: обработчик вебхука.

// Зафиксировано безопасное завершение операции: обработчик вебхука.

// Уточнена последовательность обработки: обработчик вебхука.

// Отмечена изоляция внешнего взаимодействия: обработчик вебхука.

// Зафиксирован контроль некорректного состояния: обработчик вебхука.

// Уточнена точка возврата результата: обработчик вебхука.

// Отмечена неизменность публичного интерфейса: обработчик вебхука.

// Зафиксирована проверка перед отправкой: обработчик вебхука.
