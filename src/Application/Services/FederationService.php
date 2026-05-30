<?php

declare(strict_types=1);

namespace Application\Services;

use Infrastructure\Persistence\FederationRepository;

class FederationService
{
    private FederationRepository $repo;

    public function __construct(FederationRepository $repo)
    {
        $this->repo = $repo;
    }

    /**
     * 🔗 Enregistrer un node
     */
    public function registerNode(string $id, string $url, string $publicKey): array
    {
        $node = [
            'id' => $id,
            'url' => $url,
            'public_key' => $publicKey,
            'last_seen' => time()
        ];

        $this->repo->addNode($node);

        return $node;
    }

    /**
     * ❤️ Heartbeat (ping entre nodes)
     */
    public function heartbeat(string $nodeId): void
    {
        $this->repo->updateHeartbeat($nodeId);
    }

    /**
     * 🌍 Liste des nodes
     */
    public function getNodes(): array
    {
        return $this->repo->getAll();
    }

    /**
     * 🔄 Synchronisation (simple)
     */
    public function sync(): array
    {
        $nodes = $this->repo->getAll();

        $results = [];

        foreach ($nodes as $node) {
            try {
                $response = file_get_contents($node['url'] . '/api/v1/health');

                $results[] = [
                    'node' => $node['id'],
                    'status' => 'online',
                    'response' => json_decode($response, true)
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'node' => $node['id'],
                    'status' => 'offline'
                ];
            }
        }

        return $results;
    }
}