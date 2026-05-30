<?php

declare(strict_types=1);

// ==================================================
// 🔥 ENV
// ==================================================

define('APP_ENV', getenv('APP_ENV') ?: 'dev');

ini_set('display_errors', APP_ENV === 'dev' ? '1' : '0');
error_reporting(E_ALL);

date_default_timezone_set('America/Montreal');

// ==================================================
// 📁 PATHS
// ==================================================

define('BASE_PATH', __DIR__);
define('SRC_PATH', BASE_PATH . '/src');
define('STORAGE_PATH', BASE_PATH . '/storage');

// ==================================================
// 📦 AUTOLOAD
// ==================================================

spl_autoload_register(function ($class) {
    $file = SRC_PATH . '/' . str_replace('\\', '/', $class) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// ==================================================
// ⚙️ CONFIG
// ==================================================

$configFile = SRC_PATH . '/Config/config.php';

if (!file_exists($configFile)) {
    throw new RuntimeException('Missing config.php');
}

$config = require $configFile;

// ==================================================
// 🗄️ DATABASE
// ==================================================

\Core\Database::init($config['database']);

// ==================================================
// 🔐 JWT (SAFE INIT)
// ==================================================

$jwt = new \Infrastructure\Security\Jwt();

// ==================================================
// 🛡️ SECURITY (OPTIONAL SAFE)
// ==================================================

$signature = null;
$keyPath = STORAGE_PATH . '/keys/public.pem';

if (file_exists($keyPath)) {
    $signature = new \Infrastructure\Security\Signature($keyPath);
}

$rateLimiter = new \Infrastructure\Security\RateLimiter();

// ==================================================
// 📜 LEDGER (SAFE INIT)
// ==================================================

$ledgerPath = STORAGE_PATH . '/ledger/ledger.json';

if (!file_exists($ledgerPath)) {
    if (!is_dir(dirname($ledgerPath))) {
        mkdir(dirname($ledgerPath), 0755, true);
    }
    file_put_contents($ledgerPath, json_encode([]));
}

$ledger = new \Domain\Ledger\Ledger($ledgerPath);

// ==================================================
// 🚀 ROUTER
// ==================================================

$router = new \Core\Router();

// ==================================================
// 📡 LOAD ROUTES (CRITIQUE)
// ==================================================

require BASE_PATH . '/routes/api.php';

// ==================================================
// 🧠 APP
// ==================================================

$app = new \Core\App([
    'config' => $config,
    'router' => $router,
    'jwt' => $jwt,
    'signature' => $signature,
    'rateLimiter' => $rateLimiter,
    'ledger' => $ledger
]);

return $app;