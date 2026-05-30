<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

class GovernanceRepository
{
    private string $file;

    public function __construct(string $path)
    {
        $this->file = $path . '/governance.json';

        if (!file_exists($this->file)) {
            file_put_contents($this->file, json_encode([
                'proposals' => [],
                'votes' => []
            ]));
        }
    }

    private function load(): array
    {
        return json_decode(file_get_contents($this->file), true);
    }

    private function save(array $data): void
    {
        file_put_contents($this->file, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function addProposal(array $proposal): void
    {
        $data = $this->load();
        $data['proposals'][] = $proposal;
        $this->save($data);
    }

    public function addVote(array $vote): void
    {
        $data = $this->load();
        $data['votes'][] = $vote;
        $this->save($data);
    }

    public function getAll(): array
    {
        return $this->load();
    }
}