<?php

use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Space\CollectionSettingsController;
use App\Http\Controllers\Space\DashboardController;
use App\Http\Controllers\Space\EmbedController;
use App\Http\Controllers\Space\InboxController;
use App\Http\Controllers\Space\PublicCollectionController;
use App\Http\Controllers\Space\SpaceController;
use App\Http\Controllers\Space\SpaceCreateController;
use App\Http\Controllers\Space\SpaceEditController;
use App\Http\Controllers\Space\SpaceLifecycleController;
use App\Http\Controllers\Space\WallOfLoveController;
use App\Http\Middleware\HandlePublicCollection;
use Illuminate\Support\Facades\Route;
use Inertia\EncryptHistoryMiddleware;

Route::inertia('/', 'welcome')->name('home');

Route::post('stripe/webhook', StripeWebhookController::class)->name('cashier.webhook');

Route::middleware(HandlePublicCollection::class)->group(function () {
    Route::get('s/{slug}', [PublicCollectionController::class, 'show'])->name('collection.show');
    Route::post('s/{slug}', [PublicCollectionController::class, 'store'])->name('collection.store');
});

Route::get('w/{publicId}', [WallOfLoveController::class, 'show'])
    ->middleware('cache.headers:private;no_store')->name('wall.show');
Route::get('w/{publicId}/image/{value}', [WallOfLoveController::class, 'photo'])
    ->whereNumber('value')->name('wall.photo');

Route::get('widget/{publicId}', [EmbedController::class, 'show'])
    ->middleware('cache.headers:private;no_store')->name('widget.show');
Route::get('widget/{publicId}/image/{value}', [EmbedController::class, 'photo'])
    ->whereNumber('value')->name('widget.photo');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('billing', [BillingController::class, 'index'])->middleware([EncryptHistoryMiddleware::class, 'cache.headers:private;no_store'])->name('billing.index');
    Route::post('billing/checkout', [BillingController::class, 'checkout'])->middleware('throttle:6,1')->name('billing.checkout');
    Route::post('billing/portal', [BillingController::class, 'portal'])->middleware('throttle:6,1')->name('billing.portal');
    Route::get('dashboard', [SpaceController::class, 'landing'])->name('dashboard');
    Route::get('overview', [DashboardController::class, 'overview'])->name('analytics.overview');

    Route::get('spaces', [SpaceController::class, 'index'])->name('spaces.index');
    Route::patch('spaces/{space}/lifecycle', [SpaceLifecycleController::class, 'update'])->whereNumber('space')->name('spaces.lifecycle');
    Route::get('spaces/create', [SpaceCreateController::class, 'create'])->name('spaces.create');
    Route::post('spaces', [SpaceCreateController::class, 'store'])->name('spaces.store');
    Route::get('spaces/{space}/dashboard', [DashboardController::class, 'show'])->name('spaces.dashboard');
    Route::get('spaces/{space}/inbox', [InboxController::class, 'index'])
        ->can('view', 'space')
        ->middleware([EncryptHistoryMiddleware::class, 'cache.headers:private;no_store'])
        ->name('spaces.inbox');
    Route::patch('spaces/{space}/inbox/{testimonial}', [InboxController::class, 'update'])->whereNumber('testimonial')->can('update', 'space')->name('spaces.inbox.update');
    Route::get('spaces/{space}/inbox/{testimonial}/photo/{value}', [InboxController::class, 'photo'])->whereNumber(['testimonial', 'value'])->can('view', 'space')->name('spaces.inbox.photo');
    Route::get('spaces/{space}/wall-of-love', [WallOfLoveController::class, 'index'])
        ->middleware([EncryptHistoryMiddleware::class, 'cache.headers:private;no_store'])->name('spaces.wall-of-love.index');
    Route::patch('spaces/{space}/wall-of-love', [WallOfLoveController::class, 'update'])->name('spaces.wall-of-love.update');
    Route::get('spaces/{space}/embed', [EmbedController::class, 'index'])->name('spaces.embed');
    Route::post('spaces/{space}/embeds', [EmbedController::class, 'store'])->name('spaces.embeds.store');
    Route::patch('spaces/{space}/embeds/{embed}', [EmbedController::class, 'update'])->name('spaces.embeds.update');
    Route::delete('spaces/{space}/embeds/{embed}', [EmbedController::class, 'destroy'])->name('spaces.embeds.destroy');
    Route::get('spaces/{space}/widget-preview', [EmbedController::class, 'preview'])
        ->middleware('cache.headers:private;no_store')->name('spaces.widget-preview');
    Route::get('spaces/{space}/edit', [SpaceEditController::class, 'edit'])->name('spaces.edit');
    Route::get('spaces/{space}/collection-settings', [CollectionSettingsController::class, 'edit'])->name('spaces.collection-settings.edit');
    Route::patch('spaces/{space}/collection-settings', [CollectionSettingsController::class, 'update'])->name('spaces.collection-settings.update');
    Route::patch('spaces/{space}', [SpaceEditController::class, 'update'])->name('spaces.update');
});

require __DIR__.'/settings.php';
