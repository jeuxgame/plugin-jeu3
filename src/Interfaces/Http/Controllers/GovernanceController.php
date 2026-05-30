<?php

declare(strict_types=1);

namespace Interfaces\Http\Controllers;

use Application\Services\GovernanceService;
use Infrastructure\Persistence\GovernanceRepository;
use Infrastructure\Persistence\ReputationRepository;

class GovernanceController
{
    private GovernanceService $service;

    public function __construct()
    {
        $this->service = new GovernanceService(
            new GovernanceRepository(__DIR__ . '/../../../../storage'),
            new ReputationRepository()
        );
    }

    public function create(array $req): array
    {
        $user = $req['user'];

        return $this->service->createProposal(
            $user['sub'],
            $req['body']['title'],
            $req['body']['description']
        );
    }

    public function vote(array $req): array
    {
        $user = $req['user'];

        return $this->service->vote(
            $user['sub'],
            $req['body']['proposal_id'],
            (bool)$req['body']['choice']
        );
    }

    public function results(array $req): array
    {
        return $this->service->getResults(
            $req['get']['proposal_id']
        );
    }
}