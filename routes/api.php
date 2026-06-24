<?php

use App\Http\Controllers\OrderController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\SoapController;
use Illuminate\Support\Facades\Route;

Route::get('/price', [PriceController::class, 'show']);

Route::get('/orders/stats', [OrderController::class, 'stats']);
Route::get('/orders/search', [OrderController::class, 'search']);
Route::get('/orders/{id}', [OrderController::class, 'show'])->where('id', '[0-9]+');

Route::post('/soap', [SoapController::class, 'handle']);
Route::get('/soap', [SoapController::class, 'wsdl']);
