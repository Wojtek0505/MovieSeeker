<?php
declare(strict_types=1);

require_once __DIR__ . '/TMDBService.php';

final class RecommendationService
{
    private const KEYWORDS = [
        'fantasy' => [
            'fantasy', 'magia', 'magicz', 'czarodziej', 'smok', 'baśń', 'basn'
        ],
        'science fiction' => [
            'science fiction', 'sci-fi', 'sf', 'kosmos', 'kosmicz',
            'przyszłość', 'przyszlosc', 'robot', 'sztuczna inteligencja'
        ],
        'thriller' => [
            'thriller', 'napięcie', 'napiecie', 'zagadk', 'tajemnic', 'psycholog'
        ],
        'comedy' => [
            'komedi', 'śmiesz', 'smiesz', 'humor', 'zabaw'
        ],
        'animation' => [
            'animac', 'bajka', 'familijn', 'dla rodziny', 'dzieci'
        ],
        'drama' => [
            'dramat', 'wzrusz', 'emocjon', 'życiow', 'zyciow'
        ],
        'action' => [
            'akcja', 'akcji', 'sensac', 'pościg', 'poscig', 'walki', 'dynamicz'
        ],
        'adventure' => [
            'przygod', 'podróż', 'podroz', 'wypraw'
        ],
        'horror' => [
            'horror', 'strasz', 'przeraż', 'przeraz', 'groza'
        ],
        'romance' => [
            'romans', 'romantycz', 'miłosn', 'milosn'
        ]
    ];

    private const TMDB_GENRES = [
        'action' => 28,
        'adventure' => 12,
        'animation' => 16,
        'comedy' => 35,
        'drama' => 18,
        'fantasy' => 14,
        'science fiction' => 878,
        'thriller' => 53,
        'horror' => 27,
        'romance' => 10749
    ];

    private const POLISH_GENRES = [
        'action' => 'akcja',
        'adventure' => 'przygodowy',
        'animation' => 'animacja',
        'comedy' => 'komedia',
        'drama' => 'dramat',
        'fantasy' => 'fantasy',
        'science fiction' => 'science fiction',
        'thriller' => 'thriller',
        'horror' => 'horror',
        'romance' => 'romans'
    ];

    /*
     * Określenia narodowości domyślnie oznaczają
     * język oryginalny filmu, a nie kraj produkcji.
     */
    private const LANGUAGE_TERMS = [
        'pl' => [
            'polsk', 'po polsku', 'polskojęzycz', 'język polski'
        ],
        'ja' => [
            'japońsk', 'po japońsku', 'japońskojęzycz'
        ],
        'ko' => [
            'koreańsk', 'po koreańsku', 'koreańskojęzycz'
        ],
        'zh' => [
            'chińsk', 'po chińsku', 'chińskojęzycz'
        ],
        'hi' => [
            'indyjsk', 'hindi', 'po hindi'
        ],
        'fr' => [
            'francusk', 'po francusku'
        ],
        'de' => [
            'niemieck', 'po niemiecku'
        ],
        'es' => [
            'hiszpańsk', 'po hiszpańsku'
        ],
        'it' => [
            'włosk', 'po włosku'
        ],
        'ru' => [
            'rosyjsk', 'po rosyjsku'
        ],
        'en' => [
            'angielsk', 'po angielsku'
        ],
        'pt' => [
            'portugalsk', 'po portugalsku'
        ],
        'tr' => [
            'tureck', 'po turecku'
        ],
        'sv' => [
            'szwedzk', 'po szwedzku'
        ],
        'da' => [
            'duńsk', 'po duńsku'
        ],
        'nl' => [
            'holendersk', 'niderlandzk'
        ],
        'th' => [
            'tajsk', 'po tajsku'
        ],
        'vi' => [
            'wietnamsk', 'po wietnamsku'
        ],
        'id' => [
            'indonezyjsk', 'po indonezyjsku'
        ],
        'ar' => [
            'arabsk', 'po arabsku'
        ]
    ];

