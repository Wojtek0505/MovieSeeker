<?php
declare(strict_types=1);

require_once __DIR__ . '/TMDBService.php';
require_once __DIR__ . '/JanClient.php';

final class RecommendationService
{
    private const PER_PAGE = 3;

    private const GENRE_IDS = [
        'action' => 28, 'adventure' => 12, 'animation' => 16, 'comedy' => 35,
        'crime' => 80, 'documentary' => 99, 'drama' => 18, 'family' => 10751,
        'fantasy' => 14, 'history' => 36, 'horror' => 27, 'music' => 10402,
        'mystery' => 9648, 'romance' => 10749, 'science fiction' => 878,
        'thriller' => 53, 'war' => 10752, 'western' => 37,
    ];

    private const GENRES_PL = [
        28 => 'akcja', 12 => 'przygodowy', 16 => 'animacja', 35 => 'komedia',
        80 => 'kryminał', 99 => 'dokumentalny', 18 => 'dramat', 10751 => 'familijny',
        14 => 'fantasy', 36 => 'historyczny', 27 => 'horror', 10402 => 'muzyczny',
        9648 => 'tajemnica', 10749 => 'romans', 878 => 'science fiction',
        10770 => 'film TV', 53 => 'thriller', 10752 => 'wojenny', 37 => 'western',
    ];

    private JanClient $jan;

    public function __construct(
        private TMDBService $tmdb,
        ?JanClient $jan = null
    ) {
        $this->jan = $jan ?? new JanClient();
    }

    public function recommend(
        string $prompt,
        int $page = 1,
        array $shownIds = []
    ): array {
        $none = ['understood' => false, 'movies' => [], 'has_more' => false, 'total_pages' => 0];

        // Ask Jan once per search; "more" reuses the stored filters.
        if ($page === 1 || empty($_SESSION['jan_criteria'])) {
            $criteria = $this->extractCriteria($prompt);
            if ($criteria === null) {
                return $none;
            }
            [$criteria['keyword_ids'], $criteria['similar_id']] = $this->resolveKeywords($criteria);
            error_log('Jan criteria: ' . json_encode($criteria, JSON_UNESCAPED_UNICODE));
            $_SESSION['jan_criteria'] = $criteria;
        }

        $c = $_SESSION['jan_criteria'];

        $language = preg_match('/^[a-z]{2}$/', (string)($c['language'] ?? '')) ? $c['language'] : null;
        $country  = preg_match('/^[A-Z]{2}$/', (string)($c['country'] ?? '')) ? $c['country'] : null;
        $yearFrom = (int)($c['year_from'] ?? 0);
        $yearTo   = (int)($c['year_to'] ?? 0);
        $keywordIds = array_map('intval', $c['keyword_ids'] ?? []);

        $genreIds   = $this->genreIds($c['genres'] ?? []);
        $excludeIds = array_values(array_diff($this->genreIds($c['exclude_genres'] ?? []), $genreIds));

        if (!$genreIds && !$language && !$country && !$yearFrom && !$yearTo && !$keywordIds) {
            return $none;
        }

        $data = $this->tmdb->discoverMovies($genreIds, $excludeIds, $page, [
            'language'  => $language,
            'country'   => $country,
            'keywords'  => $keywordIds,
            'date_from' => $yearFrom ? sprintf('%04d-01-01', $yearFrom) : null,
            'date_to'   => $yearTo ? sprintf('%04d-12-31', $yearTo) : null,
        ]);

        $movies = [];
        foreach ($data['results'] as $hit) {
            if (count($movies) >= self::PER_PAGE) {
                break;
            }
            $id = (int)($hit['id'] ?? 0);
            if ($id === 0 || in_array($id, $shownIds, true) || $id === (int)($c['similar_id'] ?? 0)) {
                continue;
            }
            $movies[] = $this->toCard($hit);
        }

        return [
            'understood'  => true,
            'movies'      => $movies,
            'has_more'    => $page < $data['total_pages'],
            'total_pages' => $data['total_pages'],
        ];
    }

