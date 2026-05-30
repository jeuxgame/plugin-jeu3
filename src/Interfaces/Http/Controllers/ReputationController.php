<?php

declare(strict_types=1);

namespace Interfaces\Http\Controllers;

use Application\Services\ReputationService;
use Throwable;

class ReputationController
{
    private ReputationService $service;

    public function __construct()
    {
        $this->service = new ReputationService();
    }

    public function getScore(array $request): array
    {
        try {
            $user = $request['user'];

            if (!$user) {
                return ['error' => 'Unauthorized'];
            }

            $rep = $this->service->get($user['sub']);

            return $rep->toArray();

        } catch (Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }
}