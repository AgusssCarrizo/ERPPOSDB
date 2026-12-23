<?php

use App\Http\Controllers\Api\CashController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Middleware\CheckApiToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API para sistemas propios (prefijo /api, sin sesión ni CSRF).
| Se entra con "Authorization: Bearer <API_TOKEN>". Versión en la URL para poder cambiarla sin romper.
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->name('api.')->middleware([CheckApiToken::class, 'throttle:60,1'])->group(function () {
    Route::get('caja', CashController::class)->name('cash');
    Route::get('visitas', VisitController::class)->name('visits');
});
