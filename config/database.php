<?php
declare(strict_types=1);

final class Database {
    public static function connect(): PDO {
        $host = '127.0.0.1';
        $db   = 'movieseeker';
        $user = 'root';
        $pass = ''; // Domyślna konfiguracja XAMPP. Zmień, jeśli masz inne hasło.
        $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
