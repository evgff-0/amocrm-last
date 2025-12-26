<?php

require __DIR__ . '/vendor/autoload.php';

use App\Services\AmoCRMClient;
use App\Services\LeadService;

$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
            putenv("$name=$value");
        }
    }
}

try {
    $config = require __DIR__ . '/config/amocrm.php';

    if (empty($config['amoCRM']['access_token'])) {
        throw new RuntimeException('Access token не загружен');
    }

    if (empty($config['amoCRM']['account_domain'])) {
        throw new RuntimeException('Account domain не загружен');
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

    $leadData = [
        'name' => sprintf('Тестовая сделка %s', date('d.m.Y H:i:s')),
        'price' => 50000,
        'responsible_user_id' => 13344618,
        'text_value' => 'Пример текстового поля',
        'numeric_value' => 100,
        'date_value' => time(),
        'select_value' => 'Вариант 1',
    ];

    $leadId = $leadService->createLeadWithRelations($leadData);

    $storageDir = __DIR__ . '/storage/app/amocrm';
    if (!is_dir($storageDir)) {
        mkdir($storageDir, 0777, true);
    }

    file_put_contents($storageDir . '/last_lead_id.txt', $leadId);

} catch (\Throwable $e) {
    echo "Ошибка: " . $e->getMessage() . PHP_EOL;
    echo "Файл: " . $e->getFile() . ':' . $e->getLine() . PHP_EOL;

    if ($e->getPrevious()) {
        echo "Предыдущая ошибка: " . $e->getPrevious()->getMessage() . PHP_EOL;
    }

    exit(1);
}
