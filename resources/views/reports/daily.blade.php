<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Asistencia</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; margin: 20px; }
        h1 { color: #1E3A5F; font-size: 16px; margin-bottom: 2px; }
        .subtitle { color: #666; font-size: 11px; margin-bottom: 15px; }
        .kpis { width: 100%; margin: 15px 0; border-collapse: collapse; }
        .kpi { background: #EBF0F7; padding: 10px; text-align: center; width: 20%; border: 3px solid white; }
        .kpi .value { font-size: 22px; font-weight: bold; color: #1E3A5F; }
        .kpi .label { font-size: 10px; color: #666; margin-top: 4px; }
        table.detail { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table.detail th { background: #1E3A5F; color: white; padding: 7px 8px; text-align: left; font-size: 11px; }
        table.detail td { padding: 6px 8px; border-bottom: 1px solid #eee; font-size: 11px; }
        tr:nth-child(even) { background: #F8FAFC; }
        .badge { padding: 2px 7px; border-radius: 10px; font-size: 10px; font-weight: bold; }
        .present  { background: #D1FAE5; color: #065F46; }
        .late     { background: #FEF3C7; color: #92400E; }
        .absent   { background: #FEE2E2; color: #991B1B; }
        .no_record { background: #F3F4F6; color: #374151; }
        .footer { margin-top: 20px; text-align: center; font-size: 10px; color: #999; }
    </style>
</head>
<body>
    <h1>Reporte de Asistencia — {{ $summary['company_name'] ?? '' }}</h1>
    <div class="subtitle">Fecha: {{ $summary['date_label'] ?? '' }}</div>

    <table class="kpis">
        <tr>
            <td class="kpi">
                <div class="value">{{ $summary['total'] ?? 0 }}</div>
                <div class="label">Total</div>
            </td>
            <td class="kpi">
                <div class="value">{{ $summary['present'] ?? 0 }}</div>
                <div class="label">Presentes</div>
            </td>
            <td class="kpi">
                <div class="value">{{ $summary['absent'] ?? 0 }}</div>
                <div class="label">Ausentes</div>
            </td>
            <td class="kpi">
                <div class="value">{{ $summary['late'] ?? 0 }}</div>
                <div class="label">Tardanzas</div>
            </td>
            <td class="kpi">
                <div class="value">{{ $summary['attendance_pct'] ?? 0 }}%</div>
                <div class="label">Asistencia</div>
            </td>
        </tr>
    </table>

    <table class="detail">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Area</th>
                <th>Cargo</th>
                <th>Turno</th>
                <th>Entrada</th>
                <th>Salida</th>
                <th>Estado</th>
                <th>Tardanza</th>
            </tr>
        </thead>
        <tbody>
            @foreach($details ?? [] as $detail)
            <tr>
                <td>{{ $detail['internal_id'] ?? '' }}</td>
                <td>{{ $detail['full_name'] ?? '' }}</td>
                <td>{{ $detail['area'] ?? '' }}</td>
                <td>{{ $detail['position'] ?? '' }}</td>
                <td>{{ $detail['shift_name'] ?? '' }}</td>
                <td>{{ $detail['entry_time'] ?? '-' }}</td>
                <td>{{ $detail['exit_time'] ?? '-' }}</td>
                <td>
                    <span class="badge {{ $detail['status'] ?? '' }}">
                        {{ $detail['status_label'] ?? '' }}
                    </span>
                </td>
                <td>{{ $detail['delay_text'] ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generado el {{ now()->timezone('America/Bogota')->format('d/m/Y H:i') }} — QR Control
    </div>
</body>
</html>