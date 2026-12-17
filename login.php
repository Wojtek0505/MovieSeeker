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
$login = '';
$csrfToken = Csrf::token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? null;

    if (!Csrf::validate($submittedToken)) {
        $error = 'Sesja formularza wygasła. Odśwież stronę i spróbuj ponownie.';
    } elseif ($auth->login($login, $password)) {
        header('Location: index.php');
        exit;
    } elseif ($auth->lockedSecondsLeft() > 0) {
        $minutes = (int) ceil($auth->lockedSecondsLeft() / 60);
        $error = 'Konto zostało zablokowane po 5 nieudanych próbach logowania. '
               . 'Spróbuj ponownie za ' . $minutes . ' min.';
    } else {
        $error = 'Nieprawidłowy login lub hasło.';
    }
}

$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
?>

<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Logowanie - MovieSeeker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php require __DIR__ . '/partials/topbar.php'; ?>

<main class="page-shell">
    <section class="detail-error">
        <h1>Zaloguj się</h1>
        <p>Witaj ponownie w MovieSeeker.</p>

        <?php if ($registered): ?>
            <p class="form-success">Konto zostało utworzone. Możesz się teraz zalogować.</p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="form-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="login">Nazwa użytkownika lub e-mail</label>
            <input
                type="text"
                id="login"
                name="login"
                maxlength="255"
                value="<?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?>"
                autocomplete="username"
                required
            >

            <label for="password">Hasło</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit">Zaloguj się</button>
        </form>

        <p>Nie masz jeszcze konta? <a href="register.php">Zarejestruj się</a></p>
    </section>
</main>

</body>
</html>
