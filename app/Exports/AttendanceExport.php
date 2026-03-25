<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class AttendanceExport
{
    public function __construct(private array $data) {}

    public function generate(string $path): void
    {
        $spreadsheet = new Spreadsheet();

        // Hoja 1 - Resumen
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Resumen');
        $this->buildSummarySheet($sheet1);

        // Hoja 2 - Detalle
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Detalle');
        $this->buildDetailSheet($sheet2);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
    }

    private function buildSummarySheet($sheet): void
    {
        $summary = $this->data['summary'] ?? [];

        // Encabezado
        $sheet->setCellValue('A1', 'QR Control - Reporte de Asistencia');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Datos con claves correctas del ReportService
        $rows = [
            ['Empresa',         $summary['company_name']    ?? ''],
            ['Fecha',           $summary['date_label']      ?? ''],
            ['Total empleados', $summary['total']           ?? 0],
            ['Presentes',       $summary['present']         ?? 0],
            ['Ausentes',        $summary['absent']          ?? 0],
            ['Tardanzas',       $summary['late']            ?? 0],
            ['Sin registro',    $summary['no_record']       ?? 0],
            ['% Asistencia',    ($summary['attendance_pct'] ?? 0) . '%'],
            ['% Puntualidad',   ($summary['punctuality_pct'] ?? 0) . '%'],
        ];

        $row = 3;
        foreach ($rows as [$label, $value]) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", $value);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('EBF0F7');
            $row++;
        }

        $sheet->getColumnDimension('A')->setWidth(25);
        $sheet->getColumnDimension('B')->setWidth(30);
    }

    private function buildDetailSheet($sheet): void
    {
        $headers = ['ID Interno', 'Nombre', 'Area', 'Cargo', 'Turno', 'Hora Entrada', 'Hora Salida', 'Estado', 'Tardanza'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue("{$col}1", $header);
            $sheet->getStyle("{$col}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $col++;
        }

        $row = 2;
        foreach ($this->data['details'] ?? [] as $detail) {
            $sheet->setCellValue("A{$row}", $detail['internal_id']  ?? '');
            $sheet->setCellValue("B{$row}", $detail['full_name']    ?? '');
            $sheet->setCellValue("C{$row}", $detail['area']         ?? '');
            $sheet->setCellValue("D{$row}", $detail['position']     ?? '');
            $sheet->setCellValue("E{$row}", $detail['shift_name']   ?? '');
            $sheet->setCellValue("F{$row}", $detail['entry_time']   ?? '-');
            $sheet->setCellValue("G{$row}", $detail['exit_time']    ?? '-');
            $sheet->setCellValue("H{$row}", $detail['status_label'] ?? '');
            $sheet->setCellValue("I{$row}", $detail['delay_text']   ?? '-');

            // Color de fila según estado
            $statusColors = [
                'late'      => 'FEF3C7',
                'present'   => 'D1FAE5',
                'absent'    => 'FEE2E2',
                'no_record' => 'F3F4F6',
            ];
            $status = $detail['status'] ?? '';
            if (isset($statusColors[$status])) {
                $sheet->getStyle("A{$row}:I{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($statusColors[$status]);
            }

            $row++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }
}