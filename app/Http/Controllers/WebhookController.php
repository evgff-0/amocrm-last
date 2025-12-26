<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Jobs\ProcessAmoWebhookJob;

class WebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        Log::info('AmoCRM webhook received', [
            'url' => $request->fullUrl(),
            'query' => $request->query()
        ]);

        try {
            $webhookData = $request->all();

            if (empty($webhookData)) {
                $webhookData = json_decode($request->getContent(), true) ?? [];
            }

            $fieldToUpdate = (int) $request->query('field_to_update', 1174059);

            Log::info('Webhook data processed', [
                'field' => $fieldToUpdate,
                'data_keys' => array_keys($webhookData)
            ]);

            ProcessAmoWebhookJob::dispatch($webhookData, $fieldToUpdate)
                ->onQueue('webhooks');

            return response()->json([
                'status' => 'accepted',
                'message' => 'Webhook queued for processing',
                'timestamp' => now()->toIso8601String()
            ], 202);

        } catch (\Throwable $e) {
            Log::error('Webhook processing failed', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid request format: ' . $e->getMessage()
            ], 400);
        }
    }

    public function test(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'operational',
            'service' => 'AmoCRM Webhook Processor',
            'endpoint' => route('webhook.amo'),
            'instructions' => [
                'webhook_url' => route('webhook.amo') . '?field_to_update=1174059',
                'test_command' => sprintf(
                    'curl -X POST "%s?field_to_update=1174059" -H "Content-Type: application/json" -d \'{"leads":{"add":[{"id":"37000031","name":"Test"}]}}\'',
                    route('webhook.amo')
                )
            ]
        ]);
    }

    public function simulate(Request $request): JsonResponse
    {
        $testData = [
            'leads' => [
                'add' => [[
                    'id' => $request->query('lead_id', '37000031'),
                    'name' => 'Тестовая сделка',
                    'status_id' => 142,
                    'price' => 10000
                ]]
            ]
        ];

        $fieldToUpdate = $request->query('field_to_update', '1174059');

        return response()->json([
            'status' => 'simulated',
            'message' => 'Test data for Postman',
            'postman_request' => [
                'method' => 'POST',
                'url' => route('webhook.amo') . '?field_to_update=' . $fieldToUpdate,
                'headers' => ['Content-Type: application/json'],
                'body' => $testData
            ],
            'copy_paste_body' => $testData
        ]);
    }
}
