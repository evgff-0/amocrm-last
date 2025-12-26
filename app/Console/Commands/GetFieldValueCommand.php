<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmoCRMClient;
use App\Services\LeadService;
use Illuminate\Support\Facades\Storage;

class GetFieldValueCommand extends Command
{
    protected $signature = 'amocrm:field:get {fieldId} {--lead-id=}';
    protected $description = 'Получение значения кастомного поля';

    public function handle(): int
    {
        $leadId = $this->resolveLeadId();

        if ($leadId === null) {
            return 1;
        }

        $fieldId = (int) $this->argument('fieldId');

        try {
            $config = config('amocrm');

            $client = new AmoCRMClient();
            $client->initializeWithLongLivedToken(
                $config['amoCRM']['access_token'],
                $config['amoCRM']['account_domain']
            );

            $this->validateConnection($client);

            $leadService = new LeadService($client->getApiClient(), $config);
            $value = $leadService->getCustomFieldValue($leadId, $fieldId);

            $this->info($this->formatOutput($fieldId, $value));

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

    private function formatOutput(int $fieldId, $value): string
    {
        if ($value === null) {
            return "Поле #{$fieldId}: null";
        }

        $formatted = $this->formatValue($value);
        return "Поле #{$fieldId}: {$formatted}";
    }

    private function formatValue($value): string
    {
        if (is_numeric($value) && $value > 1000000000) {
            return $value . ' (' . date('Y-m-d H:i:s', $value) . ')';
        }

        return (string) $value;
    }
}
