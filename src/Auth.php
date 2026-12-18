<?php
declare(strict_types=1);

require_once __DIR__ . '/UserRepository.php';

final class Auth
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_SECONDS = 15 * 60;

    private int $lockedSeconds = 0;
    public function __construct(private UserRepository $users)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function register(string $username, string $email, string $password): int
    {
        $username = trim($username);
        $email = trim($email);

        if ($username === '' || $email === '' || $password === '') {
            throw new InvalidArgumentException('Wszystkie pola są wymagane.');
        }

        if (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            throw new InvalidArgumentException('Nazwa użytkownika musi mieć od 3 do 50 znaków.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Podaj poprawny adres e-mail.');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Hasło musi mieć co najmniej 8 znaków.');
        }

        if ($this->users->usernameExists($username)) {
            throw new InvalidArgumentException('Ta nazwa użytkownika jest już zajęta.');
        }

        if ($this->users->emailExists($email)) {
            throw new InvalidArgumentException('Konto z tym adresem e-mail już istnieje.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            throw new RuntimeException('Nie udało się zabezpieczyć hasła.');
        }

        return $this->users->create($username, $email, $passwordHash);
    }

        public function login(string $login, string $password): bool
    {
        $this->lockedSeconds = 0;
        $login = trim($login);

        if ($login === '' || $password === '') {
            return false;
        }

        $user = $this->users->findByLogin($login);

        if ($user === null) {
            return false;
        }

        // Konto zablokowane: odmowa nawet przy poprawnym haśle.
        $lockedUntil = (int) ($user['locked_until'] ?? 0);

        if ($lockedUntil > time()) {
            $this->lockedSeconds = $lockedUntil - time();
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            $locked = $this->users->registerFailedAttempt(
                (int) $user['id'],
                self::MAX_FAILED_ATTEMPTS,
                self::LOCK_SECONDS
            );

            if ($locked) {
                $this->lockedSeconds = self::LOCK_SECONDS;
            }

            return false;
        }

        $this->users->resetLoginAttempts((int) $user['id']);

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
        ];

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }
    public function lockedSecondsLeft(): int
    {
        return $this->lockedSeconds;
    }

    public function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public function user(): ?array
    {
        return $this->check() ? $_SESSION['user'] : null;
    }
}
