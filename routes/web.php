<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\VerifyShopifyWebhook;
use App\Livewire\Admin\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/collections/{handle}', [StorefrontController::class, 'collection'])->name('collections.show');
Route::get('/products/{handle}', [StorefrontController::class, 'product'])->name('products.show');
Route::get('/search', [StorefrontController::class, 'search'])->name('search');
Route::get('/cart', [StorefrontController::class, 'cart'])->name('cart');

Route::middleware('throttle:60,1')->prefix('api/cart')->group(function () {
    Route::get('/', [CartController::class, 'show'])->name('cart.show');
    Route::post('/add', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/update', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/remove', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
});

Route::post('/webhooks/shopify', WebhookController::class)
    ->middleware(VerifyShopifyWebhook::class)
    ->name('webhooks.shopify');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', Dashboard::class)->name('dashboard');
    });
});
