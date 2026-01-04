<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ClinicController;
use App\Http\Controllers\Api\ClinicRoleController;
use App\Http\Controllers\Api\ClinicDoctorController;
use App\Http\Controllers\Api\ClinicPatientController;
use App\Http\Controllers\Api\ScheduleExceptionController;
use App\Http\Controllers\Api\ScheduleRuleController;
use App\Http\Controllers\Api\TimeslotController;
use App\Http\Controllers\Api\AppointmentController;

Route::middleware('jwt')->group(callback: function () {
    
     Route::middleware('role:admin')->group(function () {
        Route::get('/clinics', [ClinicController::class, 'index']);
        Route::post('/clinics', [ClinicController::class, 'store']);
        Route::get('/clinics/{clinic}', [ClinicController::class, 'show']);
        Route::patch('/clinics/{clinic}', [ClinicController::class, 'update']);
        Route::delete('/clinics/{clinic}', [ClinicController::class, 'destroy']);
    });


    Route::prefix('catalog')->group(function () {

        Route::middleware('clinic_role:clinic_admin')->group(function () {
            Route::get('/clinics/{clinic}/roles', [ClinicRoleController::class, 'index']);
            Route::post('/clinics/{clinic}/roles', [ClinicRoleController::class, 'store']);
            Route::delete('/clinics/{clinic}/roles/{role}', [ClinicRoleController::class, 'destroy']);
        });
        
        Route::get('/clinics/{clinic}/patients/me', [ClinicPatientController::class, 'me']);

        Route::middleware('clinic_any:clinic_admin|registrar')->group(function () {
            Route::get('/clinics/{clinic}/patients', [ClinicPatientController::class, 'index']);
            Route::post('/clinics/{clinic}/patients', [ClinicPatientController::class, 'store']);

            Route::get('/clinics/{clinic}/patients/{patient}', [ClinicPatientController::class, 'show']);
            Route::patch('/clinics/{clinic}/patients/{patient}', [ClinicPatientController::class, 'update']);

            Route::delete('/clinics/{clinic}/patients/{patient}', [ClinicPatientController::class, 'destroy']);
        });

        Route::middleware('clinic_any:clinic_admin|doctor_manager')->group(function () {

            Route::get('/clinics/{clinic}/doctors', [ClinicDoctorController::class, 'index']);
            Route::post('/clinics/{clinic}/doctors', [ClinicDoctorController::class, 'store']);

            Route::get('/clinics/{clinic}/doctors/{doctor}', [ClinicDoctorController::class, 'show']);
            Route::patch('/clinics/{clinic}/doctors/{doctor}', [ClinicDoctorController::class, 'update']);

            Route::delete('/clinics/{clinic}/doctors/{doctor}', [ClinicDoctorController::class, 'destroy']);

            Route::put(
                '/clinics/{clinic}/doctors/{doctor}/specializations',
                [ClinicDoctorController::class, 'syncSpecializations']
            );
        });

        Route::middleware('clinic_any:clinic_admin|doctor_manager')->group(function () {
        // rules
            Route::get('/clinics/{clinic}/schedule-rules', [ScheduleRuleController::class, 'index']);
            Route::post('/clinics/{clinic}/schedule-rules', [ScheduleRuleController::class, 'store']);
            Route::patch('/clinics/{clinic}/schedule-rules/{rule}', [ScheduleRuleController::class, 'update']);
            Route::delete('/clinics/{clinic}/schedule-rules/{rule}', [ScheduleRuleController::class, 'destroy']);

            // exceptions
            Route::get('/clinics/{clinic}/schedule-exceptions', [ScheduleExceptionController::class, 'index']);
            Route::post('/clinics/{clinic}/schedule-exceptions', [ScheduleExceptionController::class, 'store']);
            Route::patch('/clinics/{clinic}/schedule-exceptions/{exception}', [ScheduleExceptionController::class, 'update']);
            Route::delete('/clinics/{clinic}/schedule-exceptions/{exception}', [ScheduleExceptionController::class, 'destroy']);

            // generate timeslots
            Route::post('/clinics/{clinic}/timeslots/generate', [TimeslotController::class, 'generate']);
        });

            // Создать запись может пациент (любой jwt) или регистратор (тоже jwt)
        Route::post('/clinics/{clinic}/appointments', [AppointmentController::class, 'store']);

        // Отмена: пациент своей записи или staff
        Route::post('/clinics/{clinic}/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);

        // Мои записи
        Route::get('/clinics/{clinic}/appointments/my', [AppointmentController::class, 'my']);


    });
    Route::get('/clinics/{clinic}/doctors/{doctor}/free-timeslots', [TimeslotController::class, 'free']);
});


Route::get('/ping', function() {
    return response()->json([
        'services' => 'catalog',
        'status' => 'ok',

    ]);
});

Route::middleware('jwt')->group(function () {
    Route::get('/me', function () {
            return response()->json([
            'services' => 'catalog',
            'status' => 'ok',

        ]);
    });
});