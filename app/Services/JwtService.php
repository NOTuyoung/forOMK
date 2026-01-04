<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public function __construct(
        private readonly string $secret,
        private readonly string $issuer
    ) {}

    /**
     * @return array<string,mixed>
     */
    public function decode(string $token): array
    {
        $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));

        $payload = json_decode(
            json_encode($decoded, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        // Минимальная проверка iss (в auth payload['iss'] = JWT_ISSUER)
        if (($payload['iss'] ?? null) !== $this->issuer) {
            throw new \RuntimeException('Invalid token issuer.');
        }

        return $payload;
    }
}
