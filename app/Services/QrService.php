<?php

namespace App\Services;

use App\Models\Employee;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class QrService
{
    // ── Generar token + URL firmada + imagen QR ───────────────

    public function generateForEmployee(Employee $employee): Employee
    {
        // 1. Generar token único
        $token = $this->generateUniqueToken();

        // 2. Construir URL firmada con HMAC
        $url = $this->buildSignedUrl($token);

        // 3. Generar imagen PNG del QR
        $imagePath = $this->generateQrImage($token, $url, $employee);

        // 4. Actualizar empleado
        $employee->update([
            'qr_token'        => $token,
            'qr_url'          => $url,
            'qr_image_path'   => $imagePath,
            'qr_generated_at' => now(),
            'qr_invalidated_at' => null,
        ]);

        return $employee->fresh();
    }

    // ── Regenerar QR (invalida el anterior) ──────────────────

    public function regenerateForEmployee(Employee $employee): Employee
    {
        // Eliminar imagen anterior si existe
        if ($employee->qr_image_path) {
            Storage::disk('public')->delete($employee->qr_image_path);
        }

        return $this->generateForEmployee($employee);
    }

    // ── Validar token QR recibido del lector ─────────────────

    public function validateToken(string $token): array
    {
        // Buscar empleado por token
        $employee = Employee::withoutGlobalScope('company')
                            ->where('qr_token', $token)
                            ->with(['company', 'shift'])
                            ->first();

        if (!$employee) {
            return ['valid' => false, 'error' => 'QR no reconocido.', 'code' => 404];
        }

        if (!$employee->active) {
            return ['valid' => false, 'error' => 'Empleado inactivo.', 'code' => 403];
        }

        if (!is_null($employee->qr_invalidated_at)) {
            return ['valid' => false, 'error' => 'QR invalidado. Solicite uno nuevo.', 'code' => 403];
        }

        return ['valid' => true, 'employee' => $employee];
    }

    // ── Validar URL firmada completa ──────────────────────────

    public function validateSignedUrl(string $url): array
    {
        $parsed = parse_url($url);
        parse_str($parsed['query'] ?? '', $params);

        $token     = $params['token']     ?? null;
        $signature = $params['signature'] ?? null;

        if (!$token || !$signature) {
            return ['valid' => false, 'error' => 'URL malformada.', 'code' => 400];
        }

        // Verificar firma HMAC
        $expectedSig = $this->signToken($token);
        if (!hash_equals($expectedSig, $signature)) {
            return ['valid' => false, 'error' => 'Firma QR inválida.', 'code' => 401];
        }

        return $this->validateToken($token);
    }

    // ── Invalidar QR al desactivar empleado ──────────────────

    public function invalidate(Employee $employee): void
    {
        $employee->update(['qr_invalidated_at' => now()]);
    }

    // ── Privados ──────────────────────────────────────────────

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::random(40);
        } while (Employee::withoutGlobalScope('company')
                         ->where('qr_token', $token)->exists());

        return $token;
    }

    private function signToken(string $token): string
    {
        return hash_hmac('sha256', $token, config('app.qr_signing_secret', env('QR_SIGNING_SECRET')));
    }

    private function buildSignedUrl(string $token): string
    {
        $signature = $this->signToken($token);
        return url("/api/v1/scan?token={$token}&signature={$signature}");
    }

    private function generateQrImage(string $token, string $url, Employee $employee): string
    {
        $writer = new PngWriter();

        $qrCode = new QrCode(
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 400,
            margin: 20,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(0, 0, 0),
            backgroundColor: new Color(255, 255, 255),
        );

        $result = $writer->write($qrCode);

        // Ruta: qr/{company_id}/{employee_id}.png
        $directory = "qr/{$employee->company_id}";
        $filename  = "{$directory}/{$employee->id}.png";

        Storage::disk('public')->put($filename, $result->getString());

        return $filename;
    }
}