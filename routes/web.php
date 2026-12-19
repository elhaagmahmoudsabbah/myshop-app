<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CafeController;
use App\Http\Controllers\CafeWorkspaceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/manifest.webmanifest', fn () => response()->file(public_path('manifest.webmanifest'), [
    'Content-Type' => 'application/manifest+json',
]));
Route::get('/sw.js', fn () => response()->file(public_path('sw.js'), [
    'Content-Type' => 'application/javascript',
    'Cache-Control' => 'no-cache',
]));
Route::get('/icon.svg', fn () => response()->file(public_path('icon.svg'), [
    'Content-Type' => 'image/svg+xml',
]));

Route::get('/setup', [AuthController::class, 'setup'])->name('setup');
Route::post('/setup', [AuthController::class, 'storeOwner'])->middleware('throttle:5,1')->name('setup.store');
Route::get('/register', [AuthController::class, 'setup'])->name('register');
Route::post('/register', [AuthController::class, 'storeOwner'])->middleware('throttle:5,1')->name('register.store');
Route::get('/login', [AuthController::class, 'login'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware(['guest', 'throttle:login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/workspace/data', [CafeWorkspaceController::class, 'data'])->name('workspace.data');
    Route::get('/', [CafeController::class, 'dashboard'])->name('dashboard');
    Route::get('/sales', [CafeController::class, 'sales'])->name('sales');
    Route::post('/sales', [CafeController::class, 'storeSale'])->middleware('throttle:30,1')->name('sales.store');
    Route::post('/sales/services', [CafeController::class, 'storeProduct'])->name('sales.service.store');
    Route::get('/customers', [CafeController::class, 'customers'])->name('customers');
    Route::post('/customers', [CafeController::class, 'storeCustomer'])->name('customers.store');
    Route::get('/products', [CafeController::class, 'products'])->name('products');
    Route::get('/products/{product}/image', [CafeController::class, 'productImage'])->name('products.image');
    Route::post('/products', [CafeController::class, 'storeProduct'])->name('products.store');
    Route::patch('/products/{product}/toggle', [CafeController::class, 'toggleProduct'])->name('products.toggle');
    Route::get('/debts', [CafeController::class, 'debts'])->name('debts');
    Route::post('/customers/{customer}/debt-payments', [CafeController::class, 'storeDebtPayment'])->middleware('throttle:30,1')->name('debt-payments.store');
    Route::get('/expenses', [CafeController::class, 'expenses'])->name('expenses');
    Route::post('/expenses', [CafeController::class, 'storeExpense'])->name('expenses.store');
    Route::get('/reports', [CafeController::class, 'reports'])->name('reports');
    Route::get('/settings', [CafeController::class, 'settings'])->name('settings');
    Route::put('/settings', [CafeController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/users', [UserController::class, 'store'])->name('settings.users.store');
    Route::patch('/settings/users/{user}', [UserController::class, 'update'])->name('settings.users.update');
    Route::delete('/settings/users/{user}', [UserController::class, 'destroy'])->name('settings.users.destroy');
});
