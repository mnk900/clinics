<?php

use App\Http\Controllers\Admin\AppointmentAdminController;
use App\Http\Controllers\Admin\BlockedSlotAdminController;
use App\Http\Controllers\Admin\ClinicSettingAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorAdminController;
use App\Http\Controllers\Admin\GalleryAdminController;
use App\Http\Controllers\Admin\ServiceAdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Maxcare Clinics
|--------------------------------------------------------------------------
*/

// Public Website Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{category:slug}', [ServiceController::class, 'category'])->name('services.category');
Route::get('/services/{category:slug}/{service:slug}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
Route::get('/api/booking/available-slots', [BookingController::class, 'availableSlots'])->name('booking.slots');
Route::post('/api/booking/store', [BookingController::class, 'store'])->middleware('throttle:6,1')->name('booking.store');

Route::post('/inquiry/store', [InquiryController::class, 'store'])->middleware('throttle:6,1')->name('inquiry.store');

// Staff Authentication Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Staff & Reception Dashboard Routes
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Appointments Matrix & Queue
    Route::get('/appointments', [AppointmentAdminController::class, 'index'])->name('appointments.index');
    Route::post('/appointments/{appointment}/status', [AppointmentAdminController::class, 'updateStatus'])->name('appointments.status');
    Route::get('/appointments/export', [AppointmentAdminController::class, 'exportCsv'])->name('appointments.export');

    // Schedule Lockout & Leave Management
    Route::get('/blocked-slots', [BlockedSlotAdminController::class, 'index'])->name('blocked-slots.index');
    Route::post('/blocked-slots', [BlockedSlotAdminController::class, 'store'])->name('blocked-slots.store');
    Route::delete('/blocked-slots/{blockedSlot}', [BlockedSlotAdminController::class, 'destroy'])->name('blocked-slots.destroy');

    // Content Management (Services, Doctors, Gallery, Contact Settings)
    Route::get('/settings', [ClinicSettingAdminController::class, 'index'])->name('settings.index');
    Route::post('/settings', [ClinicSettingAdminController::class, 'update'])->name('settings.update');

    Route::get('/services', [ServiceAdminController::class, 'index'])->name('services.index');
    Route::post('/services', [ServiceAdminController::class, 'store'])->name('services.store');
    Route::put('/services/{service}', [ServiceAdminController::class, 'update'])->name('services.update');
    Route::post('/services/{service}/toggle-status', [ServiceAdminController::class, 'toggleStatus'])->name('services.toggle-status');
    Route::delete('/services/{service}', [ServiceAdminController::class, 'destroy'])->name('services.destroy');

    Route::get('/doctors', [DoctorAdminController::class, 'index'])->name('doctors.index');
    Route::post('/doctors', [DoctorAdminController::class, 'store'])->name('doctors.store');
    Route::put('/doctors/{specialist}', [DoctorAdminController::class, 'update'])->name('doctors.update');
    Route::post('/doctors/{specialist}/toggle-status', [DoctorAdminController::class, 'toggleStatus'])->name('doctors.toggle-status');
    Route::delete('/doctors/{specialist}', [DoctorAdminController::class, 'destroy'])->name('doctors.destroy');

    Route::get('/gallery', [GalleryAdminController::class, 'index'])->name('gallery.index');
    Route::post('/gallery', [GalleryAdminController::class, 'store'])->name('gallery.store');
    Route::put('/gallery/{beforeAfterCase}', [GalleryAdminController::class, 'update'])->name('gallery.update');
    Route::post('/gallery/{beforeAfterCase}/toggle-status', [GalleryAdminController::class, 'toggleStatus'])->name('gallery.toggle-status');
    Route::delete('/gallery/{beforeAfterCase}', [GalleryAdminController::class, 'destroy'])->name('gallery.destroy');
});
