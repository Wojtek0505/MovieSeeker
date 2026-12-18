<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/UserRepository.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Csrf.php';

$users = new UserRepository(Database::connect());
$auth = new Auth($users);

if (!$auth->check()) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user']['id'];
$user = $users->findById($userId);

if ($user === null) {
    // Session points to a user that no longer exists
    header('Location: logout.php');
    exit;
}

$error = '';
$success = '';
$username = $user['username'];
$email = $user['email'];
$csrfToken = Csrf::token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } elseif ($action === 'update_profile') {
        $newUsername = trim($_POST['username'] ?? '');
        $newEmail = trim($_POST['email'] ?? '');

        // Keep what the user typed in the form if validation fails
        $username = $newUsername;
        $email = $newEmail;

        if (mb_strlen($newUsername) < 3 || mb_strlen($newUsername) > 50) {
            $error = 'Nazwa użytkownika musi mieć od 3 do 50 znaków.';
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($newEmail) > 255) {
            $error = 'Podaj poprawny adres e-mail.';
        } else {
            try {
                $users->updateProfile($userId, $newUsername, $newEmail);
                $_SESSION['user']['username'] = $newUsername;
                $_SESSION['user']['email'] = $newEmail;
                $success = 'Dane konta zostały zapisane.';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'Ta nazwa użytkownika lub adres e-mail jest już zajęty.';
                } else {
                    error_log((string) $e);
                    $error = 'Nie udało się zapisać zmian. Spróbuj ponownie.';
                }
            }
        }

        if ($error !== '') {
            // Don't show unsaved values as if they were the real ones in the topbar
            $currentUserForTopbar = $user;
        }
    } elseif ($action === 'delete_account') {
        $password = $_POST['confirm_password'] ?? '';

        if (!password_verify($password, $user['password_hash'])) {
            $error = 'Nieprawidłowe hasło.';
        } else {
            try {
                $users->delete($userId);

                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $p = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $p['path'],
                        $p['domain'],
                        $p['secure'],
                        $p['httponly']
                    );
                }
                session_destroy();

                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                error_log((string) $e);
                $error = 'Nie udało się usunąć konta. Spróbuj ponownie.';
            }
        }
    }
}
?>

<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Moje konto - MovieSeeker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<main class="page-shell">
    <section class="detail-error">
        <h1>Moje konto</h1>

        <?php if ($error !== ''): ?>
            <p class="form-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <p class="form-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="update_profile">

            <label for="username">Nazwa użytkownika</label>
            <input
                type="text"
                id="username"
                name="username"
                minlength="3"
                maxlength="50"
                value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="email">Adres e-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="255"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">Zapisz zmiany</button>
        </form>

        <h2>Usuń konto</h2>
        <p>Ta operacja jest nieodwracalna. Twoja watchlista również zostanie usunięta.</p>

        <form
            method="post"
            class="auth-form"
            onsubmit="return confirm('Na pewno chcesz trwale usunąć konto?');"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="delete_account">

            <label for="confirm_password">Podaj hasło, aby potwierdzić</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="danger-button">Usuń konto</button>
        </form>
    </section>
</main>

</body>
</html>