<?php

declare(strict_types=1);

namespace Application\Services;

use Infrastructure\Persistence\GovernanceRepository;
use Infrastructure\Persistence\ReputationRepository;

class GovernanceService
{
    private GovernanceRepository $repo;
    private ReputationRepository $reputationRepo;

    public function __construct(
        GovernanceRepository $repo,
        ReputationRepository $reputationRepo
    ) {
        $this->repo = $repo;
        $this->reputationRepo = $reputationRepo;
    }

    /**
     * 🧠 Créer une proposition
     */
    public function createProposal(string $userId, string $title, string $description): array
    {
        $proposal = [
            'id' => 'prop_' . bin2hex(random_bytes(6)),
            'title' => $title,
            'description' => $description,
            'creator' => $userId,
            'created_at' => time(),
            'expires_at' => time() + 86400
        ];

        $this->repo->addProposal($proposal);

        return $proposal;
    }

    /**
     * 🗳️ Voter
     */
    public function vote(string $userId, string $proposalId, bool $choice): array
    {
        $rep = $this->reputationRepo->findByUserId($userId);

        $weight = $rep['score'] ?? 0;

        if ($weight <= 0) {
            throw new \Exception('Insufficient reputation to vote');
        }

        $vote = [
            'proposal_id' => $proposalId,
            'user_id' => $userId,
            'choice' => $choice,
            'weight' => $weight
        ];

        $this->repo->addVote($vote);

        return $vote;
    }

    /**
     * 📊 Résultat pondéré
     */
    public function getResults(string $proposalId): array
    {
        $data = $this->repo->getAll();

        $yes = 0;
        $no = 0;

        foreach ($data['votes'] as $vote) {
            if ($vote['proposal_id'] === $proposalId) {
                if ($vote['choice']) {
                    $yes += $vote['weight'];
                } else {
                    $no += $vote['weight'];
                }
            }
        }

        return [
            'yes' => $yes,
            'no' => $no,
            'approved' => $yes > $no
        ];
    }
}