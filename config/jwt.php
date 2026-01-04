<?php

return [
    'secret' => env('JWT_SECRET', 'change-me'),
    'ttl_minutes' => (int) env('JWT_TTL_MINUTES', 15),
    'issuer' => env('JWT_ISSUER', 'auth-service'),
];
