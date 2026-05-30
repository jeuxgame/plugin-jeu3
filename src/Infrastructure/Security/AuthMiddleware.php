<?php

namespace Infrastructure\Security;

use Core\Request;
use Core\Response;

class AuthMiddleware
{
    private Jwt $jwt;

    public function __construct(Jwt $jwt)
    {
        $this->jwt = $jwt;
    }

    public function handle(Request $request): ?Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return new Response([
                'status' => 'error',
                'error' => 'Missing token'
            ], 401);
        }

        $payload = $this->jwt->decode($token);

        if (!$payload) {
            return new Response([
                'status' => 'error',
                'error' => 'Invalid token'
            ], 401);
        }

        // injection safe
        $request->user = (object) $payload;

        return null;
    }
}