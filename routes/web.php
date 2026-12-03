<?php

use App\Http\Controllers\Space\SpaceController;
use App\Http\Controllers\Space\SpaceCreateController;
use App\Http\Controllers\Space\SpaceEditController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [SpaceController::class, 'landing'])->name('dashboard');

    Route::get('spaces', [SpaceController::class, 'index'])->name('spaces.index');
    Route::get('spaces/create', [SpaceCreateController::class, 'create'])->name('spaces.create');
    Route::post('spaces', [SpaceCreateController::class, 'store'])->name('spaces.store');
    Route::get('spaces/{space}/dashboard', [SpaceController::class, 'dashboard'])->name('spaces.dashboard');
    Route::get('spaces/{space}/inbox', [SpaceController::class, 'inbox'])->name('spaces.inbox');
    Route::get('spaces/{space}/embed', [SpaceController::class, 'embed'])->name('spaces.embed');
    Route::get('spaces/{space}/edit', [SpaceEditController::class, 'edit'])->name('spaces.edit');
    Route::patch('spaces/{space}', [SpaceEditController::class, 'update'])->name('spaces.update');
});

require __DIR__.'/settings.php';
