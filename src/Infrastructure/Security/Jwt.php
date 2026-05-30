<?php

namespace Infrastructure\Security;

class Jwt
{
    private string $secret;

    public function __construct(?string $secret = null)
    {
        $this->secret = $secret ?? $this->resolveSecret();
    }

    private function resolveSecret(): string
    {
        // 1. ENV (prioritaire)
        if (!empty(getenv('JEU_JWT_SECRET'))) {
            return getenv('JEU_JWT_SECRET');
        }

        // 2. fichier externe (optionnel)
        $file = '/var/www/jeu-core/token.txt';
        if (file_exists($file)) {
            $value = trim(file_get_contents($file));
            if (!empty($value)) {
                return $value;
            }
        }

        // 3. fallback sécurisé minimal (NE PAS PROD LONG TERME)
        return 'jeu_fallback_secret_change_me';
    }

    public function encode(array $payload): string
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode($payload));

        $signature = hash_hmac('sha256', "$header.$payload", $this->secret, true);
        $signature = base64_encode($signature);

        return "$header.$payload.$signature";
    }

    public function decode(string $jwt): ?array
    {
        $parts = explode('.', $jwt);

        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;

        $valid = base64_encode(
            hash_hmac('sha256', "$header.$payload", $this->secret, true)
        );

        if (!hash_equals($valid, $signature)) {
            return null;
        }

        return json_decode(base64_decode($payload), true);
    }
}