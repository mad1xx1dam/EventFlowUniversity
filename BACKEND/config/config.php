<?php
// config/config.php

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'dbname' => 'eventflow',
        'user' => 'root', 
        'password' => '', 
        'charset' => 'utf8mb4'
    ],
    'jwt' => [
        'secret' => 'your_super_secret_key_change_in_production',
        'expiration' => 86400 // время жизни токена в секундах (24 часа)
    ],
    'smtp' => [
        'host' => 'smtp.mail.ru',
        'port' => 465,
        'username' => 'your_email@mail.ru',
        'password' => 'your_app_password',
        'from_email' => 'your_email@mail.ru',
        'from_name' => 'EventFlow Notifier'
    ],
    'app_url' => 'http://localhost/eventflow/frontend',
    'upload_dir' => __DIR__ . '/../public/uploads/', 
    'upload_url' => '/uploads/'
];