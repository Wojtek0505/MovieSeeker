<?php
declare(strict_types=1);

final class WatchlistRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function add(int $userId, int $movieId): bool
    {
        if ($userId <= 0 || $movieId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO watchlist (user_id, tmdb_movie_id)
             VALUES (:user_id, :tmdb_movie_id)'
        );

        $stmt->execute([
            'user_id' => $userId,
            'tmdb_movie_id' => $movieId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function remove(int $userId, int $movieId): bool
    {
        if ($userId <= 0 || $movieId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'DELETE FROM watchlist
             WHERE user_id = :user_id
             AND tmdb_movie_id = :tmdb_movie_id'
        );

        $stmt->execute([
            'user_id' => $userId,
            'tmdb_movie_id' => $movieId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function contains(int $userId, int $movieId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM watchlist
             WHERE user_id = :user_id
             AND tmdb_movie_id = :tmdb_movie_id
             LIMIT 1'
        );

        $stmt->execute([
            'user_id' => $userId,
            'tmdb_movie_id' => $movieId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tmdb_movie_id, added_at
             FROM watchlist
             WHERE user_id = :user_id
             ORDER BY added_at DESC'
        );

        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll();
    }
}
