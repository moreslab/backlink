<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PingController;
use App\Http\Controllers\Api\BacklinkController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\TransactionController;

Route::get('/ping/{domain}', [PingController::class, 'ping']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/backlinks', [BacklinkController::class, 'index']);
    Route::post('/backlinks', [BacklinkController::class, 'store']);
    Route::delete('/backlinks/{id}', [BacklinkController::class, 'destroy']);
    Route::get('/sites', [BacklinkController::class, 'sites']);

    Route::get('/transactions', [TransactionController::class, 'index']);
});
