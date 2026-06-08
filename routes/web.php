<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\BugReportController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadConversionController;
use App\Http\Controllers\PublicInventoryController;
use App\Http\Controllers\RoleController;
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

// Public photo streaming, gated on vehicle status inside the controller.
// Bound by ulid so URLs can't be enumerated by guessing ids.
Route::get('vehicle-photos/{photo:ulid}/view', [PublicInventoryController::class, 'viewPhoto'])
    ->name('vehicle-photos.view');

// Work & Pay KYC continuation (signed URLs, valid 7 days).
Route::get('get-started/{lead:ulid}/continue', [LeadController::class, 'continueApplication'])
    ->middleware('signed')
    ->name('get-started.continue');
Route::post('get-started/{lead:ulid}/complete', [LeadController::class, 'completeApplication'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('get-started.complete');

// ----- Internal lead management ------------------------------------------
// Routes are gated by permission. The role -> permissions mapping is
// editable from the Roles admin page.
Route::middleware(['auth', 'verified', 'permission:leads.view'])
    ->group(function () {
        Route::get('leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/{lead:ulid}', [LeadController::class, 'show'])->name('leads.show');
        Route::get('lead-documents/{document:ulid}/view', [LeadController::class, 'viewLeadDocument'])
            ->name('lead-documents.view');
        Route::get('lead-documents/{document:ulid}/download', [LeadController::class, 'downloadLeadDocument'])
            ->name('lead-documents.download');
        Route::get('guarantor-documents/{document:ulid}/view', [LeadController::class, 'viewGuarantorDocument'])
            ->name('guarantor-documents.view');
        Route::get('guarantor-documents/{document:ulid}/download', [LeadController::class, 'downloadGuarantorDocument'])
            ->name('guarantor-documents.download');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('leads/create', [LeadController::class, 'create'])
        ->middleware('permission:leads.create')
        ->name('leads.create');
    Route::post('leads', [LeadController::class, 'store'])
        ->middleware('permission:leads.create')
        ->name('leads.store');
    Route::post('leads/{lead:ulid}/status', [LeadController::class, 'updateStatus'])
        ->middleware('permission:leads.update_status')
        ->name('leads.status');
    Route::post('leads/{lead:ulid}/vehicle', [LeadController::class, 'assignVehicle'])
        ->middleware('permission:leads.convert')
        ->name('leads.assign-vehicle');
    Route::delete('leads/{lead:ulid}/vehicle', [LeadController::class, 'unassignVehicle'])
        ->middleware('permission:leads.convert')
        ->name('leads.unassign-vehicle');
    Route::post('leads/{lead:ulid}/downpayment', [LeadController::class, 'topUpDownpayment'])
        ->middleware('permission:leads.convert')
        ->name('leads.downpayment.top-up');
    Route::post('leads/{lead:ulid}/convert', LeadConversionController::class)
        ->middleware('permission:leads.convert')
        ->name('leads.convert');
});

// ----- Contracts + payments ---------------------------------------------
Route::middleware(['auth', 'verified', 'permission:contracts.view'])
    ->group(function () {
        Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
        Route::get('contracts/{contract:ulid}', [ContractController::class, 'show'])->name('contracts.show');
    });

Route::middleware(['auth', 'verified', 'permission:payments.record'])
    ->group(function () {
        Route::post('contracts/{contract:ulid}/payments', [ContractController::class, 'recordPayment'])
            ->name('contracts.payments.store');
        Route::post('contracts/{contract:ulid}/downpayment', [ContractController::class, 'topUpDownpayment'])
            ->name('contracts.downpayment.top-up');
    });

// ----- Internal vehicle inventory ---------------------------------------
Route::middleware(['auth', 'verified', 'permission:vehicles.view'])
    ->group(function () {
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('vehicles/{vehicle:ulid}', [VehicleController::class, 'show'])->name('vehicles.show');
    });

Route::middleware(['auth', 'verified', 'permission:vehicles.manage'])
    ->group(function () {
        Route::get('vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
        Route::post('vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
        Route::get('vehicles/{vehicle:ulid}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
        Route::post('vehicles/{vehicle:ulid}', [VehicleController::class, 'update'])->name('vehicles.update');
        Route::delete('vehicles/{vehicle:ulid}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');
        Route::post('vehicles/{vehicle:ulid}/duplicate', [VehicleController::class, 'duplicate'])->name('vehicles.duplicate');

        Route::post('vehicles/{vehicle:ulid}/photos', [VehicleController::class, 'uploadPhotos'])
            ->name('vehicles.photos.store');
        Route::delete('vehicles/{vehicle:ulid}/photos/{photo:ulid}', [VehicleController::class, 'deletePhoto'])
            ->name('vehicles.photos.destroy');
        Route::post('vehicles/{vehicle:ulid}/photos/{photo:ulid}/primary', [VehicleController::class, 'makePrimary'])
            ->name('vehicles.photos.primary');
    });

// ----- Staff -----------------------------------------------------------
// Literal routes (staff, staff/create, staff/roles) must be declared
// before the {user:ulid} routes, otherwise Laravel tries to bind 'roles'
// or 'create' as a user ULID and returns 404.

// Role -> permissions matrix (super_admin only) — declared first so
// /staff/roles wins the route match before /staff/{user:ulid}.
Route::middleware(['auth', 'verified', 'permission:roles.manage'])
    ->group(function () {
        Route::get('staff/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('staff/roles/{role:name}/permissions', [RoleController::class, 'update'])
            ->name('roles.update');
    });

Route::middleware(['auth', 'verified', 'permission:staff.manage'])
    ->group(function () {
        Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
    });

Route::middleware(['auth', 'verified', 'permission:staff.view'])
    ->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('staff/{user:ulid}', [StaffController::class, 'show'])->name('staff.show');
    });

Route::middleware(['auth', 'verified', 'permission:staff.manage'])
    ->group(function () {
        Route::get('staff/{user:ulid}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::post('staff/{user:ulid}', [StaffController::class, 'update'])->name('staff.update');
        Route::delete('staff/{user:ulid}', [StaffController::class, 'destroy'])->name('staff.destroy');
        Route::post('staff/{user:ulid}/resend-invite', [StaffController::class, 'resendInvite'])
            ->name('staff.resend-invite');
    });

// Impersonation is super_admin only and gated inside the controller.
Route::middleware(['auth', 'verified'])
    ->post('staff/{user:ulid}/impersonate', [StaffController::class, 'impersonate'])
    ->name('staff.impersonate');

// Available to anyone currently impersonated so they can always exit.
Route::middleware(['auth'])
    ->post('impersonate/leave', [StaffController::class, 'leaveImpersonation'])
    ->name('impersonate.leave');

// ----- Avatars -----------------------------------------------------------
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('avatar', [AvatarController::class, 'store'])->name('avatar.store');
    Route::delete('avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');
});

Route::middleware(['auth', 'verified'])
    ->get('avatars/{user:ulid}', [AvatarController::class, 'show'])
    ->name('avatars.view');

// ----- Bug reports ------------------------------------------------------
Route::middleware(['auth', 'verified'])
    ->post('bug-reports', [BugReportController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('bug-reports.store');

Route::middleware(['auth', 'verified', 'permission:bug_reports.view'])
    ->get('bug-reports', [BugReportController::class, 'index'])
    ->name('bug-reports.index');

Route::middleware(['auth', 'verified', 'permission:bug_reports.manage'])
    ->group(function () {
        Route::post('bug-reports/{bugReport:ulid}/status', [BugReportController::class, 'updateStatus'])
            ->name('bug-reports.status');
        Route::get('bug-reports/{bugReport:ulid}/screenshot', [BugReportController::class, 'viewScreenshot'])
            ->name('bug-reports.screenshot');
    });

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
