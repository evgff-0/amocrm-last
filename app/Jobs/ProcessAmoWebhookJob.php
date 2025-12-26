<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\AmoCRMService;

class ProcessAmoWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private readonly array $webhookData,
        private readonly int $fieldToUpdate
    ) {}

    public function handle(AmoCRMService $amoService): void
    {
        try {
            \Log::info('Webhook job started', [
                'field_to_update' => $this->fieldToUpdate
            ]);

            $leadId = $this->extractLeadId();

            if (!$leadId) {
                \Log::warning('Lead ID not found in webhook data', $this->webhookData);
                return;
            }

            $success = $amoService->updateLeadField(
                $leadId,
                $this->fieldToUpdate,
                time()
            );

            if ($success) {
                \Log::info('Webhook processed successfully', [
                    'lead_id' => $leadId,
                    'field_updated' => $this->fieldToUpdate
                ]);
            } else {
                \Log::error('Failed to update lead in amoCRM');
            }

        } catch (\Throwable $e) {
            \Log::error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'data' => $this->webhookData
            ]);
        }
    }

    private function extractLeadId(): ?int
    {
        // Проверяем оба формата
        if (isset($this->webhookData['leads']['add'][0]['id'])) {
            return (int) $this->webhookData['leads']['add'][0]['id'];
        }

        if (isset($this->webhookData['leads']['update'][0]['id'])) {
            return (int) $this->webhookData['leads']['update'][0]['id'];
        }

        if (isset($this->webhookData['add'][0]['id'])) {
            return (int) $this->webhookData['add'][0]['id'];
        }

        return null;
    }
}
