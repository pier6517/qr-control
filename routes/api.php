<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\ShiftController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\ScanController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\PayrollController;
use Illuminate\Support\Facades\Route;

// ── Escaneo QR — público con rate limit ──────────────────────
Route::middleware('qr.limit')->post('/v1/scan', [ScanController::class, 'scan']);
Route::middleware('qr.limit')->get('/v1/scan',  [ScanController::class, 'scan']);

// ── Autenticación ─────────────────────────────────────────────
Route::prefix('v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me',      [AuthController::class, 'me']);
    });
});

// ── Rutas protegidas ──────────────────────────────────────────
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function () {

    // Dashboard
    Route::get('/dashboard/kpis', [DashboardController::class, 'kpis']);

    // Empresas (solo super_admin)
    Route::apiResource('companies', CompanyController::class)
         ->middleware('role:super_admin');

    // Usuarios
    Route::apiResource('users', UserController::class);

    // Turnos
    Route::apiResource('shifts', ShiftController::class);

    // Empleados
    Route::apiResource('employees', EmployeeController::class);
    Route::get ('employees/{employee}/qr',           [EmployeeController::class, 'qr']);
    Route::post('employees/{employee}/regenerate-qr',[EmployeeController::class, 'regenerateQr']);

    // Asistencia
    Route::get   ('attendances',                [AttendanceController::class, 'index']);
    Route::get   ('attendances/today',          [AttendanceController::class, 'today']);
    Route::post  ('attendances/manual',         [AttendanceController::class, 'manual']);
    Route::delete('attendances/{attendance}',   [AttendanceController::class, 'destroy']);

    // Reportes
    Route::get ('reports',                        [ReportController::class, 'index']);
    Route::post('reports/generate',               [ReportController::class, 'generate']);
    Route::get ('reports/{report}/download/excel',[ReportController::class, 'downloadExcel']);
    Route::get ('reports/{report}/download/pdf',  [ReportController::class, 'downloadPdf']);

    // Nomina
    Route::get  ('payroll',                        [PayrollController::class, 'index']);
    Route::post ('payroll/calculate',              [PayrollController::class, 'calculate']);
    Route::get  ('payroll/summary',                [PayrollController::class, 'summary']);
    Route::get  ('payroll/{payrollPeriod}',        [PayrollController::class, 'show']);
    Route::patch('payroll/{payrollPeriod}/approve',[PayrollController::class, 'approve']);
    Route::patch('payroll/{payrollPeriod}/paid',   [PayrollController::class, 'markAsPaid']);
});