<?php

namespace Infrastructure\Persistence;

class WalletRepository {

    private $file;

    public function __construct() {
        $this->file = __DIR__ . '/../../../storage/wallets.json';
    }

    public function findByUserId($userId) {

    $wallets = $this->read();

    foreach ($wallets as $wallet) {
        if ($wallet['user_id'] == $userId) {

            return (object) [
                'user_id' => $wallet['user_id'],
                'balance' => (int) $wallet['balance']
            ];
        }
    }

    // ❌ IMPORTANT : NE PLUS FAIRE DE WALLET FANTÔME
    return null;
    }

    public function updateBalance($userId, $newBalance) {

        $wallets = $this->read();

        $found = false;

        foreach ($wallets as &$wallet) {
            if ($wallet['user_id'] == $userId) {
                $wallet['balance'] = $newBalance;
                $found = true;
            }
        }

        if (!$found) {
            $wallets[] = [
                'user_id' => $userId,
                'balance' => $newBalance
            ];
        }

        $this->write($wallets);
    }

    private function read() {
        if (!file_exists($this->file)) {
            return [];
        }

        return json_decode(file_get_contents($this->file), true) ?? [];
    }

    private function write($data) {
        file_put_contents($this->file, json_encode($data, JSON_PRETTY_PRINT));
    }
}