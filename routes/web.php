<?php

use App\Http\Controllers\OrderBrokerController;
use Illuminate\Support\Facades\Route;

// راوت لعرض الصفحة
Route::get('/', [OrderBrokerController::class, 'index']);

// راوت استقبال ضغطات الأزرار من الواجهة
Route::post('/broker/publish', [OrderBrokerController::class, 'dispatchOrder'])->name('broker.publish');