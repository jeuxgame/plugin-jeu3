<?php

namespace Infrastructure\Security;

class Signature
{
    protected string $publicKey;
    protected int $maxDrift = 300; // 5 minutes anti-replay

    public function __construct(string $publicKeyPath)
    {
        if (!file_exists($publicKeyPath)) {
            throw new \Exception("Public key file not found");
        }

        $this->publicKey = file_get_contents($publicKeyPath);

        if (!$this->publicKey) {
            throw new \Exception("Unable to read public key");
        }
    }

    /**
     * Vérifie la signature complète d'une requête
     */
    public function verify(
        string $method,
        string $endpoint,
        array $body,
        array $headers
    ): bool {
        try {
            // =========================
            // 1. Extraction headers
            // =========================
            $signature = $headers['X-JEU-SIGNATURE'] ?? null;
            $timestamp = $headers['X-JEU-TIMESTAMP'] ?? null;

            if (!$signature || !$timestamp) {
                return false;
            }

            // =========================
            // 2. Anti replay attack
            // =========================
            if (!$this->isValidTimestamp($timestamp)) {
                return false;
            }

            // =========================
            // 3. Reconstruction message
            // =========================
            $payload = $this->normalizePayload($body);

            $message = $this->buildMessage(
                $method,
                $endpoint,
                $timestamp,
                $payload
            );

            // =========================
            // 4. Vérification signature
            // =========================
            return $this->verifySignature($message, $signature);

        } catch (\Throwable $e) {
            // log possible ici
            return false;
        }
    }

    /**
     * Vérifie la signature RSA
     */
    protected function verifySignature(string $message, string $signature): bool
    {
        $decodedSignature = base64_decode($signature, true);

        if ($decodedSignature === false) {
            return false;
        }

        $result = openssl_verify(
            $message,
            $decodedSignature,
            $this->publicKey,
            OPENSSL_ALGO_SHA256
        );

        return $result === 1;
    }

    /**
     * Vérifie que le timestamp est valide (anti replay)
     */
    protected function isValidTimestamp($timestamp): bool
    {
        if (!is_numeric($timestamp)) {
            return false;
        }

        $timestamp = (int) $timestamp;
        $now = time();

        return abs($now - $timestamp) <= $this->maxDrift;
    }

    /**
     * Normalise le payload pour signature stable
     */
    protected function normalizePayload(array $data): string
    {
        if (empty($data)) {
            return '';
        }

        // Tri pour garantir cohérence
        ksort($data);

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Construit le message signé
     */
    protected function buildMessage(
        string $method,
        string $endpoint,
        string $timestamp,
        string $payload
    ): string {
        return implode('|', [
            strtoupper($method),
            $endpoint,
            $timestamp,
            $payload
        ]);
    }
}