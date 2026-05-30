<?php

declare(strict_types=1);

namespace Infrastructure\Security;

use Domain\Ledger\Ledger;

class FraudGuard
{
    private Ledger $ledger;

    public function __construct(Ledger $ledger)
    {
        $this->ledger = $ledger;
    }

    /**
     * 🚨 Validation globale transaction
     */
    public function validate(string $from, string $to, int $amount): void
    {
        if ($this->isSelfTransfer($from, $to)) {
            throw new \Exception('Fraud detected: self transfer');
        }

        if ($this->isMicroSpam($from, $amount)) {
            throw new \Exception('Fraud detected: micro transaction spam');
        }

        if ($this->isWashTrading($from, $to)) {
            throw new \Exception('Fraud detected: wash trading');
        }
    }

    /**
     * 🔁 Auto transfert
     */
    private function isSelfTransfer(string $from, string $to): bool
    {
        return $from === $to;
    }

    /**
     * 🐜 Spam micro-transactions
     */
    private function isMicroSpam(string $userId, int $amount): bool
    {
        if ($amount > 5) {
            return false;
        }

        $recent = $this->getRecentTransactions($userId, 60); // 60 sec

        return count($recent) > 5;
    }

    /**
     * 🔄 Wash trading (A ↔ B ↔ A)
     */
    private function isWashTrading(string $from, string $to): bool
    {
        $ledger = $this->ledger->all();

        $count = 0;

        foreach (array_reverse($ledger) as $tx) {
            if (
                ($tx['from'] === $to && $tx['to'] === $from) ||
                ($tx['from'] === $from && $tx['to'] === $to)
            ) {
                $count++;
            }

            if ($count >= 3) {
                return true;
            }
        }

        return false;
    }

    /**
     * ⏱️ Transactions récentes
     */
    private function getRecentTransactions(string $userId, int $seconds): array
    {
        $now = time();
        $results = [];

        foreach ($this->ledger->all() as $tx) {
            $timestamp = strtotime($tx['timestamp']);

            if (
                $timestamp >= ($now - $seconds) &&
                ($tx['from'] === $userId || $tx['to'] === $userId)
            ) {
                $results[] = $tx;
            }
        }

        return $results;
    }
}