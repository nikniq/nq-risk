<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MultiplayerController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureVerifiedWhenSignedIn;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('game')
        : view('welcome');
})->name('home');

Route::view('/how-to-play', 'how-to-play')->name('how-to-play');
Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard');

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
    Route::post('/daily', [GameController::class, 'daily'])->middleware('throttle:10,1')->name('daily.store');
    Route::post('/games', [GameController::class, 'store'])->middleware('throttle:20,1')->name('games.store');
    Route::get('/games/{game}', [GameController::class, 'show'])->name('games.show');
    Route::post('/games/{game}/act', [GameController::class, 'act'])->middleware('throttle:120,1')->name('games.act');
    Route::delete('/games/{game}', [GameController::class, 'destroy'])->name('games.destroy');
    Route::get('/games/{game}/version', [GameController::class, 'version'])->middleware('throttle:120,1')->name('games.version');

    Route::get('/games/{game}/messages', [ChatController::class, 'index'])->middleware('throttle:60,1')->name('chat.index');
    Route::post('/games/{game}/messages', [ChatController::class, 'store'])->middleware('throttle:20,1')->name('chat.store');

    Route::post('/multiplayer', [MultiplayerController::class, 'store'])->middleware('throttle:20,1')->name('multi.store');
    Route::get('/join/{code}', [MultiplayerController::class, 'showJoin'])->name('multi.join');
    Route::post('/join/{code}', [MultiplayerController::class, 'join'])->middleware('throttle:20,1')->name('multi.join.store');
    Route::post('/games/{game}/start', [MultiplayerController::class, 'start'])->name('multi.start');
    Route::post('/games/{game}/skip', [MultiplayerController::class, 'skip'])->middleware('throttle:20,1')->name('multi.skip');
    Route::post('/games/{game}/leave', [MultiplayerController::class, 'leave'])->name('multi.leave');
    Route::post('/games/{game}/seats/{seat}/ai', [MultiplayerController::class, 'replaceWithAi'])->whereNumber('seat')->name('multi.ai');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    Route::delete('/profile/providers/{provider}', [ProfileController::class, 'disconnect'])
        ->whereIn('provider', ['google', 'nikniq'])
        ->name('profile.disconnect');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:6,1')->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [AdminController::class, 'user'])->name('users.show');
    Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
    Route::get('/games', [AdminController::class, 'games'])->name('games');
    Route::delete('/games/{game}', [AdminController::class, 'destroyGame'])->name('games.destroy');
});
