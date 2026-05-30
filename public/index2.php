<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Core\App;

$app = new App();
$app->run();

/**
 * ============================================
 * 🌐 JEU CORE - FRONT CONTROLLER (PRO STABLE)
 * ============================================
 */

// ===============================
// 🔧 ENV / DEBUG
// ===============================

$env = $_ENV['APP_ENV'] ?? 'dev';

if ($env === 'dev') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// ===============================
// 📦 HEADERS GLOBALS
// ===============================

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Préflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ===============================
// 🚀 BOOTSTRAP
// ===============================

$container = require __DIR__ . '/../bootstrap.php';

use Core\Request;

// ===============================
// 📦 ROUTER
// ===============================

$router = $container['router'] ?? null;

if (!$router) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'data' => null,
        'error' => 'Router not initialized'
    ]);
    exit;
}

// ===============================
// 📍 REQUEST
// ===============================

$request = Request::capture();

// ===============================
// 🧩 ROUTES
// ===============================

require __DIR__ . '/../routes/api.php';

// ===============================
// 🚀 DISPATCH
// ===============================

try {

    $result = $router->dispatch($request);

    /**
     * ✔ Cas normal : ton système retourne déjà du JSON (string)
     */
    if (is_string($result)) {
        echo $result;
        exit;
    }

    /**
     * ✔ Cas array (sécurité)
     */
    if (is_array($result)) {
        echo json_encode($result);
        exit;
    }

    /**
     * ✔ Cas null (important)
     */
    if ($result === null) {
        echo json_encode([
            'status' => 'error',
            'data' => null,
            'error' => 'Empty response from controller'
        ]);
        exit;
    }

    /**
     * ✔ Fallback objet simple
     */
    echo json_encode([
        'status' => 'success',
        'data' => $result,
        'error' => null
    ]);

} catch (\Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'data' => null,
        'error' => $env === 'dev'
            ? $e->getMessage()
            : 'Internal Server Error'
    ]);
}