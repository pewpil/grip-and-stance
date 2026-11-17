<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminCustomerController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminOverviewController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ConfirmationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::patch('/cart/{slug}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{slug}', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');

Route::get('/confirmation', [ConfirmationController::class, 'index'])->name('confirmation.index');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [AdminOverviewController::class, 'index'])
        ->middleware('admin.auth')
        ->name('index');
    Route::get('/products', [AdminProductController::class, 'index'])
        ->middleware('admin.auth')
        ->name('products.index');
    Route::get('/products/create', [AdminProductController::class, 'create'])
        ->middleware('admin.auth')
        ->name('products.create');
    Route::get('/categories', [AdminCategoryController::class, 'index'])
        ->middleware('admin.auth')
        ->name('categories.index');
    Route::get('/orders', [AdminOrderController::class, 'index'])
        ->middleware('admin.auth')
        ->name('orders.index');
    Route::get('/customers', [AdminCustomerController::class, 'index'])
        ->middleware('admin.auth')
        ->name('customers.index');
    Route::get('/orders/{number}', [AdminOrderController::class, 'show'])
        ->middleware('admin.auth')
        ->name('orders.show');
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->middleware('admin.auth')
        ->name('logout');
});
