<?php
/**
 * GET /api/ping.php — диагностика. Показывает, что PHP на хостинге живой,
 * есть curl и лежит ли конфиг. Секретов не раскрывает.
 * Можно удалить после проверки.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$configPath = __DIR__ . '/config.php';
$shopId     = '';
if (is_file($configPath)) {
    $conf   = require $configPath;
    $shopId = is_array($conf) ? (string) ($conf['shop_id'] ?? '') : '';
}

// Подключаем библиотеку последней: если в ней синтаксическая ошибка,
// будет видно по 500 вместо этого ответа.
require __DIR__ . '/_lib.php';

// ВРЕМЕННО: показывает причину последнего отказа ЮKassa при настройке.
// Отдаём только сообщение об ошибке и ответ платёжного сервиса — персональных
// данных в этих записях нет. Удалить сразу после настройки.
if (isset($_GET['last_error'])) {
    $logFile = __DIR__ . '/logs/' . date('Y-m') . '.log';
    $found = [];
    if (is_file($logFile)) {
        $lines = array_slice(file($logFile, FILE_IGNORE_NEW_LINES) ?: [], -200);
        foreach (array_reverse($lines) as $line) {
            $entry = json_decode($line, true);
            if (!is_array($entry)) {
                continue;
            }
            if (in_array($entry['kind'] ?? '', ['error', 'yookassa_create_failed'], true)) {
                unset($entry['phone']);
                $found[] = $entry;
            }
            if (count($found) >= 4) {
                break;
            }
        }
    }
    echo json_encode(['last_errors' => $found], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

echo json_encode([
    'php'            => PHP_VERSION,
    'curl'           => function_exists('curl_init'),
    'config_present' => is_file($configPath),
    'shop_id_set'    => $shopId !== '',
    'lib_loaded'     => function_exists('gk_uuid'),
    'logs_writable'  => is_writable(__DIR__),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
