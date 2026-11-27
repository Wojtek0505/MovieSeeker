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
                'TMDB zwróciło kod HTTP: ' . $statusCode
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
}
