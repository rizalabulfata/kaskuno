<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CaptureController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\JoinWorkspaceController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingGoalController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WorkspaceActivityController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Controllers\WorkspaceMemberController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('join/{token}', [JoinWorkspaceController::class, 'show'])
    ->middleware('throttle:join')
    ->name('workspaces.join.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('join/{token}', [JoinWorkspaceController::class, 'accept'])
        ->middleware('throttle:join')
        ->name('workspaces.join.accept');

    Route::get('workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::get('workspaces/{workspace}/settings', [WorkspaceController::class, 'settings'])->name('workspaces.settings');
    Route::put('workspaces/{workspace}', [WorkspaceController::class, 'update'])->name('workspaces.update');
    Route::post('workspaces/{workspace}/archive', [WorkspaceController::class, 'archive'])->name('workspaces.archive');
    Route::delete('workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
    Route::post('workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    Route::get('workspaces/{workspace}/members', [WorkspaceMemberController::class, 'index'])->name('workspaces.members.index');
    Route::put('workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'update'])->name('workspaces.members.update');
    Route::delete('workspaces/{workspace}/members/{member}', [WorkspaceMemberController::class, 'destroy'])->name('workspaces.members.destroy');
    Route::post('workspaces/{workspace}/leave', [WorkspaceMemberController::class, 'leave'])->name('workspaces.leave');
    Route::post('workspaces/{workspace}/transfer', [WorkspaceMemberController::class, 'transfer'])->name('workspaces.transfer');

    Route::post('workspaces/{workspace}/invitations', [WorkspaceInvitationController::class, 'store'])->name('workspaces.invitations.store');
    Route::delete('workspaces/{workspace}/invitations/{invitation}', [WorkspaceInvitationController::class, 'destroy'])->name('workspaces.invitations.destroy');

    Route::get('workspaces/{workspace}/activity', [WorkspaceActivityController::class, 'index'])->name('workspaces.activity.index');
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

    Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('inbox/{draft}/confirm', [InboxController::class, 'confirm'])->name('inbox.confirm');
    Route::delete('inbox/{draft}', [InboxController::class, 'reject'])->name('inbox.reject');

    Route::post('capture/parse', [CaptureController::class, 'parse'])->name('capture.parse');
    Route::post('capture/receipts', [CaptureController::class, 'storeReceipt'])->name('capture.receipts.store');
    Route::get('capture/drafts/{draft}', [CaptureController::class, 'showDraft'])->name('capture.drafts.show');

    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])
        ->middleware('signed')
        ->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])
        ->name('attachments.destroy');
});

if (app()->isLocal()) {
    Route::inertia('dev/theme-lab', 'dev/ThemeLab')->name('dev.theme-lab');
}

require __DIR__.'/settings.php';
