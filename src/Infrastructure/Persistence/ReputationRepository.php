<?php

declare(strict_types=1);

namespace Infrastructure\Persistence;

use Core\Database;
use PDO;

class ReputationRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * 🔍 Trouver la réputation d'un utilisateur
     */
    public function findByUserId(string $userId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT user_id, score, transactions, volume, updated_at
            FROM reputations
            WHERE user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * ➕ Créer une réputation (si inexistante)
     */
    public function create(string $userId): array
    {
        $stmt = $this->db->prepare("
            INSERT INTO reputations (user_id, score, transactions, volume)
            VALUES (:user_id, 0, 0, 0)
        ");

        $stmt->execute([
            'user_id' => $userId
        ]);

        return $this->findByUserId($userId);
    }

    /**
     * 🔄 Mettre à jour la réputation
     */
    public function update(string $userId, int $score, int $transactions, int $volume): bool
    {
        $stmt = $this->db->prepare("
            UPDATE reputations
            SET 
                score = :score,
                transactions = :transactions,
                volume = :volume,
                updated_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
        ");

        return $stmt->execute([
            'user_id' => $userId,
            'score' => $score,
            'transactions' => $transactions,
            'volume' => $volume
        ]);
    }

    /**
     * 🔥 Upsert (clé primaire = user_id)
     */
    public function upsert(string $userId, int $score, int $transactions, int $volume): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO reputations (user_id, score, transactions, volume)
            VALUES (:user_id, :score, :transactions, :volume)
            ON DUPLICATE KEY UPDATE
                score = VALUES(score),
                transactions = VALUES(transactions),
                volume = VALUES(volume),
                updated_at = CURRENT_TIMESTAMP
        ");

        return $stmt->execute([
            'user_id' => $userId,
            'score' => $score,
            'transactions' => $transactions,
            'volume' => $volume
        ]);
    }

    /**
     * 📊 Top utilisateurs (ranking)
     */
    public function getTop(int $limit = 10): array
    {
        $stmt = $this->db->prepare("
            SELECT user_id, score, transactions, volume
            FROM reputations
            ORDER BY score DESC, volume DESC
            LIMIT :limit
        ");

        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}