<?php
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'tictactoe',
        'user' => 'tictactoe_user',
        'pass' => 'change-me',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_url' => 'http://localhost',
        'session_name' => 'tictactoe_session',
        'verification_expiry_minutes' => 10,
    ],
    'mail' => [
        'from_email' => 'no-reply@example.com',
        'from_name' => 'Tic-Tac-Toe',
        // Set to true when SMTP is configured in a real mailer implementation.
        'enabled' => false,
        'smtp' => [
            'host' => 'smtp.example.com',
            'port' => 587,
            'username' => 'smtp-user',
            'password' => 'smtp-pass',
            'encryption' => 'tls',
        ],
    ],
];
