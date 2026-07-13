<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('chat-bot', [AgentController::class, 'show'])->name('agent.chat');
Route::post('chat-bot', [AgentController::class, 'invoke'])->name('agent.chat.invoke');

Route::post('products/lookup', [ProductController::class, 'lookup'])->name('products.lookup');
