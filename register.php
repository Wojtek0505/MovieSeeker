<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/UserRepository.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Csrf.php';

$auth = new Auth(new UserRepository(Database::connect()));

if ($auth->check()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
$email = '';
$csrfToken = Csrf::token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? null;

    if (!Csrf::validate($submittedToken)) {
        $error = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } elseif ($password !== $passwordConfirmation) {
        $error = 'Podane hasła nie są identyczne.';
    } else {
        try {
            $auth->register($username, $email, $password);
            header('Location: login.php?registered=1');
            exit;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        } catch (PDOException $e) {
            error_log((string) $e);
            $error = 'Nie udało się utworzyć konta. Spróbuj ponownie.';
        }
    }
}
?>

<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rejestracja - MovieSeeker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<main class="page-shell">
    <section class="detail-error">
        <h1>Utwórz konto</h1>
        <p>Dołącz do MovieSeeker i zapisuj filmy na swojej watchliście.</p>

        <?php if ($error !== ''): ?>
            <p class="form-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="username">Nazwa użytkownika</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="50"
                minlength="3"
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

            <label for="password">Hasło</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="password_confirmation">Powtórz hasło</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">Zarejestruj się</button>
        </form>

        <p>Masz już konto? <a href="login.php">Zaloguj się</a></p>
    </section>
</main>

</body>
</html>
