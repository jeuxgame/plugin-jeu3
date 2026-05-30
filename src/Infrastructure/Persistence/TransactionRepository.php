<?php

namespace Infrastructure\Persistence;

class TransactionRepository {

    public function create(array $data) {

        // 🔥 stockage temporaire simple (fichier)
        $file = __DIR__ . '/../../../storage/transactions.json';

        $transactions = [];

        if (file_exists($file)) {
            $content = file_get_contents($file);
            $transactions = json_decode($content, true) ?? [];
        }

        $id = count($transactions) + 1;

        $data['id'] = $id;
        $data['created_at'] = date('Y-m-d H:i:s');

        $transactions[] = $data;

        file_put_contents($file, json_encode($transactions, JSON_PRETTY_PRINT));

        return $id;
    }

    public function findByUser($userId) {

    $file = __DIR__ . '/../../../storage/transactions.json';

    if (!file_exists($file)) {
        return [];
    }

    $transactions = json_decode(file_get_contents($file), true) ?? [];

    return array_values(array_filter($transactions, function($tx) use ($userId) {
        return $tx['from_user'] == $userId || $tx['to_user'] == $userId;
    }));
    }
}