<?php

declare(strict_types=1);

namespace Infrastructure\Ledger;

use Domain\Wallet\Wallet;

class LedgerStorage
{
    private string $ledgerPath;
    private array $ledger = [];

    public function __construct(string $path = null)
    {
        $this->ledgerPath = $path ?? __DIR__ . '/../../storage/ledger/ledger.json';

        if (!file_exists($this->ledgerPath)) {
            file_put_contents($this->ledgerPath, json_encode([]));
        }

        $this->ledger = json_decode(file_get_contents($this->ledgerPath), true) ?? [];
    }

    /**
     * 🔹 Retourne tout le ledger
     */
    public function getLedger(): array
    {
        return $this->ledger;
    }

    /**
     * 🔹 Ajoute une transaction dans le ledger
     */
    public function addTransaction(array $tx): void
    {
        $tx['timestamp'] = time();
        $tx['hash'] = $this->calculateHash($tx);

        // hash previous transaction
        $tx['prev_hash'] = end($this->ledger)['hash'] ?? null;

        $this->ledger[] = $tx;

        file_put_contents($this->ledgerPath, json_encode($this->ledger, JSON_PRETTY_PRINT));
    }

    /**
     * 🔹 Calcule hash SHA256 d'une transaction
     */
    private function calculateHash(array $tx): string
    {
        $data = $tx['from'] . $tx['to'] . $tx['amount'] . ($tx['timestamp'] ?? '') . ($tx['prev_hash'] ?? '');
        return hash('sha256', $data);
    }
}