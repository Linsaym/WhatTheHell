<?php

use App\Http\Controllers\BossController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->name('api.')->controller(BossController::class)->group(function () {
    Route::get('get-bosses', 'visible')->name('get-bosses');
    Route::get('bossHistory/{id}', 'history')->name('boss-history');
    Route::put('boss-die/{id}', 'markDead')->name('boss-die');
    Route::put('setTimeDeath/{id}', 'setDeathTime')->name('update-time-death');
    Route::put('setCurrentlyTimeOfDeath/{id}', 'setDeathTime')->name('set-currently-time-death');
    Route::post('hideBoss/{id}', 'hide')->name('hide-boss');
    Route::delete('hideBoss/{id}', 'unhide')->name('delete-boss-from-hide-list');
});