    /*
     * Kraj produkcji ustawiamy dopiero wtedy,
     * gdy użytkownik wyraźnie go wskaże.
     */
    private const COUNTRY_TERMS = [
        'PL' => [
            'z polski', 'produkcji polskiej',
            'polskiej produkcji', 'kraj produkcji polska'
        ],
        'JP' => [
            'z japonii', 'produkcji japońskiej',
            'japońskiej produkcji'
        ],
        'KR' => [
            'z korei południowej', 'z korei',
            'produkcji koreańskiej', 'koreańskiej produkcji'
        ],
        'CN' => [
            'z chin', 'produkcji chińskiej',
            'chińskiej produkcji'
        ],
        'IN' => [
            'z indii', 'produkcji indyjskiej',
            'indyjskiej produkcji'
        ],
        'US' => [
            'ze stanów zjednoczonych', 'z usa',
            'produkcji amerykańskiej'
        ],
        'GB' => [
            'z wielkiej brytanii', 'z anglii',
            'produkcji brytyjskiej'
        ],
        'FR' => [
            'z francji', 'produkcji francuskiej'
        ],
        'DE' => [
            'z niemiec', 'produkcji niemieckiej'
        ],
        'ES' => [
            'z hiszpanii', 'produkcji hiszpańskiej'
        ],
        'IT' => [
            'z włoch', 'produkcji włoskiej'
        ]
    ];

    private const MOODS = [
        'light' => [
            'lekki', 'lekka', 'lekkie', 'pogodny',
            'pogodna', 'przyjemny', 'przyjemna'
        ],
        'dark' => [
            'mroczny', 'mroczna', 'mroczne',
            'ponury', 'ponura', 'brutalny'
        ],
        'funny' => [
            'zabawny', 'zabawna', 'śmieszny',
            'śmieszna', 'humorystyczny'
        ],
        'emotional' => [
            'wzruszający', 'wzruszająca',
            'emocjonalny', 'emocjonalna'
        ]
    ];

    private const MOTIFS = [
        'magic' => [
            'magia', 'magicz', 'czarodziej',
            'czarodzie', 'zaklę', 'różdż'
        ],
        'dragons' => [
            'smok', 'smoki', 'smoków'
        ],
        'space' => [
            'kosmos', 'kosmicz', 'galaktyk', 'planeta'
        ],
        'time_travel' => [
            'podróż w czasie', 'podróże w czasie',
            'cofanie czasu'
        ]
    ];

    public function __construct(
        private TMDBService $tmdb
    ) {}

