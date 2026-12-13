<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/products/{product}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('cache.headers:private;no_store;max_age=0;must_revalidate')
        ->name('dashboard');
    Route::get('/licenses', [DashboardController::class, 'showLicenseApplication'])
        ->middleware('cache.headers:private;no_store;max_age=0;must_revalidate')
        ->name('licenses.index');
    Route::post('/license-applications', [DashboardController::class, 'submitLicense'])->name('licenses.store');
    Route::post('/products', [CatalogController::class, 'storeProduct'])->name('products.store');
    Route::get('/products/{product}/edit', [CatalogController::class, 'editProduct'])
        ->middleware('cache.headers:private;no_store;max_age=0;must_revalidate')
        ->name('products.edit');
    Route::put('/products/{product}', [CatalogController::class, 'updateProduct'])->name('products.update');
    Route::post('/products/{product}/restoration-requests', [CatalogController::class, 'storeRestorationRequest'])->name('products.restoration-requests.store');
    Route::post('/products/{product}/reports', [CatalogController::class, 'report'])->name('products.report');

    Route::prefix('admin')->name('admin.')->middleware(EnsureAdmin::class)->group(function (): void {
        Route::post('/licenses/{licenseApplication}/approve', [DashboardController::class, 'approveLicense'])->name('licenses.approve');
        Route::post('/licenses/{licenseApplication}/reject', [DashboardController::class, 'rejectLicense'])->name('licenses.reject');
        Route::post('/licenses/{licenseApplication}/revoke', [DashboardController::class, 'revokeLicense'])->name('licenses.revoke');
        Route::post('/reports/{userReport}/review', [DashboardController::class, 'reviewReport'])->name('reports.review');
        Route::post('/reports/{userReport}/dismiss', [DashboardController::class, 'dismissReport'])->name('reports.dismiss');
        Route::post('/reports/{userReport}/remove-product', [DashboardController::class, 'removeReportedProduct'])->name('reports.remove-product');
        Route::post('/products/{product}/remove', [DashboardController::class, 'removeProduct'])->name('products.remove');
        Route::post('/products/{product}/restoration-terms', [DashboardController::class, 'setProductRestorationTerms'])->name('products.restoration-terms');
        Route::post('/restoration-requests/{productRestorationRequest}/approve', [DashboardController::class, 'approveRestorationRequest'])->name('restoration-requests.approve');
        Route::post('/restoration-requests/{productRestorationRequest}/reject', [DashboardController::class, 'rejectRestorationRequest'])->name('restoration-requests.reject');
    });
});
