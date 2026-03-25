<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Shift;
use Carbon\Carbon;

class AttendanceService
{
    private string $timezone = 'America/Bogota';

    // ── Procesar escaneo QR → crear registro ──────────────────

    public function processQrScan(Employee $employee, string $token, ?string $ip = null): array
    {
        $type       = $this->determineType($employee);
        $attendance = $this->createRecord($employee, $type, $token, $ip);

        return [
            'success'    => true,
            'type'       => $type,
            'type_label' => $attendance->getTypeLabel(),
            'employee'   => [
                'id'      => $employee->id,
                'name'    => $employee->full_name,
                'area'    => $employee->area,
                'company' => $employee->company->name,
            ],
            'timestamp'  => $attendance->timestamp->timezone($this->timezone)->format('d/m/Y H:i:s'),
            'is_late'    => $attendance->is_late,
            'delay_text' => $attendance->getDelayText(),
            'message'    => $this->buildMessage($type, $attendance),
        ];
    }

    // ── Registro manual por admin/RRHH ────────────────────────

    public function registerManual(
        Employee $employee,
        string   $type,
        string   $timestamp,
        ?string  $notes = null,
        ?int     $userId = null
    ): Attendance {
        $carbon = Carbon::parse($timestamp, $this->timezone)->utc();

        return Attendance::create([
            'employee_id'   => $employee->id,
            'company_id'    => $employee->company_id,
            'type'          => $type,
            'timestamp'     => $carbon,
            'day_of_week'   => $carbon->dayOfWeek,
            'is_late'       => $this->checkIfLate($employee, $carbon, $type),
            'delay_minutes' => $this->calculateDelay($employee, $carbon, $type),
            'is_auto'       => false,
            'registered_by' => 'manual',
            'notes'         => $notes,
        ]);
    }

    // ── Crear falta automática (Job nocturno) ─────────────────

    public function createAutoAbsence(Employee $employee, Carbon $date): Attendance
    {
        return Attendance::create([
            'employee_id'   => $employee->id,
            'company_id'    => $employee->company_id,
            'type'          => 'absence',
            'timestamp'     => $date->endOfDay(),
            'day_of_week'   => $date->dayOfWeek,
            'is_late'       => false,
            'delay_minutes' => 0,
            'is_auto'       => true,
            'registered_by' => 'system',
            'notes'         => 'Falta automática generada por el sistema.',
        ]);
    }

    // ── Resumen del día para dashboard ───────────────────────

   public function getDailySummary(int $companyId, ?string $date = null): array
{
    $date = $date ?? now()->timezone($this->timezone)->toDateString();

    $activeEmployeeIds = Employee::withoutGlobalScope('company')
                                 ->where('company_id', $companyId)
                                 ->where('active', true)
                                 ->pluck('id');

    $totalEmployees = $activeEmployeeIds->count();

    $presentIds = Attendance::forCompany($companyId)
                            ->byDate($date)
                            ->entries()
                            ->whereIn('employee_id', $activeEmployeeIds)
                            ->distinct('employee_id')
                            ->pluck('employee_id');

    $lateCount = Attendance::forCompany($companyId)
                           ->byDate($date)
                           ->entries()
                           ->whereIn('employee_id', $activeEmployeeIds)
                           ->late()
                           ->count();

    $presentCount = $presentIds->count();
    $absentCount  = $totalEmployees - $presentCount;

    return [
        'date'           => $date,
        'total'          => $totalEmployees,
        'present'        => $presentCount,
        'absent'         => max(0, $absentCount),
        'late'           => $lateCount,
        'on_time'        => $presentCount - $lateCount,
        'attendance_pct' => $totalEmployees > 0
                            ? round(($presentCount / $totalEmployees) * 100, 1)
                            : 0,
    ];
}
    // ── Privados ──────────────────────────────────────────────

    private function determineType(Employee $employee): string
    {
        $last = Attendance::where('employee_id', $employee->id)
                          ->whereDate('timestamp', now()->timezone($this->timezone)->toDateString())
                          ->whereIn('type', ['in', 'out'])
                          ->latest('timestamp')
                          ->first();

        if (!$last || $last->type === 'out') {
            return 'in';
        }

        return 'out';
    }

    private function createRecord(Employee $employee, string $type, string $token, ?string $ip): Attendance
    {
        $now    = now()->timezone($this->timezone);
        $isLate = $this->checkIfLate($employee, $now, $type);
        $delay  = $this->calculateDelay($employee, $now, $type);

        return Attendance::create([
            'employee_id'   => $employee->id,
            'company_id'    => $employee->company_id,
            'type'          => $type,
            'timestamp'     => $now->utc(),
            'day_of_week'   => $now->dayOfWeek,
            'is_late'       => $isLate,
            'delay_minutes' => $delay,
            'is_auto'       => false,
            'qr_token_used' => $token,
            'ip_address'    => $ip,
            'registered_by' => 'qr_scan',
        ]);
    }

    private function checkIfLate(Employee $employee, Carbon $time, string $type): bool
    {
        if ($type !== 'in' || !$employee->shift) {
            return false;
        }

        $shiftStart = Carbon::parse($employee->shift->start_time)->setDateFrom($time);
        return $time->gt($shiftStart);
    }

    private function calculateDelay(Employee $employee, Carbon $time, string $type): int
    {
        if ($type !== 'in' || !$employee->shift) {
            return 0;
        }

        $shiftStart = Carbon::parse($employee->shift->start_time)->setDateFrom($time);

        if ($time->lte($shiftStart)) {
            return 0;
        }

        return (int) $shiftStart->diffInMinutes($time);
    }

    private function buildMessage(string $type, Attendance $attendance): string
    {
        $time = $attendance->timestamp->timezone($this->timezone)->format('H:i');

        if ($type === 'in') {
            return $attendance->is_late
                ? "Entrada registrada a las {$time}. {$attendance->getDelayText()}."
                : "Entrada registrada a las {$time}. ¡A tiempo!";
        }

        return "Salida registrada a las {$time}.";
    }
}