    private function extractCriteria(string $prompt): ?array
    {
        $system = 'Convert the user\'s movie request (in Polish) into search filters. '
            . 'Reply with ONLY valid JSON in exactly this format: '
            . '{"understood": true, "genres": [], "exclude_genres": [], "language": null, '
            . '"country": null, "year_from": null, "year_to": null, "similar_to": null, "keywords": []}. '
            . 'Allowed genres: ' . implode(', ', array_keys(self::GENRE_IDS)) . '. '
            . '"language" is the ISO 639-1 code of the original language (e.g. "pl", "ja") or null. '
            . '"country" is the ISO 3166-1 code of the production country (e.g. "PL") or null, '
            . 'and only set it if the user explicitly names a country of production. '
            . 'Years are integers or null. "lata 90." means year_from 1990, year_to 1999. '
            . 'Moods map to genres, e.g. "lekki" means comedy and excludes horror and thriller. '
            . '"similar_to" is the title of a movie the user wants something similar to, or null. '
            . 'If similar_to is set, leave genres empty. '
            . '"keywords" are 2 to 5 short ENGLISH words or phrases describing themes, plot elements '
            . 'or mood (e.g. "dream", "heist", "time travel", "space"), or an empty array. '
            . 'If the request is not about movies, reply {"understood": false}.';

        $reply = $this->jan->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $prompt],
        ], 0.1);

        $data = $this->parseJson($reply);

        return (is_array($data) && !empty($data['understood'])) ? $data : null;
    }

    private function resolveKeywords(array $c): array
    {
        $ids = [];
        $similarId = null;

        // Real keywords of the referenced film.
        $similar = trim((string)($c['similar_to'] ?? ''));
        if ($similar !== '') {
            try {
                $hits = $this->tmdb->searchMovies($similar);
                if (!empty($hits[0]['id'])) {
                    $similarId = (int)$hits[0]['id'];
                    $ids = array_slice($this->tmdb->getMovieKeywordIds($similarId), 0, 8);
                }
            } catch (Throwable $e) {
                error_log((string)$e);
            }
        }

        // Jan's own keywords, checked against TMDB's keyword list.
        foreach (array_slice((array)($c['keywords'] ?? []), 0, 5) as $word) {
            try {
                $id = $this->tmdb->searchKeywordId(trim((string)$word));
                if ($id) {
                    $ids[] = $id;
                }
            } catch (Throwable $e) {
                // skip this keyword
            }
        }

        return [array_values(array_unique($ids)), $similarId];
    }

    private function genreIds(mixed $names): array
    {
        $ids = [];
        foreach ((array)$names as $name) {
            $key = mb_strtolower(trim((string)$name));
            if (isset(self::GENRE_IDS[$key])) {
                $ids[] = self::GENRE_IDS[$key];
            }
        }
        return array_values(array_unique($ids));
    }

    private function parseJson(string $text): ?array
    {
        $text = preg_replace('/<think>.*?<\/think>/s', '', $text) ?? $text;
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? $text);

        $data = json_decode($text, true);

        if (!is_array($data) && preg_match('/\{.*\}/s', $text, $m)) {
            $data = json_decode($m[0], true);
        }

        return is_array($data) ? $data : null;
    }

    private function toCard(array $hit): array
    {
        $genres = [];
        foreach (($hit['genre_ids'] ?? []) as $id) {
            if (isset(self::GENRES_PL[(int)$id])) {
                $genres[] = self::GENRES_PL[(int)$id];
            }
        }

        $title = trim((string)($hit['title'] ?? ''))
            ?: (trim((string)($hit['original_title'] ?? '')) ?: 'Nieznany tytuł');
        $year = (int)substr((string)($hit['release_date'] ?? ''), 0, 4);

        return [
            'id'              => (int)$hit['id'],
            'title'           => $title,
            'production_year' => $year ?: 'Brak danych',
            'genre'           => $genres ? implode(', ', $genres) : 'Nieznany gatunek',
            'description'     => trim((string)($hit['overview'] ?? '')) ?: 'Brak opisu filmu.',
            'poster_url'      => !empty($hit['poster_path'])
                ? TMDBConfig::IMAGE_URL . $hit['poster_path']
                : null,
        ];
    }
}