<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingGoalController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::resource('accounts', AccountController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::post('accounts/{account}/archive', [AccountController::class, 'archive'])
        ->name('accounts.archive');

    Route::resource('categories', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::post('categories/{category}/archive', [CategoryController::class, 'archive'])
        ->name('categories.archive');
    Route::post('categories/{category}/merge', [CategoryController::class, 'merge'])
        ->name('categories.merge');

    Route::resource('transactions', TransactionController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::resource('budgets', BudgetController::class)
        ->only(['index', 'store', 'destroy']);

    Route::resource('debts', DebtController::class)
        ->only(['index', 'show', 'store']);
    Route::post('debts/{debt}/pay', [DebtController::class, 'pay'])
        ->name('debts.pay');
    Route::post('debts/{debt}/settle', [DebtController::class, 'settle'])
        ->name('debts.settle');

    Route::resource('savings', SavingGoalController::class)
        ->only(['index', 'store', 'destroy']);
    Route::post('savings/{saving}/entries', [SavingGoalController::class, 'storeEntry'])
        ->name('savings.entries.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::resource('recurring', RecurringController::class)
        ->only(['index', 'store', 'destroy']);
});

require __DIR__.'/settings.php';
