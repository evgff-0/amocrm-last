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

try {
    $config = require __DIR__ . '/config/amocrm.php';

    $leadIdFile = __DIR__ . '/storage/app/amocrm/last_lead_id.txt';

    if (!file_exists($leadIdFile)) {
        echo 'Файл с ID сделки не найден' . PHP_EOL;
        echo 'Укажите ID сделки: php update_lead.php <lead_id>' . PHP_EOL;
        echo 'Или сначала создайте сделку: php create_lead.php' . PHP_EOL;
        exit(1);
    }

    $leadId = (int) trim(file_get_contents($leadIdFile));

    if ($leadId <= 0) {
        echo "Некорректный ID сделки" . PHP_EOL;
        exit(1);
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
    $leadService->updateLeadWithCurrentDate($leadId);

} catch (\Throwable $e) {
    echo "Ошибка: " . $e->getMessage() . PHP_EOL;
    echo "Файл: " . $e->getFile() . ":" . $e->getLine() . PHP_EOL;

    if ($e->getPrevious()) {
        echo "Предыдущая ошибка: " . $e->getPrevious()->getMessage() . PHP_EOL;
    }

    exit(1);
}
