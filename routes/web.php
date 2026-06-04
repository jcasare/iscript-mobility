<?php

use App\Http\Controllers\BugReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Landing');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
});

// ----- Public lead intake -------------------------------------------------
Route::get('get-started', [LeadController::class, 'apply'])->name('get-started');
Route::post('get-started', [LeadController::class, 'submitApplication'])
    ->middleware('throttle:6,1')
    ->name('get-started.store');
Route::get('get-started/thanks', [LeadController::class, 'applyThanks'])->name('get-started.thanks');

Route::get('contact', function () {
    return Inertia::render('Contact');
})->name('contact');

// Work & Pay KYC continuation (signed URLs, valid 7 days).
Route::get('get-started/{lead}/continue', [LeadController::class, 'continueApplication'])
    ->middleware('signed')
    ->name('get-started.continue');
Route::post('get-started/{lead}/complete', [LeadController::class, 'completeApplication'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('get-started.complete');

// ----- Internal lead management ------------------------------------------
Route::middleware(['auth', 'verified', 'role:super_admin|admin|manager|agent'])
    ->group(function () {
        Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/create', [LeadController::class, 'create'])->name('leads.create');
        Route::post('leads', [LeadController::class, 'store'])->name('leads.store');
        Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
        Route::post('leads/{lead}/status', [LeadController::class, 'updateStatus'])
            ->name('leads.status');

        Route::get('lead-documents/{document}/view', [LeadController::class, 'viewLeadDocument'])
            ->name('lead-documents.view');
        Route::get('lead-documents/{document}/download', [LeadController::class, 'downloadLeadDocument'])
            ->name('lead-documents.download');
        Route::get('guarantor-documents/{document}/view', [LeadController::class, 'viewGuarantorDocument'])
            ->name('guarantor-documents.view');
        Route::get('guarantor-documents/{document}/download', [LeadController::class, 'downloadGuarantorDocument'])
            ->name('guarantor-documents.download');
    });

// ----- Staff + impersonation -------------------------------------------
Route::middleware(['auth', 'verified', 'role:super_admin|admin'])
    ->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('staff/{user}/impersonate', [StaffController::class, 'impersonate'])
            ->name('staff.impersonate');
    });

// Available to anyone currently impersonated so they can always exit.
Route::middleware(['auth'])
    ->post('impersonate/leave', [StaffController::class, 'leaveImpersonation'])
    ->name('impersonate.leave');

// ----- Bug reports ------------------------------------------------------
Route::middleware(['auth', 'verified'])
    ->post('bug-reports', [BugReportController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('bug-reports.store');

Route::middleware(['auth', 'verified', 'role:super_admin|admin'])
    ->group(function () {
        Route::get('bug-reports', [BugReportController::class, 'index'])->name('bug-reports.index');
        Route::post('bug-reports/{bugReport}/status', [BugReportController::class, 'updateStatus'])
            ->name('bug-reports.status');
        Route::get('bug-reports/{bugReport}/screenshot', [BugReportController::class, 'viewScreenshot'])
            ->name('bug-reports.screenshot');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
