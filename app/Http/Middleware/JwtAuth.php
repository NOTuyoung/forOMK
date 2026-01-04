<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class JwtAuth
{
    public function __construct(
        private readonly JwtService $jwt
    ) {}

    public function handle(Request $request, Closure $next)
    {
        

        $header = $request->header('Authorization');

        if (!$header || !str_starts_with($header, 'Bearer ')) {
            throw ValidationException::withMessages(['token' => 'Отсутствует Bearer токен.']);
        }

        $token = trim(substr($header, 7));

        try {
            $payload = $this->jwt->decode($token);

            $userId = (int) ($payload['sub'] ?? 0);
            if ($userId <= 0) {
                throw ValidationException::withMessages(['token' => 'Некорректный токен (sub).']);
            }

            $roles = is_array($payload['roles'] ?? null) ? $payload['roles'] : [];
            $permissions = is_array($payload['permissions'] ?? null) ? $payload['permissions'] : [];

            // В catalog НЕ тянем пользователя из auth БД — используем payload
            $user = new GenericUser([
                'id' => $userId,
                'roles' => $roles,
                'permissions' => $permissions,
                'email' => $payload['email'] ?? null,
                'phone' => $payload['phone'] ?? null,
            ]);

            Auth::setUser($user);

            $request->attributes->set('jwt_payload', $payload);
            $request->attributes->set('auth_user_id', $userId);
            $request->attributes->set('auth_roles', $roles);
            $request->attributes->set('auth_permissions', $permissions);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['token' => 'Неверный или истёкший access токен.']);
        }

        return $next($request);
    }
}
