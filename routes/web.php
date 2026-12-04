<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\ApplicationListController;
use App\Http\Controllers\AttendanceReportController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/register', function () {
    return view('user.register');
})->middleware('guest')->name('register');

Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('guest');

Route::get('/attendance', [AttendanceController::class, 'index'])
    ->middleware(['auth', 'verified', 'staff']);

Route::post('/attendance', [AttendanceController::class, 'store'])
    ->middleware(['auth', 'verified', 'staff']);

Route::get('/attendance/detail/{id}', [AttendanceController::class, 'show'])
    ->middleware(['auth', 'verified', 'staff']);

Route::get('/attendance/list', [AttendanceController::class, 'list'])
    ->middleware(['auth', 'verified', 'staff']);

Route::get('/attendance/report', [AttendanceReportController::class, 'index'])
    ->middleware(['auth', 'verified', 'staff'])
    ->name('attendance.report');

Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest')->name('admin.login');

Route::post('/attendance/detail/{id}/request', [AttendanceController::class, 'storeCorrectionRequest'])
    ->middleware(['auth', 'verified', 'staff'])
    ->name('attendance.correction.request');


Route::post('/admin/login', [
    \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::class,
    'store'
])->middleware(['guest', 'throttle:login']);

Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'index'])
    ->middleware(['auth', 'admin'])
    ->name('admin.attendance.list');

Route::post('/admin/attendance/{id}', [AdminAttendanceController::class, 'update'])
    ->middleware(['auth', 'admin'])
    ->name('admin.attendance.update');

Route::get('/admin/staff/list', [AdminAttendanceController::class, 'staffList'])
    ->middleware(['auth', 'admin'])
    ->name('admin.staff.list');

Route::get('/admin/attendance/staff/{id}', [AdminAttendanceController::class, 'staffAttendance'])
    ->middleware(['auth', 'admin'])
    ->name('admin.staff.attendance');

Route::post('/export', [AdminAttendanceController::class, 'exportCsv'])
    ->middleware(['auth', 'admin'])
    ->name('admin.attendance.export');

Route::get('/stamp_correction_request/list', [ApplicationListController::class, 'index'])
    ->middleware(['auth', 'application.list'])
    ->name('application.list');

    Route::get(
    '/stamp_correction_request/approve/{id}',
    [AdminApplicationController::class, 'show']
)->middleware(['auth', 'admin'])
 ->name('admin.application.detail');

 Route::post(
    '/stamp_correction_request/approve/{id}',
    [AdminApplicationController::class, 'approve']
)->middleware(['auth', 'admin'])
 ->name('admin.application.approve');

 Route::get('/admin/attendance/{id}', [AdminAttendanceController::class, 'show'])
    ->middleware(['auth', 'admin'])
    ->name('admin.attendance.detail');