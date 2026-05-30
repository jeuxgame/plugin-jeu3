<?php
declare(strict_types=1);

namespace Domain\Ledger;

use RuntimeException;

/**
 * Ledger – Gestion du grand livre de transactions (ledger) avec intégrité cryptographique.
 */
class Ledger
{
    /** @var string Chemin du fichier JSON du ledger */
    protected string $storagePath;

    public function __construct(string $storagePath = null)
    {
        $this->storagePath = $storagePath ?? __DIR__ . '/../../../storage/ledger.json';
        $dir = dirname($this->storagePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException("Impossible de créer le répertoire : $dir");
        }
        if (!file_exists($this->storagePath)) {
            // Initialise un fichier JSON vide
            file_put_contents($this->storagePath, json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    /**
     * Charge le contenu JSON du ledger (tableau de transactions).
     * @return array
     */
    protected function loadLedger(): array
    {
        $content = @file_get_contents($this->storagePath);
        if ($content === false || $content === '') {
            return [];
        }
        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Sauvegarde le tableau de transactions dans le fichier JSON (écriture atomique).
     * @param array $ledger
     * @throws RuntimeException si l'écriture échoue.
     */
    protected function saveLedger(array $ledger): void
    {
        $json = json_encode($ledger, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Erreur de sérialisation JSON.');
        }
        // Écriture atomique : fichier temporaire + rename【30†L34-L38】【22†L179-L183】
        $tmpPath = tempnam(dirname($this->storagePath), 'tmp_ledger_');
        if (file_put_contents($tmpPath, $json, LOCK_EX) === false) {
            throw new RuntimeException("Impossible d'écrire dans le fichier temporaire du ledger.");
        }
        if (!rename($tmpPath, $this->storagePath)) {
            throw new RuntimeException("Impossible de renommer le fichier temporaire du ledger.");
        }
    }

    /**
     * Génère un hash SHA-256 pour une transaction.
     * @param array $data
     * @return string
     */
    protected function generateHash(array $data): string
    {
        return hash('sha256', json_encode($data));
    }

    /**
     * Ajoute une transaction au ledger.
     * @param string $from   Expéditeur
     * @param string $to     Destinataire
     * @param float  $amount Montant
     * @return array Transaction créée
     */
    public function addTransaction(string $from, string $to, float $amount): array
    {
        $ledger = $this->loadLedger();
        $lastTx = !empty($ledger) ? end($ledger) : null;

        $transaction = [
            'id'            => uniqid('tx_', true),
            'from'          => $from,
            'to'            => $to,
            'amount'        => $amount,
            'timestamp'     => time(),
            'previous_hash' => $lastTx['hash'] ?? 'GENESIS'
        ];
        // Calcule le hash en incluant previous_hash【13†L146-L154】
        $transaction['hash'] = $this->generateHash($transaction);

        $ledger[] = $transaction;
        $this->saveLedger($ledger);

        return $transaction;
    }

    /**
     * Vérifie l'intégrité du ledger (chaîne de hachages).
     * @return bool true si OK.
     */
    public function verify(): bool
    {
        $ledger = $this->loadLedger();
        $count = count($ledger);
        if ($count <= 1) {
            return true;
        }
        for ($i = 1; $i < $count; $i++) {
            $current  = $ledger[$i];
            $previous = $ledger[$i - 1];
            // Vérifie le chaînage du hash précédent
            if (($current['previous_hash'] ?? null) !== ($previous['hash'] ?? null)) {
                return false;
            }
            // Recalcule le hash de la transaction courante
            $expected = $this->generateHash([
                'id'            => $current['id'],
                'from'          => $current['from'],
                'to'            => $current['to'],
                'amount'        => $current['amount'],
                'timestamp'     => $current['timestamp'],
                'previous_hash' => $current['previous_hash']
            ]);
            if (($current['hash'] ?? '') !== $expected) {
                return false;
            }
        }
        return true;
    }

    /**
     * Retourne toutes les transactions.
     * @return array
     */

    public function all(): array
    {
    return json_decode(file_get_contents($this->file), true) ?? [];
    }

    /**
     * Calcule le solde actuel d'un utilisateur (somme des crédits/débits).
     * @param string $user
     * @return float
     */
    public function getBalance(string $user): float
    {
        $balance = 0.0;
        foreach ($this->loadLedger() as $tx) {
            if ($tx['to'] === $user) {
                $balance += $tx['amount'];
            }
            if ($tx['from'] === $user) {
                $balance -= $tx['amount'];
            }
        }
        return $balance;
    }

    /**
     * Vérifie si l'utilisateur peut transférer le montant demandé.
     * @param string $user
     * @param float  $amount
     * @return bool
     */
         public function canTransfer(float $balance, float $amount): bool
    {
        return $balance >= $amount;
    }
}