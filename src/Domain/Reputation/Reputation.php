<?php

declare(strict_types=1);

namespace Domain\Reputation;

class Reputation
{
    private string $userId;
    private int $score;
    private int $transactions;
    private int $volume;

    public function __construct(
        string $userId,
        int $score = 0,
        int $transactions = 0,
        int $volume = 0
    ) {
        $this->userId = $userId;
        $this->score = $score;
        $this->transactions = $transactions;
        $this->volume = $volume;
    }

    public function updateFromTransaction(int $amount): void
    {
        $this->transactions++;
        $this->volume += $amount;

        // 🔥 formule simple (évolutive)
        $this->score += intval(log(1 + $amount));
    }

    public function penalize(int $points): void
    {
        $this->score -= $points;
    }

    public function getScore(): int
    {
        return max(0, $this->score);
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'score' => $this->getScore(),
            'transactions' => $this->transactions,
            'volume' => $this->volume
        ];
    }
}