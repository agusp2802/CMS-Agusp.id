<?php

use App\Http\Controllers\AutomationController;
use App\Http\Middleware\AutomationToken;
use Illuminate\Support\Facades\Route;

// API otomatisasi konten (dipakai n8n). Semua alamat berawalan /api/otomasi.
Route::prefix('otomasi')->middleware(['throttle:60,1', AutomationToken::class])->group(function () {
    Route::get('konteks', [AutomationController::class, 'context']);
    Route::get('draf', [AutomationController::class, 'index']);
    Route::post('draf', [AutomationController::class, 'store']);
    Route::post('draf/{id}/terbit', [AutomationController::class, 'publish'])->whereNumber('id');
    Route::post('draf/{id}/tolak', [AutomationController::class, 'reject'])->whereNumber('id');
});
