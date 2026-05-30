<?php

declare(strict_types=1);

namespace Application\Services;

use Infrastructure\Ledger\LedgerStorage;
use Infrastructure\Persistence\WalletRepository;
use Core\Database;

class EscrowService
{
    private WalletRepository $repo;
    private LedgerStorage $ledger;

    public function __construct()
    {
        $this->repo = new WalletRepository();
        $this->ledger = new LedgerStorage();
    }

    /**
     * 🔒 CREATE ESCROW
     */
    public function create(string $from, string $to, int $amount): array
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $fromWallet = $this->repo->findForUpdate($from);

            if (!$fromWallet) {
                throw new \Exception("Sender wallet not found");
            }

            // 💸 Bloquer fonds
            $fromWallet->debit($amount);
            $this->repo->save($fromWallet);

            $escrowId = uniqid('escrow_', true);

            $escrow = [
                'id' => $escrowId,
                'from' => $from,
                'to' => $to,
                'amount' => $amount,
                'status' => 'pending',
                'created_at' => time()
            ];

            $this->storeEscrow($escrow);

            // 🧾 Ledger
            $this->ledger->addTransaction([
                'type' => 'escrow_create',
                'escrow_id' => $escrowId,
                'from' => $from,
                'to' => $to,
                'amount' => $amount
            ]);

            $db->commit();

            return $escrow;

        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * ✅ RELEASE ESCROW
     */
    public function release(string $escrowId): array
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $escrow = $this->getEscrow($escrowId);

            if (!$escrow || $escrow['status'] !== 'pending') {
                throw new \Exception("Invalid escrow");
            }

            $toWallet = $this->repo->findForUpdate($escrow['to']);

            if (!$toWallet) {
                $toWallet = $this->repo->create($escrow['to'], 0);
            }

            // 💰 transfert
            $toWallet->credit($escrow['amount']);
            $this->repo->save($toWallet);

            // update escrow
            $escrow['status'] = 'released';
            $this->updateEscrow($escrow);

            // 🧾 ledger
            $this->ledger->addTransaction([
                'type' => 'escrow_release',
                'escrow_id' => $escrowId,
                'from' => $escrow['from'],
                'to' => $escrow['to'],
                'amount' => $escrow['amount']
            ]);

            $db->commit();

            return $escrow;

        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * ❌ CANCEL ESCROW
     */
    public function cancel(string $escrowId): array
    {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $escrow = $this->getEscrow($escrowId);

            if (!$escrow || $escrow['status'] !== 'pending') {
                throw new \Exception("Invalid escrow");
            }

            $fromWallet = $this->repo->findForUpdate($escrow['from']);

            // 🔁 remboursement
            $fromWallet->credit($escrow['amount']);
            $this->repo->save($fromWallet);

            $escrow['status'] = 'cancelled';
            $this->updateEscrow($escrow);

            // 🧾 ledger
            $this->ledger->addTransaction([
                'type' => 'escrow_cancel',
                'escrow_id' => $escrowId,
                'from' => $escrow['from'],
                'to' => $escrow['to'],
                'amount' => $escrow['amount']
            ]);

            $db->commit();

            return $escrow;

        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // =========================
    // 📦 STORAGE (JSON simple)
    // =========================

    private function getStoragePath(): string
    {
        return __DIR__ . '/../../storage/escrow.json';
    }

    private function loadAll(): array
    {
        $path = $this->getStoragePath();

        if (!file_exists($path)) {
            file_put_contents($path, json_encode([]));
        }

        return json_decode(file_get_contents($path), true) ?? [];
    }

    private function storeEscrow(array $escrow): void
    {
        $all = $this->loadAll();
        $all[$escrow['id']] = $escrow;

        file_put_contents($this->getStoragePath(), json_encode($all, JSON_PRETTY_PRINT));
    }

    private function getEscrow(string $id): ?array
    {
        $all = $this->loadAll();
        return $all[$id] ?? null;
    }

    private function updateEscrow(array $escrow): void
    {
        $all = $this->loadAll();
        $all[$escrow['id']] = $escrow;

        file_put_contents($this->getStoragePath(), json_encode($all, JSON_PRETTY_PRINT));
    }
}