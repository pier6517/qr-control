<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Services\QrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeController extends Controller
{
    public function __construct(private QrService $qrService) {}

    public function index(Request $request): JsonResponse
    {
        $employees = Employee::with(['shift', 'company'])
            ->when($request->area,     fn($q) => $q->byArea($request->area))
            ->when($request->shift_id, fn($q) => $q->byShift($request->shift_id))
            ->when($request->search,   fn($q) => $q->where(function($q) use ($request) {
                $q->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('dni', 'like', "%{$request->search}%")
                  ->orWhere('internal_id', 'like', "%{$request->search}%");
            }))
            ->when(isset($request->active), fn($q) => $q->where('active', $request->boolean('active')))
            ->orderBy('full_name')
            ->paginate($request->per_page ?? 15);

        return response()->json($employees);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Si no es super admin, forzar company_id del usuario
        if (!auth()->user()->isSuperAdmin()) {
            $data['company_id'] = auth()->user()->company_id;
        }

        $employee = Employee::create($data);

        // Generar QR automáticamente
        $employee = $this->qrService->generateForEmployee($employee);

        return response()->json([
            'message'  => 'Empleado creado correctamente.',
            'employee' => $employee->load(['shift', 'company']),
        ], 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json($employee->load(['shift', 'company', 'todayAttendances']));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): JsonResponse
    {
        $wasActive = $employee->active;
        $employee->update($request->validated());

        // Si se desactivó el empleado, invalidar QR
        if ($wasActive && !$employee->active) {
            $this->qrService->invalidate($employee);
        }

        return response()->json([
            'message'  => 'Empleado actualizado.',
            'employee' => $employee->fresh()->load(['shift', 'company']),
        ]);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $this->qrService->invalidate($employee);
        $employee->update(['active' => false]);
        $employee->delete();

        return response()->json(['message' => 'Empleado desactivado correctamente.']);
    }
     public function qr(Employee $employee): JsonResponse
{
    if (!$employee->qr_image_path || !Storage::disk('public')->exists($employee->qr_image_path)) {
        $employee = $this->qrService->generateForEmployee($employee);
    }

    return response()->json([
        'qr_url'       => $employee->qr_url,
        'qr_image_url' => $employee->qr_image_url,
    ]);
}



    public function downloadQr(Employee $employee): mixed
    {
        if (!$employee->qr_image_path || !Storage::disk('public')->exists($employee->qr_image_path)) {
            // Regenerar si no existe
            $employee = $this->qrService->generateForEmployee($employee);
        }

        return Storage::disk('public')->download(
            $employee->qr_image_path,
            "QR-{$employee->internal_id}-{$employee->full_name}.png"
        );
    }

    public function regenerateQr(Employee $employee): JsonResponse
    {
        $employee = $this->qrService->regenerateForEmployee($employee);

        return response()->json([
            'message'       => 'QR regenerado correctamente.',
            'qr_url'        => $employee->qr_url,
            'qr_image_url'  => $employee->qr_image_url,
        ]);
    }
}