<?php
declare(strict_types=1);

session_start();
set_time_limit(180);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/RecommendationService.php';
require_once __DIR__ . '/../src/TMDBService.php';

if (!isset($_SESSION['conversation']) || !is_array($_SESSION['conversation'])) {
    $_SESSION['conversation'] = [];
}

function respond(array $data, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond([
        'success' => false,
        'message' => 'Niedozwolona metoda żądania.'
    ], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond([
        'success' => false,
        'message' => 'Nieprawidłowe dane żądania.'
    ], 400);
}

$action = $input['action'] ?? 'search';

/*
 * Rozpoczęcie nowej rozmowy.
 */
if ($action === 'reset') {
    $_SESSION['conversation'] = [];
    unset($_SESSION['movie_search'], $_SESSION['jan_seen_titles']);
    unset($_SESSION['movie_search'], $_SESSION['jan_seen_titles'], $_SESSION['jan_criteria']);

    respond([
        'success' => true,
        'message' => 'Rozmowa została wyczyszczona.'
    ]);
}

/*
 * Pobieranie kolejnych propozycji.
 */
if ($action === 'more') {
    if (
        empty($_SESSION['movie_search']) ||
        !is_array($_SESSION['movie_search'])
    ) {
        respond([
            'success' => false,
            'message' => 'Brak wcześniejszego wyszukiwania. Wpisz ponownie opis filmu.'
        ], 400);
    }

    $search = $_SESSION['movie_search'];

    $prompt = (string)($search['prompt'] ?? '');
    $page = (int)($search['page'] ?? 1) + 1;
    $shownIds = $search['shown_ids'] ?? [];

    if (!is_array($shownIds)) {
        $shownIds = [];
    }
} else {
    /*
     * Nowe wyszukiwanie.
     */
    $prompt = trim((string)($input['prompt'] ?? ''));

    if ($prompt === '') {
        respond([
            'success' => false,
            'message' => 'Wpisz kilka słów o filmie, którego szukasz.'
        ], 422);
    }

    if (mb_strlen($prompt) > 500) {
        respond([
            'success' => false,
            'message' => 'Opis jest za długi. Maksymalna długość to 500 znaków.'
        ], 422);
    }

    $page = 1;
    $shownIds = [];

    unset($_SESSION['movie_search'], $_SESSION['jan_seen_titles']);
}

try {
    $tmdb = new TMDBService();
    $service = new RecommendationService($tmdb);

    $movies = [];
    $result = null;

    while (count($movies) < 3) {
        $result = $service->recommend(
            $prompt,
            $page,
            $shownIds
        );

        if (!$result['understood']) {
            $message = 'Nie udało mi się rozpoznać kryteriów wyszukiwania. Spróbuj podać gatunek, język filmu, kraj produkcji albo okres, np. polskie filmy z lat 90., japońskie fantasy lub koreańskie thrillery po 2010 roku.';

            if ($action !== 'more') {
                $_SESSION['conversation'][] = [
                    'prompt' => $prompt,
                    'reply' => $message,
                    'movies' => [],
                    'has_more' => false
                ];
            }

            unset($_SESSION['movie_search']);

            respond([
                'success' => true,
                'understood' => false,
                'message' => $message,
                'movies' => [],
                'has_more' => false
            ]);
        }

        foreach ($result['movies'] as $movie) {
            $movieId = (int)$movie['id'];

            if (!in_array($movieId, $shownIds, true)) {
                $movies[] = $movie;
                $shownIds[] = $movieId;
            }
        }

        if (
            $page >= $result['total_pages'] ||
            $result['total_pages'] === 0
        ) {
            break;
        }

        if (count($movies) >= 3) {
            break;
        }

        $page++;

        if ($page > 500) {
            break;
        }
    }

    $totalPages = $result['total_pages'] ?? 0;
    $hasMore = $result['has_more'] ?? ($page < $totalPages);

    $message = empty($movies)
        ? 'Nie znalazłem kolejnych pasujących filmów.'
        : 'Oto propozycje dopasowane do Twojego opisu.';

    /*
     * Aktualizacja stanu wyszukiwania.
     */
    $_SESSION['movie_search'] = [
        'prompt' => $prompt,
        'page' => $page,
        'shown_ids' => $shownIds,
        'total_pages' => $totalPages
    ];

    /*
     * Zapis historii rozmowy i filmów.
     */
    if ($action === 'more') {
        $lastIndex = count($_SESSION['conversation']) - 1;

        if ($lastIndex >= 0) {
            $entry = &$_SESSION['conversation'][$lastIndex];

            if (!isset($entry['movies']) || !is_array($entry['movies'])) {
                $entry['movies'] = [];
            }

            $existingIds = array_map(
                'intval',
                array_column($entry['movies'], 'id')
            );

            foreach ($movies as $movie) {
                if (!in_array((int)$movie['id'], $existingIds, true)) {
                    $entry['movies'][] = $movie;
                    $existingIds[] = (int)$movie['id'];
                }
            }

            $entry['has_more'] = $hasMore;

            unset($entry);
        }
    } else {
        $_SESSION['conversation'][] = [
            'prompt' => $prompt,
            'reply' => $message,
            'movies' => $movies,
            'has_more' => $hasMore
        ];
    }

    respond([
        'success' => true,
        'understood' => true,
        'message' => $message,
        'movies' => $movies,
        'has_more' => $hasMore
    ]);

} catch (Throwable $e) {
    error_log((string)$e);

    respond([
        'success' => false,
        'message' => 'Wystąpił problem podczas pobierania rekomendacji. Spróbuj ponownie za chwilę.'
    ], 500);
}
