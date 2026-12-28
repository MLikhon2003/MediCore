<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Ai\CopilotController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredStaffController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Doctor\ConsultationController;
use App\Http\Controllers\Doctor\ShiftController;
use App\Http\Controllers\Patient\AppointmentController;
use App\Http\Controllers\Patient\InvoiceController as PatientInvoiceController;
use App\Http\Controllers\Public\DirectoryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Receptionist\BedController;
use App\Http\Controllers\Receptionist\InvoiceController as ReceptionistInvoiceController;
use App\Http\Controllers\Receptionist\QueueController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/doctors', [DirectoryController::class, 'index'])->name('doctors.index');
Route::get('/api/doctors/search', [DirectoryController::class, 'search'])->name('api.doctors.search');
Route::get('/api/shifts/{shift}/availability', [DirectoryController::class, 'availability'])->name('api.shifts.availability');

Route::post('/ai/copilot/chat', [CopilotController::class, 'chat'])
    ->middleware('throttle:ai-copilot')
    ->name('ai.copilot.chat');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');

    Route::get('/register/staff', [RegisteredStaffController::class, 'create'])->name('register.staff');
    Route::post('/register/staff', [RegisteredStaffController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.staff.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active.user', 'no.back.history'])->group(function (): void {
    Route::post('/ai/copilot/{interaction}/accept', [CopilotController::class, 'accept'])
        ->name('ai.copilot.accept');

    Route::get('/invoices/{invoice}/print', [PatientInvoiceController::class, 'print'])
        ->name('invoices.print');

    Route::middleware('role:patient')->prefix('patient')->name('patient.')->group(function (): void {
        Route::get('/dashboard', [AppointmentController::class, 'dashboard'])->name('dashboard');
        Route::get('/visits', [AppointmentController::class, 'visits'])->name('visits');
        Route::get('/invoices', [PatientInvoiceController::class, 'index'])->name('invoices');
        Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
        Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('appointments.cancel');
    });

    Route::middleware('role:receptionist,admin')->prefix('receptionist')->name('receptionist.')->group(function (): void {
        Route::get('/dashboard', [QueueController::class, 'dashboard'])->name('dashboard');
        Route::post('/walk-ins', [QueueController::class, 'storeWalkIn'])->name('walkins.store');
        Route::post('/appointments/{appointment}/check-in', [QueueController::class, 'checkIn'])->name('appointments.checkin');

        Route::get('/beds', [BedController::class, 'index'])->name('beds');
        Route::post('/admissions', [BedController::class, 'admit'])->name('admissions.admit');
        Route::post('/admissions/{admission}/transfer', [BedController::class, 'transfer'])->name('admissions.transfer');
        Route::post('/admissions/{admission}/discharge', [BedController::class, 'discharge'])->name('admissions.discharge');

        Route::get('/invoices/{invoice}', [ReceptionistInvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/items', [ReceptionistInvoiceController::class, 'addItem'])->name('invoices.items.store');
        Route::post('/invoices/{invoice}/discount', [ReceptionistInvoiceController::class, 'applyDiscount'])->name('invoices.discount');
        Route::post('/invoices/{invoice}/currency', [ReceptionistInvoiceController::class, 'switchCurrency'])->name('invoices.currency');
        Route::post('/invoices/{invoice}/payments', [ReceptionistInvoiceController::class, 'recordPayment'])->name('invoices.payments.store');
    });

    Route::middleware('role:doctor')->prefix('doctor')->name('doctor.')->group(function (): void {
        Route::get('/queue', [ConsultationController::class, 'queue'])->name('queue');
        Route::get('/consultations/{appointment}', [ConsultationController::class, 'show'])->name('consultations.show');
        Route::post('/appointments/{appointment}/call', [ConsultationController::class, 'call'])->name('appointments.call');
        Route::post('/appointments/{appointment}/skip', [ConsultationController::class, 'skip'])->name('appointments.skip');
        Route::post('/appointments/{appointment}/no-show', [ConsultationController::class, 'noShow'])->name('appointments.noshow');
        Route::post('/consultations/{appointment}', [ConsultationController::class, 'store'])->name('consultations.store');

        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts');
        Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/settings/groq', [AdminDashboardController::class, 'updateGroqSettings'])->name('settings.groq.update');
        Route::post('/settings/groq/test', [AdminDashboardController::class, 'testGroqConnection'])->name('settings.groq.test');
        Route::delete('/settings/groq/key', [AdminDashboardController::class, 'deleteGroqKey'])->name('settings.groq.delete-key');
        Route::post('/departments', [AdminDashboardController::class, 'storeDepartment'])->name('departments.store');
        Route::post('/users/{user}/toggle-active', [AdminDashboardController::class, 'toggleUserActive'])->name('users.toggle-active');
        Route::delete('/users/{user}', [AdminDashboardController::class, 'destroyUser'])->name('users.destroy');
        Route::put('/doctors/{doctor}', [AdminDashboardController::class, 'updateDoctorFee'])->name('doctors.update');
        Route::put('/currencies/{currency}', [AdminDashboardController::class, 'updateCurrencyRate'])->name('currencies.update');
    });
});
