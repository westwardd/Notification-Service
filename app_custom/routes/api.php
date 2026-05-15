<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\SubscriberNotificationsController;

Route::prefix('v1')->group(function () {
    Route::post('/broadcasts', [BroadcastController::class, 'store']);
    Route::get('/subscribers/{subscriberId}/notifications', [SubscriberNotificationsController::class, 'index']);
});
