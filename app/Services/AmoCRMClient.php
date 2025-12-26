<?php

namespace App\Services;

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Client\LongLivedAccessToken;
use Illuminate\Support\Facades\Log;

class AmoCRMClient
{
    private AmoCRMApiClient $client;

    public function __construct()
    {
        $this->client = new AmoCRMApiClient();
    }

    public function initializeWithLongLivedToken(string $accessToken, string $accountDomain): void
    {
        try {
            if (!str_contains($accountDomain, '.amocrm.ru')) {
                $accountDomain = $accountDomain . '.amocrm.ru';
                Log::debug('Domain normalized', ['original' => $accountDomain]);
            }

            $longLivedToken = new LongLivedAccessToken($accessToken);

            $this->client
                ->setAccessToken($longLivedToken)
                ->setAccountBaseDomain($accountDomain);

        } catch (\Throwable $e) {
            Log::error('AmoCRM client initialization failed', ['error' => $e->getMessage()]);
            throw new \RuntimeException('Failed to initialize AmoCRM client: ' . $e->getMessage());
        }
    }

    public function getApiClient(): AmoCRMApiClient
    {
        return $this->client;
    }

    public function testConnection(): array
    {
        try {
            $account = $this->client->account()->getCurrent(['with' => 'version']);

            return [
                'success' => true,
                'data' => $account->toArray()
            ];

        } catch (\Throwable $e) {
            Log::error('AmoCRM connection test failed', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ];
        }
    }

    public function getAccountInfo(): array
    {
        $connection = $this->testConnection();

        if (!$connection['success']) {
            throw new \RuntimeException('Cannot get account info: ' . ($connection['error'] ?? 'Unknown error'));
        }

        return [
            'id' => $connection['data']['id'] ?? 0,
            'name' => $connection['data']['name'] ?? 'Unknown',
            'subdomain' => $connection['data']['subdomain'] ?? 'Unknown'
        ];
    }
}
