<?php
// Salin fail ini sebagai config.php DI PELAYAN SAHAJA (jangan masuk GitHub).
return [
    'dsn'  => 'mysql:host=localhost;dbname=unisoccc_memancing;charset=utf8mb4',
    'user' => 'unisoccc_memancing',
    'pass' => 'TUKAR_KATA_LALUAN_DB',
    // Jana dengan: php -r "echo password_hash('kata-laluan-admin', PASSWORD_DEFAULT);"
    'admin_hash' => '',
];
