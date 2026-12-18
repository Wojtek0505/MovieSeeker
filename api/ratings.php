<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/RatingRepository.php';
require_once __DIR__ . '/../src/Csrf.php';

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Zaloguj się, aby oceniać filmy.',
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Niedozwolona metoda żądania.',
    ]);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? null;

if (!Csrf::validate(is_string($csrfToken) ? $csrfToken : null)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowy token bezpieczeństwa. Odśwież stronę i spróbuj ponownie.',
    ]);
    exit;
}

$userId = (int) $_SESSION['user']['id'];
$movieId = filter_input(INPUT_POST, 'movie_id', FILTER_VALIDATE_INT);
$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);

if (!is_int($movieId) || $movieId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowy identyfikator filmu.',
    ]);
    exit;
}

if (!is_int($rating) || $rating < 1 || $rating > 10) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Ocena musi być liczbą od 1 do 10.',
    ]);
    exit;
}

try {
    $repository = new RatingRepository(Database::connect());

    $saved = $repository->save($userId, $movieId, $rating);

    if (!$saved) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Nie udało się zapisać oceny.',
        ]);
        exit;
    }

    $average = $repository->getAverageForMovie($movieId);

    echo json_encode([
        'success' => true,
        'message' => 'Twoja ocena została zapisana.',
        'user_rating' => $rating,
        'average_rating' => $average['average_rating'],
        'rating_count' => (int) $average['rating_count'],
    ]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Wystąpił błąd serwera.',
    ]);
}
