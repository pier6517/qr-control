<?php
namespace App\Jobs;

use App\Models\Company;
use App\Models\Report;
use App\Services\ReportService;
use App\Exports\AttendanceExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateDailyReports implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private ?int    $companyId = null,
        private ?string $date      = null
    ) {}

    public function handle(ReportService $reportService): void
    {
        $date = $this->date ?? today()->toDateString();

        $companies = $this->companyId
            ? Company::where('id', $this->companyId)->where('active', true)->get()
            : Company::where('active', true)->get();

        foreach ($companies as $company) {
            try {
                $this->generateForCompany($company, $date, $reportService);
            } catch (\Exception $e) {
                Log::error("Error generando reporte empresa {$company->id}: " . $e->getMessage());
            }
        }
    }

    private function generateForCompany(Company $company, string $date, ReportService $reportService): void
    {
        $data = $reportService->buildReportData($company->id, $date);

        $directory = "reports/{$company->id}/" . str_replace('-', '/', $date);
        $excelPath = "{$directory}/asistencia_{$date}.xlsx";
        $pdfPath   = "{$directory}/asistencia_{$date}.pdf";

        // Generar Excel con PhpSpreadsheet
        $fullExcelPath = Storage::disk('public')->path($excelPath);
        @mkdir(dirname($fullExcelPath), 0755, true);
        $export = new AttendanceExport($data);
        $export->generate($fullExcelPath);

        // Generar PDF
     $pdf = Pdf::loadView('reports.daily', [
    'summary' => $data['summary'],
    'details' => $data['details']->toArray(),
]);

        // Guardar en BD
        $report = $reportService->saveReport(
            companyId: $company->id,
            date:      $date,
            excelPath: $excelPath,
            pdfPath:   $pdfPath,
            type:      'daily'
        );

        // Enviar email si está configurado
        $settings = $company->settings;
        if ($settings?->report_auto_send && $settings->report_recipient_email) {
            $this->sendEmail($company, $report, $settings->report_recipient_email, $date);
        }

        Log::info("Reporte generado: empresa {$company->name}, fecha {$date}");
    }

    private function sendEmail(Company $company, Report $report, string $email, string $date): void
    {
        try {
            Mail::send('emails.daily_report', [
                'company' => $company,
                'date'    => $date,
                'report'  => $report,
            ], function ($message) use ($email, $company, $date, $report) {
                $message->to($email)
                        ->subject("Reporte de Asistencia - {$company->name} - {$date}");
                if ($report->excel_path) {
                    $message->attachFromStorage($report->excel_path, "asistencia_{$date}.xlsx", ['disk' => 'public']);
                }
                if ($report->pdf_path) {
                    $message->attachFromStorage($report->pdf_path, "asistencia_{$date}.pdf", ['disk' => 'public']);
                }
            });
            $report->update(['sent_at' => now()]);
        } catch (\Exception $e) {
            Log::error("Error enviando email reporte: " . $e->getMessage());
        }
    }
}