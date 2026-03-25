<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; color: #333;">
    <h2 style="color: #1E3A5F;">Reporte Diario de Asistencia</h2>
    <p>Estimado administrador,</p>
    <p>Se adjunta el reporte de asistencia del día <strong>{{ $date }}</strong> para <strong>{{ $company->name }}</strong>.</p>
    <p>El reporte incluye:</p>
    <ul>
        <li>Archivo Excel con resumen y detalle completo</li>
        <li>Archivo PDF para impresión</li>
    </ul>
    <p style="color: #999; font-size: 12px;">Este es un correo automático generado por Sistema QR Control.</p>
</body>
</html>