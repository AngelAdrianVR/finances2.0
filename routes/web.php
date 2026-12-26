<?php

use App\Http\Controllers\BankCardController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\OutcomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RecapController;
use App\Http\Controllers\RecurringIncomeController;
use App\Http\Controllers\RecurringOutcomeController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => inertia('Welcome'));

// Route::redirect('/', 'login');

// Legal documents
Route::inertia('/terminos-y-condiciones', 'TermsOfService')->name('legal.terms');
Route::inertia('/politica-de-privacidad', 'PrivacyPolicy')->name('legal.privacy');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', function () {
        return inertia('Notifications');
    })->name('notifications');

    Route::get('/recap', [RecapController::class, 'index'])->name('recap.index');
});

//Dashboard routes
Route::post('/dashboard-fetch-data-for-period', [DashboardController::class, 'fetchDataForPeriod'])->middleware('auth')->name('dashboard.fetch-data-for-period');
Route::post('/dashboard-fetch-data-comparison', [DashboardController::class, 'fetchDataComparison'])->middleware('auth')->name('dashboard.fetch-data-comparison');
Route::post('/dashboard-fetch-yearly-averages', [DashboardController::class, 'fetchYearlyAverages'])->middleware('auth')->name('dashboard.fetch-yearly-averages');
Route::post('/dashboard-fetch-overview', [DashboardController::class, 'fetchOverview'])->middleware('auth')->name('dashboard.fetch-overview');

// Income routes -------------------------------------------------------------------------------------
// ---------------------------------------------------------------------------------------------------
// Custom GET routes MUST be before resource to avoid being captured as {income}
Route::get('incomes/get-linked-users', [IncomeController::class, 'getLinkedUsers'])->middleware('auth')->name('incomes.get-linked-users');
Route::resource('incomes', IncomeController::class)->middleware('auth');
Route::post('incomes/massive-delete', [IncomeController::class, 'massiveDelete'])->name('incomes.massive-delete');
Route::post('incomes/massive-update', [IncomeController::class, 'massiveUpdate'])->name('incomes.massive-update');
Route::post('incomes/get-matches', [IncomeController::class, 'getMatches'])->name('incomes.get-matches');

// Investment routes -------------------------------------------------------------------------------------
// ---------------------------------------------------------------------------------------------------
Route::resource('investments', InvestmentController::class)->only(['index', 'store', 'update', 'destroy'])->middleware('auth');
Route::post('investments/projection', [InvestmentController::class, 'projection'])->middleware('auth')->name('investments.projection');

// Recurring Income routes -------------------------------------------------------------------------------------
// ---------------------------------------------------------------------------------------------------
Route::resource('recurring-incomes', RecurringIncomeController::class)->except(['index', 'show'])->middleware('auth');
Route::post('recurring-incomes/massive-delete', [RecurringIncomeController::class, 'massiveDelete'])->name('recurring-incomes.massive-delete');
Route::post('recurring-incomes/get-matches', [RecurringIncomeController::class, 'getMatches'])->name('recurring-incomes.get-matches');
Route::get('recurring-incomes/toggle-status/{recurring_income}', [RecurringIncomeController::class, 'toggleStatus'])->name('recurring-incomes.toggle-status');

// Outcome routes -------------------------------------------------------------------------------------
// ----------------------------------------------------------------------------------------------------
// Custom GET routes MUST be before resource to avoid being captured as {outcome}
Route::get('outcomes/get-linked-users', [OutcomeController::class, 'getLinkedUsers'])->middleware('auth')->name('outcomes.get-linked-users');
Route::resource('outcomes', OutcomeController::class)->middleware('auth');
Route::post('outcomes/massive-delete', [OutcomeController::class, 'massiveDelete'])->name('outcomes.massive-delete');
Route::post('outcomes/massive-update', [OutcomeController::class, 'massiveUpdate'])->name('outcomes.massive-update');
Route::post('outcomes/get-matches', [OutcomeController::class, 'getMatches'])->name('outcomes.get-matches');

