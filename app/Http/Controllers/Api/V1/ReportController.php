<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateDailyReports;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = auth()->user()->isSuperAdmin()
            ? $request->company_id
            : auth()->user()->company_id;

        $reports = Report::where('company_id', $companyId)
            ->with('generatedBy:id,name')
            ->orderByDesc('report_date')
            ->paginate(15);

        return response()->json($reports);
    }

    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'date'       => ['required', 'date', 'before_or_equal:today'],
            'company_id' => ['sometimes', 'exists:companies,id'],
            'force'      => ['sometimes', 'boolean'],
        ]);

        $companyId = auth()->user()->isSuperAdmin()
            ? ($request->company_id ?? auth()->user()->company_id)
            : auth()->user()->company_id;

        $date  = $request->date;
        $force = $request->boolean('force', false);

        // Verificar si ya existe
        $existing = Report::where('company_id', $companyId)
                          ->where('report_date', $date)
                          ->where('type', 'daily')
                          ->first();

        if ($existing && !$force) {
            return response()->json([
                'message'   => 'Ya existe un reporte para esta fecha.',
                'report'    => $existing,
                'can_force' => true,
            ]);
        }

        // Si existe y se fuerza, eliminar el anterior
        if ($existing && $force) {
            $existing->delete();
        }

        // Despachar Job
        GenerateDailyReports::dispatch($companyId, $date);

        return response()->json([
            'message' => 'Reporte en generacion. Estara disponible en unos momentos.',
        ], 202);
    }

    public function downloadExcel(Report $report): mixed
    {
        if (!$report->excel_path || !Storage::disk('public')->exists($report->excel_path)) {
            return response()->json(['message' => 'Archivo Excel no disponible.'], 404);
        }

        return Storage::disk('public')->download(
            $report->excel_path,
            "asistencia_{$report->report_date}.xlsx"
        );
    }

    public function downloadPdf(Report $report): mixed
    {
        if (!$report->pdf_path || !Storage::disk('public')->exists($report->pdf_path)) {
            return response()->json(['message' => 'Archivo PDF no disponible.'], 404);
        }

        return Storage::disk('public')->download(
            $report->pdf_path,
            "asistencia_{$report->report_date}.pdf"
        );
    }
}