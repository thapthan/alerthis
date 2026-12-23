<?php

use App\Http\Controllers\AlertThis\AlertThisApiProxyController;
use Illuminate\Support\Facades\Route;

Route::prefix('alertthis')
    ->middleware(['external-system', 'throttle:30,1'])
    ->controller(AlertThisApiProxyController::class)
    ->group(function (): void {
        Route::post('/visits', 'visits')->name('api.alertthis.visits');
        Route::post('/status', 'status')->name('api.alertthis.status');
        Route::post('/timeline', 'timeline')->name('api.alertthis.timeline');
        Route::post('/service-status', 'serviceStatus')->name('api.alertthis.service-status');
    });
