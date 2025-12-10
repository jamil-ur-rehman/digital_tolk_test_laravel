<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TranslationController;
use App\Http\Controllers\TranslationExportController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Export route must be before resource routes to avoid route conflict
    Route::get('/translations/export', [TranslationExportController::class, 'export']);
    Route::apiResource('translations', TranslationController::class);
});

