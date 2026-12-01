<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\ChatAiController;
use App\Http\Controllers\Api\ToolController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthTokenController::class, 'store'])->middleware('throttle:api-login');

Route::post('/logout', [AuthTokenController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'throttle:chat-ai'])->group(function () {
    Route::post('/chat-ai', [ChatAiController::class, 'store']);
    Route::post('/chat-ai/stream', [ChatAiController::class, 'stream']);
});

Route::middleware(['auth:sanctum', 'throttle:tools'])->group(function () {
    Route::get('/tools', [ToolController::class, 'index']);
    Route::post('/tools/{tool}', [ToolController::class, 'run'])->where('tool', '[a-z_]+');
});
