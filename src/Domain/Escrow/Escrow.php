<?php

namespace Domain\Escrow;

use Domain\Ledger\Ledger;

class Escrow
{
    private string $storagePath;
    private Ledger $ledger;

    public function __construct(Ledger $ledger, string $storagePath = null)
    {
        $this->ledger = $ledger;

        $this->storagePath = $storagePath
            ?? __DIR__ . '/../../../storage/escrows.json';

        if (!file_exists($this->storagePath)) {
            file_put_contents($this->storagePath, json_encode([]));
        }
    }

    private function load(): array
    {
        return json_decode(file_get_contents($this->storagePath), true) ?? [];
    }

    private function save(array $data): void
    {
        file_put_contents($this->storagePath, json_encode($data, JSON_PRETTY_PRINT));
    }

    /**
     * 🔒 CREATE ESCROW
     */
    public function create(string $from, string $to, float $amount): array
    {
        if (!$this->ledger->canTransfer($from, $amount)) {
            throw new \Exception('Insufficient funds');
        }

        // 🔥 bloquer les fonds (vers ESCROW)
        $this->ledger->addTransaction($from, 'ESCROW', $amount);

        $escrows = $this->load();

        $id = uniqid('escrow_', true);

        $escrow = [
            'id' => $id,
            'from' => $from,
            'to' => $to,
            'amount' => $amount,
            'status' => 'pending',
            'created_at' => time()
        ];

        $escrows[$id] = $escrow;

        $this->save($escrows);

        return $escrow;
    }

    /**
     * ✅ RELEASE ESCROW
     */
    public function release(string $id): array
    {
        $escrows = $this->load();

        if (!isset($escrows[$id])) {
            throw new \Exception('Escrow not found');
        }

        $escrow = $escrows[$id];

        if ($escrow['status'] !== 'pending') {
            throw new \Exception('Invalid status');
        }

        // 🔥 transfert final
        $this->ledger->addTransaction('ESCROW', $escrow['to'], $escrow['amount']);

        $escrow['status'] = 'released';
        $escrows[$id] = $escrow;

        $this->save($escrows);

        return $escrow;
    }

    /**
     * ❌ CANCEL ESCROW
     */
    public function cancel(string $id): array
    {
        $escrows = $this->load();

        if (!isset($escrows[$id])) {
            throw new \Exception('Escrow not found');
        }

        $escrow = $escrows[$id];

        if ($escrow['status'] !== 'pending') {
            throw new \Exception('Invalid status');
        }

        // 🔥 remboursement
        $this->ledger->addTransaction('ESCROW', $escrow['from'], $escrow['amount']);

        $escrow['status'] = 'cancelled';
        $escrows[$id] = $escrow;

        $this->save($escrows);

        return $escrow;
    }

    public function all(): array
    {
        return $this->load();
    }
}