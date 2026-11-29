<?php

class TMDBConfig
{
    public const API_URL = 'https://api.themoviedb.org/3';
    public const IMAGE_URL = 'https://image.tmdb.org/t/p/w500';
    public const THUMB_URL = 'https://image.tmdb.org/t/p/w92';
    public const PROFILE_URL = 'https://image.tmdb.org/t/p/w185';
    public const BACKDROP_URL = 'https://image.tmdb.org/t/p/w1280';

    public static function getAccessToken(): string
    {
        $path = __DIR__ . '/tmdb-key.txt';

        if (!file_exists($path)) {
            throw new RuntimeException(
                'Brak pliku config/tmdb-key.txt. Dodaj własny token TMDB.'
            );
        }

        return trim(file_get_contents($path));
    }
}