    private function containsAny(string $text, array $words): bool
    {
        foreach ($words as $word) {
            if (mb_strpos($text, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    private function detectLanguage(string $text): ?string
    {
        foreach (self::LANGUAGE_TERMS as $language => $terms) {
            if ($this->containsAny($text, $terms)) {
                return $language;
            }
        }

        return null;
    }

    private function detectCountry(string $text): ?string
    {
        foreach (self::COUNTRY_TERMS as $country => $terms) {
            if ($this->containsAny($text, $terms)) {
                return $country;
            }
        }

        return null;
    }

    private function detectYears(string $text): array
    {
        $dateFrom = null;
        $dateTo = null;

        // Dekady, np. "lata 90.", "z lat 80.".
        if (
            preg_match(
                '/(?:z\s*|w\s*)?lat(?:a|ach)?\s*(19[0-9]0|20[0-9]0|[0-9]0)(?:\s*(?:r\.?|roku|\.))?/u',
                $text,
                $matches
            )
        ) {
            $decade = (int)$matches[1];

            if ($decade < 100) {
                $decade = $decade >= 50
                    ? 1900 + $decade
                    : 2000 + $decade;
            }

            return [
                sprintf('%04d-01-01', $decade),
                sprintf('%04d-12-31', $decade + 9)
            ];
        }

        // Filmy wydane przed konkretnym rokiem.
        if (
            preg_match(
                '/przed\s*(19[0-9]{2}|20[0-9]{2})/u',
                $text,
                $matches
            )
        ) {
            $year = (int)$matches[1];

            return [
                null,
                sprintf('%04d-12-31', $year - 1)
            ];
        }

        // Filmy wydane po konkretnym roku.
        if (
            preg_match(
                '/po\s*(19[0-9]{2}|20[0-9]{2})/u',
                $text,
                $matches
            )
        ) {
            $year = (int)$matches[1];

            return [
                sprintf('%04d-01-01', $year + 1),
                null
            ];
        }

        // Dokładny rok, np. "z 1995 roku".
        if (
            preg_match(
                '/(?:z\s*|w\s*|w\s*roku\s*)?(19[0-9]{2}|20[0-9]{2})(?:\s*(?:r\.?|roku))?/u',
                $text,
                $matches
            )
        ) {
            $year = (int)$matches[1];

            $dateFrom = sprintf('%04d-01-01', $year);
            $dateTo = sprintf('%04d-12-31', $year);
        }

        return [$dateFrom, $dateTo];
    }

    public function recommend(
        string $prompt,
        int $page = 1,
        array $shownIds = []
    ): array {
        $text = mb_strtolower($prompt);

        $excluded = [];

        if (
            str_contains($text, 'bez horror') ||
            str_contains($text, 'nie chce horror') ||
            str_contains($text, 'nie chcę horror') ||
            str_contains($text, 'bez straszenia') ||
            str_contains($text, 'lekka') ||
            str_contains($text, 'lekki') ||
            str_contains($text, 'lekkie')
        ) {
            $excluded[] = 'horror';
        }

        if (
            str_contains($text, 'bez thrillera') ||
            str_contains($text, 'lekka') ||
            str_contains($text, 'lekki') ||
            str_contains($text, 'lekkie')
        ) {
            $excluded[] = 'thriller';
        }

        if (str_contains($text, 'bez romansu')) {
            $excluded[] = 'romance';
        }

        $excluded = array_unique($excluded);

        // Rozpoznawanie gatunków.
        $matched = [];

        foreach (self::KEYWORDS as $genre => $words) {
            if ($this->containsAny($text, $words)) {
                $matched[] = $genre;
            }
        }

        $matched = array_values(
            array_diff($matched, $excluded)
        );

        $genreIds = [];

        foreach ($matched as $genre) {
            if (isset(self::TMDB_GENRES[$genre])) {
                $genreIds[] = self::TMDB_GENRES[$genre];
            }
        }

        $excludeGenreIds = [];

        foreach ($excluded as $genre) {
            if (isset(self::TMDB_GENRES[$genre])) {
                $excludeGenreIds[] = self::TMDB_GENRES[$genre];
            }
        }

        // Rozpoznawanie języka i kraju produkcji.
        $language = $this->detectLanguage($text);
        $country = $this->detectCountry($text);

        // Rozpoznawanie przedziału lat.
        [$dateFrom, $dateTo] = $this->detectYears($text);

        $hasFilters =
            !empty($genreIds) ||
            !empty($language) ||
            !empty($country) ||
            !empty($dateFrom) ||
            !empty($dateTo);

        if (!$hasFilters) {
            return [
                'understood' => false,
                'movies' => [],
                'has_more' => false,
                'total_pages' => 0
            ];
        }

        $filters = [
            'language' => $language,
            'country' => $country,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ];

        $data = $this->tmdb->discoverMovies(
            $genreIds,
            $excludeGenreIds,
            $page,
            $filters
        );

        $ranked = [];

        foreach ($data['results'] as $movie) {
            $movieId = (int)($movie['id'] ?? 0);

            if (
                $movieId === 0 ||
                in_array($movieId, $shownIds, true)
            ) {
                continue;
            }

            $description = mb_strtolower(
                $movie['overview'] ?? ''
            );

            $title = mb_strtolower(
                $movie['title'] ?? ''
            );

            $content = $title . ' ' . $description;

            $movieGenreIds = array_map(
                'intval',
                $movie['genre_ids'] ?? []
            );

            // Wszystkie wybrane gatunki muszą pasować.
            if (
                !empty($genreIds) &&
                array_diff($genreIds, $movieGenreIds)
            ) {
                continue;
            }

            // Wykluczone gatunki nie mogą występować.
            if (
                !empty($excludeGenreIds) &&
                array_intersect($excludeGenreIds, $movieGenreIds)
            ) {
                continue;
            }

            // Dodatkowa kontrola języka oryginalnego.
            if (
                $language !== null &&
                ($movie['original_language'] ?? '') !== $language
            ) {
                continue;
            }

            $score = count($matched) * 3;

            foreach (self::MOODS as $mood => $words) {
                if (!$this->containsAny($text, $words)) {
                    continue;
                }

                if (
                    $mood === 'light' &&
                    in_array(35, $movieGenreIds, true)
                ) {
                    $score += 4;
                }

                if (
                    $mood === 'dark' &&
                    (
                        in_array(53, $movieGenreIds, true) ||
                        in_array(27, $movieGenreIds, true)
                    )
                ) {
                    $score += 3;
                }

                if (
                    $mood === 'funny' &&
                    in_array(35, $movieGenreIds, true)
                ) {
                    $score += 3;
                }

                if (
                    $mood === 'emotional' &&
                    in_array(18, $movieGenreIds, true)
                ) {
                    $score += 3;
                }
            }

            foreach (self::MOTIFS as $words) {
                if ($this->containsAny($text, $words)) {
                    $score += $this->containsAny($content, $words)
                        ? 5
                        : -2;
                }
            }

            $ranked[] = [
                'movie' => $movie,
                'score' => $score
            ];
        }

        usort(
            $ranked,
            static fn($a, $b) => $b['score'] <=> $a['score']
        );

        $movies = [];

        foreach (array_slice($ranked, 0, 3) as $item) {
            $movie = $item['movie'];

            $movieId = (int)$movie['id'];
            $releaseDate = $movie['release_date'] ?? '';

            $genreNames = [];

            foreach (($movie['genre_ids'] ?? []) as $id) {
                $genreKey = array_search(
                    (int)$id,
                    self::TMDB_GENRES,
                    true
                );

                if ($genreKey !== false) {
                    $genreNames[] = self::POLISH_GENRES[$genreKey]
                        ?? $genreKey;
                }
            }

            /*
             * Tytuł polski -> angielski -> oryginalny.
             */
            $titles = $this->tmdb->getMovieTitles($movieId);

            $polishTitle = trim(
                (string)($titles['polish'] ?? '')
            );

            $englishTitle = trim(
                (string)($titles['english'] ?? '')
            );

            $originalTitle = trim(
                (string)($movie['original_title'] ?? '')
            );

            $localizedTitle = trim(
                (string)($movie['title'] ?? '')
            );

            if ($polishTitle !== '') {
                $displayTitle = $polishTitle;
            } elseif ($englishTitle !== '') {
                $displayTitle = $englishTitle;
            } elseif ($originalTitle !== '') {
                $displayTitle = $originalTitle;
            } elseif ($localizedTitle !== '') {
                $displayTitle = $localizedTitle;
            } else {
                $displayTitle = 'Nieznany tytuł';
            }

            $movies[] = [
                'id' => $movieId,
                'title' => $displayTitle,
                'production_year' => $releaseDate !== ''
                    ? (int)substr($releaseDate, 0, 4)
                    : 'Brak danych',
                'genre' => !empty($genreNames)
                    ? implode(', ', $genreNames)
                    : 'Nieznany gatunek',
                'description' => $movie['overview']
                    ?? 'Brak opisu filmu.',
                'poster_url' => !empty($movie['poster_path'])
                    ? TMDBConfig::IMAGE_URL . $movie['poster_path']
                    : null
            ];
        }

        return [
            'understood' => true,
            'movies' => $movies,
            'has_more' => $page < $data['total_pages'],
            'total_pages' => $data['total_pages']
        ];
    }
}
