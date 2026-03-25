<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PayrollPeriod;
use App\Models\Employee;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class PayrollController extends Controller
{
    public function __construct(private PayrollService $payrollService) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->isSuperAdmin()
            ? $request->company_id
            : auth()->user()->company_id;

        $periods = PayrollPeriod::with('employee:id,full_name,area,position,internal_id')
            ->where('company_id', $companyId)
            ->when($request->employee_id, fn($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->period_start, fn($q) => $q->where('period_start', '>=', $request->period_start))
            ->when($request->period_end, fn($q) => $q->where('period_end', '<=', $request->period_end))
            ->orderByDesc('period_start')
            ->paginate(15);

        return response()->json($periods);
    }

    public function calculate(Request $request): JsonResponse
    {
        $request->validate([
            'date_from'   => 'required|date',
            'date_to'     => 'required|date|after_or_equal:date_from',
            'employee_id' => 'nullable|exists:employees,id',
        ]);

        $companyId = auth()->user()->company_id;

        if ($request->employee_id) {
            $employee = Employee::findOrFail($request->employee_id);
            $period   = $this->payrollService->calculatePeriod(
                $employee,
                $request->date_from,
                $request->date_to
            );
            return response()->json([
                'message' => 'Liquidación calculada correctamente.',
                'period'  => $period->load('employee'),
            ]);
        }

        $periods = $this->payrollService->calculateCompanyPeriod(
            $companyId,
            $request->date_from,
            $request->date_to
        );

        return response()->json([
            'message' => "Liquidación calculada para {$periods->count()} empleados.",
            'periods' => $periods->load('employee'),
        ]);
    }

    public function show(PayrollPeriod $payrollPeriod): JsonResponse
    {
        return response()->json($payrollPeriod->load('employee'));
    }

    public function approve(PayrollPeriod $payrollPeriod): JsonResponse
    {
        $payrollPeriod->update(['status' => 'approved']);
        return response()->json(['message' => 'Liquidación aprobada.']);
    }

    public function markAsPaid(PayrollPeriod $payrollPeriod): JsonResponse
    {
        $payrollPeriod->update(['status' => 'paid']);
        return response()->json(['message' => 'Liquidación marcada como pagada.']);
    }

    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'date_from' => 'required|date',
            'date_to'   => 'required|date',
        ]);

        $companyId = auth()->user()->company_id;

        $periods = PayrollPeriod::with('employee:id,full_name,area,position')
            ->where('company_id', $companyId)
            ->where('period_start', '>=', $request->date_from)
            ->where('period_end', '<=', $request->date_to)
            ->get();

        $summary = [
            'total_employees'      => $periods->count(),
            'total_ordinary_hours' => round($periods->sum('ordinary_hours'), 2),
            'total_extra_hours'    => round($periods->sum('extra_day_hours') + $periods->sum('extra_night_hours'), 2),
            'total_night_hours'    => round($periods->sum('night_hours'), 2),
            'total_sunday_hours'   => round($periods->sum('sunday_hours'), 2),
            'total_to_pay'         => round($periods->sum('total_value'), 2),
            'by_status' => [
                'draft'    => $periods->where('status', 'draft')->count(),
                'approved' => $periods->where('status', 'approved')->count(),
                'paid'     => $periods->where('status', 'paid')->count(),
            ],
            'employees' => $periods->map(fn($p) => [
                'employee'          => $p->employee->full_name ?? '-',
                'area'              => $p->employee->area ?? '-',
                'ordinary_hours'    => $p->ordinary_hours,
                'extra_day_hours'   => $p->extra_day_hours,
                'extra_night_hours' => $p->extra_night_hours,
                'night_hours'       => $p->night_hours,
                'sunday_hours'      => $p->sunday_hours,
                'total_value'       => $p->total_value,
                'status'            => $p->status,
            ]),
        ];

        return response()->json($summary);
    }
}