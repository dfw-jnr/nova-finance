<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::view('/offline', 'offline')->name('offline');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('accounts', AccountController::class)->except('show');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transfers/create', [TransactionController::class, 'createTransfer'])->name('transfers.create');
    Route::post('/transfers', [TransactionController::class, 'storeTransfer'])->name('transfers.store');
    Route::resource('transactions', TransactionController::class)->except('show');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::resource('goals', GoalController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/goals/{goal}/contribute', [GoalController::class, 'contribute'])->name('goals.contribute');

    Route::resource('recurring', RecurringController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/recurring/{recurring}/toggle', [RecurringController::class, 'toggle'])->name('recurring.toggle');

    Route::get('/calendar', CalendarController::class)->name('calendar');

    Route::get('/import', [ImportController::class, 'show'])->name('import.show');
    Route::post('/import/preview', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/import/confirm', [ImportController::class, 'confirm'])->name('import.confirm');

    Route::get('/receipts/scan', [ReceiptController::class, 'show'])->name('receipts.scan');
    Route::post('/receipts/parse', [ReceiptController::class, 'parse'])->middleware('throttle:30,1')->name('receipts.parse');
});
