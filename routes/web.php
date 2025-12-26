<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;

// Вебхуки для amoCRM
Route::prefix('webhook')->name('webhook.')->group(function () {
    Route::get('/test', [WebhookController::class, 'test'])->name('test');
    Route::post('/amo', [WebhookController::class, 'handle'])->name('amo');
    Route::get('/simulate', [WebhookController::class, 'simulate'])->name('simulate');
});

// Health check
Route::get('/health', fn() => response()->json(['status' => 'ok', 'service' => 'AmoCRM Integration']));
