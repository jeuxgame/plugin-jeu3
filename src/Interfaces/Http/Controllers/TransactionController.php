<?php

namespace Interfaces\Http\Controllers;

use Core\Response;
use Application\Services\TransactionService;

class TransactionController
{
    private TransactionService $service;

    public function __construct()
    {
        $this->service = new TransactionService();
    }

    // ===============================
    // 🔁 TRANSFER (API ENTRY POINT)
    // ===============================

    public function transfer($request): Response
    {
        try {

            $data = $request->json();

            if (
                !isset($data['from']) ||
                !isset($data['to']) ||
                !isset($data['amount'])
            ) {
                return new Response([
                    'status' => 'error',
                    'error' => 'Missing fields'
                ], 400);
            }

            $from   = (int) $data['from'];
            $to     = (int) $data['to'];
            $amount = (int) $data['amount'];

            $result = $this->service->transfer($from, $to, $amount);

            return new Response([
                'status' => 'success',
                'data' => $result
            ]);

        } catch (\Throwable $e) {

            return new Response([
                'status' => 'error',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ===============================
    // 📜 HISTORY
    // ===============================

    public function history(int $userId): Response
    {
        try {

            $file = STORAGE_PATH . '/ledger/ledger.json';

            if (!file_exists($file)) {
                return new Response([
                    'status' => 'success',
                    'data' => []
                ]);
            }

            $data = json_decode(file_get_contents($file), true) ?? [];

            $filtered = array_values(array_filter($data, function ($tx) use ($userId) {
                return ($tx['from'] ?? null) == $userId
                    || ($tx['to'] ?? null) == $userId;
            }));

            return new Response([
                'status' => 'success',
                'data' => $filtered
            ]);

        } catch (\Throwable $e) {

            return new Response([
                'status' => 'error',
                'error' => 'Failed to fetch transactions',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}