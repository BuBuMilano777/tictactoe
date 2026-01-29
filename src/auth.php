<?php
function start_app_session(array $config): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name($config['app']['session_name']);
        session_start();
    }
}

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: /login.php');
        exit;
    }
}

function current_user_id(): ?int
{
    return $_SESSION['user']['id'] ?? null;
}

function current_username(): ?string
{
    return $_SESSION['user']['username'] ?? null;
}

function is_verified_user(): bool
{
    return !empty($_SESSION['user']['is_verified']);
}
