<?php

require __DIR__ . '/vendor/autoload.php';

use App\Services\AmoCRMClient;
use App\Services\LeadService;

$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

if ($argc < 2) {
    echo "Использование: php get_field_value.php <field_id> [lead_id]" . PHP_EOL;
    echo "   Примеры:" . PHP_EOL;
    echo "   php get_field_value.php 1170693" . PHP_EOL;
    echo "   php get_field_value.php 1170695 36986831" . PHP_EOL;
    exit(1);
}

$fieldId = (int) $argv[1];
$leadId = isset($argv[2]) ? (int) $argv[2] : null;

try {
    $config = require __DIR__ . '/config/amocrm.php';

    if (!$leadId) {
        $leadIdFile = __DIR__ . '/storage/app/amocrm/last_lead_id.txt';

        if (!file_exists($leadIdFile)) {
            echo 'Файл с ID сделки не найден' . PHP_EOL;
            echo 'Укажите ID сделки: --lead-id=<id>' . PHP_EOL;
            echo 'Или сначала создайте сделку: php create_lead.php' . PHP_EOL;
            exit(1);
        }

        $leadId = (int) trim(file_get_contents($leadIdFile));
        if ($leadId <= 0) {
            echo 'Некорректный ID сделки в файле' . PHP_EOL;
            exit(1);
        }
    }

    $client = new AmoCRMClient();
    $client->initializeWithLongLivedToken(
        $config['amoCRM']['access_token'],
        $config['amoCRM']['account_domain']
    );

    $connection = $client->testConnection();

    if (!$connection['success']) {
        throw new RuntimeException('Ошибка подключения: ' . $connection['error']);
    }

    $leadService = new LeadService($client->getApiClient(), $config);
    $value = $leadService->getCustomFieldValue($leadId, $fieldId);

    if ($value === null) {
        echo "Поле #{$fieldId}: null (поле не существует или не заполнено)";
    } else {
        if (is_numeric($value) && $value > 1000000000) {
            echo "Поле #{$fieldId}: {$value} (" . date('Y-m-d H:i:s', $value) . ")";
        } else {
            echo "Поле #{$fieldId}: {$value}";
        }
    }

    echo PHP_EOL;

} catch (\Throwable $e) {
    echo "Ошибка: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
