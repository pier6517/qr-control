<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    private string $timezone = 'America/Bogota';

    // ── Generar datos completos para reporte ──────────────────

    public function buildReportData(int $companyId, string $date, array $filters = []): array
    {
        $company = Company::findOrFail($companyId);
        $carbon  = Carbon::parse($date);

        $start = Carbon::parse($date, $this->timezone)->startOfDay()->utc();
        $end   = Carbon::parse($date, $this->timezone)->endOfDay()->utc();

        $employeesQuery = Employee::withoutGlobalScope('company')
                                  ->where('company_id', $companyId)
                                  ->where('active', true)
                                  ->with(['shift', 'attendances' => function($q) use ($start, $end) {
                                      $q->whereBetween('timestamp', [$start, $end]);
                                  }]);

        if (!empty($filters['area'])) {
            $employeesQuery->where('area', $filters['area']);
        }

        if (!empty($filters['shift_id'])) {
            $employeesQuery->where('shift_id', $filters['shift_id']);
        }

        $employees = $employeesQuery->get();

        $details = $employees->map(fn($emp) => $this->buildEmployeeDetail($emp, $date));
        $summary = $this->buildSummary($details, $company, $carbon);

        return [
            'company'   => $company,
            'date'      => $carbon,
            'filters'   => $filters,
            'summary'   => $summary,
            'details'   => $details,
            'generated' => now(),
        ];
    }

    // ── Guardar reporte en BD ─────────────────────────────────

    public function saveReport(
        int     $companyId,
        string  $date,
        ?string $excelPath,
        ?string $pdfPath,
        string  $type = 'daily',
        ?int    $userId = null,
        array   $filters = []
    ): Report {
        return Report::create([
            'company_id'   => $companyId,
            'generated_by' => $userId,
            'report_date'  => $date,
            'type'         => $type,
            'excel_path'   => $excelPath,
            'pdf_path'     => $pdfPath,
            'filters'      => $filters,
        ]);
    }

    // ── Obtener áreas disponibles de una empresa ──────────────

    public function getAreas(int $companyId): Collection
    {
        return Employee::withoutGlobalScope('company')
                       ->where('company_id', $companyId)
                       ->where('active', true)
                       ->distinct()
                       ->pluck('area')
                       ->filter()
                       ->sort()
                       ->values();
    }

    // ── Privados ──────────────────────────────────────────────

    private function buildEmployeeDetail(Employee $employee, string $date): array
    {
        $attendances = $employee->attendances;

        $entry  = $attendances->where('type', 'in')->sortBy('timestamp')->first();
        $exit   = $attendances->where('type', 'out')->sortByDesc('timestamp')->first();
        $absent = $attendances->where('type', 'absence')->first();

        if ($absent) {
            $status = 'absent';
        } elseif ($entry) {
            $status = $entry->is_late ? 'late' : 'present';
        } else {
            $status = 'no_record';
        }

        return [
            'employee_id'   => $employee->id,
            'internal_id'   => $employee->internal_id,
            'full_name'     => $employee->full_name,
            'area'          => $employee->area,
            'position'      => $employee->position,
            'shift_name'    => $employee->shift?->name ?? 'Sin turno',
            'shift_start'   => $employee->shift?->start_time ?? '-',
            'entry_time'    => $entry ? Carbon::parse($entry->timestamp)->timezone($this->timezone)->format('H:i:s') : '-',
            'exit_time'     => $exit  ? Carbon::parse($exit->timestamp)->timezone($this->timezone)->format('H:i:s')  : '-',
            'status'        => $status,
            'status_label'  => $this->statusLabel($status),
            'is_late'       => $entry?->is_late ?? false,
            'delay_minutes' => $entry?->delay_minutes ?? 0,
            'delay_text'    => $entry ? $entry->getDelayText() : '-',
            'is_auto'       => (bool) $absent?->is_auto,
        ];
    }

    private function buildSummary(Collection $details, Company $company, Carbon $date): array
    {
        $total    = $details->count();
        $present  = $details->whereIn('status', ['present', 'late'])->count();
        $absent   = $details->where('status', 'absent')->count();
        $late     = $details->where('is_late', true)->count();
        $onTime   = $present - $late;
        $noRecord = $details->where('status', 'no_record')->count();

        return [
            'company_name'    => $company->name,
            'date_label'      => $date->translatedFormat('l, d \d\e F \d\e Y'),
            'total'           => $total,
            'present'         => $present,
            'absent'          => $absent,
            'late'            => $late,
            'on_time'         => $onTime,
            'no_record'       => $noRecord,
            'attendance_pct'  => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            'punctuality_pct' => $present > 0 ? round(($onTime / $present) * 100, 1) : 0,
        ];
    }

    private function statusLabel(string $status): string
    {
        return match($status) {
            'present'   => 'Presente',
            'late'      => 'Tardanza',
            'absent'    => 'Falta',
            'no_record' => 'Sin registro',
            default     => $status,
        };
    }
}