<?php

namespace Application\Services;

class TransactionService
{
    private string $walletFile;
    private string $ledgerFile;

    public function __construct()
    {
        $this->walletFile = STORAGE_PATH . '/wallets.json';
        $this->ledgerFile = STORAGE_PATH . '/ledger/ledger.json';
    }

    public function transfer(int $from, int $to, int $amount): array
    {
        if ($amount <= 0) {
            throw new \Exception("Invalid amount");
        }

        $wallets = $this->loadWallets();

        if (!isset($wallets[$from])) {
            throw new \Exception("Sender wallet not found");
        }

        if (!isset($wallets[$to])) {
            throw new \Exception("Receiver wallet not found");
        }

        if ($wallets[$from]['balance'] < $amount) {
            throw new \Exception("Insufficient funds");
        }

        // ===============================
        // 💰 TRANSFER
        // ===============================
        $wallets[$from]['balance'] -= $amount;
        $wallets[$to]['balance'] += $amount;

        $this->saveWallets($wallets);

        // ===============================
        // 📜 LEDGER (IMMUTABLE LOG)
        // ===============================
        $tx = $this->logTransaction($from, $to, $amount);

        return $tx;
    }

    // ===============================
    // 📜 LEDGER
    // ===============================

    private function logTransaction(int $from, int $to, int $amount): array
    {
        $ledger = $this->loadLedger();

        $tx = [
            'id' => uniqid('tx_', true),
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'timestamp' => date('c') // ISO 8601
        ];

        $ledger[] = $tx;

        file_put_contents(
            $this->ledgerFile,
            json_encode($ledger, JSON_PRETTY_PRINT),
            LOCK_EX
        );

        return $tx;
    }

    public function getHistory(int $userId): array
    {
        $ledger = $this->loadLedger();

        return array_values(array_filter($ledger, function ($tx) use ($userId) {
            return $tx['from'] === $userId || $tx['to'] === $userId;
        }));
    }

    private function loadLedger(): array
    {
        if (!file_exists($this->ledgerFile)) {
            return [];
        }

        return json_decode(file_get_contents($this->ledgerFile), true) ?? [];
    }

    // ===============================
    // 💰 WALLET STORAGE
    // ===============================

    private function loadWallets(): array
    {
        if (!file_exists($this->walletFile)) {
            return [];
        }

        return json_decode(file_get_contents($this->walletFile), true) ?? [];
    }

    private function saveWallets(array $wallets): void
    {
        file_put_contents(
            $this->walletFile,
            json_encode($wallets, JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }
}