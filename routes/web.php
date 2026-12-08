<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\MultiplayerController;
use App\Http\Controllers\OAuthController;
use App\Http\Middleware\EnsureVerifiedWhenSignedIn;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('game')
        : view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistration'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
});

Route::get('/auth/{provider}/redirect', [OAuthController::class, 'redirect'])
    ->whereIn('provider', ['google', 'nikniq'])
    ->name('oauth.redirect');
Route::get('/auth/{provider}/callback', [OAuthController::class, 'callback'])
    ->whereIn('provider', ['google', 'nikniq'])
    ->name('oauth.callback');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// Open to guests; signed-in users must be verified.
Route::middleware(EnsureVerifiedWhenSignedIn::class)->group(function () {
    Route::get('/game', [GameController::class, 'index'])->name('game');
    Route::post('/games', [GameController::class, 'store'])->middleware('throttle:20,1')->name('games.store');
    Route::get('/games/{game}', [GameController::class, 'show'])->name('games.show');
    Route::post('/games/{game}/act', [GameController::class, 'act'])->middleware('throttle:120,1')->name('games.act');
    Route::delete('/games/{game}', [GameController::class, 'destroy'])->name('games.destroy');
    Route::get('/games/{game}/version', [GameController::class, 'version'])->middleware('throttle:120,1')->name('games.version');

    Route::post('/multiplayer', [MultiplayerController::class, 'store'])->middleware('throttle:20,1')->name('multi.store');
    Route::get('/join/{code}', [MultiplayerController::class, 'showJoin'])->name('multi.join');
    Route::post('/join/{code}', [MultiplayerController::class, 'join'])->middleware('throttle:20,1')->name('multi.join.store');
    Route::post('/games/{game}/start', [MultiplayerController::class, 'start'])->name('multi.start');
    Route::post('/games/{game}/skip', [MultiplayerController::class, 'skip'])->middleware('throttle:20,1')->name('multi.skip');
    Route::post('/games/{game}/leave', [MultiplayerController::class, 'leave'])->name('multi.leave');
    Route::post('/games/{game}/seats/{seat}/ai', [MultiplayerController::class, 'replaceWithAi'])->whereNumber('seat')->name('multi.ai');
});
