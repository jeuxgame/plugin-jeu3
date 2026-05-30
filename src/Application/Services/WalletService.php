<?php

namespace Application\Services;

class WalletService
{
    private string $file;

    public function __construct()
    {
        $this->file = STORAGE_PATH . '/wallets.json';
    }

    public function getWallet(int $userId): array
    {
        if (!file_exists($this->file)) {
            return $this->createEmptyWallet($userId);
        }

        $data = json_decode(file_get_contents($this->file), true);

        if (!isset($data[$userId])) {
            return $this->createEmptyWallet($userId);
        }

        return $data[$userId];
    }

    private function createEmptyWallet(int $userId): array
    {
        return [
            'user_id' => $userId,
            'balance' => 0
        ];
    }
}