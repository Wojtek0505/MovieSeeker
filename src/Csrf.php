<?php
declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validate(?string $token): bool
    {
        if (
            session_status() !== PHP_SESSION_ACTIVE ||
            empty($_SESSION['csrf_token']) ||
            $token === null
        ) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }
}