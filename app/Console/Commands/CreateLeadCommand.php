<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmoCRMClient;
use App\Services\LeadService;
use Illuminate\Support\Facades\Storage;

class CreateLeadCommand extends Command
{
    protected $signature = 'amocrm:lead:create';
    protected $description = 'Создание сделки в amoCRM';

    public function handle(): int
    {
        try {
            $config = config('amocrm');

            $client = new AmoCRMClient();
            $client->initializeWithLongLivedToken(
                $config['amoCRM']['access_token'],
                $config['amoCRM']['account_domain']
            );

            $connection = $client->testConnection();

            if (!$connection['success']) {
                throw new \RuntimeException($connection['error']);
            }

            $leadService = new LeadService($client->getApiClient(), $config);

            $leadData = [
                'name' => 'Тестовая сделка ' . now()->format('d.m.Y H:i:s'),
                'price' => 50000,
                'responsible_user_id' => 13344618,
                'text_value' => 'Пример текстового поля',
                'numeric_value' => 100,
                'numeric2_value' => 200,
                'date_value' => strtotime(date('Y-m-d')),
                'select_value' => 'Вариант 1',
            ];

            $leadId = $leadService->createLeadWithRelations($leadData);

            Storage::makeDirectory('amocrm');
            Storage::put('amocrm/last_lead_id.txt', $leadId);

            $this->info("Lead created: {$leadId}");

            return 0;

        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }
}
