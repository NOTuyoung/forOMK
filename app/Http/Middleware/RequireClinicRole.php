<?php

namespace App\Http\Middleware;

use App\Models\ClinicUserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RequireClinicRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $clinicId = $request->route('clinic')?->id
            ?? (int) $request->route('clinic')
            ?? (int) $request->input('clinic_id');

        if ($clinicId <= 0) {
            throw ValidationException::withMessages([
                'clinic' => 'clinic_id не найден в маршруте.',
            ]);
        }

        $userId = (int) auth()->id();
        if ($userId <= 0) {
            throw ValidationException::withMessages([
                'auth' => 'Пользователь не определён.',
            ]);
        }

        $hasRole = ClinicUserRole::query()
            ->where('clinic_id', $clinicId)
            ->where('user_id', $userId)
            ->where('role', $role)
            ->where('is_active', true)
            ->exists();

        if (!$hasRole) {
            throw ValidationException::withMessages([
                'auth' => "Недостаточно прав в клинике. Требуется роль: {$role}",
            ]);
        }

        return $next($request);
    }
}
