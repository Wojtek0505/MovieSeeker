<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/src/Csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Niedozwolona metoda żądania.');
}

$csrfToken = $_POST['csrf_token'] ?? null;

if (!Csrf::validate(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    exit('Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]
    );
}

session_destroy();

header('Location: index.php');
exit;
