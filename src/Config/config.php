<?php

return [

    // ===============================
    // 🗄️ DATABASE
    // ===============================

    'database' => [
        'host'     => 'mysql',
        'dbname'   => 'jeu',
        'user'     => 'jeu_user',
        'password' => 'CHANGE_ME_PASSWORD',
        'charset'  => 'utf8mb4'
    ],

    // ===============================
    // 🔐 SECURITY
    // ===============================

    'security' => [
        // ⚠️ laissé null volontairement
        // Jwt.php gère déjà :
        // ENV → FILE → fallback
        'jwt_secret' => null
    ]

];