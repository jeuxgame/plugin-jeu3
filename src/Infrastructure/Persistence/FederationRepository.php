<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

class FederationRepository
{
    private string $file;

    public function __construct(string $path)
    {
        $this->file = $path . '/federation.json';

        if (!file_exists($this->file)) {
            file_put_contents($this->file, json_encode([]));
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

    public function addNode(array $node): void
    {
        $data = $this->load();

        // éviter doublon
        foreach ($data as $n) {
            if ($n['id'] === $node['id']) {
                return;
            }
        }

        $data[] = $node;
        $this->save($data);
    }

    public function getAll(): array
    {
        return $this->load();
    }

    public function updateHeartbeat(string $id): void
    {
        $data = $this->load();

        foreach ($data as &$node) {
            if ($node['id'] === $id) {
                $node['last_seen'] = time();
            }
        }

        $this->save($data);
    }
}