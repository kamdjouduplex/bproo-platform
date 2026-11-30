<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/guide', [GuideController::class, 'show'])->name('guide');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'show'])->name('login');
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin,sales,production')->group(function () {
        Route::get('/produits', [ProductController::class, 'index'])->name('products.index');
        Route::get('/produits/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/produits/nouveau', [ProductController::class, 'create'])->name('products.create');
        Route::post('/produits', [ProductController::class, 'store'])->name('products.store');
        Route::get('/produits/{product}/modifier', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produits/{product}', [ProductController::class, 'update'])->name('products.update');

        Route::get('/stock/initial', [StockController::class, 'openingForm'])->name('stock.opening');
        Route::post('/stock/initial', [StockController::class, 'opening'])->name('stock.opening.store');
        Route::get('/stock/ajustement', [StockController::class, 'adjustForm'])->name('stock.adjust');
        Route::post('/stock/ajustement', [StockController::class, 'adjust'])->name('stock.adjust.store');

        Route::get('/depenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/depenses/nouvelle', [ExpenseController::class, 'create'])->name('expenses.create');
        Route::post('/depenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/depenses/{expense}/annuler', [ExpenseController::class, 'reverse'])->name('expenses.reverse');

        Route::get('/referentiels', [ReferenceController::class, 'index'])->name('references.index');
        Route::post('/referentiels/depenses', [ReferenceController::class, 'storeExpenseCategory'])->name('references.expenses.store');
        Route::put('/referentiels/depenses/{category}', [ReferenceController::class, 'updateExpenseCategory'])->name('references.expenses.update');
        Route::delete('/referentiels/depenses/{category}', [ReferenceController::class, 'destroyExpenseCategory'])->name('references.expenses.destroy');
        Route::post('/referentiels', [ReferenceController::class, 'store'])->name('references.store');
        Route::put('/referentiels/{referenceItem}', [ReferenceController::class, 'update'])->name('references.update');
        Route::delete('/referentiels/{referenceItem}', [ReferenceController::class, 'destroy'])->name('references.destroy');

        Route::get('/parametres', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/parametres', [SettingController::class, 'update'])->name('settings.update');

        Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
        Route::get('/utilisateurs/nouveau', [UserController::class, 'create'])->name('users.create');
        Route::post('/utilisateurs', [UserController::class, 'store'])->name('users.store');
        Route::get('/utilisateurs/{user}/modifier', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/utilisateurs/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::middleware('role:admin,sales')->group(function () {
        Route::get('/ventes', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/ventes/nouvelle', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/ventes', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/ventes/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::post('/ventes/{sale}/annuler', [SaleController::class, 'reverse'])->name('sales.reverse');
        Route::get('/ventes/{sale}/recu', [SaleController::class, 'receipt'])->name('sales.receipt');

        Route::get('/clients', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/clients/nouveau', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/clients', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/clients/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('/clients/{customer}/modifier', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/clients/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/clients/{customer}/ajustement', [CustomerController::class, 'adjust'])->name('customers.adjust');

        Route::get('/paiements', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/paiements/nouveau', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/paiements', [PaymentController::class, 'store'])->name('payments.store');
    });

    Route::middleware('role:admin,production')->group(function () {
        Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
        Route::get('/production/nouvelle', [ProductionController::class, 'create'])->name('production.create');
        Route::post('/production', [ProductionController::class, 'store'])->name('production.store');
        Route::get('/production/{batch}', [ProductionController::class, 'show'])->name('production.show');
        Route::post('/production/{batch}/annuler', [ProductionController::class, 'reverse'])->name('production.reverse');
    });

    Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/rapports/export', [ReportController::class, 'export'])->name('reports.export');
});
