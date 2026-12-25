<?php
$config = [
    'demo' => true,

    'lk_login' => true,

    'bot_name' => '',
    // Токен и секрет задаются в config.local.php
    'bot_token' => '',
    'bot_secret' => '',
    'bot_api' => 'https://platform-api2.max.ru',
    'bot_ca_bundle' => null,

    'lk_base' => 'https://new.vyatsu.ru',

    'market_base' => 'https://market.vyatsu.ru',
    'market_cache_ttl' => 900,

    'session_name' => 'vyatsu_miniapp',
    'session_lifetime' => 60 * 60 * 24 * 7,

    'cache_ttl' => 300,

    'timeout' => 20,

    'lk_remember' => true,

    'ca_bundle' => null,

    'user_agent' => 'Mozilla/5.0 (compatible; VyatSU-MiniApp-Prototype/0.1)',

    'login_attempts' => 8,

    'data_dir' => __DIR__ . '/data',

    'debug' => false,
];

if (is_file(__DIR__ . '/config.local.php')) {
    $local = require __DIR__ . '/config.local.php';
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

return $config;
