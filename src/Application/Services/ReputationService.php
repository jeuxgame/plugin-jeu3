<?php

declare(strict_types=1);

namespace Application\Services;

use Infrastructure\Persistence\ReputationRepository;

class ReputationService
{
    private ReputationRepository $repo;

    public function __construct(ReputationRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * 🔍 Récupérer réputation utilisateur
     */
    public function get(string $userId): array
    {
        $rep = $this->repo->findByUserId($userId);

        if (!$rep) {
            $rep = $this->repo->create($userId);
        }

        return $rep;
    }

    /**
     * 🔥 Mise à jour après transaction
     */
    public function updateAfterTransaction(string $from, string $to, int $amount): void
    {
        // =========================
        // 📊 FROM (payer)
        // =========================
        $fromRep = $this->get($from);

        $fromScore = $fromRep['score'] ?? 0;
        $fromTx = $fromRep['transactions'] ?? 0;
        $fromVolume = $fromRep['volume'] ?? 0;

        // 🔻 payer = léger coût réputation
        $fromScore += $this->calculateSenderScore($amount);
        $fromTx += 1;
        $fromVolume += $amount;

        $this->repo->upsert($from, $fromScore, $fromTx, $fromVolume);

        // =========================
        // 📊 TO (receiver)
        // =========================
        $toRep = $this->get($to);

        $toScore = $toRep['score'] ?? 0;
        $toTx = $toRep['transactions'] ?? 0;
        $toVolume = $toRep['volume'] ?? 0;

        // 🔺 recevoir = gain réputation
        $toScore += $this->calculateReceiverScore($amount);
        $toTx += 1;
        $toVolume += $amount;

        $this->repo->upsert($to, $toScore, $toTx, $toVolume);
    }

    /**
     * 📈 SCORE RECEIVER (gagne réputation)
     */
    private function calculateReceiverScore(int $amount): int
    {
        // 🔥 formule scalable
        return (int) floor(log(1 + $amount) * 10);
    }

    /**
     * 📉 SCORE SENDER (léger coût)
     */
    private function calculateSenderScore(int $amount): int
    {
        // coût faible pour éviter spam
        return (int) floor(log(1 + $amount) * 2);
    }

    /**
     * 📊 Ranking global
     */
    public function getTop(int $limit = 10): array
    {
        return $this->repo->getTop($limit);
    }
}