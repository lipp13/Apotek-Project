<?php
// includes/auth.php - session + role guard helpers

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: index.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    $role = $_SESSION['user']['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        echo 'Akses ditolak.';
        exit;
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

