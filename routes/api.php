<?php

use App\Http\Controllers\Api\PublicCatalogApiController;
use App\Http\Controllers\Api\PublicMcpController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Read-Only MCP Streamable HTTP Endpoint (JSON-RPC 2.0 — Zero PHI)
|--------------------------------------------------------------------------
*/
Route::post('/mcp', [PublicMcpController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('api.mcp');

/*
|--------------------------------------------------------------------------
| Versioned REST API v1 (AI-Agent & Public Discovery Endpoints — Zero PHI)
|--------------------------------------------------------------------------
*/
Route::prefix('v1/public')->name('api.v1.public.')->middleware('throttle:120,1')->group(function () {
    Route::get('/clinic-profile', [PublicCatalogApiController::class, 'clinicProfile'])->name('clinic-profile');
    Route::get('/services', [PublicCatalogApiController::class, 'services'])->name('services');
    Route::get('/doctors', [PublicCatalogApiController::class, 'doctors'])->name('doctors');
    Route::get('/camps', [PublicCatalogApiController::class, 'camps'])->name('camps');
    Route::get('/slots', [PublicCatalogApiController::class, 'slots'])->middleware('throttle:60,1')->name('slots');
});
