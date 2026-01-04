<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RequireRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = auth()->user();

        $roles = is_array($user?->roles ?? null) ? $user->roles : [];

        if (!in_array($role, $roles, true)) {
            throw ValidationException::withMessages([
                'auth' => "Недостаточно прав. Требуется роль: {$role}",
            ]);
        }

        return $next($request);
    }
}
