<?php

declare(strict_types=1);

namespace Interfaces\Http\Controllers;

use Application\Services\FederationService;
use Infrastructure\Persistence\FederationRepository;

class FederationController
{
    private FederationService $service;

    public function __construct()
    {
        $this->service = new FederationService(
            new FederationRepository(__DIR__ . '/../../../../storage')
        );
    }

    public function register(array $req): array
    {
        $body = $req['body'];

        return $this->service->registerNode(
            $body['id'],
            $body['url'],
            $body['public_key']
        );
    }

    public function nodes(): array
    {
        return $this->service->getNodes();
    }

    public function sync(): array
    {
        return $this->service->sync();
    }
}