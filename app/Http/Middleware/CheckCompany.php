<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckCompany
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        // Super admin puede acceder a todo
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Verificar que el company_id del request coincide con el del usuario
        $companyId = $request->route('company') ?? $request->input('company_id');

        if ($companyId && (int)$companyId !== (int)$user->company_id) {
            return response()->json(['message' => 'Acceso denegado a esta empresa.'], 403);
        }

        return $next($request);
    }
}