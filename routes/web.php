<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BiometricDeviceController;
use App\Http\Controllers\CheckController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\EmployeeRequestController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::post('/punch', [AttendanceController::class, 'punch'])
    ->middleware('throttle:20,1')
    ->name('punch.store');

Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/login', [EmployeePortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [EmployeePortalController::class, 'login'])->middleware('throttle:20,1')->name('authenticate');
    Route::post('/logout', [EmployeePortalController::class, 'logout'])->name('logout');
    Route::get('/', [EmployeePortalController::class, 'index'])->name('index');
    Route::post('/punch', [EmployeePortalController::class, 'punch'])->middleware('throttle:20,1')->name('punch');
    Route::post('/requests', [EmployeePortalController::class, 'storeRequest'])->name('requests.store');
    Route::get('/export', [EmployeePortalController::class, 'exportCsv'])->name('export');
    Route::post('/pin', [EmployeePortalController::class, 'updatePin'])->name('pin');
});

Auth::routes(['register' => false, 'reset' => false]);

Route::group(['middleware' => ['auth', 'Role'], 'roles' => ['admin']], function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::post('/admin/password', [AdminController::class, 'updatePassword'])->name('admin.password');

    Route::resource('/employees', EmployeeController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('/schedule', ScheduleController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
    Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

    Route::get('/requests', [EmployeeRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/{employeeRequest}/approve', [EmployeeRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{employeeRequest}/reject', [EmployeeRequestController::class, 'reject'])->name('requests.reject');

    Route::get('/check', [CheckController::class, 'index'])->name('check');
    Route::post('/check-store', [CheckController::class, 'CheckStore'])->name('check_store');
    Route::get('/sheet-report', [CheckController::class, 'sheetReport'])->name('sheet-report');
    Route::get('/sheet-report/export', [CheckController::class, 'exportCsv'])->name('sheet-report.export');
    Route::get('/sheet-report/export-xlsx', [CheckController::class, 'exportXlsx'])->name('sheet-report.export-xlsx');

    Route::resource('/finger_device', BiometricDeviceController::class);
    Route::post('finger_device/{fingerDevice}/employees/add', [BiometricDeviceController::class, 'addEmployee'])->name('finger_device.add.employee');
    Route::post('finger_device/{fingerDevice}/get/attendance', [BiometricDeviceController::class, 'getAttendance'])->name('finger_device.get.attendance');
    Route::post('finger_device/{fingerDevice}/clear/attendance', [BiometricDeviceController::class, 'clearAttendance'])->name('finger_device.clear.attendance');
});
