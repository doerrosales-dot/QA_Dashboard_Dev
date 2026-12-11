<?php

use App\Http\Controllers\BoardController;
use App\Http\Controllers\CardCommentController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SyncController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:login')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware(['auth.desk', 'throttle:desk'])
    ->name('logout');

Route::middleware(['throttle:desk', 'auth.desk'])->group(function () {
    Route::get('/', [CardController::class, 'index'])->name('cards.index');
    Route::get('/cards/{card}', [CardController::class, 'show'])
        ->where('card', '[A-Za-z0-9_-]{1,64}')
        ->name('cards.show');
    Route::post('/cards/{card}/comments', [CardCommentController::class, 'store'])
        ->where('card', '[A-Za-z0-9_-]{1,64}')
        ->middleware('throttle:comments')
        ->name('cards.comments.store');
    Route::post('/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::post('/syncs', [SyncController::class, 'store'])
        ->middleware('throttle:sync')
        ->name('syncs.store');
});
