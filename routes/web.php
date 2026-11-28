<?php

use App\Http\Controllers\BossController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\CheckPermissions;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Dashboard/Dashboard');
})->name('home');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard/Dashboard');
})->name('dashboard');

Route::get('/403', function () {
    return Inertia::render('403')->toResponse(request())->setStatusCode(403);
})->name('403');

Route::middleware('auth')->group(function () {
    // Профиль
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware(CheckPermissions::class.':medium')->group(function () {
        Route::get('/timer', [BossController::class, 'index'])->name('timer');

        require __DIR__.'/api.php';
    });

});

// Гайды
Route::get('guides', fn () => Inertia::render('Guides/Guides'))->name('guides');

Route::name('guides.')->prefix('/guides')->group(function () {
    Route::get('/for-developers', fn () => Inertia::render('Guides/ForDevelopers'))->name('for-developers');

    // buffs
    Route::get('/buffs', fn () => Inertia::render('Guides/bosses/Buffs'))->name('buffs');

    // bosses
    Route::get('/bosses', fn () => Inertia::render('Guides/bosses/bosses'))->name('bosses');
    Route::get('/bosses-spawn', fn () => Inertia::render('Guides/bosses/bosses-spawn'))->name('bosses-spawn');

    // классы
    Route::get('/best-class', fn () => Inertia::render('Guides/newbies/BestClass'))->name('best-class');
    Route::get('/crusader', fn () => Inertia::render('Guides/classes/Crusader'))->name('crusader');
    Route::get('/hunter', fn () => Inertia::render('Guides/classes/Hunter'))->name('hunter');
    Route::get('/dark-knight', fn () => Inertia::render('Guides/classes/DarkKnight'))->name('dark-knight');
    Route::get('/wizard', fn () => Inertia::render('Guides/classes/Wizard'))->name('wizard');

    // новички
    Route::get('/leveling', fn () => Inertia::render('Guides/newbies/Leveling'))->name('leveling');
    Route::get('/words', fn () => Inertia::render('Guides/newbies/Words'))->name('words');
    Route::get('/65-lvl', fn () => Inertia::render('Guides/newbies/Endgame'))->name('endgame');
    Route::get('/farming', fn () => Inertia::render('Guides/newbies/Farming'))->name('farming');
    Route::get('/enchanting', fn () => Inertia::render('Guides/newbies/Enchanting'))->name('enchanting');

    // гайды по игре
    Route::get('/quests', fn () => Inertia::render('Guides/game/quests'))->name('quests');

});

require __DIR__.'/auth.php';
