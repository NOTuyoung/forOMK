<?php

namespace App\Http\Middleware;

use App\Models\ClinicUserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RequireClinicAnyRole
{
    public function handle(Request $request, Closure $next, string $rolesCsv)
    {
        $clinicId = $request->route('clinic')?->id
            ?? (int) $request->route('clinic')
            ?? (int) $request->input('clinic_id');

        if ($clinicId <= 0) {
            throw ValidationException::withMessages(['clinic' => 'clinic_id не найден.']);
        }

        $userId = (int) auth()->id();
        if ($userId <= 0) {
            throw ValidationException::withMessages(['auth' => 'Пользователь не определён.']);
        }

        $roles = array_values(array_filter(array_map('trim', explode('|', $rolesCsv))));
        if (!$roles) {
            throw ValidationException::withMessages(['auth' => 'Роли не заданы.']);
        }

        $hasAny = ClinicUserRole::query()
            ->where('clinic_id', $clinicId)
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->whereIn('role', $roles)
            ->exists();

        if (!$hasAny) {
            throw ValidationException::withMessages([
                'auth' => 'Недостаточно прав в клинике.',
            ]);
        }

        return $next($request);
    }
}
