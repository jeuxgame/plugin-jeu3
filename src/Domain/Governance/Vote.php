<?php

declare(strict_types=1);

namespace Domain\Governance;

class Vote
{
    public string $proposalId;
    public string $userId;
    public bool $choice;
    public int $weight;

    public function __construct(
        string $proposalId,
        string $userId,
        bool $choice,
        int $weight
    ) {
        $this->proposalId = $proposalId;
        $this->userId = $userId;
        $this->choice = $choice;
        $this->weight = $weight;
    }
}