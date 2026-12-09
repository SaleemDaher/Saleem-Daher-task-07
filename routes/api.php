<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ClinicController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\MedicalRecordController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/specialties', [ClinicController::class, 'specialties'])->middleware('permission:view-clinic-info');
    Route::get('/doctors', [ClinicController::class, 'doctors'])->middleware('permission:view-clinic-info');
    Route::get('/doctors/{doctor}/available-slots', [AppointmentController::class, 'availableSlots'])->middleware('permission:view-clinic-info');

    Route::middleware('permission:manage-roles')->group(function () {
        Route::get('/roles', [AdminController::class, 'roles']);
        Route::get('/permissions', [AdminController::class, 'permissions']);
        Route::put('/roles/{role}/permissions', [AdminController::class, 'updateRolePermissions']);
        Route::delete('/roles/{role}', [AdminController::class, 'deleteRole']);
    });

    Route::post('/specialties', [ClinicController::class, 'storeSpecialty'])->middleware('permission:manage-specialties');
    Route::post('/doctors', [ClinicController::class, 'storeDoctor'])->middleware('permission:manage-doctors');
    Route::post('/doctors/{doctor}/schedules', [ClinicController::class, 'setDoctorSchedule'])->middleware('permission:manage-doctors');
    Route::post('/users/{user}/unrestrict', [AdminController::class, 'unrestrictPatient'])->middleware('permission:unrestrict-patient');

    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments', [AppointmentController::class, 'store'])->middleware('permission:book-appointment');
    Route::patch('/appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])->middleware('permission:view-all-appointments');
    Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->middleware('permission:cancel-appointment');
    Route::patch('/appointments/{appointment}/arrive', [AppointmentController::class, 'arrive'])->middleware('permission:mark-arrived');
    Route::patch('/appointments/{appointment}/no-show', [AppointmentController::class, 'noShow'])->middleware('permission:mark-no-show');

    Route::get('/appointments/{appointment}/medical-record', [MedicalRecordController::class, 'show'])->middleware('permission:read-medical-record');
    Route::post('/appointments/{appointment}/medical-record', [MedicalRecordController::class, 'storeOrUpdate'])->middleware('permission:write-medical-record');
});
