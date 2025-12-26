<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AmoCRMService
{
    private array $config;

    public function __construct()
    {
        $this->config = config('amocrm.amoCRM');
        $this->validateConfig();
    }

    public function updateLeadField(int $leadId, int $fieldId, $value): bool
    {
        $url = $this->buildUrl("/api/v4/leads/{$leadId}");

        $response = Http::withHeaders($this->getHeaders())
            ->timeout(10)
            ->patch($url, [
                'custom_fields_values' => [[
                    'field_id' => $fieldId,
                    'values' => [['value' => $value]]
                ]]
            ]);

        if ($response->successful()) {
            Log::info('Lead field updated', compact('leadId', 'fieldId'));
            return true;
        }

        Log::error('Failed to update lead field', [
            'lead_id' => $leadId,
            'status' => $response->status(),
            'error' => $response->body()
        ]);

        return false;
    }

    private function buildUrl(string $path): string
    {
        $domain = $this->normalizeDomain($this->config['account_domain']);
        return "https://{$domain}{$path}";
    }

    private function getHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->config['access_token'],
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ];
    }

    private function normalizeDomain(string $domain): string
    {
        return str_contains($domain, '.amocrm.ru')
            ? $domain
            : $domain . '.amocrm.ru';
    }

    private function validateConfig(): void
    {
        if (empty($this->config['access_token'])) {
            throw new \RuntimeException('AmoCRM access token not configured');
        }

        if (empty($this->config['account_domain'])) {
            throw new \RuntimeException('AmoCRM account domain not configured');
        }
    }
    public function getAccountInfo(): array
    {
        $response = Http::withHeaders($this->getHeaders())
            ->get($this->buildUrl('/api/v4/account'));

        if ($response->successful()) {
            return $response->json();
        }

        throw new \RuntimeException('Failed to get account info: ' . $response->body());
    }
}

