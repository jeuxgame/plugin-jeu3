<?php

declare(strict_types=1);

namespace Domain\Governance;

class Proposal
{
    public string $id;
    public string $title;
    public string $description;
    public string $creator;
    public int $createdAt;
    public int $expiresAt;

    public function __construct(
        string $id,
        string $title,
        string $description,
        string $creator,
        int $durationSeconds = 86400 // 24h
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->creator = $creator;
        $this->createdAt = time();
        $this->expiresAt = $this->createdAt + $durationSeconds;
    }

    public function isActive(): bool
    {
        return time() < $this->expiresAt;
    }
}