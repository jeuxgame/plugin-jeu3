<?php

namespace Interfaces\Http\Controllers;

use Core\Response;
use Application\Services\WalletService;

class WalletController
{
    private WalletService $walletService;

    public function __construct()
    {
        // ⚠️ plus tard → injection via container
        $this->walletService = new WalletService();
    }

    /**
     * GET /api/wallet/{id}
     */
    public function show(int $jeuUserId): Response
    {
        try {
            // 🔒 SOURCE UNIQUE → PARAMÈTRE ROUTE
            $wallet = $this->walletService->getWallet($jeuUserId);

            return new Response([
                'status' => 'success',
                'data' => [
                    'user_id' => (int) $jeuUserId,
                    'balance' => (int) ($wallet['balance'] ?? 0)
                ]
            ]);

        } catch (\Throwable $e) {

            return new Response([
                'status' => 'error',
                'error' => 'Wallet retrieval failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}