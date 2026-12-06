<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/CommentRepository.php';
require_once __DIR__ . '/../src/Csrf.php';

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Zaloguj się, aby korzystać z komentarzy.',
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
$action = $_POST['action'] ?? '';

if (!is_int($movieId) || $movieId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowy identyfikator filmu.',
    ]);
    exit;
}

if (!is_string($action)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowa akcja.',
    ]);
    exit;
}

try {
    $repository = new CommentRepository(Database::connect());

    if ($action === 'add') {
        $content = $_POST['content'] ?? '';

        if (!is_string($content)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Nieprawidłowa treść komentarza.',
            ]);
            exit;
        }

        $content = trim($content);

        if ($content === '' || mb_strlen($content) > 1000) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Komentarz musi mieć od 1 do 1000 znaków.',
            ]);
            exit;
        }

        $commentId = $repository->create($userId, $movieId, $content);

        if ($commentId === false) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Nie udało się dodać komentarza.',
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Komentarz został dodany.',
            'comment_id' => $commentId,
        ]);
        exit;
    }

    if ($action === 'delete') {
        $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);

        if (!is_int($commentId) || $commentId <= 0) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Nieprawidłowy identyfikator komentarza.',
            ]);
            exit;
        }

        $deleted = $repository->delete($commentId, $userId);

        if (!$deleted) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Nie znaleziono komentarza lub nie możesz go usunąć.',
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Komentarz został usunięty.',
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Nieprawidłowa akcja.',
    ]);

} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Wystąpił błąd serwera.',
    ]);
}
