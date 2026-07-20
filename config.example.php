<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => 'localhost',
        'name' => 'your_database_name',
        'user' => 'your_database_user',
        'password' => 'your_database_password',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'name' => 'AI Journal',
        'timezone' => 'Asia/Tokyo',

        // 空欄の場合はアクセス中のURLから自動生成します。
        'app_url' => 'https://journal.tkgstudio.com',

        'operator_name' => 'TKG STUDIO',
        'operator_url' => 'https://tkgstudio.com/',

        // PHPのmail()を使う場合のFrom。
        'mail_from' => 'no-reply@journal.tkgstudio.com',
        'mail_from_name' => 'AI Journal',

        // SMTPを使う場合のみ設定してください。
        'smtp' => [
            'enabled' => false,
            'host' => '',
            'port' => 587,
            'secure' => 'tls',
            'username' => '',
            'password' => '',
        ],
    ],
];
