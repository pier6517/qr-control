<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ManualAttendanceRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->isSuperAdmin()
            ? $request->company_id
            : auth()->user()->company_id;

        $records = Attendance::with(['employee:id,full_name,area,internal_id'])
            ->forCompany($companyId)
            ->when($request->date,      fn($q) => $q->byDate($request->date))
            ->when($request->date_from && $request->date_to,
                fn($q) => $q->byDateRange($request->date_from, $request->date_to))
            ->when($request->type,      fn($q) => $q->where('type', $request->type))
            ->when($request->area,      fn($q) => $q->byArea($request->area))
            ->when($request->employee_id, fn($q) => $q->where('employee_id', $request->employee_id))
            ->orderByDesc('timestamp')
            ->paginate($request->per_page ?? 20);

        return response()->json($records);
    }

    public function today(Request $request): JsonResponse
    {
        $companyId = auth()->user()->isSuperAdmin()
            ? ($request->company_id ?? auth()->user()->company_id)
            : auth()->user()->company_id;

        $summary = $this->attendanceService->getDailySummary($companyId);

        $recent = Attendance::with(['employee:id,full_name,area,internal_id'])
            ->forCompany($companyId)
            ->today()
            ->orderByDesc('timestamp')
            ->limit(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'employee'    => $a->employee->full_name ?? '-',
                'area'        => $a->employee->area ?? '-',
                'type'        => $a->type,
                'type_label'  => $a->getTypeLabel(),
                'time' => $a->timestamp->timezone('America/Bogota')->format('H:i:s'),
                'is_late'     => $a->is_late,
                'delay_text'  => $a->getDelayText(),
            ]);

        return response()->json([
            'summary' => $summary,
            'recent'  => $recent,
        ]);
    }

    public function manual(ManualAttendanceRequest $request): JsonResponse
    {
        $employee   = Employee::findOrFail($request->employee_id);
        $attendance = $this->attendanceService->registerManual(
            employee:  $employee,
            type:      $request->type,
            timestamp: $request->timestamp,
            notes:     $request->notes,
            userId:    auth()->id()
        );

        return response()->json([
            'message'    => 'Registro manual creado.',
            'attendance' => $attendance->load('employee'),
        ], 201);
    }

    public function destroy(Attendance $attendance): JsonResponse
    {
        $attendance->delete();
        return response()->json(['message' => 'Registro eliminado.']);
    }
}