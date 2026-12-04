<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/tmdb.php';

class TMDBService
{
    private array $titleCache = [];

    private function request(string $endpoint): array
    {
        $ch = curl_init(TMDBConfig::API_URL . $endpoint);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . TMDBConfig::getAccessToken(),
                'Accept: application/json'
            ],
            CURLOPT_TIMEOUT => 15
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);

            throw new RuntimeException(
                'Błąd połączenia z TMDB: ' . $error
            );
        }

        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($statusCode !== 200) {
            throw new RuntimeException(
                'TMDB zwróciło kod HTTP: ' . $statusCode,
                $statusCode
            );
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException(
                'Nieprawidłowa odpowiedź TMDB.'
            );
        }

        return $data;
    }

    public function searchKeywordId(string $query): ?int
    {
        $data = $this->request('/search/keyword?' . http_build_query(['query' => $query]));
        $id = $data['results'][0]['id'] ?? null;

        return $id ? (int)$id : null;
    }

    public function getMovieKeywordIds(int $movieId): array
    {
        $data = $this->request('/movie/' . $movieId . '/keywords');

        return array_map(fn($k) => (int)$k['id'], $data['keywords'] ?? []);
    }
    
    public function searchMovies(string $query): array
    {
        $endpoint = '/search/movie?' . http_build_query([
            'query' => $query,
            'language' => 'pl-PL',
            'include_adult' => 'false'
        ]);

        $data = $this->request($endpoint);

        return $data['results'] ?? [];
    }

    public function discoverMovies(
        array $genreIds,
        array $excludeGenreIds = [],
        int $page = 1,
        array $filters = []
    ): array {
        $page = max(1, min(500, $page));

        $parameters = [
            'language' => 'pl-PL',
            'include_adult' => 'false',
            'sort_by' => 'popularity.desc',
            'page' => $page
        ];

        if (!empty($genreIds)) {
            $parameters['with_genres'] = implode(
                ',',
                array_map('intval', $genreIds)
            );
        }

        if (!empty($excludeGenreIds)) {
            $parameters['without_genres'] = implode(
                ',',
                array_map('intval', $excludeGenreIds)
            );
        }

        if (!empty($filters['language'])) {
            $parameters['with_original_language'] =
                $filters['language'];
        }

        if (!empty($filters['country'])) {
            $parameters['with_origin_country'] =
                $filters['country'];
        }

        if (!empty($filters['date_from'])) {
            $parameters['primary_release_date.gte'] =
                $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $parameters['primary_release_date.lte'] =
                $filters['date_to'];
        }

        if (!empty($filters['keywords'])) {
            $parameters['with_keywords'] = implode('|', array_map('intval', $filters['keywords']));
        }

        $endpoint = '/discover/movie?' . http_build_query($parameters);

        $data = $this->request($endpoint);

        return [
            'results' => $data['results'] ?? [],
            'total_pages' => min(
                500,
                (int)($data['total_pages'] ?? 0)
            )
        ];
    }

    /**
     * Pobiera polski i angielski tytuł filmu.
     *
     * Kolejność priorytetów:
     * 1. Polskie tłumaczenie z endpointu translations.
     * 2. Polski tytuł z danych filmu.
     * 3. Angielskie tłumaczenie.
     * 4. Angielski tytuł z danych filmu.
     * 5. Tytuł oryginalny.
     */
    public function getMovieTitles(int $movieId): array
    {
        if (isset($this->titleCache[$movieId])) {
            return $this->titleCache[$movieId];
        }

        $titles = [
            'polish' => '',
            'english' => ''
        ];

        // Najpierw pobieramy dostępne tłumaczenia.
        try {
            $data = $this->request(
                '/movie/' . $movieId . '/translations'
            );

            foreach (($data['translations'] ?? []) as $translation) {
                $language = strtolower(
                    (string)($translation['iso_639_1'] ?? '')
                );

                $title = trim(
                    (string)($translation['data']['title'] ?? '')
                );

                if ($title === '') {
                    continue;
                }

                if (
                    $language === 'pl' &&
                    $titles['polish'] === ''
                ) {
                    $titles['polish'] = $title;
                }

                if (
                    $language === 'en' &&
                    $titles['english'] === ''
                ) {
                    $titles['english'] = $title;
                }
            }
        } catch (Throwable $e) {
            // Spróbujemy pobrać tytuły z danych filmu.
        }

        // Jeśli nie znaleziono polskiego tłumaczenia,
        // pobieramy dane filmu w języku polskim.
        if ($titles['polish'] === '') {
            try {
                $data = $this->request(
                    '/movie/' . $movieId . '?' . http_build_query([
                        'language' => 'pl-PL'
                    ])
                );

                $titles['polish'] = trim(
                    (string)($data['title'] ?? '')
                );
            } catch (Throwable $e) {
                // Brak polskiego tytułu nie zatrzymuje rekomendacji.
            }
        }

        // Jeśli nie znaleziono angielskiego tłumaczenia,
        // pobieramy dane filmu w języku angielskim.
        if ($titles['english'] === '') {
            try {
                $data = $this->request(
                    '/movie/' . $movieId . '?' . http_build_query([
                        'language' => 'en-US'
                    ])
                );

                $titles['english'] = trim(
                    (string)($data['title'] ?? '')
                );
            } catch (Throwable $e) {
                // Brak angielskiego tytułu nie zatrzymuje rekomendacji.
            }
        }

        $this->titleCache[$movieId] = $titles;

        return $titles;
    }

    /**
     * Pobiera pełne szczegóły filmu w jednym zapytaniu
     * (dane filmu + obsada/ekipa + materiały wideo).
     *
     * Zwraca znormalizowaną tablicę albo null, gdy film nie istnieje.
     * Pozostałe błędy (sieć, token) są zgłaszane jako wyjątek.
     */
    public function getMovieDetails(int $movieId): ?array
    {
        try {
            $data = $this->request(
                '/movie/' . $movieId . '?' . http_build_query([
                    'language' => 'pl-PL',
                    'append_to_response' => 'credits,videos',
                    'include_video_language' => 'pl,en,null'
                ])
            );
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                return null;
            }

            throw $e;
        }

        // Opis: jeśli brak polskiego, próbujemy angielskiego.
        $overview = trim((string)($data['overview'] ?? ''));
        $overviewIsFallback = false;

        if ($overview === '') {
            try {
                $english = $this->request(
                    '/movie/' . $movieId . '?' . http_build_query([
                        'language' => 'en-US'
                    ])
                );

                $overview = trim((string)($english['overview'] ?? ''));
                $overviewIsFallback = $overview !== '';
            } catch (Throwable $e) {
                // Brak opisu nie powinien blokować strony filmu.
            }
        }

        $genres = [];

        foreach (($data['genres'] ?? []) as $genre) {
            $name = trim((string)($genre['name'] ?? ''));

            if ($name !== '') {
                $genres[] = $name;
            }
        }

        // Reżyseria.
        $directors = [];

        foreach (($data['credits']['crew'] ?? []) as $person) {
            if (
                ($person['job'] ?? '') === 'Director' &&
                !empty($person['name'])
            ) {
                $directors[] = (string)$person['name'];
            }
        }

        $directors = array_values(array_unique($directors));

        // Obsada (8 pierwszych osób).
        $cast = [];

        foreach (array_slice($data['credits']['cast'] ?? [], 0, 8) as $person) {
            if (empty($person['name'])) {
                continue;
            }

            $cast[] = [
                'name' => (string)$person['name'],
                'character' => trim((string)($person['character'] ?? '')),
                'photo_url' => !empty($person['profile_path'])
                    ? TMDBConfig::PROFILE_URL . $person['profile_path']
                    : null
            ];
        }

        // Zwiastun z YouTube (preferujemy oficjalne).
        $trailerKey = null;
        $bestRank = -1;

        foreach (($data['videos']['results'] ?? []) as $video) {
            if (
                ($video['site'] ?? '') !== 'YouTube' ||
                ($video['type'] ?? '') !== 'Trailer' ||
                empty($video['key'])
            ) {
                continue;
            }

            $rank = !empty($video['official']) ? 2 : 1;

            if ($rank > $bestRank) {
                $bestRank = $rank;
                $trailerKey = (string)$video['key'];
            }
        }

        $title = trim((string)($data['title'] ?? ''));
        $originalTitle = trim((string)($data['original_title'] ?? ''));

        return [
            'id' => $movieId,
            'title' => $title !== '' ? $title : ($originalTitle !== '' ? $originalTitle : 'Nieznany tytuł'),
            'original_title' => $originalTitle,
            'tagline' => trim((string)($data['tagline'] ?? '')),
            'overview' => $overview,
            'overview_is_fallback' => $overviewIsFallback,
            'release_date' => (string)($data['release_date'] ?? ''),
            'year' => !empty($data['release_date'])
                ? substr((string)$data['release_date'], 0, 4)
                : '',
            'runtime' => (int)($data['runtime'] ?? 0),
            'genres' => $genres,
            'rating' => (float)($data['vote_average'] ?? 0),
            'votes' => (int)($data['vote_count'] ?? 0),
            'directors' => $directors,
            'cast' => $cast,
            'trailer_url' => $trailerKey !== null
                ? 'https://www.youtube.com/watch?v=' . rawurlencode($trailerKey)
                : null,
            'poster_url' => !empty($data['poster_path'])
                ? TMDBConfig::IMAGE_URL . $data['poster_path']
                : null,
            'backdrop_url' => !empty($data['backdrop_path'])
                ? TMDBConfig::BACKDROP_URL . $data['backdrop_path']
                : null
        ];
    }
}
