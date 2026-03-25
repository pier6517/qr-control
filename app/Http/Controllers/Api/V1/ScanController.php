<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\QrService;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ScanController extends Controller
{
    public function __construct(
        private QrService        $qrService,
        private AttendanceService $attendanceService
    ) {}

    public function scan(Request $request): JsonResponse
    {
        $token = $request->input('token');

        if (!$token) {
            return response()->json(['message' => 'Token QR requerido.'], 400);
        }

        // Validar token
        $validation = $this->qrService->validateToken($token);

        if (!$validation['valid']) {
            return response()->json([
                'message' => $validation['error'],
                'success' => false,
            ], $validation['code']);
        }

        $employee = $validation['employee'];

        // Registrar asistencia
        $result = $this->attendanceService->processQrScan(
            employee: $employee,
            token:    $token,
            ip:       $request->ip()
        );

        return response()->json($result, 200);
    }
}