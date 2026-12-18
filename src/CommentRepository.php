<?php
declare(strict_types=1);

final class CommentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(int $userId, int $movieId, string $content): int|false
    {
        if ($userId <= 0 || $movieId <= 0 || trim($content) === '') {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO comments (user_id, tmdb_movie_id, content)
             VALUES (:user_id, :tmdb_movie_id, :content)'
        );

        $created = $stmt->execute([
            'user_id' => $userId,
            'tmdb_movie_id' => $movieId,
            'content' => trim($content),
        ]);

        if (!$created) {
            return false;
        }

        return (int) $this->pdo->lastInsertId();
    }

    public function getForMovie(int $movieId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                comments.id,
                comments.user_id,
                comments.content,
                comments.created_at,
                comments.updated_at,
                users.username
             FROM comments
             INNER JOIN users ON users.id = comments.user_id
             WHERE comments.tmdb_movie_id = :movie_id
             ORDER BY comments.created_at DESC'
        );

        $stmt->execute(['movie_id' => $movieId]);

        return $stmt->fetchAll();
    }

    public function delete(int $commentId, int $userId): bool
    {
        if ($commentId <= 0 || $userId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'DELETE FROM comments
             WHERE id = :id AND user_id = :user_id'
        );

        $stmt->execute([
            'id' => $commentId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
