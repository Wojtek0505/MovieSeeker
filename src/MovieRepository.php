<?php
declare(strict_types=1);

final class MovieRepository {
    public function __construct(private PDO $pdo) {}

    public function all(): array {
        return $this->pdo->query(
            'SELECT id, title, production_year, genre, description, poster_url FROM movies ORDER BY title'
        )->fetchAll();
    }

    public function findAll(): array {
        return $this->all();
    }
}
