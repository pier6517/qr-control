<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function kpis(Request $request): JsonResponse
    {
        $companyId = auth()->user()->isSuperAdmin()
            ? ($request->company_id ?? auth()->user()->company_id)
            : auth()->user()->company_id;

        // KPIs del día
        $today = $this->attendanceService->getDailySummary($companyId);

        // Últimos 7 días para gráfico
        $last7days = collect(range(6, 0))->map(function ($daysAgo) use ($companyId) {
            $date = Carbon::today()->subDays($daysAgo)->toDateString();
            $data = $this->attendanceService->getDailySummary($companyId, $date);
            return [
                'date'    => $date,
                'label'   => Carbon::parse($date)->format('D d/m'),
                'present' => $data['present'],
                'absent'  => $data['absent'],
                'late'    => $data['late'],
            ];
        });

        // Distribución por área (hoy)
        $byArea = Attendance::forCompany($companyId)
            ->today()
            ->entries()
            ->with('employee:id,area')
            ->get()
            ->groupBy('employee.area')
            ->map(fn($group, $area) => [
                'area'  => $area ?: 'Sin área',
                'count' => $group->count(),
            ])
            ->values();

        return response()->json([
            'today'    => $today,
            'last7days'=> $last7days,
            'by_area'  => $byArea,
        ]);
    }
}