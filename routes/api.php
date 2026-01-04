<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BulkWalletCreditController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/wallet/bulk', [BulkWalletCreditController::class, 'store'])->middleware('auth:sanctum');
