<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #333; }
        h1   { color: #1E3A5F; font-size: 18px; margin-bottom: 5px; }
        h2   { color: #2E75B6; font-size: 14px; margin: 15px 0 8px; }
        .header  { border-bottom: 3px solid #1E3A5F; padding-bottom: 10px; margin-bottom: 15px; }
        .summary { background: #F0F4F8; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .kpi     { display: inline-block; margin-right: 20px; text-align: center; }
        .kpi-num { font-size: 24px; font-weight: bold; color: #1E3A5F; }
        .kpi-lbl { font-size: 10px; color: #666; }
        table    { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th       { background: #1E3A5F; color: white; padding: 6px 8px; text-align: left; font-size: 11px; }
        td       { padding: 5px 8px; border-bottom: 1px solid #E0E0E0; font-size: 11px; }
        tr:nth-child(even) td { background: #F8FBFE; }
        .badge-present  { color: #27AE60; font-weight: bold; }
        .badge-late     { color: #E67E22; font-weight: bold; }
        .badge-absent   { color: #E74C3C; font-weight: bold; }
        .badge-norecord { color: #999; }
        .footer { margin-top: 20px; font-size: 10px; color: #999; border-top: 1px solid #EEE; padding-top: 8px; }
    </style>
</head>
<body>

<div class="header">
    <h1>{{ $summary['company_name'] }}</h1>
    <p>Reporte de Asistencia — {{ $date->format('d/m/Y') }}</p>
</div>

<div class="summary">
    <div class="kpi">
        <div class="kpi-num">{{ $summary['total'] }}</div>
        <div class="kpi-lbl">TOTAL</div>
    </div>
    <div class="kpi">
        <div class="kpi-num" style="color:#27AE60">{{ $summary['present'] }}</div>
        <div class="kpi-lbl">PRESENTES</div>
    </div>
    <div class="kpi">
        <div class="kpi-num" style="color:#E74C3C">{{ $summary['absent'] }}</div>
        <div class="kpi-lbl">AUSENTES</div>
    </div>
    <div class="kpi">
        <div class="kpi-num" style="color:#E67E22">{{ $summary['late'] }}</div>
        <div class="kpi-lbl">TARDANZAS</div>
    </div>
    <div class="kpi">
        <div class="kpi-num">{{ $summary['attendance_pct'] }}%</div>
        <div class="kpi-lbl">ASISTENCIA</div>
    </div>
</div>

<h2>Detalle por Empleado</h2>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Área</th>
            <th>Turno</th>
            <th>Entrada</th>
            <th>Salida</th>
            <th>Estado</th>
            <th>Retraso</th>
        </tr>
    </thead>
    <tbody>
        @foreach($details as $d)
        <tr>
            <td>{{ $d['internal_id'] }}</td>
            <td>{{ $d['full_name'] }}</td>
            <td>{{ $d['area'] }}</td>
            <td>{{ $d['shift_name'] }}</td>
            <td>{{ $d['entry_time'] }}</td>
            <td>{{ $d['exit_time'] }}</td>
            <td class="badge-{{ $d['status'] }}">{{ $d['status_label'] }}</td>
            <td>{{ $d['delay_text'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="footer">
    Generado automáticamente el {{ $generated->format('d/m/Y H:i:s') }} — Sistema QR Control
</div>

</body>
</html>