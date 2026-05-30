<?php

declare(strict_types=1);

namespace Domain\Wallet;

class Wallet
{
    private int $userId;
    private float $balance;
    private string $currency;

    public function __construct(int $userId, float $balance, string $currency)
    {
        $this->userId = $userId;
        $this->balance = $balance;
        $this->currency = $currency;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getBalance(): float
    {
        return $this->balance;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }
}