<?php

declare(strict_types=1);

namespace Infrastructure\Security;

class RateLimiter
{
    private int $limit = 60;
    private int $window = 60; // secondes

    /**
     * Vérifie si l'IP peut faire une requête
     */
    public function check(string $ip): bool
    {
        $file = $this->getFilePath($ip);

        $data = [
            'count' => 0,
            'time' => time()
        ];

        if (file_exists($file)) {
            $content = file_get_contents($file);
            $decoded = json_decode($content, true);

            if (is_array($decoded)) {
                $data = $decoded;
            }
        }

        // reset fenêtre
        if (time() - $data['time'] > $this->window) {
            $data = [
                'count' => 0,
                'time' => time()
            ];
        }

        $data['count']++;

        file_put_contents($file, json_encode($data));

        return $data['count'] <= $this->limit;
    }

    /**
     * Génère chemin cache
     */
    private function getFilePath(string $ip): string
    {
        $safeIp = preg_replace('/[^a-zA-Z0-9]/', '_', $ip);

        return __DIR__ . '/../../../storage/cache/' . md5($safeIp) . '.json';
    }
}