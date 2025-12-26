<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmoCRMClient;
use App\Services\LeadService;
use Illuminate\Support\Facades\Storage;

class CalculateSumCommand extends Command
{
    protected $signature = 'amocrm:calculate:sum
                            {fieldA : ID первого поля}
                            {fieldB : ID второго поля}
                            {sumField : ID поля для суммы}
                            {--lead-id= : ID сделки}';

    protected $description = 'Вычисление суммы двух полей';

    public function handle(): int
    {
        $leadId = $this->resolveLeadId();

        if ($leadId === null) {
            return 1;
        }

        $fieldAId = (int) $this->argument('fieldA');
        $fieldBId = (int) $this->argument('fieldB');
        $sumFieldId = (int) $this->argument('sumField');

        try {
            $config = config('amocrm');

            $client = new AmoCRMClient();
            $client->initializeWithLongLivedToken(
                $config['amoCRM']['access_token'],
                $config['amoCRM']['account_domain']
            );

            $this->validateConnection($client);

            $leadService = new LeadService($client->getApiClient(), $config);
            $leadService->calculateSum($leadId, $fieldAId, $fieldBId, $sumFieldId);

            $this->info("Сумма вычислена");

            return 0;

        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    private function resolveLeadId(): ?int
    {
        if ($this->option('lead-id')) {
            return (int) $this->option('lead-id');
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
