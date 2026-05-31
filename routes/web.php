<?php

use App\Http\Controllers\DirectMessageController;
use App\Http\Controllers\MemoryController;
use App\Http\Controllers\OrbitController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────
Route::get('/', function () {
    return inertia('Welcome');
})->name('home');

// ── Authenticated ─────────────────────────────────────────────
Route::middleware(['auth', 'verified'])->group(function () {

    // Orbit canvas — main page
    Route::get('/orbit', [OrbitController::class, 'index'])->name('orbit.index');

    // Expand a friend node
    Route::get('/orbit/node/{friend}', [OrbitController::class, 'expandNode'])->name('orbit.node');

    // Record an interaction
    Route::post('/orbit/interaction', [OrbitController::class, 'recordInteraction'])->name('orbit.interaction');

    // Memories
    Route::post('/memories', [MemoryController::class, 'store'])->name('memories.store');
    Route::get('/memories/{memory}', [MemoryController::class, 'show'])->name('memories.show');
    Route::delete('/memories/{memory}', [MemoryController::class, 'destroy'])->name('memories.destroy');

    // Direct messages
    Route::get('/messages/{friend}', [DirectMessageController::class, 'conversation'])->name('messages.show');
    Route::get('/messages/{friend}/thread', [DirectMessageController::class, 'thread'])->name('messages.thread');
    Route::post('/messages/{friend}', [DirectMessageController::class, 'send'])->name('messages.send');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
