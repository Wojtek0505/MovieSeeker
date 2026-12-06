<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/WatchlistRepository.php';
require_once __DIR__ . '/../src/Csrf.php';

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Zaloguj się, aby korzystać z watchlisty.'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Niedozwolona metoda żądania.'
    ]);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? null;

if (!Csrf::validate(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.'
    ]);
    exit;
}

$movieId = filter_input(INPUT_POST, 'movie_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (
    !$movieId ||
    $movieId <= 0 ||
    !in_array($action, ['add', 'remove'], true)
) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowe dane żądania.'
    ]);
    exit;
}

try {
    $repository = new WatchlistRepository(Database::connect());
    $userId = (int) $_SESSION['user']['id'];

    if ($action === 'add') {
        $changed = $repository->add($userId, $movieId);
        $inWatchlist = true;
    } else {
        $changed = $repository->remove($userId, $movieId);
        $inWatchlist = false;
    }

    echo json_encode([
        'success' => true,
        'in_watchlist' => $inWatchlist,
        'changed' => $changed,
    ]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Wystąpił błąd serwera.'
    ]);
}
