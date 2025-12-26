<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmoCRMClient;
use App\Services\LeadService;
use Illuminate\Support\Facades\Storage;

class UpdateLeadCommand extends Command
{
    protected $signature = 'amocrm:lead:update {leadId?}';
    protected $description = 'Обновление кастомных полей сделки';

    public function handle(): int
    {
        $leadId = $this->resolveLeadId();

        if ($leadId === null) {
            return 1;
        }

        try {
            $config = config('amocrm');

            $client = new AmoCRMClient();
            $client->initializeWithLongLivedToken(
                $config['amoCRM']['access_token'],
                $config['amoCRM']['account_domain']
            );

            $this->validateConnection($client);

            $leadService = new LeadService($client->getApiClient(), $config);
            $leadService->updateLeadWithCurrentDate($leadId);

            $this->info("Сделка #{$leadId} обновлена");

            return 0;

        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    private function resolveLeadId(): ?int
    {
        if ($this->argument('leadId')) {
            return (int) $this->argument('leadId');
        }

        if (!Storage::exists('amocrm/last_lead_id.txt')) {
            $this->error('ID сделки не указан');
            return null;
        }

        $leadId = (int) trim(Storage::get('amocrm/last_lead_id.txt'));

        if ($leadId <= 0) {
            $this->error('Некорректный ID сделки');
            return null;
        }

        return $leadId;
    }

    private function validateConnection(AmoCRMClient $client): void
    {
        $connection = $client->testConnection();

        if (!$connection['success']) {
            throw new \RuntimeException($connection['error']);
        }
    }
}
