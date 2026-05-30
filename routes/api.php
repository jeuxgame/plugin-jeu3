<?php

use Core\Response;
use Interfaces\Http\Controllers\AuthController;
use Interfaces\Http\Controllers\WalletController;
use Interfaces\Http\Controllers\TransactionController;

// ===============================
// 🔐 AUTH
// ===============================

$router->post('/api/auth/token', function($request) {

    $controller = new AuthController();

    return $controller->token($request);
});

// ===============================
// 💰 WALLET
// ===============================

$router->get('/api/wallet/{id}', function($request, $id) {

    $controller = new WalletController();

    return $controller->show($id);
});

// ===============================
// 📜 TRANSACTIONS
// ===============================

$router->get('/api/transactions', function($request) {

    $controller = new \Interfaces\Http\Controllers\TransactionController();

    $userId = (int) $request->get('user_id');

    return $controller->history($userId);
});

$router->post('/api/transfer', function($request) {

    $controller = new \Interfaces\Http\Controllers\TransactionController();

    return $controller->transfer($request);
});