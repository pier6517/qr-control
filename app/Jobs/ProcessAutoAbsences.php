<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAutoAbsences implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(private ?string $date = null) {}

    public function handle(AttendanceService $attendanceService): void
    {
        $date   = Carbon::parse($this->date ?? today());
        $dayOfWeek = $date->dayOfWeek;

        // Empresas con ausencias automáticas activadas
        $companies = Company::where('active', true)
                            ->whereHas('settings', fn($q) =>
                                $q->where('auto_absence_enabled', true))
                            ->get();

        foreach ($companies as $company) {
            $this->processCompany($company, $date, $dayOfWeek, $attendanceService);
        }
    }

    private function processCompany(
        Company          $company,
        Carbon           $date,
        int              $dayOfWeek,
        AttendanceService $attendanceService
    ): void {
        // Empleados activos con turno que trabajan hoy
        Employee::withoutGlobalScope('company')
            ->where('company_id', $company->id)
            ->where('active', true)
            ->whereHas('shift', fn($q) =>
                $q->whereJsonContains('days_of_week', $dayOfWeek))
            ->chunk(50, function ($employees) use ($date, $attendanceService) {
                foreach ($employees as $employee) {
                    // Verificar si ya tiene entrada hoy
                    $hasEntry = Attendance::where('employee_id', $employee->id)
                                         ->whereDate('timestamp', $date)
                                         ->whereIn('type', ['in', 'absence'])
                                         ->exists();

                    if (!$hasEntry) {
                        $attendanceService->createAutoAbsence($employee, $date);
                        Log::info("Falta automática: empleado {$employee->full_name}");
                    }
                }
            });
    }
}