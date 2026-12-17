<?php
declare(strict_types=1);

final class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(string $username, string $email, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash)
             VALUES (:username, :email, :password_hash)'
        );

        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByLogin(string $login): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, password_hash, failed_attempts, locked_until
            FROM users
            WHERE username = :username OR email = :email
            LIMIT 1'
        );

        $stmt->execute([
            'username' => $login,
            'email' => $login,
        ]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM users WHERE username = :username LIMIT 1'
        );

        $stmt->execute(['username' => $username]);

        return (bool) $stmt->fetch();
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1'
        );

        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetch();
    }
    public function findById(int $id): ?array
    {
    $stmt = $this->pdo->prepare(
        'SELECT id, username, email, password_hash FROM users WHERE id = :id LIMIT 1'
    );

    $stmt->execute(['id' => $id]);

    $user = $stmt->fetch();

    return $user ?: null;
    }
    public function updateProfile(int $id, string $username, string $email): void
    {
    $stmt = $this->pdo->prepare(
        'UPDATE users SET username = :username, email = :email WHERE id = :id'
    );

    $stmt->execute([
        'username' => $username,
        'email' => $email,
        'id' => $id,
    ]);
    }
        /**
     * Zwiększa licznik błędnych prób. Przy osiągnięciu limitu blokuje konto
     * i zeruje licznik. Zwraca true, jeśli konto zostało właśnie zablokowane.
     */
    public function registerFailedAttempt(int $id, int $maxAttempts, int $lockSeconds): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        $stmt = $this->pdo->prepare(
            'SELECT failed_attempts FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $attempts = (int) $stmt->fetchColumn();

        if ($attempts < $maxAttempts) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_attempts = 0, locked_until = :until WHERE id = :id'
        );
        $stmt->execute([
            'until' => time() + $lockSeconds,
            'id' => $id,
        ]);

        return true;
    }

    public function resetLoginAttempts(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
    $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
    }
}
