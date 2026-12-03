<?php

use App\Http\Controllers\Space\CollectionSettingsController;
use App\Http\Controllers\Space\PublicCollectionController;
use App\Http\Controllers\Space\SpaceController;
use App\Http\Controllers\Space\SpaceCreateController;
use App\Http\Controllers\Space\SpaceEditController;
use App\Http\Middleware\HandlePublicCollection;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(HandlePublicCollection::class)->group(function () {
    Route::get('s/{slug}', [PublicCollectionController::class, 'show'])->name('collection.show');
    Route::post('s/{slug}', [PublicCollectionController::class, 'store'])->name('collection.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [SpaceController::class, 'landing'])->name('dashboard');

    Route::get('spaces', [SpaceController::class, 'index'])->name('spaces.index');
    Route::get('spaces/create', [SpaceCreateController::class, 'create'])->name('spaces.create');
    Route::post('spaces', [SpaceCreateController::class, 'store'])->name('spaces.store');
    Route::get('spaces/{space}/dashboard', [SpaceController::class, 'dashboard'])->name('spaces.dashboard');
    Route::get('spaces/{space}/inbox', [SpaceController::class, 'inbox'])->name('spaces.inbox');
    Route::get('spaces/{space}/embed', [SpaceController::class, 'embed'])->name('spaces.embed');
    Route::get('spaces/{space}/edit', [SpaceEditController::class, 'edit'])->name('spaces.edit');
    Route::get('spaces/{space}/collection-settings', [CollectionSettingsController::class, 'edit'])->name('spaces.collection-settings.edit');
    Route::patch('spaces/{space}/collection-settings', [CollectionSettingsController::class, 'update'])->name('spaces.collection-settings.update');
    Route::patch('spaces/{space}', [SpaceEditController::class, 'update'])->name('spaces.update');
});

require __DIR__.'/settings.php';
