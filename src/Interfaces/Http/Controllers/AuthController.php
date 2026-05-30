<?php

namespace Interfaces\Http\Controllers;

use Core\Response;
use Infrastructure\Security\Jwt;

class AuthController
{
    public function token($request)
    {
        $body = $request->json();

        if (!isset($body['user_id'])) {
            return new Response([
                'status' => 'error',
                'error' => 'Missing user_id'
            ], 400);
        }

        $jwt = new Jwt();

        $token = $jwt->encode([
            'user_id' => intval($body['user_id']),
            'iat' => time(),
            'exp' => time() + 3600
        ]);

        return new Response([
            'status' => 'success',
            'token' => $token
        ]);
    }
}