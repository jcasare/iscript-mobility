<?php

use App\Http\Controllers\BugReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PublicInventoryController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\VehicleController;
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

// ----- Public vehicle catalog --------------------------------------------
Route::get('inventory', [PublicInventoryController::class, 'index'])->name('inventory.index');
Route::get('inventory/{vehicle:slug}', [PublicInventoryController::class, 'show'])->name('inventory.show');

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

// ----- Internal vehicle inventory ---------------------------------------
Route::middleware(['auth', 'verified', 'role:super_admin|admin|fleet_ops'])
    ->group(function () {
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('vehicles/{vehicle}', [VehicleController::class, 'show'])->name('vehicles.show');
        Route::get('vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::post('vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::post('vehicles/{vehicle}/duplicate', [VehicleController::class, 'duplicate'])->name('vehicles.duplicate');

        Route::post('vehicles/{vehicle}/photos', [VehicleController::class, 'uploadPhotos'])
            ->name('vehicles.photos.store');
        Route::delete('vehicles/{vehicle}/photos/{photo}', [VehicleController::class, 'deletePhoto'])
            ->name('vehicles.photos.destroy');
        Route::post('vehicles/{vehicle}/photos/{photo}/primary', [VehicleController::class, 'makePrimary'])
            ->name('vehicles.photos.primary');
        Route::get('vehicle-photos/{photo}/view', [VehicleController::class, 'viewPhoto'])
            ->name('vehicle-photos.view');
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
