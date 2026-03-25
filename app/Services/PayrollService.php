<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\PayrollPeriod;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PayrollService
{
    private string $timezone = 'America/Bogota';

    // Recargos según ley colombiana
    private array $surcharges = [
        'ordinary'      => 1.00,  // Hora ordinaria diurna
        'night'         => 1.35,  // Recargo nocturno (35% adicional)
        'extra_day'     => 1.25,  // Hora extra diurna (25% adicional)
        'extra_night'   => 1.75,  // Hora extra nocturna (75% adicional)
        'sunday'        => 1.75,  // Dominical/festivo (75% adicional)
        'extra_sunday'  => 2.00,  // Extra dominical/festivo (100% adicional)
    ];

    // Horario nocturno Colombia: 21:00 - 06:00
    private int $nightStart = 21;
    private int $nightEnd   = 6;

    // Horas ordinarias diarias
    private float $ordinaryHoursPerDay = 8.0;

    public function calculatePeriod(
        Employee $employee,
        string   $dateFrom,
        string   $dateTo
    ): PayrollPeriod {
        $from = Carbon::parse($dateFrom, $this->timezone)->startOfDay();
        $to   = Carbon::parse($dateTo, $this->timezone)->endOfDay();

        // Obtener todos los registros del período
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('timestamp', [$from->utc(), $to->utc()])
            ->whereIn('type', ['in', 'out'])
            ->orderBy('timestamp')
            ->get();

        // Calcular horas por día
        $hoursData = $this->calculateHoursByDay($attendances, $employee);

        // Calcular valor hora base
        $hourlyRate = $this->getHourlyRate($employee);

        // Calcular valores en pesos
        $values = $this->calculateValues($hoursData, $hourlyRate);

        // Guardar o actualizar período
        return PayrollPeriod::updateOrCreate(
            [
                'company_id'   => $employee->company_id,
                'employee_id'  => $employee->id,
                'period_start' => $dateFrom,
                'period_end'   => $dateTo,
            ],
            array_merge($hoursData, $values, [
                'period_type' => 'biweekly',
                'base_salary' => $employee->base_salary,
                'status'      => 'draft',
            ])
        );
    }

    public function calculateCompanyPeriod(
        int    $companyId,
        string $dateFrom,
        string $dateTo
    ): Collection {
        $employees = Employee::where('company_id', $companyId)
            ->where('active', true)
            ->get();

        return $employees->map(fn($emp) =>
            $this->calculatePeriod($emp, $dateFrom, $dateTo)
        );
    }

    private function calculateHoursByDay(Collection $attendances, Employee $employee): array
    {
        $ordinaryHours    = 0.0;
        $extraDayHours    = 0.0;
        $extraNightHours  = 0.0;
        $nightHours       = 0.0;
        $sundayHours      = 0.0;
        $extraSundayHours = 0.0;

        // Agrupar por día
        $byDay = $attendances->groupBy(fn($a) =>
            $a->timestamp->timezone($this->timezone)->toDateString()
        );

        foreach ($byDay as $date => $records) {
            $dayCarbon   = Carbon::parse($date, $this->timezone);
            $isWeekend   = $dayCarbon->isSunday();
            $isHoliday   = Holiday::isHoliday($date);
            $isSpecial   = $isWeekend || $isHoliday;

            // Emparejar entradas y salidas
            $pairs = $this->pairEntryExit($records);

            foreach ($pairs as [$entry, $exit]) {
                if (!$entry || !$exit) continue;

                $entryTime = $entry->timestamp->timezone($this->timezone);
                $exitTime  = $exit->timestamp->timezone($this->timezone);
                $totalMins = $entryTime->diffInMinutes($exitTime);
                $totalHrs  = $totalMins / 60;

                if ($isSpecial) {
                    // Día dominical o festivo
                    $ordinaryPart = min($totalHrs, $this->ordinaryHoursPerDay);
                    $extraPart    = max(0, $totalHrs - $this->ordinaryHoursPerDay);
                    $sundayHours      += $ordinaryPart;
                    $extraSundayHours += $extraPart;
                } else {
                    // Día ordinario — separar diurno/nocturno y extra
                    $breakdown = $this->breakdownHours($entryTime, $exitTime);
                    $totalDayHrs  = $breakdown['day'];
                    $totalNightHrs = $breakdown['night'];

                    // Primero llenar las 8 horas ordinarias
                    $remainingOrdinary = max(0, $this->ordinaryHoursPerDay - $ordinaryHours);

                    if ($totalDayHrs <= $remainingOrdinary) {
                        $ordinaryHours   += $totalDayHrs;
                        $extraDayHours   += max(0, $totalNightHrs - ($remainingOrdinary - $totalDayHrs));
                        $nightHours      += min($totalNightHrs, max(0, $remainingOrdinary - $totalDayHrs));
                    } else {
                        $ordinaryHours   += $remainingOrdinary;
                        $extraDayHours   += $totalDayHrs - $remainingOrdinary;
                        $extraNightHours += $totalNightHrs;
                    }
                }
            }
        }

        return [
            'ordinary_hours'    => round($ordinaryHours, 2),
            'extra_day_hours'   => round($extraDayHours, 2),
            'extra_night_hours' => round($extraNightHours, 2),
            'night_hours'       => round($nightHours, 2),
            'sunday_hours'      => round($sundayHours, 2),
            'extra_sunday_hours'=> round($extraSundayHours, 2),
        ];
    }

    private function breakdownHours(Carbon $entry, Carbon $exit): array
    {
        $dayHours   = 0.0;
        $nightHours = 0.0;
        $current    = $entry->copy();

        while ($current->lt($exit)) {
            $hour = (int) $current->format('H');
            $isNight = $hour >= $this->nightStart || $hour < $this->nightEnd;

            $nextHour = $current->copy()->addHour()->startOfHour();
            if ($nextHour->gt($exit)) $nextHour = $exit->copy();

            $fraction = $current->diffInMinutes($nextHour) / 60;

            if ($isNight) {
                $nightHours += $fraction;
            } else {
                $dayHours += $fraction;
            }

            $current = $nextHour;
        }

        return ['day' => $dayHours, 'night' => $nightHours];
    }

    private function pairEntryExit(Collection $records): array
    {
        $pairs   = [];
        $entries = $records->where('type', 'in')->values();
        $exits   = $records->where('type', 'out')->values();

        foreach ($entries as $i => $entry) {
            $pairs[] = [$entry, $exits[$i] ?? null];
        }

        return $pairs;
    }

    private function getHourlyRate(Employee $employee): float
    {
        $salary = (float) $employee->base_salary;

        return match ($employee->salary_type) {
            'hourly'  => $salary,
            'daily'   => $salary / 8,
            'monthly' => $salary / 240, // 30 días x 8 horas
            default   => $salary / 240,
        };
    }

    private function calculateValues(array $hours, float $hourlyRate): array
    {
        return [
            'ordinary_value'     => round($hours['ordinary_hours']     * $hourlyRate * $this->surcharges['ordinary'],    2),
            'extra_day_value'    => round($hours['extra_day_hours']    * $hourlyRate * $this->surcharges['extra_day'],   2),
            'extra_night_value'  => round($hours['extra_night_hours']  * $hourlyRate * $this->surcharges['extra_night'], 2),
            'night_value'        => round($hours['night_hours']        * $hourlyRate * $this->surcharges['night'],       2),
            'sunday_value'       => round($hours['sunday_hours']       * $hourlyRate * $this->surcharges['sunday'],      2),
            'extra_sunday_value' => round($hours['extra_sunday_hours'] * $hourlyRate * $this->surcharges['extra_sunday'],2),
            'total_value'        => round(
                ($hours['ordinary_hours']     * $hourlyRate * $this->surcharges['ordinary'])    +
                ($hours['extra_day_hours']    * $hourlyRate * $this->surcharges['extra_day'])   +
                ($hours['extra_night_hours']  * $hourlyRate * $this->surcharges['extra_night']) +
                ($hours['night_hours']        * $hourlyRate * $this->surcharges['night'])       +
                ($hours['sunday_hours']       * $hourlyRate * $this->surcharges['sunday'])      +
                ($hours['extra_sunday_hours'] * $hourlyRate * $this->surcharges['extra_sunday']),
            2),
        ];
    }
}