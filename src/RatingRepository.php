<?php
declare(strict_types=1);

final class RatingRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function save(int $userId, int $movieId, int $rating): bool
    {
        if (
            $userId <= 0 ||
            $movieId <= 0 ||
            $rating < 1 ||
            $rating > 10
        ) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO ratings (user_id, tmdb_movie_id, rating)
             VALUES (:user_id, :tmdb_movie_id, :rating)
             ON DUPLICATE KEY UPDATE
                rating = VALUES(rating),
                updated_at = CURRENT_TIMESTAMP'
        );

        return $stmt->execute([
            'user_id' => $userId,
            'tmdb_movie_id' => $movieId,
            'rating' => $rating,
        ]);
    }

    public function getForMovie(int $movieId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                ratings.id,
                ratings.user_id,
                ratings.rating,
                ratings.created_at,
                ratings.updated_at,
                users.username
             FROM ratings
             INNER JOIN users ON users.id = ratings.user_id
             WHERE ratings.tmdb_movie_id = :movie_id
             ORDER BY ratings.updated_at DESC'
        );

        $stmt->execute(['movie_id' => $movieId]);

        return $stmt->fetchAll();
    }

    public function getAverageForMovie(int $movieId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                ROUND(AVG(rating), 1) AS average_rating,
                COUNT(*) AS rating_count
             FROM ratings
             WHERE tmdb_movie_id = :movie_id'
        );

        $stmt->execute(['movie_id' => $movieId]);

        return $stmt->fetch() ?: [
            'average_rating' => null,
            'rating_count' => 0,
        ];
    }

    public function getUserRating(int $userId, int $movieId): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT rating
             FROM ratings
             WHERE user_id = :user_id
             AND tmdb_movie_id = :movie_id
             LIMIT 1'
        );

        $stmt->execute([
            'user_id' => $userId,
            'movie_id' => $movieId,
        ]);

        $rating = $stmt->fetchColumn();

        return $rating === false ? null : (int) $rating;
    }
}
