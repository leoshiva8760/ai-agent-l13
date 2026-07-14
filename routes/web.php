<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\ProductController;
use App\Jobs\TestJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('chat-bot', [AgentController::class, 'show'])->name('agent.chat');
Route::post('chat-bot', [AgentController::class, 'invoke'])->name('agent.chat.invoke');

Route::post('products/lookup', [ProductController::class, 'lookup'])->name('products.lookup');

Route::post('jobs/test', function (Request $request): JsonResponse {
    $validated = $request->validate([
        'message' => ['nullable', 'string', 'max:500'],
    ]);

    $message = $validated['message'] ?? 'HTTP test job @ '.now()->toDateTimeString();

    TestJob::dispatch($message, 'http');

    return response()->json([
        'queued' => true,
        'message' => $message,
        'hint' => 'Watch Horizon at /horizon and logs/laravel.log for "TestJob processed".',
    ]);
})->name('jobs.test');