// Recurring Outcome routes -------------------------------------------------------------------------------------
// ---------------------------------------------------------------------------------------------------
Route::resource('recurring-outcomes', RecurringOutcomeController::class)->except(['index', 'show'])->middleware('auth');
Route::post('recurring-outcomes/massive-delete', [RecurringOutcomeController::class, 'massiveDelete'])->name('recurring-outcomes.massive-delete');
Route::post('recurring-outcomes/get-matches', [RecurringOutcomeController::class, 'getMatches'])->name('recurring-outcomes.get-matches');
Route::get('recurring-outcomes/toggle-status/{recurring_outcome}', [RecurringOutcomeController::class, 'toggleStatus'])->name('recurring-outcomes.toggle-status');

// Loan routes ---------------------------------------------------------------------------------------
// ---------------------------------------------------------------------------------------------------
Route::resource('loans', LoanController::class)->middleware('auth');
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::get('/loans/{loan}', [LoanController::class, 'show'])->name('loans.show')->middleware('isOwnResource');
    Route::get('/loans/{loan}/edit', [LoanController::class, 'edit'])->name('loans.edit')->middleware('isOwnResource');
});
Route::get('loans/external-view/{encrypted_id}', [LoanController::class, 'externalView'])->name('loans.external-view');
Route::post('loans/massive-delete', [LoanController::class, 'massiveDelete'])->name('loans.massive-delete');
Route::post('loans/get-matches', [LoanController::class, 'getMatches'])->name('loans.get-matches');

// Payment routes -------------------------------------------------------------------------------------
// ----------------------------------------------------------------------------------------------------
Route::resource('payments', PaymentController::class)->middleware('auth');

// calendar routes -------------------------------------------------------------------------------------
// ----------------------------------------------------------------------------------------------------
Route::post('calendars/fetch-month-reminders', [CalendarController::class, 'fetchMonthReminders'])->middleware('auth')->name('calendars.fetch-month-reminders');
Route::resource('calendars', CalendarController::class)->middleware('auth');

// setting routes -------------------------------------------------------------------------------------
// ----------------------------------------------------------------------------------------------------
Route::resource('settings', SettingController::class)->middleware('auth');
Route::post('settings/link-by-code', [SettingController::class, 'linkByCode'])->middleware('auth')->name('settings.link-by-code');
Route::post('settings/accept-link/{userLink}', [SettingController::class, 'acceptLink'])->middleware('auth')->name('settings.accept-link');
Route::delete('settings/remove-link/{userLink}', [SettingController::class, 'removeLink'])->middleware('auth')->name('settings.remove-link');
Route::post('settings/update-payment-reminders', [SettingController::class, 'updatePaymentReminderPreferences'])->middleware('auth')->name('settings.update-payment-reminders');

// bankcards routes -------------------------------------------------------------------------------------
// ----------------------------------------------------------------------------------------------------
Route::resource('bank-cards', BankCardController::class)->middleware('auth');
Route::post('users/massive-delete', [BankCardController::class, 'massiveDelete'])->name('bank-cards.massive-delete');
Route::get('bank-cards-toogle-status/{bank_card}', [BankCardController::class, 'toogleStatus'])->name('bank-cards.toogle-status')->middleware('auth');

// rutas de usuarios
Route::get('users-get-notifications', [UserController::class, 'getNotifications'])->middleware('auth')->name('users.get-notifications');
Route::post('users-read-notifications', [UserController::class, 'readNotifications'])->middleware('auth')->name('users.read-user-notifications');
Route::post('users-delete-notification', [UserController::class, 'deleteNotifications'])->middleware('auth')->name('users.delete-user-notification');
Route::patch('users/update-available-money', [UserController::class, 'updateAvailableMoney'])->middleware('auth')->name('users.update-available-money');

// comandos artisan
Route::get('/storage-link', function () {
    Artisan::call('storage:link');

    return 'cleared.';
});

Route::get('/calendar-schedule', function () {
    Artisan::call('calendar:process-scheduled');

    return 'comando de calendario ejecutado';
});

Route::get('/clear-all', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');

    return 'cleared.';
});
