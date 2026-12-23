<?php 

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\IntegrationController;

Route::post('/user-sync', [ApiController::class, 'syncUser']);
Route::post('/user-desync', [ApiController::class, 'desyncUser']);

Route::post('/plant-sync', [ApiController::class, 'syncPlant']);

Route::prefix('integration')
    ->middleware(['api.key', 'throttle:60,1'])
    ->controller(IntegrationController::class)
    ->group(function () {
        Route::get('/summary', 'summary');
        Route::get('/metal-detector', 'metalDetector');
        Route::get('/metal-detector/statistics', 'statistics');
        Route::get('/core-temp', 'coreTemp');
        Route::get('/core-temp/statistics', 'coreTempStatistics');   // new
    });