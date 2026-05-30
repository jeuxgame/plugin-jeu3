<?php

declare(strict_types=1);

namespace Domain\Federation;

class Node
{
    public string $id;
    public string $url;
    public string $publicKey;
    public int $lastSeen;

    public function __construct(
        string $id,
        string $url,
        string $publicKey
    ) {
        $this->id = $id;
        $this->url = $url;
        $this->publicKey = $publicKey;
        $this->lastSeen = time();
    }
}