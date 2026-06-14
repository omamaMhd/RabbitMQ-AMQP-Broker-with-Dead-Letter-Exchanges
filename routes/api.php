<?php

use App\Http\Controllers\OrderBrokerController;
use Illuminate\Support\Facades\Route;

Route::post('/broker/publish', [OrderBrokerController::class, 'dispatchOrder']);