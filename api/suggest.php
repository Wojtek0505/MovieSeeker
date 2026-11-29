<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../src/TMDBService.php';

const MIN_QUERY_LENGTH = 3;
const MAX_QUERY_LENGTH = 100;
const MAX_SUGGESTIONS = 6;

function respond(array $data, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond([
        'success' => false,
        'message' => 'Niedozwolona metoda żądania.'
    ], 405);
}

$query = trim((string)($_GET['q'] ?? ''));

if (mb_strlen($query) < MIN_QUERY_LENGTH) {
    respond([
        'success' => true,
        'movies' => []
    ]);
}

if (mb_strlen($query) > MAX_QUERY_LENGTH) {
    respond([
        'success' => false,
        'message' => 'Zapytanie jest za długie.'
    ], 422);
}

try {
    $tmdb = new TMDBService();
    $results = $tmdb->searchMovies($query);

    $movies = [];

    foreach (array_slice($results, 0, MAX_SUGGESTIONS) as $movie) {
        $id = (int)($movie['id'] ?? 0);

        if ($id === 0) {
            continue;
        }

        $title = trim((string)($movie['title'] ?? ''));

        if ($title === '') {
            $title = trim((string)($movie['original_title'] ?? ''));
        }

        $releaseDate = (string)($movie['release_date'] ?? '');

        $movies[] = [
            'id' => $id,
            'title' => $title !== '' ? $title : 'Nieznany tytuł',
            'year' => $releaseDate !== '' ? substr($releaseDate, 0, 4) : '',
            'poster_url' => !empty($movie['poster_path'])
                ? TMDBConfig::THUMB_URL . $movie['poster_path']
                : null
        ];
    }

    respond([
        'success' => true,
        'movies' => $movies
    ]);
} catch (Throwable $e) {
    error_log((string)$e);

    respond([
        'success' => false,
        'message' => 'Nie udało się pobrać podpowiedzi.'
    ], 500);
}
